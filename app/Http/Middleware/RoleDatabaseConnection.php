<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Menukar koneksi database default selama request role divisi berlangsung:
 * sarpras -> mysql_sarpras, kesiswaan -> mysql_kesiswaan,
 * kurikulum -> mysql_kurikulum.
 *
 * Ketentuan pemakaian:
 * - HANYA dipasang pada grup route divisi, sebagai middleware KEDUA
 *   setelah SurveiRole (SurveiRole memvalidasi role memakai koneksi
 *   mysql_auth secara eksplisit, sehingga tidak terpengaruh perpindahan
 *   koneksi ini).
 * - TIDAK melakukan autentikasi atau validasi role; itu tugas SurveiRole.
 *   Middleware ini tidak menerima parameter; role dibaca dari session
 *   survei.role.
 * - Role di luar tiga divisi (admin, kepsek, humas, dst.) MELEWATI
 *   middleware ini tanpa perubahan koneksi dan tetap memakai mysql_auth.
 *   Grup route dashboard/hasil dan pertanyaan dipakai bersama oleh
 *   admin/kepsek/humas, sehingga role non-divisi harus lolos tanpa
 *   perpindahan koneksi.
 * - Default connection dipulihkan ke mysql_auth melalui try/finally, juga
 *   ketika controller melempar exception; koneksi divisi di-purge agar
 *   PDO tidak tertinggal terbuka.
 * - Sengaja tidak dipasang global; login, responden, dan route publik
 *   tidak pernah memakai koneksi divisi.
 */
class RoleDatabaseConnection
{
    /**
     * Koneksi yang selalu dipulihkan setelah request divisi berakhir.
     */
    public const KONEKSI_AUTH = 'mysql_auth';

    /**
     * Pemetaan tunggal role divisi -> nama koneksi. Role di luar daftar
     * ini tidak pernah memindahkan koneksi default.
     */
    private const PEMETAAN = [
        'sarpras' => 'mysql_sarpras',
        'kesiswaan' => 'mysql_kesiswaan',
        'kurikulum' => 'mysql_kurikulum',
    ];

    public function handle(Request $request, Closure $next)
    {
        $role = $request->session()->get('survei.role');

        $koneksiDivisi = self::PEMETAAN[$role] ?? null;

        if ($koneksiDivisi === null) {
            return $next($request);
        }

        $db = app('db');

        $db->setDefaultConnection($koneksiDivisi);

        try {
            return $next($request);
        } finally {
            $db->purge($koneksiDivisi);
            $db->setDefaultConnection(self::KONEKSI_AUTH);
        }
    }
}
