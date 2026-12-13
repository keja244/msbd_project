<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class DataSurvei
{
    private static function kategoriId(string $kategori): ?int
    {
        return match ($kategori) {
            '1', 'siswa' => 1,
            '2', 'guru', 'tendik' => 2,
            '3', 'masyarakat', 'orang_tua', 'tamu' => 3,
            default => null,
        };
    }

    // Sumber tunggal pemilihan survei aktif: berstatus Aktif, belum
    // dihapus, dan hari ini berada dalam rentang periode (inklusif).
    // Bila lebih dari satu memenuhi, urut tanggal_mulai terbaru lalu
    // survei_id terbesar agar hasil deterministik.
    public static function surveiAktif(): ?object
    {
        $tanggal = now()->toDateString();

        return DB::table('survei')
            ->where('status', 'Aktif')
            ->whereNull('deleted_at')
            ->whereDate('tanggal_mulai', '<=', $tanggal)
            ->whereDate('tanggal_selesai', '>=', $tanggal)
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('survei_id')
            ->first();
    }

    public static function pertanyaan(
        string $kategori,
        ?int $surveiId = null,
        ?string $targetRespondenKode = null
    ): array {
        $kategoriId = self::kategoriId($kategori);

        if (!$kategoriId) {
            return [];
        }

        if (
            $targetRespondenKode !== null &&
            ! in_array($targetRespondenKode, [
                'siswa',
                'guru',
                'tendik',
                'orang_tua_wali',
                'masyarakat',
            ], true)
        ) {
            return [];
        }

        if ($surveiId === null) {
            $survei = self::surveiAktif();
            $surveiId = $survei?->survei_id;
        }

        if (!$surveiId) {
            return [];
        }

        $data = DB::table('aspek_kategori as ak')
            ->join('aspek as a', 'a.aspek_id', '=', 'ak.aspek_id')
            ->join('pertanyaan as p', function ($join) use ($surveiId) {
                $join->on('p.aspek_id', '=', 'a.aspek_id')
                    ->where('p.survei_id', '=', $surveiId);
            })
            ->where('ak.survei_id', $surveiId)
            ->whereNull('p.deleted_at')
            ->where('p.aktif', 1)
            ->when(
                $targetRespondenKode === null,
                fn ($query) => $query->where(function ($query) use ($kategoriId) {
                    $query->whereNull('ak.kategori_id')
                        ->orWhere('ak.kategori_id', $kategoriId);
                }),
                function ($query) use ($targetRespondenKode, $kategoriId) {
                    $query->where(function ($query) use ($targetRespondenKode, $kategoriId) {
                        $query->whereExists(function ($targetQuery) use ($targetRespondenKode) {
                            $targetQuery->selectRaw('1')
                                ->from('pertanyaan_target_responden as ptr')
                                ->join(
                                    'target_responden as tr',
                                    'tr.target_responden_id',
                                    '=',
                                    'ptr.target_responden_id'
                                )
                                ->whereColumn('ptr.pertanyaan_id', 'p.pertanyaan_id')
                                ->where('tr.kode', $targetRespondenKode);
                        })->orWhere(function ($legacyQuery) use ($kategoriId) {
                            $legacyQuery->whereNotExists(function ($targetQuery) {
                                $targetQuery->selectRaw('1')
                                    ->from('pertanyaan_target_responden as ptr')
                                    ->whereColumn('ptr.pertanyaan_id', 'p.pertanyaan_id');
                            })->where(function ($kategoriQuery) use ($kategoriId) {
                                $kategoriQuery->whereNull('ak.kategori_id')
                                    ->orWhere('ak.kategori_id', $kategoriId);
                            });
                        });
                    });
                }
            )
            ->select(
                'a.aspek_id',
                'a.nama_aspek',
                'p.pertanyaan_id',
                'p.teks_pertanyaan',
                'p.jenis',
                'p.urutan'
            )
            ->distinct()
            ->orderBy('a.aspek_id')
            ->orderBy('p.urutan')
            ->orderBy('p.pertanyaan_id')
            ->get();

        // Opsi jawaban untuk pertanyaan Pilihan, dikelompokkan per pertanyaan
        // agar setiap opsi pasti milik pertanyaannya sendiri.
        $idPilihan = $data
            ->where('jenis', 'Pilihan')
            ->pluck('pertanyaan_id')
            ->unique()
            ->values();

        $opsiPerPertanyaan = $idPilihan->isNotEmpty()
            ? DB::table('pertanyaan_opsi')
                ->whereIn('pertanyaan_id', $idPilihan)
                ->orderBy('urutan')
                ->orderBy('opsi_id')
                ->get()
                ->groupBy('pertanyaan_id')
            : collect();

        return $data
            ->groupBy('aspek_id')
            ->map(function ($items) use ($opsiPerPertanyaan) {
                return [
                    'aspek_id' => (int) $items->first()->aspek_id,
                    'aspek' => $items->first()->nama_aspek,
                    'pertanyaan' => $items->map(function ($item) use ($opsiPerPertanyaan) {
                        $opsi = $opsiPerPertanyaan->get($item->pertanyaan_id);

                        return [
                            'id' => $item->pertanyaan_id,
                            'teks' => $item->teks_pertanyaan,
                            'jenis' => $item->jenis,
                            'opsi' => $opsi
                                ? $opsi->map(fn ($o) => [
                                    'opsi_id' => (int) $o->opsi_id,
                                    'teks' => $o->teks_opsi,
                                ])->values()->all()
                                : [],
                        ];
                    })->values()->all(),
                ];
            })
            ->values()
            ->all();
    }

    public static function semuaId(string $kategori, ?int $surveiId = null): array
    {
        return collect(self::pertanyaan($kategori, $surveiId))
            ->pluck('pertanyaan')
            ->flatten(1)
            ->pluck('id')
            ->all();
    }
}
