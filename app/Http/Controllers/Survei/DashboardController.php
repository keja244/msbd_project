<?php

namespace App\Http\Controllers\Survei;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Survei\HasilController;
use App\Support\DataSurvei;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $role = $request->session()->get('survei.role');

        if ($role === 'kepala_ekskul') {
            return redirect()->route('survei.dashboard.ekskul.index');
        }

        if ($role === 'tata_usaha') {
            return redirect()->route('survei.dashboard.konten.guru.index');
        }

        $periode = DataSurvei::surveiAktif();

        // Dashboard khusus Sarpras (Skala 1 - 4)
        if ($role === 'sarpras') {
            $sumberPertanyaan = HasilController::sumberPertanyaanDivisi('sarpras') ?? 'pertanyaan';
            $sumberJawaban = HasilController::sumberJawabanDivisi('sarpras') ?? 'jawaban';

            $jumlahFasilitas = DB::table('sarana_prasarana')
                ->whereNull('deleted_at')
                ->count();

            $jumlahPertanyaan = 0;
            $rataSkor = 0;
            $ikmSarpras = 0;
            $jumlahJawaban = 0;

            if ($periode) {
                $jumlahPertanyaan = DB::table($sumberPertanyaan)
                    ->where('survei_id', $periode->survei_id)
                    ->where('aspek_id', 4)
                    ->where('aktif', 1)
                    ->whereNull('deleted_at')
                    ->count();

                $hasilSarpras = DB::table("{$sumberJawaban} as j")
                    ->join("{$sumberPertanyaan} as p", 'j.pertanyaan_id', '=', 'p.pertanyaan_id')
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
                ? DB::table($sumberPertanyaan)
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

        // HAK AKSES ASPEK (null = seluruh sekolah, array = aspek divisi)
        $aspekIdsAkses = HasilController::ambilAspekAkses();

        $terScope = $aspekIdsAkses !== null;

        $jumlahPertanyaan = 0;
        $jumlahPartisipasi = 0;
        $jumlahJawaban = 0;

        if ($periode) {
            $surveiId = $periode->survei_id;

            if (!$terScope) {
                $jumlahPertanyaan = DB::table('pertanyaan')
                    ->where('survei_id', $surveiId)
                    ->where('aktif', 1)
                    ->whereNull('deleted_at')
                    ->count();

                $jumlahPartisipasi = DB::table('partisipasi')
                    ->where('survei_id', $surveiId)
                    ->count();

                $jumlahJawaban = DB::table('jawaban')
                    ->where('survei_id', $surveiId)
                    ->count();
            } elseif (!empty($aspekIdsAkses)) {
                // Divisi: hanya data pada aspek tanggung jawabnya.
                // Sumber jawaban dan pertanyaan adalah view per aspek
                // (pembatasan di level database); filter aspek tetap
                // dipertahankan sebagai pertahanan tambahan.
                $sumberPertanyaan = HasilController::sumberPertanyaanDivisi($role) ?? 'pertanyaan';

                $jumlahPertanyaan = DB::table("{$sumberPertanyaan}")
                    ->where('survei_id', $surveiId)
                    ->where('aktif', 1)
                    ->whereNull('deleted_at')
                    ->whereIn('aspek_id', $aspekIdsAkses)
                    ->count();

                $sumberJawaban = HasilController::sumberJawabanDivisi($role) ?? 'jawaban';

                $agg = DB::table("{$sumberJawaban} as j")
                    ->join("{$sumberPertanyaan} as p", 'p.pertanyaan_id', '=', 'j.pertanyaan_id')
                    ->where('j.survei_id', $surveiId)
                    ->whereIn('p.aspek_id', $aspekIdsAkses)
                    ->selectRaw('COUNT(j.jawaban_id) as jumlah_jawaban, COUNT(DISTINCT j.partisipasi_id) as jumlah_partisipasi')
                    ->first();

                $jumlahPartisipasi = (int) $agg->jumlah_partisipasi;
                $jumlahJawaban = (int) $agg->jumlah_jawaban;
            }
            // Divisi tanpa aspek (array kosong): angka tetap 0.
        }

        // ===== RINGKASAN EKSEKUTIF =====
        // Rumus identik dengan halaman Hasil: rata-rata per pertanyaan,
        // lalu rata-rata aspek berbobot. Helper HasilController dipakai
        // ulang agar tidak ada rumus ganda; sumber data divisi tetap
        // view database sesuai role (dibaca helper dari session).
        $ringkasanEvaluasi = null;

        if ($periode) {
            $hasil = app(HasilController::class);

            $hasilAspek = $hasil->ambilRataAspek(
                $periode->survei_id,
                $aspekIdsAkses
            );

            // Periode sebelumnya berdasarkan tanggal mulai (konvensi
            // halaman Hasil), bukan ID survei.
            $periodeSebelumnya = \App\Models\Survei::daftarPeriode()
                ->sortBy('tanggal_mulai')
                ->filter(fn ($item) => $item->tanggal_mulai < $periode->tanggal_mulai)
                ->sortByDesc('tanggal_mulai')
                ->first();

            $aspekSebelumnya = $periodeSebelumnya
                ? $hasil->ambilRataAspek(
                    $periodeSebelumnya->survei_id,
                    $aspekIdsAkses
                )->keyBy('aspek_id')
                : collect();

            // Ambang arah perubahan sama dengan halaman Hasil: delta asli
            // > +0.05 meningkat, < -0.05 menurun, di antaranya stabil.
            $arahDari = function ($deltaAsli) {
                if ($deltaAsli === null) {
                    return null;
                }

                return $deltaAsli > 0.05
                    ? 'meningkat'
                    : ($deltaAsli < -0.05 ? 'menurun' : 'stabil');
            };

            $ringkasanAspek = $hasilAspek->map(function ($item) use ($aspekSebelumnya, $periode, $arahDari) {
                $rataSebelumnya = $aspekSebelumnya
                    ->get($item->aspek_id)?->rata;

                $deltaAsli = ($item->rata !== null && $rataSebelumnya !== null)
                    ? (float) $item->rata - (float) $rataSebelumnya
                    : null;

                return [
                    'aspekId' => (int) $item->aspek_id,
                    'nama' => $item->nama_aspek,
                    'bersama' => (bool) $item->bersama,
                    'rata' => $item->rata !== null ? (float) $item->rata : null,
                    'konversi' => $item->rata !== null
                        ? (float) $item->rata * (float) $periode->faktor_konversi
                        : null,
                    'delta' => $deltaAsli !== null ? round($deltaAsli, 2) : null,
                    'arah' => $arahDari($deltaAsli),
                ];
            })->values();

            $ikm = $hasil->hitungIkmDariHasil($hasilAspek);

            $ikmSebelumnya = $aspekSebelumnya->isNotEmpty()
                ? $hasil->hitungIkmDariHasil($aspekSebelumnya)
                : null;

            $deltaIkmAsli = $ikm !== null && $ikmSebelumnya !== null
                ? $ikm - $ikmSebelumnya
                : null;

            $ringkasanEvaluasi = [
                'periode' => $periode,
                'periodeSebelumnya' => $periodeSebelumnya,
                'ikm' => $ikm,
                'konversi' => $ikm !== null
                    ? $ikm * (float) $periode->faktor_konversi
                    : null,
                'deltaIkm' => $deltaIkmAsli !== null ? round($deltaIkmAsli, 2) : null,
                'arahIkm' => $arahDari($deltaIkmAsli),
                'aspek' => $ringkasanAspek,
            ];
        }

        return view('survei.pengelola.index', [
            'role' => $role,
            'periode' => $periode,
            'jumlahPertanyaan' => $jumlahPertanyaan,
            'jumlahPartisipasi' => $jumlahPartisipasi,
            'jumlahJawaban' => $jumlahJawaban,
            'terScope' => $terScope,
            'ringkasanEvaluasi' => $ringkasanEvaluasi,
        ]);
    }
}