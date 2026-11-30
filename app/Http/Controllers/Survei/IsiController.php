<?php

namespace App\Http\Controllers\Survei;

use App\Http\Controllers\Controller;
use App\Support\DataSurvei;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class IsiController extends Controller
{
    public function index(Request $request)
    {
        $kategori = $this->kategori($request);
        $kategoriId = DataSurvei::kategoriId((string) $kategori);

        $namaKategori = match ($kategoriId) {
            1 => 'Siswa Aktif',
            2 => match ($request->session()->get('survei.role')) {
                'guru' => 'Guru',
                'tendik' => 'Tendik',
                default => 'Guru / Tendik',
            },
            3 => $request->session()->get('survei.jenis_responden_eksternal', 'Orang Tua/Wali'),
            default => 'Responden',
        };

        $tanggal = now()->toDateString();

        $periode = DB::table('survei')
            ->where('status', 'Aktif')
            ->whereNull('deleted_at')
            ->whereDate('tanggal_mulai', '<=', $tanggal)
            ->whereDate('tanggal_selesai', '>=', $tanggal)
            ->orderByDesc('survei_id')
            ->first();

        // Cek apakah siswa sudah pernah mengisi pada periode aktif ini
        if ($periode && $kategoriId === 1) {
            $siswa = DB::table('siswa')
                ->where('user_id', $request->session()->get('survei.user_id'))
                ->whereNull('deleted_at')
                ->first();

            if (! $siswa || $siswa->status !== 'Aktif') {
                return redirect()->route('survei.welcome')
                    ->withErrors(['username' => 'Akun siswa tidak ditemukan atau berstatus tidak aktif.']);
            }

            $sudahMengisi = DB::table('partisipasi')
                ->where('survei_id', $periode->survei_id)
                ->where('siswa_id', $siswa->siswa_id)
                ->exists();

            if ($sudahMengisi) {
                $request->session()->put('survei.responden.selesai', true);
                $request->session()->put('survei.responden.sudah_pernah', true);

                return redirect()->route('survei.selesai');
            }
        } elseif ($request->session()->get('survei.responden.selesai')) {
            return redirect()->route('survei.selesai');
        }

        $aspek = DataSurvei::pertanyaan((string) $kategori);

        return view('survei.responden.isi', [
            'role' => $request->session()->get('survei.role'),
            'namaKategori' => $namaKategori,
            'periode' => $periode,
            'aspek' => $aspek,
        ]);
    }

    public function store(Request $request)
    {
        $kategori = $this->kategori($request);
        $kategoriId = DataSurvei::kategoriId((string) $kategori);

        if (! $kategoriId) {
            return back()->withErrors([
                'survei' => 'Kategori responden tidak valid.',
            ]);
        }

        $tanggal = now()->toDateString();

        $survei = DB::table('survei')
            ->where('status', 'Aktif')
            ->whereNull('deleted_at')
            ->whereDate('tanggal_mulai', '<=', $tanggal)
            ->whereDate('tanggal_selesai', '>=', $tanggal)
            ->orderByDesc('survei_id')
            ->first();

        if (! $survei) {
            return back()->withErrors([
                'survei' => 'Tidak ada periode survei yang sedang berlangsung.',
            ]);
        }

        $daftarPertanyaan = DB::table('pertanyaan as p')
            ->join('pertanyaan_kategori as pk', 'pk.pertanyaan_id', '=', 'p.pertanyaan_id')
            ->where('p.survei_id', $survei->survei_id)
            ->where('pk.kategori_id', $kategoriId)
            ->whereIn('p.jenis', ['Skala', 'Pilihan', 'Esai'])
            ->where('p.aktif', 1)
            ->whereNull('p.deleted_at')
            ->select('p.pertanyaan_id', 'p.jenis')
            ->orderBy('p.urutan')
            ->get();

        if ($daftarPertanyaan->isEmpty()) {
            return back()->withErrors([
                'survei' => 'Belum ada pertanyaan aktif untuk kategori responden ini.',
            ]);
        }

        $skalaMin = max(1, (int) ($survei->skala_min ?? 1));
        $skalaMax = min(4, (int) ($survei->skala_max ?? 4));

        $rules = [
            'saran' => 'nullable|string|max:1000',
        ];

        $messages = [];

        foreach ($daftarPertanyaan as $q) {
            $id = $q->pertanyaan_id;

            if ($q->jenis === 'Skala') {
                $rules["jawaban.$id"] = [
                    'required',
                    'integer',
                    "between:$skalaMin,$skalaMax",
                ];
                $messages["jawaban.$id.required"] = 'Semua pertanyaan skala penilaian wajib dipilih.';
            } elseif ($q->jenis === 'Pilihan') {
                $rules["jawaban.$id"] = [
                    'required',
                    'integer',
                    Rule::exists('pertanyaan_opsi', 'opsi_id')->where('pertanyaan_id', $id),
                ];
                $messages["jawaban.$id.required"] = 'Semua pertanyaan pilihan opsi wajib dipilih.';
            } elseif ($q->jenis === 'Esai') {
                $rules["jawaban.$id"] = [
                    'nullable',
                    'string',
                    'max:1000',
                ];
            }
        }

        $data = $request->validate($rules, $messages);

        $partisipasiData = [
            'survei_id' => $survei->survei_id,
            'kategori_id' => $kategoriId,
            'tanggal_isi' => now(),
            'ip_address' => $request->ip() ?? '127.0.0.1',
            'saran' => filled($data['saran'] ?? null) ? trim($data['saran']) : null,
        ];

        $identitasHash = null;

        if ($kategoriId === 1) {
            $siswa = DB::table('siswa')
                ->where('user_id', $request->session()->get('survei.user_id'))
                ->whereNull('deleted_at')
                ->first();

            if (! $siswa || $siswa->status !== 'Aktif') {
                return back()->withErrors([
                    'survei' => 'Data siswa aktif tidak ditemukan.',
                ]);
            }

            $partisipasiData['responden_tipe'] = 'SISWA';
            $partisipasiData['siswa_id'] = $siswa->siswa_id;
        } elseif ($kategoriId === 2) {
            $guruTendik = DB::table('guru_tendik')
                ->where('user_id', $request->session()->get('survei.user_id'))
                ->whereNull('deleted_at')
                ->first();

            if (! $guruTendik) {
                return back()->withErrors([
                    'survei' => 'Data Guru atau Tendik tidak ditemukan.',
                ]);
            }

            $partisipasiData['responden_tipe'] = 'GURU_TENDIK';
            $partisipasiData['guru_tendik_id'] = $guruTendik->tendik_id;
        } else {
            $kontak = preg_replace(
                '/\D+/',
                '',
                $request->session()->get('survei.kontak', '')
            );

            if (! $kontak) {
                return back()->withErrors([
                    'kontak' => 'Nomor kontak responden tidak ditemukan.',
                ]);
            }

            $identitasHash = hash_hmac(
                'sha256',
                $survei->survei_id.'|'.$kontak,
                config('app.key')
            );

            $partisipasiData = array_merge($partisipasiData, [
                'responden_tipe' => 'ANONIM',
                'jenis_responden_eksternal' => $request->session()->get('survei.jenis_responden_eksternal'),
                'nama_responden' => $request->session()->get('survei.nama'),
                'no_hp' => $request->session()->get('survei.kontak'),
                'identitas_hash' => $identitasHash,
            ]);
        }

        $sudahMengisi = DB::table('partisipasi')
            ->where('survei_id', $survei->survei_id)
            ->where(function ($query) use ($kategoriId, $partisipasiData, $identitasHash) {
                if ($kategoriId === 1) {
                    $query->where('siswa_id', $partisipasiData['siswa_id']);
                } elseif ($kategoriId === 2) {
                    $query->where('guru_tendik_id', $partisipasiData['guru_tendik_id']);
                } else {
                    $query->where('identitas_hash', $identitasHash);
                }
            })
            ->exists();

        if ($sudahMengisi) {
            $request->session()->put('survei.responden.selesai', true);
            $request->session()->put('survei.responden.sudah_pernah', true);

            return redirect()->route('survei.selesai');
        }

        try {
            DB::transaction(function () use ($partisipasiData, $data, $daftarPertanyaan, $survei, $kategoriId) {
                $partisipasiId = DB::table('partisipasi')
                    ->insertGetId($partisipasiData);

                $jawabanInput = $data['jawaban'] ?? [];

                foreach ($daftarPertanyaan as $q) {
                    $id = $q->pertanyaan_id;
                    $nilai = $jawabanInput[$id] ?? null;

                    if ($q->jenis === 'Skala') {
                        DB::table('jawaban')->insert([
                            'survei_id' => $survei->survei_id,
                            'partisipasi_id' => $partisipasiId,
                            'pertanyaan_id' => $id,
                            'kategori_id' => $kategoriId,
                            'skor' => (int) $nilai,
                            'opsi_id' => null,
                            'isian' => null,
                        ]);
                    } elseif ($q->jenis === 'Pilihan') {
                        DB::table('jawaban')->insert([
                            'survei_id' => $survei->survei_id,
                            'partisipasi_id' => $partisipasiId,
                            'pertanyaan_id' => $id,
                            'kategori_id' => $kategoriId,
                            'skor' => null,
                            'opsi_id' => (int) $nilai,
                            'isian' => null,
                        ]);
                    } elseif ($q->jenis === 'Esai' && filled($nilai)) {
                        DB::table('jawaban')->insert([
                            'survei_id' => $survei->survei_id,
                            'partisipasi_id' => $partisipasiId,
                            'pertanyaan_id' => $id,
                            'kategori_id' => $kategoriId,
                            'skor' => null,
                            'opsi_id' => null,
                            'isian' => trim((string) $nilai),
                        ]);
                    }
                }
            });
        } catch (\Throwable $e) {
            Log::error('Gagal simpan partisipasi/jawaban: '.$e->getMessage()."\n".$e->getTraceAsString());
            throw $e;
        }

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