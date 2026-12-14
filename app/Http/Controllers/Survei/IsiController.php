<?php

namespace App\Http\Controllers\Survei;

use App\Http\Controllers\Controller;
use App\Support\DataSurvei;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class IsiController extends Controller
{
    private const BAGIAN_SURVEI = [
        'layanan' => ['nama' => 'Layanan', 'aspek_id' => 1],
        'sarpras' => ['nama' => 'Sarana Prasarana', 'aspek_id' => 4],
        'kurikulum' => ['nama' => 'Kurikulum', 'aspek_id' => 7],
        'kesiswaan' => ['nama' => 'Kesiswaan', 'aspek_id' => 5],
    ];

    private const KUNCI_DRAF = 'survei.jawaban';

    private const PESAN_SURVEI_TIDAK_AKTIF = 'Saat ini belum ada periode survei yang aktif. Silakan kembali saat periode survei dibuka.';

    public function index(Request $request)
    {
        if ($resp = $this->tolakSiswaAlumni($request)) {
            return $resp;
        }

        $survei = DataSurvei::surveiAktif();
        if (! $survei) {
            return $this->redirectTanpaSurveiAktif();
        }

        if ($this->sudahMengisiSurvei($request, (int) $survei->survei_id)) {
            return redirect()->route('survei.selesai');
        }

        $kategori = $this->kategori($request);
        $targetRespondenKode = $this->targetRespondenKode($request);

        $namaKategori = match ((string) $kategori) {
            '1', 'siswa' => 'Siswa',
            '2', 'guru' => 'Guru',
            'tendik' => 'Tendik',
            '3' => $request->session()->get('survei.jenis_responden_eksternal', 'Orang Tua/Wali'),
            default => 'Responden',
        };

        $dataPertanyaan = $targetRespondenKode !== null
            ? DataSurvei::pertanyaan(
                (string) $kategori,
                $survei->survei_id,
                $targetRespondenKode
            )
            : [];
        $bagian = $this->bentukBagian($dataPertanyaan);
        $bagianAktif = (string) $request->query('bagian', 'layanan');

        abort_unless(array_key_exists($bagianAktif, $bagian), 404);

        $draf = $this->drafUntukSurvei($request, (int) $survei->survei_id);

        return view('survei.responden.isi', [
            'role' => $request->session()->get('survei.role'),
            'namaKategori' => $namaKategori,
            'surveiId' => $survei->survei_id,
            'skalaMin' => $survei->skala_min,
            'skalaMax' => $survei->skala_max,
            'bagianNavigasi' => $survei ? $bagian : [],
            'bagianAktif' => $bagianAktif,
            'bagianData' => $bagian[$bagianAktif],
            'pertanyaan' => $bagian[$bagianAktif]['pertanyaan'],
            'statusBagian' => $this->statusBagian(
                $bagian,
                $draf,
                (int) $survei->skala_min,
                (int) $survei->skala_max
            ),
            'draf' => $draf,
            'formBagianAktif' => $survei !== null,
        ]);
    }

    public function review(Request $request)
    {
        $survei = DataSurvei::surveiAktif();
        if (! $survei) {
            return $this->redirectTanpaSurveiAktif();
        }

        if ($this->sudahMengisiSurvei($request, (int) $survei->survei_id)) {
            return redirect()->route('survei.selesai');
        }

        $kategori = $this->kategori($request);
        $targetRespondenKode = $this->targetRespondenKode($request);
        $dataPertanyaan = $targetRespondenKode !== null
            ? DataSurvei::pertanyaan(
                (string) $kategori,
                $survei->survei_id,
                $targetRespondenKode
            )
            : [];
        $bagian = $this->bentukBagian($dataPertanyaan);
        $draf = $this->drafUntukSurvei($request, (int) $survei->survei_id);

        return view('survei.responden.review', [
            'namaKategori' => match ((string) $kategori) {
                '1', 'siswa' => 'Siswa',
                '2', 'guru' => 'Guru',
                'tendik' => 'Tendik',
                '3' => $request->session()->get('survei.jenis_responden_eksternal', 'Orang Tua/Wali'),
                default => 'Responden',
            },
            'surveiId' => $survei->survei_id,
            'bagianNavigasi' => $survei ? $bagian : [],
            'statusBagian' => $this->statusBagian(
                $bagian,
                $draf,
                (int) $survei->skala_min,
                (int) $survei->skala_max
            ),
            'draf' => $draf,
        ]);
    }

    public function simpanDraft(Request $request)
    {
        $surveiAktif = DataSurvei::surveiAktif();
        if (! $surveiAktif) {
            return $this->redirectTanpaSurveiAktif();
        }

        if ($this->sudahMengisiSurvei($request, (int) $surveiAktif->survei_id)) {
            return redirect()->route('survei.selesai');
        }

        $navigasi = $request->validate([
            'survei_id' => ['required', 'integer'],
            'bagian' => ['required', Rule::in(array_keys(self::BAGIAN_SURVEI))],
            'bagian_tujuan' => [
                'required',
                Rule::in(array_merge(array_keys(self::BAGIAN_SURVEI), ['review'])),
            ],
        ]);

        $survei = $this->surveiAktifDenganId((int) $navigasi['survei_id']);
        if (! $survei) {
            return back()->withErrors([
                'survei' => 'Periode survei sudah tidak berlaku. Silakan muat ulang halaman survei.',
            ]);
        }

        $kategori = $this->kategori($request);
        $targetRespondenKode = $this->targetRespondenKode($request);
        if (! $this->kategoriId($kategori) || ! $targetRespondenKode) {
            return back()->withErrors([
                'survei' => 'Kategori responden tidak valid.',
            ]);
        }

        $dataPertanyaan = DataSurvei::pertanyaan(
            (string) $kategori,
            $survei->survei_id,
            $targetRespondenKode
        );
        $bagian = $this->bentukBagian($dataPertanyaan);
        $daftarSemuaPertanyaan = $this->daftarPertanyaan($bagian);
        $daftarPertanyaanBagian = collect($bagian[$navigasi['bagian']]['pertanyaan']);

        $this->tolakIdPertanyaanDiLuarDaftar($request, $daftarPertanyaanBagian);
        $dataJawaban = Validator::make(
            $request->all(),
            $this->aturanJawaban($daftarPertanyaanBagian, $survei, false)
        )->validate();

        $draf = $this->rapikanDraf(
            $this->drafUntukSurvei($request, (int) $survei->survei_id),
            $daftarSemuaPertanyaan
        );
        $draf = $this->gabungkanDraf($draf, $dataJawaban);
        $this->simpanDrafKeSesiDanDb($request, (int) $survei->survei_id, $draf);

        return $navigasi['bagian_tujuan'] === 'review'
            ? redirect()->route('survei.isi.review')
            : redirect()->route('survei.isi', ['bagian' => $navigasi['bagian_tujuan']]);
    }

    /**
     * Auto-save draf jawaban via AJAX (ala Google Form).
     */
    public function autoSave(Request $request): JsonResponse
    {
        $surveiAktif = DataSurvei::surveiAktif();
        if (! $surveiAktif || $this->sudahMengisiSurvei($request, (int) $surveiAktif->survei_id)) {
            return response()->json(['saved' => false], 409);
        }

        $navigasi = $request->validate([
            'survei_id' => ['required', 'integer'],
            'bagian' => ['required', Rule::in(array_keys(self::BAGIAN_SURVEI))],
        ]);

        $survei = $this->surveiAktifDenganId((int) $navigasi['survei_id']);
        if (! $survei) {
            return response()->json(['saved' => false], 404);
        }

        $kategori = $this->kategori($request);
        $targetRespondenKode = $this->targetRespondenKode($request);
        if (! $targetRespondenKode) {
            return response()->json(['saved' => false], 403);
        }

        $dataPertanyaan = DataSurvei::pertanyaan(
            (string) $kategori,
            $survei->survei_id,
            $targetRespondenKode
        );
        $bagian = $this->bentukBagian($dataPertanyaan);
        $daftarSemuaPertanyaan = $this->daftarPertanyaan($bagian);
        $daftarPertanyaanBagian = collect($bagian[$navigasi['bagian']]['pertanyaan']);

        $this->tolakIdPertanyaanDiLuarDaftar($request, $daftarPertanyaanBagian);
        $dataJawaban = Validator::make(
            $request->all(),
            $this->aturanJawaban($daftarPertanyaanBagian, $survei, false)
        )->validate();

        $draf = $this->rapikanDraf(
            $this->drafUntukSurvei($request, (int) $survei->survei_id),
            $daftarSemuaPertanyaan
        );
        $draf = $this->gabungkanDraf($draf, $dataJawaban);
        $this->simpanDrafKeSesiDanDb($request, (int) $survei->survei_id, $draf);

        return response()->json([
            'saved' => true,
            'updated_at' => now()->format('H:i'),
        ]);
    }

    public function store(Request $request)
    {
        if ($resp = $this->tolakSiswaAlumni($request)) {
            return $resp;
        }

        $surveiAktif = DataSurvei::surveiAktif();
        if (! $surveiAktif) {
            return $this->redirectTanpaSurveiAktif();
        }

        if ($this->sudahMengisiSurvei($request, (int) $surveiAktif->survei_id)) {
            return redirect()->route('survei.selesai');
        }

        $kategori = $this->kategori($request);
        $targetRespondenKode = $this->targetRespondenKode($request);

        $kategoriId = $this->kategoriId($kategori);

        if (! $kategoriId || ! $targetRespondenKode) {
            return back()->withErrors([
                'survei' => 'Kategori responden tidak valid.',
            ]);
        }

        $tanggal = now()->toDateString();

        // Survei dirujuk dari form (halaman pengisian), bukan dipilih ulang.
        $surveiIdForm = (int) $request->input('survei_id');

        $survei = DB::table('survei')
            ->where('survei_id', $surveiIdForm)
            ->where('status', 'Aktif')
            ->whereNull('deleted_at')
            ->whereDate('tanggal_mulai', '<=', $tanggal)
            ->whereDate('tanggal_selesai', '>=', $tanggal)
            ->first();

        if (!$survei) {
            return back()->withErrors([
                'survei' => 'Periode survei sudah tidak berlaku. Jawaban tidak disimpan. Silakan muat ulang halaman survei.',
            ]);
        }

        $dataPertanyaan = DataSurvei::pertanyaan(
            (string) $kategori,
            $survei->survei_id,
            $targetRespondenKode
        );
        $bagian = $this->bentukBagian($dataPertanyaan);
        $daftarPertanyaan = $this->daftarPertanyaan($bagian);

        if ($daftarPertanyaan->isEmpty()) {
            return back()->withErrors([
                'survei' => 'Belum ada pertanyaan untuk kategori responden ini.',
            ]);
        }

        $draf = $this->rapikanDraf(
            $this->drafUntukSurvei($request, (int) $survei->survei_id),
            $daftarPertanyaan
        );

        if ($request->hasAny(['jawaban', 'opsi', 'esai', 'isian'])) {
            $this->tolakIdPertanyaanDiLuarDaftar($request, $daftarPertanyaan);
            $jawabanDikirim = Validator::make(
                $request->all(),
                $this->aturanJawaban($daftarPertanyaan, $survei, false)
            )->validate();
            $draf = $this->gabungkanDraf($draf, $jawabanDikirim);
        }

        $request->session()->put(self::KUNCI_DRAF, $draf);

        $statusBagian = $this->statusBagian(
            $bagian,
            $draf,
            (int) $survei->skala_min,
            (int) $survei->skala_max
        );
        $bagianBelumLengkap = $this->bagianBelumLengkap($statusBagian);

        if ($bagianBelumLengkap !== null) {
            return redirect()
                ->route('survei.isi', ['bagian' => $bagianBelumLengkap])
                ->withErrors([
                    'survei' => 'Lengkapi semua pertanyaan wajib sebelum mengirim survei.',
                ]);
        }

        $validator = Validator::make(
            $draf,
            $this->aturanJawaban($daftarPertanyaan, $survei, true)
        );

        if ($validator->fails()) {
            $request->session()->put(self::KUNCI_DRAF, $draf);

            return redirect()
                ->route('survei.isi', ['bagian' => $this->bagianBelumLengkap($statusBagian) ?? 'layanan'])
                ->withErrors($validator)
                ->withInput();
        }

        $data = $validator->validated();

        $partisipasiData = [
            'survei_id' => $survei->survei_id,
            'kategori_id' => $kategoriId,
            'ip_address' => $request->ip(),
            'saran' => $data['isian'] ?? null,
        ];

        $identitasHash = null;

        if ($kategoriId === 3) {
            $kontak = preg_replace(
                '/\D+/',
                '',
                $request->session()->get('survei.kontak', '')
            );

            if (!$kontak) {
                return back()->withErrors([
                    'kontak' => 'Nomor kontak responden tidak ditemukan.',
                ]);
            }

            $identitasHash = hash(
                'sha256',
                $survei->survei_id . '|' . $kontak
            );

            $partisipasiData = array_merge($partisipasiData, [
                'responden_tipe' => 'ANONIM',
                'jenis_responden_eksternal' => $request->session()->get('survei.jenis_responden_eksternal'),
                'nama_responden' => $request->session()->get('survei.nama'),
                'no_hp' => $request->session()->get('survei.kontak'),
                'identitas_hash' => $identitasHash,
            ]);
        } elseif ($kategoriId === 1) {
            $siswa = DB::table('siswa')
                ->select('siswa_id', 'user_id')
                ->where('user_id', $request->session()->get('survei.user_id'))
                ->whereNull('deleted_at')
                ->first();

            if (!$siswa) {
                return back()->withErrors([
                    'survei' => 'Data siswa tidak ditemukan.',
                ]);
            }

            $partisipasiData['responden_tipe'] = 'SISWA';
            $partisipasiData['siswa_id'] = $siswa->siswa_id;
        } else {
            $guruTendik = DB::table('guru_tendik')
                ->select('tendik_id', 'user_id')
                ->where('user_id', $request->session()->get('survei.user_id'))
                ->whereNull('deleted_at')
                ->first();

            if (!$guruTendik) {
                return back()->withErrors([
                    'survei' => 'Data Guru atau Tendik tidak ditemukan.',
                ]);
            }

            $partisipasiData['responden_tipe'] = 'GURU_TENDIK';
            $partisipasiData['guru_tendik_id'] = $guruTendik->tendik_id;
        }

        $sudahMengisi = DB::table('partisipasi')
            ->where('survei_id', $survei->survei_id)
            ->where(function ($query) use ($kategoriId, $partisipasiData, $identitasHash) {
                if ($kategoriId === 3) {
                    $query->where('identitas_hash', $identitasHash);
                } elseif ($kategoriId === 1) {
                    $query->where('siswa_id', $partisipasiData['siswa_id']);
                } else {
                    $query->where('guru_tendik_id', $partisipasiData['guru_tendik_id']);
                }
            })
            ->exists();

        if ($sudahMengisi) {
            return back()->withErrors([
                'survei' => 'Identitas ini sudah pernah mengisi survei pada periode tersebut.',
            ]);
        }

        DB::transaction(function () use ($partisipasiData, $data, $daftarPertanyaan, $survei, $kategoriId) {
            $partisipasiId = DB::table('partisipasi')
                ->insertGetId($partisipasiData);

            foreach ($daftarPertanyaan as $p) {
                // Kolom per jenis, mengikuti trigger
                // trg_validasi_jenis_jawaban_insert.
                $baris = [
                    'survei_id' => $survei->survei_id,
                    'partisipasi_id' => $partisipasiId,
                    'pertanyaan_id' => $p['id'],
                    'kategori_id' => $kategoriId,
                ];

                if ($p['jenis'] === 'Pilihan') {
                    $baris['opsi_id'] = $data['opsi'][$p['id']];
                } elseif ($p['jenis'] === 'Esai') {
                    $teks = $data['esai'][$p['id']] ?? null;

                    // Esai kosong: tidak dibuat baris jawaban — trigger
                    // menolak baris Esai tanpa isian (SIGNAL 45000).
                    if ($teks === null || trim($teks) === '') {
                        continue;
                    }

                    $baris['isian'] = $teks;
                } else {
                    $baris['skor'] = $data['jawaban'][$p['id']];
                }

                DB::table('jawaban')->insert($baris);
            }
        });

        $request->session()->forget(self::KUNCI_DRAF);
        $this->hapusDrafDb($request, (int) $survei->survei_id);
        $selesaiIds = array_values(array_unique(array_merge(
            array_map('intval', (array) $request->session()->get('survei.responden.selesai_survei_ids', [])),
            [(int) $survei->survei_id]
        )));
        $request->session()->put('survei.responden.selesai_survei_ids', $selesaiIds);

        return redirect()->route('survei.selesai');
    }

    /**
     * Cek apakah responden sudah tercatat mengisi survei tertentu (berdasarkan
     * session per-survei_id maupun tabel `partisipasi` di database).
     */
    private function sudahMengisiSurvei(Request $request, int $surveiId): bool
    {
        $selesaiIds = array_map(
            'intval',
            (array) $request->session()->get('survei.responden.selesai_survei_ids', [])
        );

        if (in_array($surveiId, $selesaiIds, true)) {
            return true;
        }

        $kategoriId = $this->kategoriId($this->kategori($request));
        if (! $kategoriId) {
            return false;
        }

        if ($kategoriId === 3) {
            $kontak = preg_replace('/\D+/', '', (string) $request->session()->get('survei.kontak', ''));
            if (! $kontak) {
                return false;
            }
            $identitasHash = hash('sha256', $surveiId.'|'.$kontak);

            return DB::table('partisipasi')
                ->where('survei_id', $surveiId)
                ->where('identitas_hash', $identitasHash)
                ->exists();
        }

        $userId = $request->session()->get('survei.user_id');
        if (! is_numeric($userId)) {
            return false;
        }

        if ($kategoriId === 1) {
            $siswaId = DB::table('siswa')
                ->where('user_id', (int) $userId)
                ->whereNull('deleted_at')
                ->value('siswa_id');

            return $siswaId
                ? DB::table('partisipasi')->where('survei_id', $surveiId)->where('siswa_id', $siswaId)->exists()
                : false;
        }

        $tendikId = DB::table('guru_tendik')
            ->where('user_id', (int) $userId)
            ->whereNull('deleted_at')
            ->value('tendik_id');

        return $tendikId
            ? DB::table('partisipasi')->where('survei_id', $surveiId)->where('guru_tendik_id', $tendikId)->exists()
            : false;
    }

    public function selesai()
    {
        return view('survei.responden.selesai');
    }

    private function tolakSiswaAlumni(Request $request)
    {
        if ($request->session()->get('survei.role') !== 'siswa') {
            return null;
        }

        $userId = $request->session()->get('survei.user_id');
        if (! is_numeric($userId)) {
            return null;
        }

        $status = DB::table('siswa')
            ->where('user_id', (int) $userId)
            ->whereNull('deleted_at')
            ->value('status');

        if ($status === 'Alumni') {
            \App\Http\Middleware\SurveiRole::bersihkanSession($request);

            return redirect()
                ->route('survei.welcome')
                ->withErrors(['survei' => 'Anda sudah bukan siswa, silahkan masuk lewat tamu']);
        }

        return null;
    }

    private function redirectTanpaSurveiAktif()
    {
        return redirect()
            ->route('survei.welcome')
            ->withErrors([
                'survei' => self::PESAN_SURVEI_TIDAK_AKTIF,
            ]);
    }

    private function bentukBagian(array $dataPertanyaan): array
    {
        $berdasarkanAspek = collect($dataPertanyaan)->keyBy('aspek_id');
        $bagian = [];

        foreach (self::BAGIAN_SURVEI as $key => $konfigurasi) {
            $aspek = $berdasarkanAspek->get($konfigurasi['aspek_id']);
            $bagian[$key] = [
                'nama' => $konfigurasi['nama'],
                'aspek_id' => $konfigurasi['aspek_id'],
                'pertanyaan' => $aspek['pertanyaan'] ?? [],
            ];
        }

        return $bagian;
    }

    private function daftarPertanyaan(array $bagian): Collection
    {
        $pertanyaan = [];

        foreach ($bagian as $key => $dataBagian) {
            foreach ($dataBagian['pertanyaan'] as $item) {
                $item['bagian'] = $key;
                $item['aspek_id'] = $dataBagian['aspek_id'];
                $pertanyaan[] = $item;
            }
        }

        return collect($pertanyaan);
    }

    private function drafKosong(?int $surveiId): array
    {
        return [
            'survei_id' => $surveiId,
            'jawaban' => [],
            'opsi' => [],
            'esai' => [],
            'isian' => '',
        ];
    }

    private function drafUntukSurvei(Request $request, int $surveiId): array
    {
        $draf = $request->session()->get(self::KUNCI_DRAF);

        if (! is_array($draf) || (int) ($draf['survei_id'] ?? 0) !== $surveiId) {
            $drafDb = $this->muatDrafDariDb($request, $surveiId);
            if ($drafDb !== null) {
                $request->session()->put(self::KUNCI_DRAF, $drafDb);

                return $drafDb;
            }

            return $this->drafKosong($surveiId);
        }

        foreach (['jawaban', 'opsi', 'esai'] as $field) {
            if (! is_array($draf[$field] ?? null)) {
                $draf[$field] = [];
            }
        }

        $draf['survei_id'] = $surveiId;
        $draf['isian'] = $draf['isian'] ?? '';

        return $draf;
    }

    private function identitasKunciDraf(Request $request, int $surveiId): ?string
    {
        $role = $request->session()->get('survei.role');
        if ($role === 'tamu') {
            $kontak = preg_replace('/\D+/', '', (string) $request->session()->get('survei.kontak', ''));

            return $kontak !== '' ? 'tamu:'.hash('sha256', $surveiId.'|'.$kontak) : null;
        }

        $userId = $request->session()->get('survei.user_id');

        return is_numeric($userId) ? $role.':'.(int) $userId : null;
    }

    private function muatDrafDariDb(Request $request, int $surveiId): ?array
    {
        $kunci = $this->identitasKunciDraf($request, $surveiId);
        if (! $kunci || ! Schema::hasTable('survei_draf')) {
            return null;
        }

        try {
            $row = DB::table('survei_draf')
                ->where('survei_id', $surveiId)
                ->where('identitas_kunci', $kunci)
                ->first(['payload']);

            if (! $row || ! $row->payload) {
                return null;
            }

            $decoded = json_decode($row->payload, true);
            if (! is_array($decoded)) {
                return null;
            }

            return array_merge($this->drafKosong($surveiId), $decoded, ['survei_id' => $surveiId]);
        } catch (\Throwable) {
            return null;
        }
    }

    private function simpanDrafKeSesiDanDb(Request $request, int $surveiId, array $draf): void
    {
        $request->session()->put(self::KUNCI_DRAF, $draf);

        $kunci = $this->identitasKunciDraf($request, $surveiId);
        if (! $kunci || ! Schema::hasTable('survei_draf')) {
            return;
        }

        try {
            DB::table('survei_draf')->updateOrInsert(
                [
                    'survei_id' => $surveiId,
                    'identitas_kunci' => $kunci,
                ],
                [
                    'payload' => json_encode($draf),
                    'updated_at' => now(),
                ]
            );
        } catch (\Throwable) {
            // Sesi tetap tersimpan bila tabel/koneksi draf tidak tersedia
        }
    }

    private function hapusDrafDb(Request $request, int $surveiId): void
    {
        $kunci = $this->identitasKunciDraf($request, $surveiId);
        if (! $kunci || ! Schema::hasTable('survei_draf')) {
            return;
        }

        try {
            DB::table('survei_draf')
                ->where('survei_id', $surveiId)
                ->where('identitas_kunci', $kunci)
                ->delete();
        } catch (\Throwable) {
            // Abaikan bila gagal
        }
    }

    private function rapikanDraf(array $draf, Collection $daftarPertanyaan): array
    {
        $rapi = $this->drafKosong(
            isset($draf['survei_id']) ? (int) $draf['survei_id'] : null
        );
        $idPerField = $this->idPertanyaanPerField($daftarPertanyaan);

        foreach ($idPerField as $field => $ids) {
            $nilai = is_array($draf[$field] ?? null) ? $draf[$field] : [];
            $rapi[$field] = array_intersect_key(
                $nilai,
                array_fill_keys($ids, true)
            );
        }

        $rapi['isian'] = $draf['isian'] ?? '';

        return $rapi;
    }

    private function gabungkanDraf(array $draf, array $dataJawaban): array
    {
        foreach (['jawaban', 'opsi', 'esai'] as $field) {
            if (isset($dataJawaban[$field]) && is_array($dataJawaban[$field])) {
                $draf[$field] = array_replace(
                    $draf[$field] ?? [],
                    $dataJawaban[$field]
                );
            }
        }

        if (array_key_exists('isian', $dataJawaban)) {
            $draf['isian'] = $dataJawaban['isian'] ?? '';
        }

        return $draf;
    }

    private function aturanJawaban(
        Collection $daftarPertanyaan,
        object $survei,
        bool $wajib
    ): array {
        $aturan = [
            'isian' => $wajib
                ? ['nullable', 'string', 'max:1000']
                : ['sometimes', 'nullable', 'string', 'max:1000'],
            'jawaban' => ['sometimes', 'array'],
            'opsi' => ['sometimes', 'array'],
            'esai' => ['sometimes', 'array'],
        ];

        foreach ($daftarPertanyaan as $pertanyaan) {
            $field = $this->fieldJawaban($pertanyaan['jenis']);
            $key = "{$field}.{$pertanyaan['id']}";

            if ($pertanyaan['jenis'] === 'Pilihan') {
                $aturan[$key] = array_merge(
                    $wajib ? ['required'] : ['sometimes'],
                    [
                        'integer',
                        Rule::exists('pertanyaan_opsi', 'opsi_id')->where(
                            'pertanyaan_id',
                            $pertanyaan['id']
                        ),
                    ]
                );
            } elseif ($pertanyaan['jenis'] === 'Esai') {
                $aturan[$key] = array_merge(
                    $wajib ? [] : ['sometimes'],
                    ['nullable', 'string', 'max:1000']
                );
            } else {
                $aturan[$key] = array_merge(
                    $wajib ? ['required'] : ['sometimes'],
                    [
                        'integer',
                        'between:' . $survei->skala_min . ',' . $survei->skala_max,
                    ]
                );
            }
        }

        return $aturan;
    }

    private function fieldJawaban(string $jenis): string
    {
        return match ($jenis) {
            'Pilihan' => 'opsi',
            'Esai' => 'esai',
            default => 'jawaban',
        };
    }

    private function idPertanyaanPerField(Collection $daftarPertanyaan): array
    {
        $idPerField = [
            'jawaban' => [],
            'opsi' => [],
            'esai' => [],
        ];

        foreach ($daftarPertanyaan as $pertanyaan) {
            $idPerField[$this->fieldJawaban($pertanyaan['jenis'])][] =
                (string) $pertanyaan['id'];
        }

        return $idPerField;
    }

    private function statusBagian(
        array $bagian,
        array $draf,
        int $skalaMin,
        int $skalaMax
    ): array {
        $status = [];

        foreach ($bagian as $key => $dataBagian) {
            $lengkap = true;

            foreach ($dataBagian['pertanyaan'] as $pertanyaan) {
                if ($pertanyaan['jenis'] === 'Esai') {
                    continue;
                }

                $field = $this->fieldJawaban($pertanyaan['jenis']);
                $nilai = $draf[$field][$pertanyaan['id']]
                    ?? $draf[$field][(string) $pertanyaan['id']]
                    ?? null;

                if ($pertanyaan['jenis'] === 'Pilihan') {
                    $opsiDiizinkan = collect($pertanyaan['opsi'])
                        ->pluck('opsi_id')
                        ->map(fn ($id) => (string) $id)
                        ->all();
                    $lengkap = $nilai !== null
                        && in_array((string) $nilai, $opsiDiizinkan, true);
                } else {
                    $skor = filter_var($nilai, FILTER_VALIDATE_INT);
                    $lengkap = $skor !== false
                        && $skor >= $skalaMin
                        && $skor <= $skalaMax;
                }

                if (! $lengkap) {
                    break;
                }
            }

            $status[$key] = $lengkap;
        }

        return $status;
    }

    private function bagianBelumLengkap(array $statusBagian): ?string
    {
        foreach ($statusBagian as $bagian => $lengkap) {
            if (! $lengkap) {
                return $bagian;
            }
        }

        return null;
    }

    private function surveiAktifDenganId(int $surveiId): ?object
    {
        $tanggal = now()->toDateString();

        return DB::table('survei')
            ->where('survei_id', $surveiId)
            ->where('status', 'Aktif')
            ->whereNull('deleted_at')
            ->whereDate('tanggal_mulai', '<=', $tanggal)
            ->whereDate('tanggal_selesai', '>=', $tanggal)
            ->first();
    }

    private function kategoriId($kategori): ?int
    {
        return match ((string) $kategori) {
            '1', 'siswa' => 1,
            '2', 'guru', 'tendik' => 2,
            '3' => 3,
            default => null,
        };
    }

    private function kategori(Request $request)
    {
        $role = $request->session()->get('survei.role');

        return $role === 'tamu'
            ? $request->session()->get('survei.kategori')
            : $role;
    }

    private function targetRespondenKode(Request $request): ?string
    {
        return match ($request->session()->get('survei.role')) {
            'siswa' => 'siswa',
            'guru' => 'guru',
            'tendik' => 'tendik',
            'tamu' => (int) $request->session()->get('survei.kategori') === 3
                ? match ($request->session()->get('survei.jenis_responden_eksternal')) {
                    'Orang Tua/Wali' => 'orang_tua_wali',
                    'Masyarakat' => 'masyarakat',
                    default => null,
                }
            : null,
            default => null,
        };
    }

    private function tolakIdPertanyaanDiLuarDaftar(
        Request $request,
        Collection $daftarPertanyaan
    ): void {
        $idPerField = $this->idPertanyaanPerField($daftarPertanyaan);

        foreach (['jawaban', 'opsi', 'esai'] as $field) {
            $nilai = $request->input($field);

            if (! is_array($nilai)) {
                continue;
            }

            $idDikirim = array_map('strval', array_keys($nilai));
            if (array_diff($idDikirim, $idPerField[$field]) !== []) {
                throw ValidationException::withMessages([
                    'survei' => 'Jawaban memuat pertanyaan yang tidak tersedia untuk responden ini.',
                ]);
            }
        }
    }
}
