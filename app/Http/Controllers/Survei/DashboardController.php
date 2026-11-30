<?php

namespace App\Http\Controllers\Survei;

use App\Http\Controllers\Controller;
use App\Support\DataHasil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $role = $request->session()->get('survei.role');

        $periode = DB::table('survei')
            ->where('status', 'Aktif')
            ->whereNull('deleted_at')
            ->orderByDesc('survei_id')
            ->first();

        // Dashboard khusus Sarpras (Skala 1 - 4)
        if ($role === 'sarpras') {
            $jumlahFasilitas = DB::table('sarana_prasarana')
                ->whereNull('deleted_at')
                ->count();

            $jumlahPertanyaan = 0;
            $rataSkor = 0;
            $ikmSarpras = 0;
            $jumlahJawaban = 0;

            if ($periode) {
                $jumlahPertanyaan = DB::table('pertanyaan')
                    ->where('survei_id', $periode->survei_id)
                    ->where('aspek_id', 4)
                    ->where('aktif', 1)
                    ->whereNull('deleted_at')
                    ->count();

                // Hitung rata-rata hasil survei khusus aspek sarpras (skala 1 - 4)
                $hasilSarpras = DB::table('jawaban as j')
                    ->join('pertanyaan as p', 'j.pertanyaan_id', '=', 'p.pertanyaan_id')
                    ->where('j.survei_id', $periode->survei_id)
                    ->where('p.aspek_id', 4)
                    ->whereNotNull('j.skor')
                    ->whereBetween('j.skor', [1, 4])
                    ->select(
                        DB::raw('ROUND(AVG(j.skor), 2) as rata'),
                        DB::raw('COUNT(j.jawaban_id) as total')
                    )
                    ->first();

                if ($hasilSarpras) {
                    $rataSkor = (float) ($hasilSarpras->rata ?? 0);
                    $ikmSarpras = $rataSkor > 0 ? round($rataSkor * 25, 2) : 0;
                    $jumlahJawaban = (int) ($hasilSarpras->total ?? 0);
                }
            }

            $fasilitasTerbaru = DB::table('sarana_prasarana')
                ->whereNull('deleted_at')
                ->orderByDesc('sarpras_id')
                ->take(4)
                ->get();

            $pertanyaanList = $periode
                ? DB::table('pertanyaan')
                    ->where('survei_id', $periode->survei_id)
                    ->where('aspek_id', 4)
                    ->whereNull('deleted_at')
                    ->orderBy('urutan')
                    ->take(4)
                    ->get()
                : collect();

            return view('survei.dashboard.sarpras', compact(
                'periode',
                'jumlahFasilitas',
                'jumlahPertanyaan',
                'rataSkor',
                'ikmSarpras',
                'jumlahJawaban',
                'fasilitasTerbaru',
                'pertanyaanList'
            ));
        }

        // Dashboard khusus Kesiswaan (Skala 1 - 4)
        if ($role === 'kesiswaan') {
            $aspekKesiswaan = DB::table('aspek')
                ->where('nama_aspek', 'like', '%Kesiswaan%')
                ->first();

            $jumlahPrestasi = DB::table('prestasi')
                ->whereNull('deleted_at')
                ->count();

            $jumlahPertanyaan = 0;
            $rataSkor = 0;
            $ikmKesiswaan = 0;
            $jumlahJawaban = 0;

            if ($periode && $aspekKesiswaan) {
                $jumlahPertanyaan = DB::table('pertanyaan')
                    ->where('survei_id', $periode->survei_id)
                    ->where('aspek_id', $aspekKesiswaan->aspek_id)
                    ->where('aktif', 1)
                    ->whereNull('deleted_at')
                    ->count();

                $hasilKesiswaan = DB::table('jawaban as j')
                    ->join('pertanyaan as p', 'j.pertanyaan_id', '=', 'p.pertanyaan_id')
                    ->where('j.survei_id', $periode->survei_id)
                    ->where('p.aspek_id', $aspekKesiswaan->aspek_id)
                    ->whereNotNull('j.skor')
                    ->whereBetween('j.skor', [1, 4])
                    ->select(
                        DB::raw('ROUND(AVG(j.skor), 2) as rata'),
                        DB::raw('COUNT(j.jawaban_id) as total')
                    )
                    ->first();

                if ($hasilKesiswaan) {
                    $rataSkor = (float) ($hasilKesiswaan->rata ?? 0);
                    $ikmKesiswaan = $rataSkor > 0 ? round($rataSkor * 25, 2) : 0;
                    $jumlahJawaban = (int) ($hasilKesiswaan->total ?? 0);
                }
            }

            $prestasiTerbaru = DB::table('prestasi')
                ->whereNull('deleted_at')
                ->orderByDesc('prestasi_id')
                ->take(4)
                ->get();

            $pertanyaanList = ($periode && $aspekKesiswaan)
                ? DB::table('pertanyaan')
                    ->where('survei_id', $periode->survei_id)
                    ->where('aspek_id', $aspekKesiswaan->aspek_id)
                    ->whereNull('deleted_at')
                    ->orderBy('urutan')
                    ->take(4)
                    ->get()
                : collect();

            return view('survei.dashboard.kesiswaan', compact(
                'periode',
                'aspekKesiswaan',
                'jumlahPrestasi',
                'jumlahPertanyaan',
                'rataSkor',
                'ikmKesiswaan',
                'jumlahJawaban',
                'prestasiTerbaru',
                'pertanyaanList'
            ));
        }

        // Dashboard khusus Kurikulum (Fokus Survei Skala 1 - 4)
        if ($role === 'kurikulum') {
            $aspekKurikulum = DB::table('aspek')
                ->where('nama_aspek', 'like', '%Kurikulum%')
                ->first();

            $jumlahPertanyaan = 0;
            $rataSkor = 0;
            $ikmKurikulum = 0;
            $jumlahJawaban = 0;
            $jumlahResponden = 0;

            if ($periode && $aspekKurikulum) {
                $jumlahPertanyaan = DB::table('pertanyaan')
                    ->where('survei_id', $periode->survei_id)
                    ->where('aspek_id', $aspekKurikulum->aspek_id)
                    ->where('aktif', 1)
                    ->whereNull('deleted_at')
                    ->count();

                $hasilKurikulum = DB::table('jawaban as j')
                    ->join('pertanyaan as p', 'j.pertanyaan_id', '=', 'p.pertanyaan_id')
                    ->where('j.survei_id', $periode->survei_id)
                    ->where('p.aspek_id', $aspekKurikulum->aspek_id)
                    ->whereNotNull('j.skor')
                    ->whereBetween('j.skor', [1, 4])
                    ->select(
                        DB::raw('ROUND(AVG(j.skor), 2) as rata'),
                        DB::raw('COUNT(j.jawaban_id) as total_jawaban'),
                        DB::raw('COUNT(DISTINCT j.partisipasi_id) as total_responden')
                    )
                    ->first();

                if ($hasilKurikulum) {
                    $rataSkor = (float) ($hasilKurikulum->rata ?? 0);
                    $ikmKurikulum = $rataSkor > 0 ? round($rataSkor * 25, 2) : 0;
                    $jumlahJawaban = (int) ($hasilKurikulum->total_jawaban ?? 0);
                    $jumlahResponden = (int) ($hasilKurikulum->total_responden ?? 0);
                }
            }

            $pertanyaanList = ($periode && $aspekKurikulum)
                ? DB::table('pertanyaan')
                    ->where('survei_id', $periode->survei_id)
                    ->where('aspek_id', $aspekKurikulum->aspek_id)
                    ->whereNull('deleted_at')
                    ->orderBy('urutan')
                    ->take(5)
                    ->get()
                : collect();

            $skorPerKategori = ($periode && $aspekKurikulum)
                ? DB::table('kategori_responden as kr')
                    ->leftJoin('jawaban as j', function ($join) use ($periode) {
                        $join->on('j.kategori_id', '=', 'kr.kategori_id')
                            ->where('j.survei_id', '=', $periode->survei_id)
                            ->whereNotNull('j.skor')
                            ->whereBetween('j.skor', [1, 4]);
                    })
                    ->leftJoin('pertanyaan as p', function ($join) use ($aspekKurikulum) {
                        $join->on('j.pertanyaan_id', '=', 'p.pertanyaan_id')
                            ->where('p.aspek_id', '=', $aspekKurikulum->aspek_id)
                            ->whereNull('p.deleted_at');
                    })
                    ->select(
                        'kr.kategori_id',
                        'kr.nama',
                        DB::raw('ROUND(AVG(CASE WHEN p.pertanyaan_id IS NOT NULL THEN j.skor END), 2) as rata'),
                        DB::raw('COUNT(DISTINCT CASE WHEN p.pertanyaan_id IS NOT NULL THEN j.partisipasi_id END) as total_responden')
                    )
                    ->groupBy('kr.kategori_id', 'kr.nama')
                    ->orderBy('kr.kategori_id')
                    ->get()
                : collect();

            return view('survei.dashboard.kurikulum', compact(
                'periode',
                'aspekKurikulum',
                'jumlahPertanyaan',
                'rataSkor',
                'ikmKurikulum',
                'jumlahJawaban',
                'jumlahResponden',
                'pertanyaanList',
                'skorPerKategori'
            ));
        }

        // Dashboard untuk role pengelola lainnya
        $jumlahPertanyaan = 0;
        $jumlahPartisipasi = 0;
        $jumlahJawaban = 0;

        if ($periode) {
            $jumlahPertanyaan = DB::table('pertanyaan')
                ->where('survei_id', $periode->survei_id)
                ->where('aktif', 1)
                ->whereNull('deleted_at')
                ->count();

            $jumlahPartisipasi = DB::table('partisipasi')
                ->where('survei_id', $periode->survei_id)
                ->count();

            $jumlahJawaban = DB::table('jawaban')
                ->where('survei_id', $periode->survei_id)
                ->count();
        }

        $aspek = class_exists(DataHasil::class)
            ? collect(DataHasil::untukRole((string) $role))
                ->filter(fn ($a) => $a['rata'] !== null)
                ->sortByDesc('rata')
                ->values()
            : collect();

        return view('survei.pengelola.index', [
            'role' => $role,
            'periode' => $periode,
            'jumlahPertanyaan' => $jumlahPertanyaan,
            'jumlahPartisipasi' => $jumlahPartisipasi,
            'jumlahJawaban' => $jumlahJawaban,
            'semester' => defined(DataHasil::class.'::SEMESTER') ? DataHasil::SEMESTER : null,
            'rataAll' => round((float) ($aspek->avg('rata') ?? 0), 2),
            'jumlahAspek' => $aspek->count(),
            'tertinggi' => $aspek->take(3),
            'terendah' => $aspek->reverse()->take(3)->values(),
            'lihatPartisipasi' => in_array($role, ['admin', 'kepsek', 'humas'], true),
            'partisipasi' => class_exists(DataHasil::class) ? DataHasil::partisipasi() : collect(),
            'total' => class_exists(DataHasil::class) ? DataHasil::partisipasiTotal() : 0,
        ]);
    }
}