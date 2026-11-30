<?php

namespace App\Http\Controllers\Survei;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HasilController extends Controller
{
    public function index(Request $request)
    {
        $role = $request->session()->get('survei.role');

        $periode = DB::table('survei')
            ->where('status', 'Aktif')
            ->whereNull('deleted_at')
            ->orderByDesc('survei_id')
            ->first();

        $targetAspekId = match ($role) {
            'sarpras'   => DB::table('aspek')->where('nama_aspek', 'like', '%Sarana%')->value('aspek_id') ?? 4,
            'kesiswaan' => DB::table('aspek')->where('nama_aspek', 'like', '%Kesiswaan%')->value('aspek_id'),
            'kurikulum' => DB::table('aspek')->where('nama_aspek', 'like', '%Kurikulum%')->value('aspek_id'),
            default     => null,
        };

        $aspek = collect();
        $pertanyaanDivisi = collect();
        $saranDivisi = collect();

        if ($periode) {
            $query = DB::table('aspek as a')
                ->join('pertanyaan as p', 'p.aspek_id', '=', 'a.aspek_id')
                ->leftJoin('jawaban as j', function ($join) use ($periode) {
                    $join->on('j.pertanyaan_id', '=', 'p.pertanyaan_id')
                        ->where('j.survei_id', '=', $periode->survei_id)
                        ->whereNotNull('j.skor')
                        ->whereBetween('j.skor', [1, 4]);
                })
                ->where('p.survei_id', $periode->survei_id)
                ->where('p.jenis', 'Skala')
                ->where('p.aktif', 1)
                ->whereNull('p.deleted_at');

            if ($targetAspekId) {
                $query->where('a.aspek_id', $targetAspekId);
            }

            $aspek = $query->select(
                'a.aspek_id',
                'a.nama_aspek',
                'a.bersama',
                DB::raw('ROUND(AVG(j.skor), 2) as rata'),
                DB::raw('ROUND(AVG(j.skor) * 25, 2) as ikm'),
                DB::raw('COUNT(j.jawaban_id) as jumlah_jawaban')
            )
                ->groupBy('a.aspek_id', 'a.nama_aspek', 'a.bersama')
                ->orderBy('a.aspek_id')
                ->get()
                ->map(function ($item) {
                    return [
                        'aspek_id' => $item->aspek_id,
                        'nama' => $item->nama_aspek,
                        'bersama' => $item->bersama,
                        'rata' => $item->rata,
                        'ikm' => $item->ikm,
                        'jumlah_jawaban' => $item->jumlah_jawaban,
                        'delta' => null,
                        'slug' => $item->aspek_id,
                    ];
                });

            // Detail per butir pertanyaan & kritik saran untuk role divisi (Sarpras, Kesiswaan, Kurikulum)
            if (in_array($role, ['sarpras', 'kesiswaan', 'kurikulum'], true) && $targetAspekId) {
                $pertanyaanDivisi = DB::table('pertanyaan as p')
                    ->leftJoin('jawaban as j', function ($join) use ($periode) {
                        $join->on('j.pertanyaan_id', '=', 'p.pertanyaan_id')
                            ->where('j.survei_id', '=', $periode->survei_id)
                            ->whereNotNull('j.skor')
                            ->whereBetween('j.skor', [1, 4]);
                    })
                    ->where('p.survei_id', $periode->survei_id)
                    ->where('p.aspek_id', $targetAspekId)
                    ->where('p.jenis', 'Skala')
                    ->whereNull('p.deleted_at')
                    ->select(
                        'p.pertanyaan_id',
                        'p.teks_pertanyaan',
                        'p.urutan',
                        'p.aktif',
                        DB::raw('ROUND(AVG(j.skor), 2) as rata'),
                        DB::raw('COUNT(j.jawaban_id) as total_respon')
                    )
                    ->groupBy('p.pertanyaan_id', 'p.teks_pertanyaan', 'p.urutan', 'p.aktif')
                    ->orderBy('p.urutan')
                    ->get();

                $saranDivisi = DB::table('jawaban as j')
                    ->join('pertanyaan as p', 'j.pertanyaan_id', '=', 'p.pertanyaan_id')
                    ->join('kategori_responden as kr', 'j.kategori_id', '=', 'kr.kategori_id')
                    ->where('j.survei_id', $periode->survei_id)
                    ->where('p.aspek_id', $targetAspekId)
                    ->whereNotNull('j.isian')
                    ->where('j.isian', '!=', '')
                    ->select(
                        'j.jawaban_id',
                        'kr.nama as kategori_responden',
                        'p.teks_pertanyaan',
                        'j.isian as saran',
                        'j.partisipasi_id'
                    )
                    ->orderByDesc('j.jawaban_id')
                    ->take(10)
                    ->get();
            }
        }

        return view('survei.pengelola.hasil', [
            'role' => $role,
            'periode' => $periode,
            'semester' => $periode
                ? $periode->tahun_ajaran.' · Semester '.$periode->semester
                : null,
            'aspek' => $aspek,
            'pertanyaanDivisi' => $pertanyaanDivisi,
            'saranDivisi' => $saranDivisi,
            'pertanyaanSarpras' => $pertanyaanDivisi,
            'saranSarpras' => $saranDivisi,
            'rinci' => false,
            'kategori' => [],
        ]);
    }
}