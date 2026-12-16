<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Middleware\SurveiRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PengelolaAuthController extends Controller
{
    /**
     * Daftar role pengelola yang diizinkan masuk melalui login footer.
     *
     * @var array<int, string>
     */
    public const PENGELOLA_ROLES = [
        'admin',
        'kepsek',
        'humas',
        'sarpras',
        'kepala_ekskul',
        'kurikulum',
        'kesiswaan',
        'tata_usaha',
    ];

    public function showLoginForm(Request $request): Response|RedirectResponse
    {
        $role = $request->session()->get('survei.role');

        if (
            is_string($role)
            && in_array($role, self::PENGELOLA_ROLES, true)
            && ! SurveiRole::sesiPengelolaKedaluwarsa($request)
        ) {
            SurveiRole::perbaruiAktivitasSesi($request);

            return $this->redirectBerdasarkanRole($role);
        }

        return response()
            ->view('auth.pengelola-login')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private')
            ->header('Pragma', 'no-cache')
            ->header('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $identifier = trim($data['username']);
        $password = $data['password'];

        $user = $this->cariPenggunaAktif($identifier);

        if (! $user || ! Hash::check($password, (string) $user->password)) {
            $this->catatPercobaanLogin(
                isset($user?->user_id) ? (int) $user->user_id : null,
                $identifier,
                (string) $request->ip(),
                false
            );

            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Username/email atau kata sandi tidak valid.']);
        }

        if ((string) $user->status !== 'Aktif') {
            $this->catatPercobaanLogin(
                (int) $user->user_id,
                $identifier,
                (string) $request->ip(),
                false
            );

            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Akun Anda sedang nonaktif. Hubungi administrator.']);
        }

        $role = SurveiRole::roleDariNamaRole((string) $user->nama_role);

        // Blokir ketat role non-pengelola agar portal khusus pengelola tetap terisolasi.
        if (! $role || ! in_array($role, self::PENGELOLA_ROLES, true)) {
            $this->catatPercobaanLogin(
                (int) $user->user_id,
                $identifier,
                (string) $request->ip(),
                false
            );

            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'username' => 'Akses ditolak. Portal login ini hanya diperuntukkan bagi akun pengelola sekolah.',
                ]);
        }

        $this->catatPercobaanLogin(
            (int) $user->user_id,
            $identifier,
            (string) $request->ip(),
            true
        );

        $request->session()->regenerate();
        $now = now()->timestamp;

        $request->session()->put([
            'survei.user_id' => (int) $user->user_id,
            'survei.username' => (string) $user->username,
            'survei.nama' => (string) $user->nama_lengkap,
            'survei.role' => $role,
            'survei.portal' => 'pengelola',
            'survei.auth_at' => $now,
            'survei.last_activity' => $now,
        ]);

        return $this->redirectBerdasarkanRole($role);
    }

    public function logout(Request $request): RedirectResponse
    {
        SurveiRole::bersihkanSession($request);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('home')
            ->with('success', 'Anda telah keluar dari sesi pengelola.')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private')
            ->header('Pragma', 'no-cache');
    }

    private function cariPenggunaAktif(string $identifier): ?object
    {
        return DB::connection('mysql_auth')
            ->table('users')
            ->join('roles', 'roles.role_id', '=', 'users.role_id')
            ->where(function ($query) use ($identifier): void {
                $query->where('users.username', $identifier)
                    ->orWhere('users.email', $identifier);
            })
            ->whereNull('users.deleted_at')
            ->select(
                'users.user_id',
                'users.username',
                'users.email',
                'users.password',
                'users.status',
                'users.nama_lengkap',
                'roles.nama_role'
            )
            ->first();
    }

    private function redirectBerdasarkanRole(string $role): RedirectResponse
    {
        if ($role === 'kepala_ekskul') {
            return redirect()->route('survei.dashboard.ekskul.index');
        }

        if ($role === 'tata_usaha') {
            return redirect()->route('survei.dashboard.konten.guru.index');
        }

        return redirect()->route('survei.dashboard.index');
    }

    private function catatPercobaanLogin(?int $userId, string $identifier, string $ip, bool $berhasil): void
    {
        try {
            DB::connection('mysql_auth')->table('login_attempts')->insert([
                'user_id' => $userId,
                'identifier_hash' => hash('sha256', mb_strtolower($identifier)),
                'ip_address' => $ip !== '' ? $ip : '127.0.0.1',
                'berhasil' => $berhasil ? 1 : 0,
                'attempted_at' => now(),
            ]);
        } catch (\Throwable) {
            // Abaikan kegagalan pencatatan audit agar alur login tidak terganggu.
        }
    }
}