<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SurveiRole
{
    /**
     * Daftar role pengelola sekolah & modul survei.
     *
     * @var array<int, string>
     */
    public const ROLE_PENGELOLA = [
        'admin',
        'kepsek',
        'humas',
        'sarpras',
        'kepala_ekskul',
        'kurikulum',
        'kesiswaan',
        'tata_usaha',
    ];

    /**
     * Pemetaan tunggal nama_role (DB) -> role session.
     * Dipakai AuthController, PengelolaAuthController, dan SurveiRole saat revalidasi.
     */
    public static function roleDariNamaRole(?string $namaRole): ?string
    {
        if (! is_string($namaRole) || trim($namaRole) === '') {
            return null;
        }

        $normalized = mb_strtolower(trim($namaRole));
        $normalized = preg_replace('/[\s\-]+/u', '_', $normalized) ?? $normalized;

        return match ($normalized) {
            'super_admin', 'superadmin', 'admin', 'administrator' => 'admin',
            'kepala_sekolah', 'kepsek' => 'kepsek',
            'humas', 'hubungan_masyarakat' => 'humas',
            'sarpras', 'sarana_prasarana', 'sarana_dan_prasarana' => 'sarpras',
            'kesiswaan', 'wakasek_kesiswaan', 'waka_kesiswaan' => 'kesiswaan',
            'kurikulum', 'wakasek_kurikulum', 'waka_kurikulum' => 'kurikulum',
            'ekstrakurikuler', 'ekstrakulikuler', 'ekskul', 'kepala_ekskul', 'kepala_ekstrakurikuler', 'kepala_ekstrakulikuler', 'pembina_ekskul' => 'kepala_ekskul',
            'tata_usaha', 'tatausaha', 'tu', 'staff_tu', 'staf_tu' => 'tata_usaha',
            'siswa' => 'siswa',
            'guru_dan_tendik', 'guru_tendik' => 'guru_tendik',
            default => null,
        };
    }

    public static function adalahRolePengelola(?string $role): bool
    {
        return $role !== null && in_array($role, self::ROLE_PENGELOLA, true);
    }

    public static function sesiPengelolaKedaluwarsa(Request $request): bool
    {
        $authAt = $request->session()->get('survei.auth_at');
        $lastActivity = $request->session()->get('survei.last_activity');

        if (! is_numeric($authAt) || ! is_numeric($lastActivity)) {
            return true;
        }

        $now = now()->timestamp;
        $idleTimeout = max(60, (int) config('session.lifetime', 120) * 60);
        $maxLifetime = max($idleTimeout, 8 * 3600);

        return ($now - (int) $lastActivity) > $idleTimeout
            || ($now - (int) $authAt) > $maxLifetime;
    }

    public static function perbaruiAktivitasSesi(Request $request): void
    {
        $request->session()->put('survei.last_activity', now()->timestamp);
    }

    public static function bersihkanSession(Request $request): void
    {
        $keys = array_filter(
            array_keys($request->session()->all()),
            static fn (string $key): bool => str_starts_with($key, 'survei.')
        );

        if ($keys !== []) {
            $request->session()->forget($keys);
        }
    }

    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $role = $request->session()->get('survei.role');

        if (! $role) {
            return redirect()->route('survei.welcome');
        }

        $dariPortalPengelola = $request->session()->get('survei.portal') === 'pengelola';

        if (
            $role !== 'tamu'
            && $request->session()->hasAny(['survei.auth_at', 'survei.last_activity'])
            && self::sesiPengelolaKedaluwarsa($request)
        ) {
            self::bersihkanSession($request);

            return redirect()
                ->route($dariPortalPengelola ? 'pengelola.login' : 'survei.welcome')
                ->withErrors(['survei' => 'Sesi Anda telah berakhir karena tidak ada aktivitas. Silakan masuk kembali.']);
        }

        if ($role !== 'tamu' && ! $this->roleSessionValid($request, $role)) {
            self::bersihkanSession($request);

            return redirect()
                ->route($dariPortalPengelola ? 'pengelola.login' : 'survei.welcome')
                ->withErrors(['survei' => 'Sesi tidak valid atau akun tidak lagi aktif. Silakan masuk kembali.']);
        }

        if (! in_array($role, $roles, true)) {
            abort(403, 'Role Anda tidak punya akses ke halaman ini.');
        }

        if ($role !== 'tamu' && $request->session()->has('survei.last_activity')) {
            self::perbaruiAktivitasSesi($request);
        }

        return $next($request);
    }

    private function roleSessionValid(Request $request, string $role): bool
    {
        $userId = $request->session()->get('survei.user_id');
        if (! is_numeric($userId)) {
            return false;
        }

        $user = DB::connection('mysql_auth')
            ->table('users')
            ->join('roles', 'roles.role_id', '=', 'users.role_id')
            ->where('users.user_id', (int) $userId)
            ->where('users.status', 'Aktif')
            ->whereNull('users.deleted_at')
            ->select('users.user_id', 'roles.nama_role')
            ->first();

        if (! $user) {
            return false;
        }

        $expected = self::roleDariNamaRole($user->nama_role);

        if ($expected === 'guru_tendik') {
            $expected = self::roleGuruTendik((int) $user->user_id);
        }

        return $expected !== null && $expected === $role;
    }

    public static function roleGuruTendik(int $userId): ?string
    {
        $guruTendik = DB::connection('mysql_auth')
            ->table('guru_tendik')
            ->where('user_id', $userId)
            ->whereNull('deleted_at')
            ->select('bidang_studi')
            ->first();

        if (! $guruTendik) {
            return null;
        }

        return trim((string) $guruTendik->bidang_studi) === '' ? 'tendik' : 'guru';
    }
}   