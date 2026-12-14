<?php

namespace App\Http\Controllers;

use App\Models\KalenderAkademik;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KalenderController extends Controller
{
    public function bulanan()
    {
        return view('akademik.kalender', ['events' => $this->events()]);
    }

    public function tahunan()
    {
        return view('akademik.kalender-tahunan', ['events' => $this->events()]);
    }

    private function events(): array
    {
        if (Schema::hasTable('kalender_akademik')) {
            $rows = KalenderAkademik::query()
                ->orderBy('tanggal_mulai')
                ->get();

            if ($rows->isNotEmpty()) {
                return $rows->map(function (KalenderAkademik $e): array {
                    $mulai = $e->tanggal_mulai?->format('Y-m-d');
                    $selesai = $e->tanggal_selesai?->format('Y-m-d');

                    return array_filter([
                        'tanggal' => $mulai,
                        'sampai' => ($selesai && $selesai !== $mulai) ? $selesai : null,
                        'judul' => $e->judul,
                        'kategori' => strtolower($e->kategori),
                    ], fn ($v) => $v !== null);
                })->all();
            }
        }

        if (Schema::hasTable('kalender_kegiatan')) {
            return DB::table('kalender_kegiatan')
                ->whereNull('deleted_at')
                ->orderBy('tanggal_mulai')
                ->get()
                ->map(function ($e): array {
                    $kat = match (strtolower((string) $e->kategori)) {
                        'ujian' => 'ujian',
                        'libur' => 'libur',
                        'kesiswaan', 'kegiatan' => 'kegiatan',
                        default => 'akademik',
                    };

                    return array_filter([
                        'tanggal' => $e->tanggal_mulai,
                        'sampai' => ($e->tanggal_selesai && $e->tanggal_selesai !== $e->tanggal_mulai) ? $e->tanggal_selesai : null,
                        'judul' => $e->judul,
                        'kategori' => $kat,
                    ], fn ($v) => $v !== null);
                })
                ->all();
        }

        return [];
    }
}
