<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PrestasiStatistik
{
    /**
     * Mengambil ringkasan statistik prestasi otomatis dari Database View
     * `v_ringkasan_prestasi_sekolah` (dengan fallback aman untuk SQLite/uji).
     */
    public static function ringkasan(): object
    {
        $default = (object) [
            'total_prestasi' => 0,
            'total_internasional' => 0,
            'total_nasional' => 0,
            'total_provinsi' => 0,
            'total_kabupaten' => 0,
            'total_prestasi_ekskul' => 0,
            'total_prestasi_akademik' => 0,
            'tahun_terbaru' => (int) date('Y'),
            'total_siswa_berprestasi' => 0,
        ];

        if (! Schema::hasTable('prestasi')) {
            return $default;
        }

        if (DB::getDriverName() === 'mysql') {
            try {
                $row = DB::table('v_ringkasan_prestasi_sekolah')->first();
                if ($row) {
                    return (object) [
                        'total_prestasi' => (int) ($row->total_prestasi ?? 0),
                        'total_internasional' => (int) ($row->total_internasional ?? 0),
                        'total_nasional' => (int) ($row->total_nasional ?? 0),
                        'total_provinsi' => (int) ($row->total_provinsi ?? 0),
                        'total_kabupaten' => (int) ($row->total_kabupaten ?? 0),
                        'total_prestasi_ekskul' => (int) ($row->total_prestasi_ekskul ?? 0),
                        'total_prestasi_akademik' => (int) ($row->total_prestasi_akademik ?? 0),
                        'tahun_terbaru' => (int) ($row->tahun_terbaru ?? date('Y')),
                        'total_siswa_berprestasi' => (int) ($row->total_siswa_berprestasi ?? 0),
                    ];
                }
            } catch (\Throwable) {
                // Fallback ke query builder jika view belum dimigrasi
            }
        }

        $rows = DB::table('prestasi')->whereNull('deleted_at')->get();
        if ($rows->isEmpty()) {
            return $default;
        }

        $totalSiswa = Schema::hasTable('prestasi_siswa')
            ? (int) DB::table('prestasi_siswa as ps')
                ->join('prestasi as p', 'p.prestasi_id', '=', 'ps.prestasi_id')
                ->whereNull('p.deleted_at')
                ->distinct('ps.siswa_id')
                ->count('ps.siswa_id')
            : 0;

        return (object) [
            'total_prestasi' => $rows->count(),
            'total_internasional' => $rows->where('tingkat', 'Internasional')->count(),
            'total_nasional' => $rows->where('tingkat', 'Nasional')->count(),
            'total_provinsi' => $rows->where('tingkat', 'Provinsi')->count(),
            'total_kabupaten' => $rows->where('tingkat', 'Kabupaten')->count(),
            'total_prestasi_ekskul' => $rows->whereNotNull('ekskul_id')->count(),
            'total_prestasi_akademik' => $rows->whereNull('ekskul_id')->count(),
            'tahun_terbaru' => (int) ($rows->max('tahun') ?? date('Y')),
            'total_siswa_berprestasi' => $totalSiswa,
        ];
    }

    /**
     * Mengambil statistik prestasi per tahun dan tingkat dari Database View
     * `v_statistik_prestasi_tahunan`.
     */
    public static function perTahun(): Collection
    {
        if (! Schema::hasTable('prestasi')) {
            return collect();
        }

        if (DB::getDriverName() === 'mysql') {
            try {
                return DB::table('v_statistik_prestasi_tahunan')
                    ->orderByDesc('tahun')
                    ->get();
            } catch (\Throwable) {
                // Fallback ke query builder
            }
        }

        return DB::table('prestasi')
            ->whereNull('deleted_at')
            ->selectRaw("tahun, tingkat, COUNT(prestasi_id) as jumlah_prestasi,
                SUM(CASE WHEN ekskul_id IS NOT NULL THEN 1 ELSE 0 END) as jumlah_ekskul,
                SUM(CASE WHEN ekskul_id IS NULL THEN 1 ELSE 0 END) as jumlah_non_ekskul,
                SUM(CASE tingkat WHEN 'Internasional' THEN 100 WHEN 'Nasional' THEN 75 WHEN 'Provinsi' THEN 50 WHEN 'Kabupaten' THEN 25 ELSE 10 END) as total_poin_prestasi")
            ->groupBy('tahun', 'tingkat')
            ->orderByDesc('tahun')
            ->get();
    }
}
