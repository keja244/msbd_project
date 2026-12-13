<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SurveiRole
{
    /**
     * Pemetaan tunggal nama_role (DB) -> role session modul survei.
     * Dipakai AuthController saat login dan SurveiRole saat revalidasi.
     * Role Ekstrakurikuler (website sekolah) sengaja TIDAK dipetakan:
     * tidak memiliki akses ke modul survei.
     */
    public static function roleDariNamaRole(?string $namaRole): ?string
    {
        return match ($namaRole) {
            'Super Admin' => 'admin',
            'Kepala Sekolah' => 'kepsek',
            'Humas' => 'humas',
            'Sarpras' => 'sarpras',
            'Kesiswaan' => 'kesiswaan',
            'Kurikulum' => 'kurikulum',
            'Siswa' => 'siswa',
            'Guru dan Tendik' => 'guru_tendik',
            default => null,
        };
    }

    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $role = $request->session()->get('survei.role');

        if (! $role) {
            return redirect()->route('survei.welcome');
        }

        // Role tamu (responden eksternal tanpa akun) tidak punya record users.
        if ($role !== 'tamu' && ! $this->roleSessionValid($request, $role)) {
            $this->lupakanSession($request);

            return redirect()
                ->route('survei.welcome')
                ->withErrors(['survei' => 'Sesi tidak valid atau akun tidak lagi aktif. Silakan masuk kembali.']);
        }

        if (! in_array($role, $roles, true)) {
            abort(403, 'Role Anda tidak punya akses ke halaman ini.');
        }

        return $next($request);
    }

    /**
     * Cocokkan role pada session dengan role aktual di database:
     * akun harus ada, berstatus Aktif, tidak dihapus, dan pemetaan
     * nama_role -> role session harus menghasilkan role yang sama.
     */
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

    /**
     * Pemetaan guru/tendik berdasarkan bidang studi. Dipakai bersama oleh
     * AuthController dan middleware SurveiRole: bidang studi terisi berarti
     * guru, sedangkan bidang studi kosong berarti tendik.
     */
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

    private function lupakanSession(Request $request): void
    {
        $request->session()->forget([
            'survei.user_id',
            'survei.username',
            'survei.nama',
            'survei.kontak',
            'survei.role',
            'survei.kategori',
            'survei.jenis_responden_eksternal',
            'survei.responden.selesai',
            'survei.jawaban',
        ]);
    }
}
