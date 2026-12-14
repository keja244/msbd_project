<?php

namespace App\Http\Controllers\Survei;

use App\Http\Controllers\Controller;
use App\Models\Pertanyaan;
use App\Models\TargetResponden;
use App\Support\DataSurvei;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PertanyaanController extends Controller
{
    private function bolehAturTargetResponden(): bool
    {
        return in_array(session('survei.role'), ['admin', 'humas'], true);
    }

    private function targetRespondenFallback(int $aspekId, int $surveiId): array
    {
        $aspekKategori = DB::table('aspek_kategori')
            ->where('aspek_id', $aspekId)
            ->where('survei_id', $surveiId)
            ->first(['kategori_id']);

        if (!$aspekKategori) {
            return [];
        }

        $kodeTarget = match ($aspekKategori->kategori_id === null
            ? null
            : (int) $aspekKategori->kategori_id) {
            null => ['siswa', 'guru', 'tendik', 'orang_tua_wali', 'masyarakat'],
            1 => ['siswa'],
            2 => ['guru', 'tendik'],
            3 => ['orang_tua_wali', 'masyarakat'],
            default => [],
        };

        return TargetResponden::query()
            ->whereIn('kode', $kodeTarget)
            ->orderBy('target_responden_id')
            ->pluck('target_responden_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function validasiTargetResponden(): array
    {
        return [
            'target_responden' => ['required', 'array', 'min:1'],
            'target_responden.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('target_responden', 'target_responden_id'),
            ],
        ];
    }

    private function sinkronkanTargetResponden(
        Pertanyaan $pertanyaan,
        array $targetIds
    ): void {
        $targets = TargetResponden::query()
            ->whereKey($targetIds)
            ->get();

        if ($targets->count() !== count($targetIds)) {
            throw ValidationException::withMessages([
                'target_responden' => 'Pilihan target responden tidak valid.',
            ]);
        }

        $pertanyaan->targetResponden()->sync($targets);
    }

    // Mengambil aspek yang boleh dikelola berdasarkan role.
    private function aspekIdsPengelola(): array
    {
        $role = session('survei.role');

        // Super Admin dan Humas memiliki akses ke semua aspek.
        if (in_array($role, ['admin', 'humas'], true)) {
            return DB::table('aspek')
                ->pluck('aspek_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        $namaRole = [
            'kurikulum' => 'Kurikulum',
            'kesiswaan' => 'Kesiswaan',
        ][$role] ?? null;

        abort_if(!$namaRole, 403);

        return DB::table('role_aspek as ra')
            ->join('roles as r', 'r.role_id', '=', 'ra.role_id')
            ->where('r.nama_role', $namaRole)
            ->pluck('ra.aspek_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    // Sumber tabel pertanyaan sesuai role: tiga role divisi membaca dan
    // menulis melalui view aspeknya (SIUD di level database, kolom identik
    // dengan tabel dasar); role lain tetap tabel dasar pertanyaan.
    // Pemetaan eksplisit dari role session, bukan input pengguna; validasi
    // aspek tetap berdasar role_aspek, bukan CHECK OPTION view.
    private function sumberPertanyaan(): string
    {
        return HasilController::sumberPertanyaanDivisi() ?? 'pertanyaan';
    }

    // Memastikan aspek terdaftar pada periode survei.
    private function validasiAspekSurvei(int $aspekId, int $surveiId): void
    {
        abort_unless(
            in_array($aspekId, $this->aspekIdsPengelola(), true),
            403,
            'Anda tidak memiliki akses untuk mengelola aspek ini.'
        );

        $terdaftar = DB::table('aspek_kategori')
            ->where('aspek_id', $aspekId)
            ->where('survei_id', $surveiId)
            ->exists();

        abort_unless(
            $terdaftar,
            422,
            'Aspek tersebut belum terdaftar pada periode survei yang dipilih.'
        );
    }

    private function daftarPeriodePengelola(array $aspekIds): Collection
    {
        $query = DB::table('survei')
            ->whereNull('deleted_at')
            ->select(
                'survei_id',
                'judul_survei',
                'tahun_ajaran',
                'semester',
                'status',
                'tanggal_mulai',
                'tanggal_selesai'
            );

        if (! $this->bolehAturTargetResponden()) {
            $query->whereExists(function ($sub) use ($aspekIds) {
                $sub->selectRaw('1')
                    ->from('aspek_kategori as ak')
                    ->whereColumn('ak.survei_id', 'survei.survei_id')
                    ->whereIn('ak.aspek_id', $aspekIds);
            });
        }

        return $query
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('survei_id')
            ->get();
    }

    /**
     * Menentukan periode default saat parameter survei_id tidak dikirim:
     * 1. Periode aktif yang sedang berlangsung (DataSurvei::surveiAktif(),
     *    diurutkan tanggal_mulai DESC, survei_id DESC bila >1 berlangsung).
     * 2. Jika belum ada yang sedang berlangsung, periode berstatus Aktif
     *    terbaru (tanggal_mulai DESC, survei_id DESC).
     * 3. Jika tidak ada periode Aktif sama sekali, tampilkan Semua Periode.
     */
    private function tentukanPeriodeDefault(Collection $daftarPeriode): string
    {
        $validIds = $daftarPeriode
            ->pluck('survei_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $surveiAktif = DataSurvei::surveiAktif();
        if ($surveiAktif && in_array((int) $surveiAktif->survei_id, $validIds, true)) {
            return (string) $surveiAktif->survei_id;
        }

        $aktifTerbaru = $daftarPeriode->first(fn ($item) => ($item->status ?? null) === 'Aktif');
        if ($aktifTerbaru) {
            return (string) $aktifTerbaru->survei_id;
        }

        return 'semua';
    }

    public function index(Request $request)
    {
        $aspekIds = $this->aspekIdsPengelola();

        // Daftar periode yang dapat diakses role.
        $daftarPeriode = $this->daftarPeriodePengelola($aspekIds);
        $validSurveiIds = $daftarPeriode
            ->pluck('survei_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        // Daftar aspek yang dapat diakses role.
        $daftarAspek = DB::table('aspek')
            ->whereIn('aspek_id', $aspekIds)
            ->orderBy('nama_aspek')
            ->get(['aspek_id', 'nama_aspek']);

        // Filter periode.
        $defaultFilter = $this->tentukanPeriodeDefault($daftarPeriode);
        $rawFilter = $request->query('survei_id');

        if ($rawFilter === 'semua') {
            $filterSurveiId = 'semua';
            $surveiIdTerpilih = null;
        } elseif (
            is_scalar($rawFilter)
            && ctype_digit((string) $rawFilter)
            && in_array((int) $rawFilter, $validSurveiIds, true)
        ) {
            $surveiIdTerpilih = (int) $rawFilter;
            $filterSurveiId = (string) $surveiIdTerpilih;
        } else {
            $filterSurveiId = $defaultFilter;
            $surveiIdTerpilih = $defaultFilter === 'semua'
                ? null
                : (int) $defaultFilter;
        }

        // Filter aspek.
        $rawAspekFilter = $request->query('aspek_id');

        if (
            is_scalar($rawAspekFilter)
            && ctype_digit((string) $rawAspekFilter)
            && in_array((int) $rawAspekFilter, $aspekIds, true)
        ) {
            $filterAspekId = (string) (int) $rawAspekFilter;
            $aspekIdTerpilih = (int) $rawAspekFilter;
        } else {
            $filterAspekId = 'semua';
            $aspekIdTerpilih = null;
        }

        // Query daftar pertanyaan.
        $query = DB::table($this->sumberPertanyaan() . ' as p')
            ->join('survei as s', 's.survei_id', '=', 'p.survei_id')
            ->join('aspek as a', 'a.aspek_id', '=', 'p.aspek_id')
            ->whereIn('p.aspek_id', $aspekIds)
            ->whereNull('p.deleted_at')
            ->whereNull('s.deleted_at')
            ->select(
                'p.*',
                's.judul_survei',
                's.tahun_ajaran',
                's.semester',
                's.status as status_survei',
                'a.nama_aspek'
            );

        if ($surveiIdTerpilih !== null) {
            $query->where('p.survei_id', $surveiIdTerpilih);
        }

        if ($aspekIdTerpilih !== null) {
            $query->where('p.aspek_id', $aspekIdTerpilih);
        }

        $pertanyaan = $query
            ->orderByDesc('p.survei_id')
            ->orderBy('p.urutan')
            ->paginate(15)
            ->withQueryString();

        return view('survei.pengelola.pertanyaan', [
            'mode' => 'index',
            'pertanyaan' => $pertanyaan,
            'daftarPeriode' => $daftarPeriode,
            'filterSurveiId' => $filterSurveiId,
            'periodeTerpilih' => $surveiIdTerpilih !== null
                ? $daftarPeriode->firstWhere('survei_id', $surveiIdTerpilih)
                : null,
            'daftarAspek' => $daftarAspek,
            'filterAspekId' => $filterAspekId,
            'aspekTerpilih' => $aspekIdTerpilih !== null
                ? $daftarAspek->firstWhere('aspek_id', $aspekIdTerpilih)
                : null,
        ]);
    }

    private function opsiTerpakaiIds(int $pertanyaanId): array
    {
        // Role divisi tidak memiliki akses SELECT ke tabel dasar jawaban
        // (view v_jawaban_* tidak mengekspose opsi_id). Proteksi hapus opsi
        // terpakai untuk divisi tetap ditegakkan oleh FK fk_jawaban_opsi
        // (ON DELETE RESTRICT) yang ditangkap menjadi ValidationException.
        if (HasilController::sumberJawabanDivisi() !== null) {
            return [];
        }

        return DB::table('jawaban')
            ->where('pertanyaan_id', $pertanyaanId)
            ->whereNotNull('opsi_id')
            ->distinct()
            ->pluck('opsi_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function pertanyaanPunyaJawabanOpsi(int $pertanyaanId): bool
    {
        $sumberDivisi = HasilController::sumberJawabanDivisi();
        if ($sumberDivisi !== null) {
            return DB::table($sumberDivisi)
                ->where('pertanyaan_id', $pertanyaanId)
                ->exists();
        }

        return DB::table('jawaban')
            ->where('pertanyaan_id', $pertanyaanId)
            ->whereNotNull('opsi_id')
            ->exists();
    }

    /**
     * Validasi input opsi jawaban sesuai jenis pertanyaan:
     * - Skala & Esai: tidak boleh mengirim input opsi.
     * - Pilihan: minimal 2 opsi, teks wajib (maks 255) & unik case-insensitive,
     *   urutan integer positif & unik.
     */
    private function validasiOpsiPertanyaan(
        Request $request,
        string $jenis,
        ?int $pertanyaanId = null
    ): array {
        $rawOpsi = $request->input('opsi');

        if ($jenis !== 'Pilihan') {
            if (is_array($rawOpsi) && $rawOpsi !== []) {
                throw ValidationException::withMessages([
                    'opsi' => 'Opsi jawaban hanya diperbolehkan untuk pertanyaan jenis Pilihan.',
                ]);
            }

            return [];
        }

        if (! is_array($rawOpsi) || count($rawOpsi) < 2) {
            throw ValidationException::withMessages([
                'opsi' => 'Pertanyaan jenis Pilihan wajib memiliki minimal 2 opsi jawaban.',
            ]);
        }

        $opsiEksistingIds = $pertanyaanId !== null
            ? DB::table('pertanyaan_opsi')
                ->where('pertanyaan_id', $pertanyaanId)
                ->pluck('opsi_id')
                ->map(fn ($id) => (int) $id)
                ->all()
            : [];

        $errors = [];
        $hasil = [];
        $teksTerlihat = [];
        $urutanTerlihat = [];
        $opsiIdTerlihat = [];

        foreach (array_values($rawOpsi) as $index => $item) {
            if (! is_array($item)) {
                $errors["opsi.{$index}.teks_opsi"] = 'Format opsi tidak valid.';

                continue;
            }

            $teks = trim((string) ($item['teks_opsi'] ?? ''));
            if ($teks === '') {
                $errors["opsi.{$index}.teks_opsi"] = 'Teks opsi wajib diisi.';
            } elseif (mb_strlen($teks) > 255) {
                $errors["opsi.{$index}.teks_opsi"] = 'Teks opsi maksimal 255 karakter.';
            } else {
                $kunciTeks = mb_strtolower($teks);
                if (isset($teksTerlihat[$kunciTeks])) {
                    $errors["opsi.{$index}.teks_opsi"] = 'Teks opsi tidak boleh duplikat dalam satu pertanyaan.';
                } else {
                    $teksTerlihat[$kunciTeks] = true;
                }
            }

            $urutanRaw = $item['urutan'] ?? null;
            $urutan = filter_var($urutanRaw, FILTER_VALIDATE_INT);
            if ($urutan === false || $urutan < 1) {
                $errors["opsi.{$index}.urutan"] = 'Urutan opsi harus berupa bilangan bulat positif.';
            } elseif (isset($urutanTerlihat[$urutan])) {
                $errors["opsi.{$index}.urutan"] = 'Urutan opsi tidak boleh duplikat dalam satu pertanyaan.';
            } else {
                $urutanTerlihat[$urutan] = true;
            }

            $opsiId = null;
            if (isset($item['opsi_id']) && $item['opsi_id'] !== '' && $item['opsi_id'] !== null) {
                $parsedId = filter_var($item['opsi_id'], FILTER_VALIDATE_INT);
                if (
                    $pertanyaanId === null
                    || $parsedId === false
                    || ! in_array($parsedId, $opsiEksistingIds, true)
                    || isset($opsiIdTerlihat[$parsedId])
                ) {
                    $errors["opsi.{$index}.teks_opsi"] = 'ID opsi jawaban tidak valid.';
                } else {
                    $opsiId = $parsedId;
                    $opsiIdTerlihat[$parsedId] = true;
                }
            }

            $hasil[] = [
                'opsi_id' => $opsiId,
                'teks_opsi' => $teks,
                'urutan' => $urutan !== false ? (int) $urutan : 0,
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $hasil;
    }

    /**
     * Sinkronisasi pertanyaan_opsi secara in-place dalam transaksi:
     * - Opsi lama yang dihapus dicek dulu terhadap jawaban (tolak jika terpakai).
     * - Opsi lama yang dipertahankan diperbarui dua tahap (offset sementara)
     *   agar aman dari benturan uq_pertanyaan_urutan_opsi dan uq_pertanyaan_teks_opsi.
     * - Opsi baru disimpan lewat INSERT.
     */
    private function sinkronkanOpsiPertanyaan(int $pertanyaanId, array $opsiBaru): void
    {
        $lama = DB::table('pertanyaan_opsi')
            ->where('pertanyaan_id', $pertanyaanId)
            ->orderBy('urutan')
            ->orderBy('opsi_id')
            ->get()
            ->keyBy('opsi_id')
            ->all();

        $dipertahankanIds = array_values(array_filter(
            array_map(fn ($o) => $o['opsi_id'], $opsiBaru),
            fn ($id) => $id !== null
        ));

        $dihapusIds = array_values(array_diff(
            array_map('intval', array_keys($lama)),
            $dipertahankanIds
        ));

        if ($dihapusIds !== []) {
            $terpakaiIds = $this->opsiTerpakaiIds($pertanyaanId);
            $terpakaiDihapus = array_values(array_intersect($dihapusIds, $terpakaiIds));

            if ($terpakaiDihapus !== []) {
                throw ValidationException::withMessages([
                    'opsi' => 'Opsi yang sudah digunakan pada jawaban responden tidak dapat dihapus.',
                ]);
            }

            try {
                DB::table('pertanyaan_opsi')
                    ->where('pertanyaan_id', $pertanyaanId)
                    ->whereIn('opsi_id', $dihapusIds)
                    ->delete();
            } catch (QueryException $e) {
                if ((string) $e->getCode() === '23000') {
                    throw ValidationException::withMessages([
                        'opsi' => 'Opsi yang sudah digunakan pada jawaban responden tidak dapat dihapus.',
                    ]);
                }

                throw $e;
            }
        }

        $diperbarui = array_values(array_filter($opsiBaru, fn ($o) => $o['opsi_id'] !== null));
        $ditambah = array_values(array_filter($opsiBaru, fn ($o) => $o['opsi_id'] === null));

        // Tahap 1: pindahkan urutan & teks ke nilai sementara unik agar aman dari
        // uq_pertanyaan_urutan_opsi dan uq_pertanyaan_teks_opsi saat tukar nilai.
        $maxUrutan = (int) (DB::table('pertanyaan_opsi')
            ->where('pertanyaan_id', $pertanyaanId)
            ->max('urutan') ?? 0);
        $offsetBase = max($maxUrutan, 1000000);

        foreach ($diperbarui as $idx => $item) {
            DB::table('pertanyaan_opsi')
                ->where('pertanyaan_id', $pertanyaanId)
                ->where('opsi_id', $item['opsi_id'])
                ->update([
                    'teks_opsi' => '__tmp_opsi_' . $item['opsi_id'] . '_' . $idx,
                    'urutan' => $offsetBase + $idx + 1,
                ]);
        }

        // Tahap 2: terapkan teks_opsi dan urutan akhir pada opsi lama.
        foreach ($diperbarui as $item) {
            DB::table('pertanyaan_opsi')
                ->where('pertanyaan_id', $pertanyaanId)
                ->where('opsi_id', $item['opsi_id'])
                ->update([
                    'teks_opsi' => $item['teks_opsi'],
                    'urutan' => $item['urutan'],
                ]);
        }

        // Tahap 3: sisipkan opsi baru.
        if ($ditambah !== []) {
            DB::table('pertanyaan_opsi')->insert(array_map(
                fn ($item) => [
                    'pertanyaan_id' => $pertanyaanId,
                    'teks_opsi' => $item['teks_opsi'],
                    'urutan' => $item['urutan'],
                ],
                $ditambah
            ));
        }
    }

    public function create()
    {
        $aspekIds = $this->aspekIdsPengelola();

        $survei = DB::table('survei')
            ->whereNull('deleted_at')
            ->whereExists(function ($query) use ($aspekIds) {
                $query->selectRaw('1')
                    ->from('aspek_kategori as ak')
                    ->whereColumn('ak.survei_id', 'survei.survei_id')
                    ->whereIn('ak.aspek_id', $aspekIds);
            })
            ->orderByDesc('survei_id')
            ->get();

        $aspek = DB::table('aspek')
            ->whereIn('aspek_id', $aspekIds)
            ->orderBy('nama_aspek')
            ->get();

        return view('survei.pengelola.pertanyaan', [
            'mode' => 'create',
            'survei' => $survei,
            'aspek' => $aspek,
            'bolehAturTargetResponden' => $this->bolehAturTargetResponden(),
            'targetResponden' => $this->bolehAturTargetResponden()
                ? TargetResponden::query()->orderBy('target_responden_id')->get()
                : collect(),
            'targetRespondenTerpilih' => [],
            'opsiPertanyaan' => [],
            'opsiTerpakaiIds' => [],
        ]);
    }

    public function store(Request $request)
    {
        $bolehAturTargetResponden = $this->bolehAturTargetResponden();

        abort_if(
            !$bolehAturTargetResponden && $request->exists('target_responden'),
            403,
            'Anda tidak memiliki akses untuk mengatur target responden.'
        );

        $rules = [
            'survei_id' => 'required|exists:survei,survei_id',
            'aspek_id' => 'required|exists:aspek,aspek_id',
            'teks_pertanyaan' => 'required|string',
            'jenis' => 'required|in:Skala,Pilihan,Esai',
            'urutan' => 'required|integer|min:1',
        ];

        if ($bolehAturTargetResponden) {
            $rules = array_merge($rules, $this->validasiTargetResponden());
        }

        $data = $request->validate($rules);

        $this->validasiAspekSurvei(
            (int) $data['aspek_id'],
            (int) $data['survei_id']
        );

        $opsiBaru = $this->validasiOpsiPertanyaan($request, $data['jenis']);

        $targetIds = $bolehAturTargetResponden
            ? array_map('intval', $data['target_responden'])
            : [];
        unset($data['target_responden']);

        $data['inti'] = $request->boolean('inti');
        $data['aktif'] = $request->boolean('aktif');

        if ($bolehAturTargetResponden) {
            DB::transaction(function () use ($data, $targetIds, $opsiBaru) {
                $pertanyaan = Pertanyaan::create($data);
                $this->sinkronkanTargetResponden($pertanyaan, $targetIds);

                if ($data['jenis'] === 'Pilihan') {
                    $this->sinkronkanOpsiPertanyaan((int) $pertanyaan->pertanyaan_id, $opsiBaru);
                }
            });
        } else {
            DB::transaction(function () use ($data, $opsiBaru) {
                $data['created_at'] = now();
                $data['updated_at'] = now();

                $pertanyaanId = (int) DB::table($this->sumberPertanyaan())->insertGetId($data);

                if ($data['jenis'] === 'Pilihan') {
                    $this->sinkronkanOpsiPertanyaan($pertanyaanId, $opsiBaru);
                }
            });
        }

        return redirect()
            ->route('survei.dashboard.pertanyaan.index', [
                'survei_id' => $data['survei_id'],
                'aspek_id' => $data['aspek_id'],
            ])
            ->with('success', 'Pertanyaan berhasil disimpan.');
    }

    public function edit(string $id)
    {
        $bolehAturTargetResponden = $this->bolehAturTargetResponden();
        $aspekIds = $this->aspekIdsPengelola();

        $queryPertanyaan = $bolehAturTargetResponden
            ? Pertanyaan::query()
            : DB::table($this->sumberPertanyaan());

        $pertanyaanData = $queryPertanyaan
            ->where('pertanyaan_id', $id)
            ->whereIn('aspek_id', $aspekIds)
            ->whereNull('deleted_at')
            ->first();

        abort_if(!$pertanyaanData, 404);

        $survei = DB::table('survei')
            ->whereNull('deleted_at')
            ->whereExists(function ($query) use ($aspekIds) {
                $query->selectRaw('1')
                    ->from('aspek_kategori as ak')
                    ->whereColumn('ak.survei_id', 'survei.survei_id')
                    ->whereIn('ak.aspek_id', $aspekIds);
            })
            ->orderByDesc('survei_id')
            ->get();

        $aspek = DB::table('aspek')
            ->whereIn('aspek_id', $aspekIds)
            ->orderBy('nama_aspek')
            ->get();

        $targetResponden = $bolehAturTargetResponden
            ? TargetResponden::query()->orderBy('target_responden_id')->get()
            : collect();
        $targetRespondenTerpilih = [];

        if ($bolehAturTargetResponden) {
            $targetRespondenTerpilih = $pertanyaanData->targetResponden()
                ->pluck('target_responden.target_responden_id')
                ->map(fn ($targetId) => (int) $targetId)
                ->all();

            if ($targetRespondenTerpilih === []) {
                $targetRespondenTerpilih = $this->targetRespondenFallback(
                    (int) $pertanyaanData->aspek_id,
                    (int) $pertanyaanData->survei_id
                );
            }
        }

        $opsiPertanyaan = [];
        $opsiTerpakaiIds = [];

        if ((string) $pertanyaanData->jenis === 'Pilihan') {
            $opsiPertanyaan = DB::table('pertanyaan_opsi')
                ->where('pertanyaan_id', $pertanyaanData->pertanyaan_id)
                ->orderBy('urutan')
                ->orderBy('opsi_id')
                ->get(['opsi_id', 'teks_opsi', 'urutan'])
                ->map(fn ($o) => [
                    'opsi_id' => (int) $o->opsi_id,
                    'teks_opsi' => (string) $o->teks_opsi,
                    'urutan' => (int) $o->urutan,
                ])
                ->all();

            $opsiTerpakaiIds = $this->opsiTerpakaiIds((int) $pertanyaanData->pertanyaan_id);
        }

        return view('survei.pengelola.pertanyaan', [
            'mode' => 'edit',
            'pertanyaanData' => $pertanyaanData,
            'survei' => $survei,
            'aspek' => $aspek,
            'bolehAturTargetResponden' => $bolehAturTargetResponden,
            'targetResponden' => $targetResponden,
            'targetRespondenTerpilih' => $targetRespondenTerpilih,
            'opsiPertanyaan' => $opsiPertanyaan,
            'opsiTerpakaiIds' => $opsiTerpakaiIds,
        ]);
    }

    public function update(Request $request, string $id)
    {
        $bolehAturTargetResponden = $this->bolehAturTargetResponden();

        abort_if(
            !$bolehAturTargetResponden && $request->exists('target_responden'),
            403,
            'Anda tidak memiliki akses untuk mengatur target responden.'
        );

        $aspekIds = $this->aspekIdsPengelola();

        $queryPertanyaan = $bolehAturTargetResponden
            ? Pertanyaan::query()
            : DB::table($this->sumberPertanyaan());

        $pertanyaanData = $queryPertanyaan
            ->where('pertanyaan_id', $id)
            ->whereIn('aspek_id', $aspekIds)
            ->whereNull('deleted_at')
            ->first();

        abort_if(!$pertanyaanData, 404);

        $rules = [
            'survei_id' => 'required|exists:survei,survei_id',
            'aspek_id' => 'required|exists:aspek,aspek_id',
            'teks_pertanyaan' => 'required|string',
            'jenis' => 'required|in:Skala,Pilihan,Esai',
            'urutan' => 'required|integer|min:1',
        ];

        if ($bolehAturTargetResponden) {
            $rules = array_merge($rules, $this->validasiTargetResponden());
        }

        $data = $request->validate($rules);

        $this->validasiAspekSurvei(
            (int) $data['aspek_id'],
            (int) $data['survei_id']
        );

        $jenisLama = (string) $pertanyaanData->jenis;
        $pertanyaanIdInt = (int) $pertanyaanData->pertanyaan_id;

        if (
            $jenisLama === 'Pilihan'
            && $data['jenis'] !== 'Pilihan'
            && $this->pertanyaanPunyaJawabanOpsi($pertanyaanIdInt)
        ) {
            throw ValidationException::withMessages([
                'jenis' => 'Jenis pertanyaan tidak dapat diubah dari Pilihan karena sudah memiliki jawaban responden.',
            ]);
        }

        $opsiBaru = $this->validasiOpsiPertanyaan($request, $data['jenis'], $pertanyaanIdInt);

        $targetIds = $bolehAturTargetResponden
            ? array_map('intval', $data['target_responden'])
            : [];
        unset($data['target_responden']);

        $data['inti'] = $request->boolean('inti');
        $data['aktif'] = $request->boolean('aktif');

        if ($bolehAturTargetResponden) {
            DB::transaction(function () use ($pertanyaanData, $data, $targetIds, $jenisLama, $pertanyaanIdInt, $opsiBaru) {
                $pertanyaanData->fill($data)->save();
                $this->sinkronkanTargetResponden($pertanyaanData, $targetIds);

                if ($data['jenis'] === 'Pilihan') {
                    $this->sinkronkanOpsiPertanyaan($pertanyaanIdInt, $opsiBaru);
                } elseif ($jenisLama === 'Pilihan') {
                    $this->sinkronkanOpsiPertanyaan($pertanyaanIdInt, []);
                }
            });
        } else {
            DB::transaction(function () use ($id, $data, $jenisLama, $pertanyaanIdInt, $opsiBaru) {
                $data['updated_at'] = now();

                DB::table($this->sumberPertanyaan())
                    ->where('pertanyaan_id', $id)
                    ->update($data);

                if ($data['jenis'] === 'Pilihan') {
                    $this->sinkronkanOpsiPertanyaan($pertanyaanIdInt, $opsiBaru);
                } elseif ($jenisLama === 'Pilihan') {
                    $this->sinkronkanOpsiPertanyaan($pertanyaanIdInt, []);
                }
            });
        }

        return redirect()
            ->route('survei.dashboard.pertanyaan.index', [
                'survei_id' => $data['survei_id'],
                'aspek_id' => $data['aspek_id'],
            ])
            ->with('success', 'Pertanyaan berhasil disimpan.');
    }

    public function destroy(Request $request, string $id)
    {
        $aspekIds = $this->aspekIdsPengelola();

        $pertanyaan = DB::table($this->sumberPertanyaan())
            ->where('pertanyaan_id', $id)
            ->whereIn('aspek_id', $aspekIds)
            ->whereNull('deleted_at')
            ->first();

        abort_if(!$pertanyaan, 404);

        DB::table($this->sumberPertanyaan())
            ->where('pertanyaan_id', $id)
            ->update([
                'deleted_at' => now(),
                'updated_at' => now(),
            ]);

        return redirect()
            ->route('survei.dashboard.pertanyaan.index', [
                'survei_id' => $request->input('survei_id', 'semua'),
                'aspek_id' => $request->input('aspek_id', 'semua'),
            ])
            ->with('success', 'Pertanyaan berhasil dihapus.');
    }
}
