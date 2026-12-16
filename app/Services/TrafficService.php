<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TrafficService
{
    public static function catatKunjungan(Request $request): void
    {
        $today = Carbon::today()->toDateString();

        if ($request->session()->get('traffic_recorded_date') === $today) {
            return;
        }

        try {
            if (! Schema::hasTable('pengunjung_harian')) {
                return;
            }

            $now = now();
            $exists = DB::table('pengunjung_harian')->where('tanggal', $today)->exists();

            if ($exists) {
                DB::table('pengunjung_harian')
                    ->where('tanggal', $today)
                    ->update([
                        'jumlah_kunjungan' => DB::raw('jumlah_kunjungan + 1'),
                        'updated_at' => $now,
                    ]);
            } else {
                DB::table('pengunjung_harian')->insert([
                    'tanggal' => $today,
                    'jumlah_kunjungan' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $request->session()->put('traffic_recorded_date', $today);
        } catch (\Throwable) {
            // Jangan gagalkan render beranda bila pencatatan trafik bermasalah.
        }
    }

    /**
     * Ambil data tren kunjungan 7 hari terakhir (termasuk hari ini).
     *
     * @return array{days: Collection, total7Hari: int, hariIni: int, maxVal: int}
     */
    public static function tren7Hari(): array
    {
        $start = Carbon::today()->subDays(6);
        $rows = collect();

        try {
            if (Schema::hasTable('pengunjung_harian')) {
                $rows = DB::table('pengunjung_harian')
                    ->where('tanggal', '>=', $start->toDateString())
                    ->pluck('jumlah_kunjungan', 'tanggal');
            }
        } catch (\Throwable) {
            $rows = collect();
        }

        $days = collect();
        $total7Hari = 0;
        $hariIni = 0;
        $todayStr = Carbon::today()->toDateString();

        for ($i = 0; $i < 7; $i++) {
            $date = $start->copy()->addDays($i);
            $key = $date->toDateString();
            $count = (int) ($rows[$key] ?? 0);
            $total7Hari += $count;
            if ($key === $todayStr) {
                $hariIni = $count;
            }
            $days->push((object) [
                'tanggal' => $key,
                'label' => $date->translatedFormat('D'),
                'jumlah' => $count,
            ]);
        }

        $maxVal = max(1, (int) $days->max('jumlah'));

        return [
            'days' => $days,
            'total7Hari' => $total7Hari,
            'hariIni' => $hariIni,
            'maxVal' => $maxVal,
        ];
    }
}
