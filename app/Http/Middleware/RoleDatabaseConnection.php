<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Menukar koneksi database default selama request role survei berlangsung:
 * - Pengelola Sekolah (Tahap 6B-1): admin -> mysql_super_admin,
 *   humas -> mysql_humas.
 * - Eksekutif read-only (Tahap 6A): kepsek -> mysql_kepsek.
 * - Divisi: sarpras -> mysql_sarpras, kesiswaan -> mysql_kesiswaan,
 *   kurikulum -> mysql_kurikulum.
 * - Responden (Tahap 6A): siswa -> mysql_siswa, guru/tendik -> mysql_guru,
 *   tamu -> mysql_guest.
 *
 * Ketentuan pemakaian:
 * - HANYA dipasang pada grup route survei yang terlindungi, sebagai
 *   middleware KEDUA setelah SurveiRole (SurveiRole memvalidasi role memakai
 *   koneksi mysql_auth secara eksplisit, sehingga tidak terpengaruh
 *   perpindahan koneksi ini).
 * - TIDAK melakukan autentikasi atau validasi role; itu tugas SurveiRole.
 * - Default connection dipulihkan ke koneksi sebelumnya ($koneksiSebelumnya)
 *   melalui try/finally, baik saat request sukses maupun saat terjadi
 *   exception; koneksi role di-purge agar PDO tidak tertinggal terbuka.
 * - Sengaja tidak dipasang global; login, logout, dan route publik tetap
 *   memakai koneksi default.
 */
class RoleDatabaseConnection
{
    /**
     * Pemetaan seluruh role survei -> nama koneksi khusus role.
     * Role di luar daftar ini melewati middleware tanpa perubahan koneksi.
     */
    private const PEMETAAN = [
        'admin' => 'mysql_super_admin',
        'humas' => 'mysql_humas',
        'kepsek' => 'mysql_kepsek',
        'sarpras' => 'mysql_sarpras',
        'kesiswaan' => 'mysql_kesiswaan',
        'kurikulum' => 'mysql_kurikulum',
        'kepala_ekskul' => 'mysql_ekskul',
        'tata_usaha' => 'mysql_tata_usaha',
        'siswa' => 'mysql_siswa',
        'guru' => 'mysql_guru',
        'tendik' => 'mysql_guru',
        'tamu' => 'mysql_guest',
    ];

    public function handle(Request $request, Closure $next)
    {
        $role = $request->session()->get('survei.role');

        $koneksiRole = self::PEMETAAN[$role] ?? null;

        if ($koneksiRole === null) {
            return $next($request);
        }

        $db = app('db');
        $koneksiSebelumnya = $db->getDefaultConnection();

        // Pada environment SQLite (testing), pertahankan koneksi default agar test tetap kompatibel.
        if ($koneksiSebelumnya === 'sqlite' || ! config("database.connections.{$koneksiRole}.username")) {
            return $next($request);
        }

        // Uji koneksi role terlebih dahulu (mis. jika MySQL 8.4+ tidak memuat mysql_native_password
        // atau user role belum di-provision, fallback aman ke koneksi default agar tidak 500).
        try {
            $db->connection($koneksiRole)->getPdo();
        } catch (\Throwable) {
            $db->purge($koneksiRole);

            return $next($request);
        }

        $db->setDefaultConnection($koneksiRole);

        try {
            return $next($request);
        } finally {
            $db->purge($koneksiRole);
            $db->setDefaultConnection($koneksiSebelumnya);
        }
    }
}
