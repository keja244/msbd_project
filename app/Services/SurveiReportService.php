<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SurveiReportService
{
    private const SUMBER_DALAM = [
        'sarpras' => [
            'jawaban' => 'v_jawaban_sarpras',
            'pertanyaan' => 'v_pertanyaan_sarpras',
        ],
        'kesiswaan' => [
            'jawaban' => 'v_jawaban_kesiswaan',
            'pertanyaan' => 'v_pertanyaan_kesiswaan',
        ],
        'kurikulum' => [
            'jawaban' => 'v_jawaban_kurikulum',
            'pertanyaan' => 'v_pertanyaan_kurikulum',
        ],
        'admin' => [
            'jawaban' => 'jawaban',
            'pertanyaan' => 'pertanyaan',
        ],
        'humas' => [
            'jawaban' => 'jawaban',
            'pertanyaan' => 'pertanyaan',
        ],
        'kepsek' => [
            'jawaban' => 'jawaban',
            'pertanyaan' => 'pertanyaan',
        ],
    ];

    public function ambilRataAspek(
        $surveiId,
        $aspekIdsAkses = null,
        ?string $roleValidasiController = null
    ) {
        $sumber = $this->resolverSumber($roleValidasiController);
        $sumberJawaban = $sumber['jawaban'];
        $sumberPertanyaan = $sumber['pertanyaan'];

        $rataPertanyaan = DB::table("{$sumberPertanyaan} as p")
            ->leftJoin("{$sumberJawaban} as j", function ($join) use ($surveiId) {
                $join->on('j.pertanyaan_id', '=', 'p.pertanyaan_id')
                    ->where('j.survei_id', '=', $surveiId)
                    ->whereNotNull('j.skor');
            })
            ->where('p.survei_id', $surveiId)
            ->where('p.jenis', 'Skala')
            ->where('p.aktif', 1)
            ->whereNull('p.deleted_at');

        if ($aspekIdsAkses !== null) {
            if (empty($aspekIdsAkses)) {
                return collect();
            }

            $rataPertanyaan->whereIn(
                'p.aspek_id',
                $aspekIdsAkses
            );
        }

        $rataPertanyaan = $rataPertanyaan
            ->select(
                'p.pertanyaan_id',
                'p.aspek_id',
                DB::raw('AVG(j.skor) as rata_pertanyaan')
            )
            ->groupBy('p.pertanyaan_id', 'p.aspek_id');

        return DB::query()
            ->fromSub($rataPertanyaan, 'rp')
            ->join('aspek as a', 'a.aspek_id', '=', 'rp.aspek_id')
            ->select(
                'a.aspek_id',
                'a.nama_aspek',
                'a.bersama',
                'a.bobot',
                DB::raw('ROUND(AVG(rp.rata_pertanyaan), 4) as rata')
            )
            ->groupBy(
                'a.aspek_id',
                'a.nama_aspek',
                'a.bersama',
                'a.bobot'
            )
            ->orderBy('a.aspek_id')
            ->get();
    }

    public function ambilRataPertanyaan(
        $surveiId,
        $aspekIdsAkses,
        string $roleValidasiController
    ): Collection {
        $sumber = $this->resolverSumber($roleValidasiController);
        $sumberJawaban = $sumber['jawaban'];
        $sumberPertanyaan = $sumber['pertanyaan'];

        $query = DB::table("{$sumberPertanyaan} as p")
            ->join('aspek as a', 'a.aspek_id', '=', 'p.aspek_id')
            ->leftJoin("{$sumberJawaban} as j", function ($join) use ($surveiId) {
                $join->on('j.pertanyaan_id', '=', 'p.pertanyaan_id')
                    ->where('j.survei_id', '=', $surveiId)
                    ->whereNotNull('j.skor');
            })
            ->where('p.survei_id', $surveiId)
            ->where('p.jenis', 'Skala')
            ->where('p.aktif', 1)
            ->whereNull('p.deleted_at');

        if ($aspekIdsAkses !== null) {
            if (empty($aspekIdsAkses)) {
                return collect();
            }

            $query->whereIn('p.aspek_id', $aspekIdsAkses);
        }

        return $query
            ->groupBy(
                'p.pertanyaan_id',
                'p.teks_pertanyaan',
                'p.aspek_id',
                'a.nama_aspek',
                'p.urutan'
            )
            ->orderBy('p.aspek_id')
            ->orderBy('p.urutan')
            ->select(
                'p.pertanyaan_id',
                'p.teks_pertanyaan',
                'p.aspek_id',
                'a.nama_aspek',
                'p.urutan',
                DB::raw('COUNT(j.jawaban_id) as jumlah_jawaban'),
                DB::raw('COUNT(DISTINCT j.partisipasi_id) as jumlah_responden'),
                DB::raw('AVG(j.skor) as rata')
            )
            ->get();
    }

    public function hitungIkmDariHasil($aspek): ?float
    {
        $totalBobot = 0;
        $jumlah = 0;

        foreach ($aspek as $item) {
            $rata = is_array($item) ? $item['rata'] : $item->rata;
            $bobot = is_array($item) ? $item['bobot'] : $item->bobot;

            if ($rata === null) {
                continue;
            }

            $totalBobot += $bobot;
            $jumlah += $rata * $bobot;
        }

        return $totalBobot > 0 ? $jumlah / $totalBobot : null;
    }

    public function resolverSumber(?string $roleValidasiController): array
    {
        if ($roleValidasiController === null ||
            ! isset(self::SUMBER_DALAM[$roleValidasiController])) {
            throw new InvalidArgumentException(
                'Role atau scope tidak dapat ditentukan.'
            );
        }

        return self::SUMBER_DALAM[$roleValidasiController];
    }
}

