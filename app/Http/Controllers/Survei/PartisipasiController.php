<?php

namespace App\Http\Controllers\Survei;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SurveiRole;
use App\Support\DataSurvei;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\DB;

class PartisipasiController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [SurveiRole::class . ':admin,kepsek,humas'];
    }

    public function index()
    {
        // Mengambil survei aktif terbaru
        $periode = DataSurvei::surveiAktif();

        $partisipasi = collect();
        $total = [
            'terisi' => 0,
            'total' => 0,
            'persen' => 0,
        ];

        if ($periode) {
            // Mengambil kategori dan jumlah responden unik yang sudah mengisi.
            // Tidak memakai v_rekap_partisipasi_per_kategori_responden karena view
            // tersebut menghitung baris jawaban, bukan responden unik.
            // Orang Tua/Wali dan Masyarakat dipisah lewat
            // jenis_responden_eksternal pada partisipasi.
            $labelKelompok =
                "COALESCE(p.jenis_responden_eksternal, k.nama)";

            $partisipasi = DB::table('kategori_responden as k')
                ->leftJoin('partisipasi as p', function ($join) use ($periode) {
                    $join->on('p.kategori_id', '=', 'k.kategori_id')
                        ->where('p.survei_id', '=', $periode->survei_id);
                })
                ->select(
                    'k.kategori_id',
                    'k.nama',
                    'k.wajib',
                    DB::raw("{$labelKelompok} as kelompok"),
                    DB::raw('COUNT(DISTINCT p.partisipasi_id) as terisi')
                )
                ->groupBy('k.kategori_id', 'k.nama', 'k.wajib')
                ->groupByRaw($labelKelompok)
                ->orderBy('k.kategori_id')
                ->orderByRaw($labelKelompok)
                ->get();

            $total['terisi'] = $partisipasi->sum('terisi');

            // TARGET PARTISIPASI
            // Query partisipasi aktual di atas tidak diubah; target diambil
            // terpisah lalu digabung per kelompok di bawah.
            $kategori = DB::table('kategori_responden')
                ->orderBy('kategori_id')
                ->get()
                ->keyBy('kategori_id');

            $target = DB::table('target_partisipasi')
                ->where('survei_id', $periode->survei_id)
                ->get()
                ->keyBy(fn ($t) => $t->kategori_id . '|' . ($t->jenis_responden_eksternal ?? ''));

            // Empat kelompok responden: kategori 1 dan 2 utuh, kategori 3
            // dipisah lewat jenis_responden_eksternal.
            $daftarKelompok = [
                ['kategori_id' => 1, 'eksternal' => null],
                ['kategori_id' => 2, 'eksternal' => null],
                ['kategori_id' => 3, 'eksternal' => 'Orang Tua/Wali'],
                ['kategori_id' => 3, 'eksternal' => 'Masyarakat'],
            ];

            $baris = collect();

            foreach ($daftarKelompok as $g) {
                // Aktual kelompok diambil dari hasil query partisipasi yang ada.
                $labelCari = $g['eksternal']
                    ?? ($kategori[$g['kategori_id']]->nama ?? null);

                $barisAktual = $partisipasi->first(
                    fn ($p) => (int) $p->kategori_id === $g['kategori_id']
                        && $p->kelompok === $labelCari
                );

                $aktual = $barisAktual ? (int) $barisAktual->terisi : 0;

                $barisTarget = $target->get(
                    $g['kategori_id'] . '|' . ($g['eksternal'] ?? '')
                );

                $targetNilai = $barisTarget !== null
                    ? (int) $barisTarget->target_responden
                    : null;

                $baris->push([
                    'label' => $g['eksternal']
                        ?? ($kategori[$g['kategori_id']]->nama ?? null),
                    'wajib' => (bool) ($kategori[$g['kategori_id']]->wajib ?? 0),
                    'target' => $targetNilai,
                    'aktual' => $aktual,
                    'persen' => ($targetNilai !== null && $targetNilai > 0)
                        ? (int) round($aktual / $targetNilai * 100)
                        : null,
                    'status' => $targetNilai === null
                        ? 'Belum ditentukan'
                        : ($targetNilai === 0
                            ? 'Tanpa target'
                            : ($aktual >= $targetNilai ? 'Tercapai' : 'Berjalan')),
                ]);
            }

            // Total pencapaian hanya dari kelompok ber-target (> 0)
            $berTarget = $baris->filter(
                fn ($b) => $b['target'] !== null && $b['target'] > 0
            );

            if ($berTarget->isNotEmpty()) {
                $totalTarget = (int) $berTarget->sum('target');
                $totalAktual = (int) $berTarget->sum('aktual');

                $total['target'] = $totalTarget;
                $total['aktual'] = $totalAktual;
                $total['persen'] = (int) round($totalAktual / $totalTarget * 100);
                $total['status'] = $totalAktual >= $totalTarget
                    ? 'Tercapai'
                    : 'Berjalan';
            } else {
                $total['target'] = null;
                $total['aktual'] = null;
                $total['persen'] = null;
                $total['status'] = 'Belum ditentukan';
            }

            // ===== TREN PARTISIPASI HARIAN =====
            // Satu query agregasi harian per kelompok; tanpa query di loop.
            $perHari = DB::table('partisipasi')
                ->where('survei_id', $periode->survei_id)
                ->groupByRaw("DATE(tanggal_isi), kategori_id, COALESCE(jenis_responden_eksternal, '')")
                ->selectRaw("DATE(tanggal_isi) as tgl, kategori_id, COALESCE(jenis_responden_eksternal, '') as kunci, COUNT(DISTINCT partisipasi_id) as jumlah")
                ->get()
                ->keyBy(fn ($r) => $r->tgl . '|' . $r->kategori_id . '|' . $r->kunci);

            // Rentang grafik: dari tanggal_mulai sampai yang lebih awal
            // antara tanggal_selesai dan hari ini; hari kosong bernilai 0.
            $mulai = \Carbon\Carbon::parse($periode->tanggal_mulai)->startOfDay();
            $sampai = \Carbon\Carbon::parse($periode->tanggal_selesai)->startOfDay();
            $hariIni = \Carbon\Carbon::today();

            if ($hariIni->lessThan($sampai)) {
                $sampai = $hariIni;
            }

            $trenHarian = null;

            if ($sampai->greaterThanOrEqualTo($mulai)) {
                $kelompokTren = [];

                foreach ($daftarKelompok as $g) {
                    $kelompokTren[] = [
                        'kunci' => $g['kategori_id'] . '|' . ($g['eksternal'] ?? ''),
                        'label' => $g['eksternal']
                            ?? ($kategori[$g['kategori_id']]->nama ?? null),
                        'data' => [],
                    ];
                }

                $trenLabel = [];
                $trenKumulatif = [];
                $akumulasi = 0;
                $kursor = $mulai->copy();

                while ($kursor->lessThanOrEqualTo($sampai)) {
                    $tgl = $kursor->toDateString();
                    $trenLabel[] = $kursor->format('j M');
                    $totalHari = 0;

                    foreach ($kelompokTren as $i => $k) {
                        $jml = (int) ($perHari
                            ->get($tgl . '|' . $k['kunci'])->jumlah ?? 0);

                        $kelompokTren[$i]['data'][] = $jml;
                        $totalHari += $jml;
                    }

                    $akumulasi += $totalHari;
                    $trenKumulatif[] = $akumulasi;
                    $kursor->addDay();
                }

                $trenHarian = [
                    'labels' => $trenLabel,
                    'kelompok' => $kelompokTren,
                    'kumulatif' => $trenKumulatif,
                ];
            }
        }

        return view('survei.pengelola.partisipasi', [
            'periode' => $periode,
            'semester' => $periode
                ? $periode->tahun_ajaran . ' · Semester ' . $periode->semester
                : null,
            'partisipasi' => $baris ?? collect(),
            'total' => $total,
            'trenHarian' => $trenHarian ?? null,
        ]);
    }
}
