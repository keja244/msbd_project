<?php

namespace App\Http\Controllers\Survei;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SurveiRole;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\DB;

class TargetController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [SurveiRole::class . ':admin,humas'];
    }

    public function index(Request $request)
    {
        // Daftar seluruh periode survei (target dapat disiapkan sebelum survei aktif)
        $daftarSurvei = DB::table('survei')
            ->whereNull('deleted_at')
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('survei_id')
            ->get();

        $surveiTerpilih = null;

        if ($request->filled('survei_id')) {
            $surveiTerpilih = $daftarSurvei
                ->firstWhere('survei_id', (int) $request->query('survei_id'));

            if (!$surveiTerpilih) {
                abort(404, 'Periode survei tidak ditemukan.');
            }
        } else {
            $surveiTerpilih = $daftarSurvei
                ->firstWhere('status', 'Aktif')
                ?? $daftarSurvei->first();
        }

        $kelompok = collect();
        $total = null;

        if ($surveiTerpilih) {
            $kelompok = collect(
                $this->ambilKelompok($surveiTerpilih->survei_id)
            );

            $total = $this->hitungTotal($kelompok);
        }

        return view('survei.pengelola.target', [
            'daftarSurvei' => $daftarSurvei,
            'surveiTerpilih' => $surveiTerpilih,
            'semester' => $surveiTerpilih
                ? $surveiTerpilih->tahun_ajaran
                    . ' · Semester '
                    . $surveiTerpilih->semester
                : null,
            'kelompok' => $kelompok,
            'total' => $total,
        ]);
    }

    public function simpan(Request $request)
    {
        $data = $request->validate([
            'survei_id' => 'required|integer',
            'target_siswa' => 'nullable|integer|min:0|max:4294967295',
            'target_guru_tendik' => 'nullable|integer|min:0|max:4294967295',
            'target_orang_tua' => 'nullable|integer|min:0|max:4294967295',
            'target_masyarakat' => 'nullable|integer|min:0|max:4294967295',
        ]);

        $surveiAda = DB::table('survei')
            ->where('survei_id', $data['survei_id'])
            ->whereNull('deleted_at')
            ->exists();

        if (!$surveiAda) {
            abort(404, 'Periode survei tidak ditemukan.');
        }

        DB::transaction(function () use ($data) {
            foreach ($this->daftarKelompok() as $g) {
                $nilai = $data[$g['field']] ?? null;

                // Input kosong = biarkan: baris yang ada tidak diubah dan
                // baris baru tidak dibuat.
                if ($nilai === null) {
                    continue;
                }

                $kueri = DB::table('target_partisipasi')
                    ->where('survei_id', $data['survei_id'])
                    ->where('kategori_id', $g['kategori_id']);

                if ($g['eksternal'] === null) {
                    $kueri->whereNull('jenis_responden_eksternal');
                } else {
                    $kueri->where('jenis_responden_eksternal', $g['eksternal']);
                }

                if ($kueri->exists()) {
                    $kueri->update([
                        'target_responden' => (int) $nilai,
                        'updated_at' => now(),
                    ]);
                } else {
                    $kueri->insert([
                        'survei_id' => $data['survei_id'],
                        'kategori_id' => $g['kategori_id'],
                        'jenis_responden_eksternal' => $g['eksternal'],
                        'target_responden' => (int) $nilai,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });

        return redirect()
            ->route('survei.dashboard.target', ['survei_id' => $data['survei_id']])
            ->with('success', 'Target partisipasi berhasil disimpan.');
    }

    // Empat kelompok responden dan field form-nya. Nama kategori 1 dan 2
    // diambil dari master kategori_responden; kategori 3 dipisah menjadi
    // Orang Tua/Wali dan Masyarakat lewat jenis_responden_eksternal.
    private function daftarKelompok(): array
    {
        $kategori = DB::table('kategori_responden')
            ->orderBy('kategori_id')
            ->get()
            ->keyBy('kategori_id');

        return [
            [
                'field' => 'target_siswa',
                'kategori_id' => 1,
                'eksternal' => null,
                'label' => $kategori[1]->nama ?? 'Siswa Aktif',
                'wajib' => (bool) ($kategori[1]->wajib ?? 0),
            ],
            [
                'field' => 'target_guru_tendik',
                'kategori_id' => 2,
                'eksternal' => null,
                'label' => $kategori[2]->nama ?? 'Guru dan Tenaga Kependidikan',
                'wajib' => (bool) ($kategori[2]->wajib ?? 0),
            ],
            [
                'field' => 'target_orang_tua',
                'kategori_id' => 3,
                'eksternal' => 'Orang Tua/Wali',
                'label' => 'Orang Tua/Wali',
                'wajib' => (bool) ($kategori[3]->wajib ?? 0),
            ],
            [
                'field' => 'target_masyarakat',
                'kategori_id' => 3,
                'eksternal' => 'Masyarakat',
                'label' => 'Masyarakat',
                'wajib' => (bool) ($kategori[3]->wajib ?? 0),
            ],
        ];
    }

    // Target, aktual (responden unik), persentase, dan status per kelompok.
    private function ambilKelompok(int $surveiId): array
    {
        $aktual = DB::table('partisipasi as p')
            ->where('p.survei_id', $surveiId)
            ->groupByRaw("p.kategori_id, COALESCE(p.jenis_responden_eksternal, '')")
            ->selectRaw("p.kategori_id, COALESCE(p.jenis_responden_eksternal, '') as kunci, COUNT(DISTINCT p.partisipasi_id) as jumlah")
            ->get()
            ->keyBy(fn ($r) => $r->kategori_id . '|' . $r->kunci);

        $target = DB::table('target_partisipasi')
            ->where('survei_id', $surveiId)
            ->get()
            ->keyBy(fn ($r) => $r->kategori_id . '|' . ($r->jenis_responden_eksternal ?? ''));

        $kelompok = [];

        foreach ($this->daftarKelompok() as $g) {
            $kunci = $g['kategori_id'] . '|' . ($g['eksternal'] ?? '');

            $barisTarget = $target->get($kunci);
            $targetNilai = $barisTarget !== null
                ? (int) $barisTarget->target_responden
                : null;

            $aktualNilai = (int) ($aktual->get($kunci)->jumlah ?? 0);

            $kelompok[] = [
                'field' => $g['field'],
                'kategori_id' => $g['kategori_id'],
                'eksternal' => $g['eksternal'],
                'label' => $g['label'],
                'wajib' => $g['wajib'],
                'target' => $targetNilai,
                'aktual' => $aktualNilai,
                'persen' => ($targetNilai !== null && $targetNilai > 0)
                    ? (int) round($aktualNilai / $targetNilai * 100)
                    : null,
                'status' => $this->status($targetNilai, $aktualNilai),
            ];
        }

        return $kelompok;
    }

    private function status($target, int $aktual): string
    {
        if ($target === null) {
            return 'Belum ditentukan';
        }

        if ($target === 0) {
            return 'Tanpa target';
        }

        return $aktual >= $target ? 'Tercapai' : 'Berjalan';
    }

    // Total hanya dari kelompok ber-target (> 0).
    private function hitungTotal($kelompok): ?array
    {
        $berTarget = $kelompok->filter(
            fn ($g) => $g['target'] !== null && $g['target'] > 0
        );

        if ($berTarget->isEmpty()) {
            return null;
        }

        $target = (int) $berTarget->sum('target');
        $aktual = (int) $berTarget->sum('aktual');

        return [
            'target' => $target,
            'aktual' => $aktual,
            'persen' => (int) round($aktual / $target * 100),
            'status' => $aktual >= $target ? 'Tercapai' : 'Berjalan',
        ];
    }
}
