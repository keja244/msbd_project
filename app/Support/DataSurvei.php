<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class DataSurvei
{
    public static function kategoriId(string $kategori): ?int
    {
        return match ($kategori) {
            '1', 'siswa' => 1,
            '2', 'guru', 'tendik' => 2,
            '3', 'masyarakat', 'orang_tua', 'tamu' => 3,
            default => null,
        };
    }

    public static function pertanyaan(string $kategori): array
    {
        $kategoriId = self::kategoriId($kategori);

        if (! $kategoriId) {
            return [];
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
            return [];
        }

        $data = DB::table('pertanyaan as p')
            ->join('pertanyaan_kategori as pk', 'pk.pertanyaan_id', '=', 'p.pertanyaan_id')
            ->join('aspek as a', 'a.aspek_id', '=', 'p.aspek_id')
            ->where('p.survei_id', $survei->survei_id)
            ->where('pk.kategori_id', $kategoriId)
            ->whereIn('p.jenis', ['Skala', 'Pilihan', 'Esai'])
            ->where('p.aktif', 1)
            ->whereNull('p.deleted_at')
            ->select(
                'a.aspek_id',
                'a.nama_aspek',
                'p.pertanyaan_id',
                'p.teks_pertanyaan',
                'p.jenis',
                'p.urutan'
            )
            ->orderBy('p.urutan')
            ->orderBy('p.pertanyaan_id')
            ->get();

        if ($data->isEmpty()) {
            return [];
        }

        $pilihanIds = $data->where('jenis', 'Pilihan')->pluck('pertanyaan_id')->all();

        $opsiMap = ! empty($pilihanIds)
            ? DB::table('pertanyaan_opsi')
                ->whereIn('pertanyaan_id', $pilihanIds)
                ->orderBy('urutan')
                ->get()
                ->groupBy('pertanyaan_id')
            : collect();

        return $data
            ->groupBy('aspek_id')
            ->map(function ($items) use ($opsiMap) {
                return [
                    'aspek' => $items->first()->nama_aspek,
                    'pertanyaan' => $items->map(function ($item) use ($opsiMap) {
                        $opsi = ($opsiMap->get($item->pertanyaan_id) ?? collect())
                            ->map(fn ($o) => [
                                'id' => $o->opsi_id,
                                'teks' => $o->teks_opsi,
                            ])
                            ->values()
                            ->all();

                        return [
                            'id' => $item->pertanyaan_id,
                            'teks' => $item->teks_pertanyaan,
                            'jenis' => $item->jenis,
                            'opsi' => $opsi,
                        ];
                    })->values()->all(),
                ];
            })
            ->values()
            ->all();
    }

    public static function semuaId(string $kategori): array
    {
        return collect(self::pertanyaan($kategori))
            ->pluck('pertanyaan')
            ->flatten(1)
            ->pluck('id')
            ->all();
    }
}