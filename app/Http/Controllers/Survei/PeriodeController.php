<?php

namespace App\Http\Controllers\Survei;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SurveiRole;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeriodeController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [SurveiRole::class . ':admin,humas'];
    }

    public function index()
    {
        $periode = DB::table('survei')
            ->whereNull('deleted_at')
            ->orderByDesc('survei_id')
            ->paginate(10);

        return view('survei.pengelola.periode', [
            'mode' => 'index',
            'periode' => $periode,
        ]);
    }

    public function create()
    {
        return view('survei.pengelola.periode', [
            'mode' => 'create',
            'aspek' => DB::table('aspek')->orderBy('nama_aspek')->get(),
            'kategori' => DB::table('kategori_responden')
                ->orderBy('kategori_id')
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validasiPeriode($request);
        $relasi = $this->validasiRelasi($request);
        $this->pastikanStatusPeriodeBaru($request);

        DB::transaction(function () use ($data, $relasi) {
            $data['created_at'] = now();
            $data['updated_at'] = now();

            $surveiId = DB::table('survei')->insertGetId($data);

            $this->simpanRelasi($surveiId, $relasi);
        });

        return redirect()
            ->route('survei.dashboard.periode.index')
            ->with('success', 'Periode survei berhasil ditambahkan.');
    }

    public function edit(string $id)
    {
        $periodeData = DB::table('survei')
            ->where('survei_id', $id)
            ->whereNull('deleted_at')
            ->first();

        abort_if(!$periodeData, 404);

        $relasi = DB::table('aspek_kategori')
            ->where('survei_id', $id)
            ->get()
            ->groupBy('aspek_id');

        $aspekTerpilih = $relasi->keys()->map(fn ($id) => (int) $id)->all();

        $semuaKategori = [];
        $kategoriTerpilih = [];

        foreach ($relasi as $aspekId => $items) {
            if ($items->contains(fn ($item) => $item->kategori_id === null)) {
                $semuaKategori[] = (int) $aspekId;
            } else {
                $kategoriTerpilih[$aspekId] = $items
                    ->pluck('kategori_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            }
        }

        return view('survei.pengelola.periode', [
            'mode' => 'edit',
            'periodeData' => $periodeData,
            'aspek' => DB::table('aspek')->orderBy('nama_aspek')->get(),
            'kategori' => DB::table('kategori_responden')
                ->orderBy('kategori_id')
                ->get(),
            'aspekTerpilih' => $aspekTerpilih,
            'semuaKategori' => $semuaKategori,
            'kategoriTerpilih' => $kategoriTerpilih,
        ]);
    }

    public function update(Request $request, string $id)
    {
        $periodeData = DB::table('survei')
            ->where('survei_id', $id)
            ->whereNull('deleted_at')
            ->first();

        abort_if(!$periodeData, 404);

        $data = $this->validasiPeriode($request);
        $relasi = $this->validasiRelasi($request);
        $this->pastikanBolehAktifkan($request, $periodeData->status);
        $this->pastikanFieldAktifTidakBerubah($request, $periodeData, $data);

        DB::transaction(function () use ($id, $data, $relasi) {
            $data['updated_at'] = now();

            DB::table('survei')
                ->where('survei_id', $id)
                ->update($data);

            $this->perbaruiRelasi($id, $relasi);
        });

        return redirect()
            ->route('survei.dashboard.periode.index')
            ->with('success', 'Periode survei berhasil diperbarui.');
    }

    public function destroy(string $id)
    {
        DB::table('survei')
            ->where('survei_id', $id)
            ->whereNull('deleted_at')
            ->update([
                'deleted_at' => now(),
                'updated_at' => now(),
            ]);

        return redirect()
            ->route('survei.dashboard.periode.index')
            ->with('success', 'Periode survei berhasil dihapus.');
    }

    /**
     * Hanya Super Admin yang boleh mengaktifkan periode survei.
     * - store: non-admin dilarang membuat periode berstatus Aktif.
     * - update: non-admin boleh mempertahankan status Aktif periode yang
     *   sudah Aktif (bukan aktivasi), tapi tidak boleh mengubah periode
     *   Selesai/Arsip menjadi Aktif.
     */
    private function pastikanBolehAktifkan(Request $request, ?string $statusLama = null): void
    {
        if ($request->session()->get('survei.role') === 'admin') {
            return;
        }

        // Mempertahankan status Aktif pada periode yang sudah Aktif bukan
        // aktivasi baru; selain itu, non-admin dilarang menetapkan Aktif.
        if ($request->input('status') === 'Aktif' && $statusLama !== 'Aktif') {
            throw ValidationException::withMessages([
                'status' => 'Hanya Super Admin yang dapat mengaktifkan periode survei.',
            ]);
        }
    }

    /**
     * Periode baru oleh non-admin (Humas) wajib berstatus Arsip:
     * aktivasi (Aktif) dan penutupan (Selesai) adalah kewenangan Super Admin.
     */
    private function pastikanStatusPeriodeBaru(Request $request): void
    {
        if ($request->session()->get('survei.role') === 'admin') {
            return;
        }

        $status = $request->input('status');

        if ($status === 'Aktif') {
            throw ValidationException::withMessages([
                'status' => 'Hanya Super Admin yang dapat mengaktifkan periode survei.',
            ]);
        }

        if ($status !== 'Arsip') {
            throw ValidationException::withMessages([
                'status' => 'Periode baru yang dibuat Humas harus berstatus Arsip. '
                    . 'Perubahan status lain merupakan kewenangan Super Admin.',
            ]);
        }
    }

    /**
     * Periode berstatus Aktif: non-admin (Humas) hanya boleh mengubah
     * judul_survei, tahun_ajaran, dan semester. Tanggal, skala, dan faktor
     * konversi menentukan jendela aktif dan perhitungan IKM — perubahannya
     * khusus Super Admin. Field terlarang ditolak eksplisit, bukan diabaikan.
     */
    private function pastikanFieldAktifTidakBerubah(Request $request, object $periodeLama, array $data): void
    {
        if ($request->session()->get('survei.role') === 'admin' || $periodeLama->status !== 'Aktif') {
            return;
        }

        $terlarang = [];
        foreach (['tanggal_mulai', 'tanggal_selesai'] as $f) {
            if ((string) $data[$f] !== (string) $periodeLama->$f) {
                $terlarang[] = $f;
            }
        }
        foreach (['skala_min', 'skala_max'] as $f) {
            if ((int) $data[$f] !== (int) $periodeLama->$f) {
                $terlarang[] = $f;
            }
        }
        if ((float) $data['faktor_konversi'] !== (float) $periodeLama->faktor_konversi) {
            $terlarang[] = 'faktor_konversi';
        }

        if ($terlarang) {
            throw ValidationException::withMessages([
                $terlarang[0] => 'Hanya Super Admin yang dapat mengubah ' . implode(', ', $terlarang)
                    . ' pada periode yang sedang Aktif. Humas hanya dapat mengubah judul, '
                    . 'tahun ajaran, semester, dan menurunkan status (Selesai/Arsip).',
            ]);
        }
    }

    private function validasiPeriode(Request $request)
    {
        return $request->validate([
            'judul_survei' => 'required|string|max:150',
            'deskripsi' => 'nullable|string',
            'tahun_ajaran' => 'required|string|max:20',
            'semester' => 'required|in:1,2',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'status' => 'required|in:Aktif,Selesai,Arsip',
            'metode_ikm' => 'required|in:INTERNAL,KONVERSI,BOTH',
            'skala_min' => 'required|integer|min:1|max:10',
            'skala_max' => 'required|integer|min:2|max:10|gt:skala_min',
            'faktor_konversi' => 'required|numeric|min:0.01',
        ]);
    }

    private function validasiRelasi(Request $request)
    {
        $data = $request->validate([
            'aspek_ids' => 'required|array|min:1',
            'aspek_ids.*' => 'required|integer|distinct|exists:aspek,aspek_id',
            'semua_kategori' => 'nullable|array',
            'kategori_ids' => 'nullable|array',
        ]);

        $semuaKategori = $request->input('semua_kategori', []);
        $kategoriIds = $request->input('kategori_ids', []);

        $kategoriValid = DB::table('kategori_responden')
            ->pluck('kategori_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $relasi = [];

        foreach ($data['aspek_ids'] as $aspekId) {
            $aspekId = (int) $aspekId;

            $pilihan = array_values(array_unique(array_map(
                'intval',
                (array) ($kategoriIds[$aspekId] ?? [])
            )));

            if (isset($semuaKategori[$aspekId])) {
                if (! empty($pilihan)) {
                    throw ValidationException::withMessages([
                        'kategori_ids' => 'Pilih "Berlaku untuk semua kategori" atau satu kategori tertentu saja untuk setiap aspek.',
                    ]);
                }

                $relasi[] = [
                    'aspek_id' => $aspekId,
                    'kategori_id' => null,
                ];

                continue;
            }

            if (empty($pilihan)) {
                throw ValidationException::withMessages([
                    'aspek_ids' => 'Pilih semua kategori atau satu kategori tertentu untuk setiap aspek yang dipilih.',
                ]);
            }

            if (count($pilihan) > 1) {
                throw ValidationException::withMessages([
                    'kategori_ids' => 'Setiap aspek hanya boleh memiliki satu kategori responden per periode. Untuk target lebih dari satu kelompok, pilih "Berlaku untuk semua kategori" lalu atur target pada masing-masing pertanyaan.',
                ]);
            }

            $kategoriId = $pilihan[0];
            if (! in_array($kategoriId, $kategoriValid, true)) {
                throw ValidationException::withMessages([
                    'kategori_ids' => 'Kategori responden tidak valid.',
                ]);
            }

            $relasi[] = [
                'aspek_id' => $aspekId,
                'kategori_id' => $kategoriId,
            ];
        }

        return $relasi;
    }

    /**
     * Perbarui relasi aspek_kategori menggunakan diff terhadap relasi lama,
     * bukan DELETE seluruh baris diikuti INSERT ulang.
     *
     * Alasan: tabel pertanyaan memiliki FK komposit (aspek_id, survei_id)
     * menuju aspek_kategori dengan ON DELETE RESTRICT
     * (fk_pertanyaan_aspek_survei). Menghapus relasi yang masih dipakai
     * pertanyaan menghasilkan SQLSTATE 23000 / MySQL 1451, sehingga setiap
     * update periode berpertanyaan gagal pada mekanisme lama. Relasi yang
     * tidak berubah juga mempertahankan ID barisnya.
     *
     * Identitas relasi adalah pasangan (aspek_id, survei_id); constraint
     * uq_aspek_survei menjamin satu pasangan hanya memiliki satu baris,
     * sehingga perubahan kategori dilakukan in-place pada baris tersebut.
     */
    private function perbaruiRelasi(int $surveiId, array $relasi): void
    {
        $lama = DB::table('aspek_kategori')
            ->where('survei_id', $surveiId)
            ->get()
            ->keyBy('aspek_id')
            ->all();

        // uq_aspek_survei hanya mengizinkan satu baris per aspek per survei:
        // lebih dari satu kategori berbeda untuk aspek yang sama tidak
        // dapat disimpan dan harus ditolak sebelum menulis apa pun.
        $baru = [];
        foreach ($relasi as $item) {
            $aspekId = (int) $item['aspek_id'];
            $kategoriId = $item['kategori_id'];

            if (array_key_exists($aspekId, $baru)
                && !$this->kategoriSama($baru[$aspekId], $kategoriId)
            ) {
                throw ValidationException::withMessages([
                    'aspek_ids' => "Aspek ID {$aspekId} hanya boleh memiliki satu baris "
                        . "kategori per periode (uq_aspek_survei).",
                ]);
            }

            $baru[$aspekId] = $kategoriId;
        }

        $berubah = [];
        $dihapus = [];
        foreach ($lama as $aspekId => $barisLama) {
            if (!array_key_exists($aspekId, $baru)) {
                $dihapus[$aspekId] = $barisLama;

                continue;
            }

            if (!$this->kategoriSama($barisLama->kategori_id, $baru[$aspekId])) {
                $berubah[$aspekId] = $baru[$aspekId];
            }
        }

        // Validasi penghapusan dilakukan sebelum menulis apa pun: aspek yang
        // masih dipakai pertanyaan pada survei yang sama tidak boleh dilepas
        // karena FK fk_pertanyaan_aspek_survei bersifat RESTRICT.
        $ditolak = [];
        foreach (array_keys($dihapus) as $aspekId) {
            $dipakai = DB::table('pertanyaan')
                ->where('survei_id', $surveiId)
                ->where('aspek_id', $aspekId)
                ->count();

            if ($dipakai > 0) {
                $ditolak[] = "Aspek ID {$aspekId} masih digunakan {$dipakai} pertanyaan.";
            }
        }

        if ($ditolak !== []) {
            throw ValidationException::withMessages([
                'aspek_ids' => 'Relasi aspek tidak dapat dihapus karena masih digunakan '
                    . 'pertanyaan: ' . implode(' ', $ditolak)
                    . ' Hapus atau pindahkan pertanyaan terkait terlebih dahulu.',
            ]);
        }

        // Kategori berubah, aspek tetap: update in-place agar ID baris stabil.
        foreach ($berubah as $aspekId => $kategoriId) {
            DB::table('aspek_kategori')
                ->where('survei_id', $surveiId)
                ->where('aspek_id', $aspekId)
                ->update(['kategori_id' => $kategoriId]);
        }

        // Relasi baru: insert hanya pasangan yang belum ada.
        foreach ($baru as $aspekId => $kategoriId) {
            if (array_key_exists($aspekId, $lama)) {
                continue;
            }

            DB::table('aspek_kategori')->insert([
                'aspek_id' => $aspekId,
                'survei_id' => $surveiId,
                'kategori_id' => $kategoriId,
            ]);
        }

        // Relasi lepas: delete hanya baris yang terbukti tidak dipakai.
        foreach (array_keys($dihapus) as $aspekId) {
            DB::table('aspek_kategori')
                ->where('survei_id', $surveiId)
                ->where('aspek_id', $aspekId)
                ->delete();
        }
    }

    /**
     * Perbandingan kategori_id yang aman terhadap NULL:
     * NULL berarti berlaku untuk semua kategori, sehingga NULL ke nilai
     * atau nilai ke NULL dianggap perubahan, bukan kesamaan.
     */
    private function kategoriSama($a, $b): bool
    {
        if ($a === null || $b === null) {
            return $a === null && $b === null;
        }

        return (int) $a === (int) $b;
    }

    private function simpanRelasi($surveiId, array $relasi)
    {
        $waktu = now();

        $data = array_map(function ($item) use ($surveiId, $waktu) {
            return [
                'survei_id' => $surveiId,
                'aspek_id' => $item['aspek_id'],
                'kategori_id' => $item['kategori_id'],
            ];
        }, $relasi);

        DB::table('aspek_kategori')->insert($data);
    }
}
