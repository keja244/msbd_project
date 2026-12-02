<?php

namespace App\Http\Controllers\Survei;

use App\Http\Controllers\Controller;
use App\Support\DataSurvei;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class IsiController extends Controller
{
    public function index(Request $request)
    {
        if ($request->session()->get('survei.responden.selesai')) {
            return redirect()->route('survei.selesai');
        }

        $kategori = $this->kategori($request);

        $namaKategori = match ((string) $kategori) {
            '1', 'siswa' => 'Siswa',
            '2', 'guru' => 'Guru',
            'tendik' => 'Tendik',
            '3' => $request->session()->get('survei.jenis_responden_eksternal', 'Orang Tua/Wali'),
            default => 'Responden',
        };

        // Satu pemilihan survei untuk form dan pertanyaannya.
        $survei = DataSurvei::surveiAktif();

        return view('survei.responden.isi', [
            'role' => $request->session()->get('survei.role'),
            'namaKategori' => $namaKategori,
            'surveiId' => $survei?->survei_id,
            'skalaMin' => $survei?->skala_min,
            'skalaMax' => $survei?->skala_max,
            'aspek' => $survei
                ? DataSurvei::pertanyaan((string) $kategori, $survei->survei_id)
                : collect(),
        ]);
    }

    public function store(Request $request)
    {
        if ($request->session()->get('survei.responden.selesai')) {
            return redirect()->route('survei.selesai');
        }

        $kategori = $this->kategori($request);

        $kategoriId = match ((string) $kategori) {
            '1', 'siswa' => 1,
            '2', 'guru', 'tendik' => 2,
            '3' => 3,
            default => null,
        };

        if (!$kategoriId) {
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

        $dataPertanyaan = DataSurvei::pertanyaan((string) $kategori, $survei->survei_id);

        $daftarPertanyaan = collect($dataPertanyaan)
            ->pluck('pertanyaan')
            ->flatten(1)
            ->values();

        if ($daftarPertanyaan->isEmpty()) {
            return back()->withErrors([
                'survei' => 'Belum ada pertanyaan untuk kategori responden ini.',
            ]);
        }

        // Validasi per jenis pertanyaan, sejalan dengan trigger
        // trg_validasi_jenis_jawaban_*:
        // - Skala: wajib, skor dalam rentang skala survei.
        // - Pilihan: wajib, opsi_id harus terdaftar dan milik pertanyaan
        //   yang sedang dijawab.
        // - Esai: opsional (saran/tanggapan tambahan), teks.
        $rules = [
            'isian' => 'nullable|string|max:1000',
        ];

        foreach ($daftarPertanyaan as $p) {
            match ($p['jenis']) {
                'Pilihan' => $rules["opsi.{$p['id']}"] = [
                    'required',
                    'integer',
                    Rule::exists('pertanyaan_opsi', 'opsi_id')->where(
                        'pertanyaan_id',
                        $p['id']
                    ),
                ],
                'Esai' => $rules["esai.{$p['id']}"] = [
                    'nullable',
                    'string',
                    'max:1000',
                ],
                default => $rules["jawaban.{$p['id']}"] = [
                    'required',
                    'integer',
                    'between:' . $survei->skala_min . ',' . $survei->skala_max,
                ],
            };
        }

        $data = $request->validate($rules);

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

        $request->session()->put('survei.responden.selesai', true);

        return redirect()->route('survei.selesai');
    }

    public function selesai()
    {
        return view('survei.responden.selesai');
    }

    private function kategori(Request $request)
    {
        $role = $request->session()->get('survei.role');

        return $role === 'tamu'
            ? $request->session()->get('survei.kategori')
            : $role;
    }
}
