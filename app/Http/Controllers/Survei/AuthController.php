<?php

namespace App\Http\Controllers\Survei;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('survei.publik.welcome');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = DB::table('users')
         ->join('roles', 'users.role_id', '=', 'roles.role_id')
         ->leftJoin('siswa', 'siswa.user_id', '=', 'users.user_id')
         ->where(function ($q) use ($credentials) {
             $q->where('users.username', $credentials['username'])
                 ->orWhere('siswa.nis', $credentials['username'])
                 ->orWhere('siswa.nisn', $credentials['username']);
         })
         ->select('users.*', 'roles.nama_role')
         ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            try {
                DB::statement('CALL sp_catat_percobaan_login(?, ?, ?, ?)', [
                    $user->user_id ?? null,
                    $request->ip(),
                    'Username atau password salah',
                    0,
                ]);
            } catch (\Throwable $e) {
                // Abaikan jika user_id null tidak diizinkan oleh tabel log
            }

            return back()
                ->withErrors(['username' => 'Username atau password tidak sesuai.'])
                ->onlyInput('username');
        }

        // Ambil siswa_id atau tendik_id untuk memenuhi validasi trigger partisipasi
        $siswa = DB::table('siswa')->where('user_id', $user->user_id)->first();
        $guruTendik = DB::table('guru_tendik')->where('user_id', $user->user_id)->first();

        $rawRole = strtolower($user->nama_role);
        $subRole = $rawRole;

        if ($rawRole === 'guru_tendik') {
            $subRole = $guruTendik
                ? $this->roleGuruTendik($guruTendik->jabatan ?? '')
                : 'guru';
        }

        // Samakan nilai role dengan parameter middleware SurveiRole (huruf kecil)
        $sessionRole = $rawRole === 'guru_tendik' ? $subRole : $rawRole;

        session([
            'survei' => [
                'user_id'        => $user->user_id,
                'username'       => $user->username,
                'nama_lengkap'   => $user->nama_lengkap ?? $user->username,
                'role'           => $sessionRole,
                'sub_role'       => $subRole,
                'siswa_id'       => $siswa->siswa_id ?? null,
                'guru_tendik_id' => $guruTendik->tendik_id ?? $guruTendik->guru_tendik_id ?? null,
            ],
        ]);

        DB::statement('CALL sp_catat_percobaan_login(?, ?, ?, ?)', [
            $user->user_id,
            $request->ip(),
            'Login berhasil',
            1,
        ]);

        return $this->redirectByRole($sessionRole);
    }

    private function roleGuruTendik(string $jabatan): string
    {
        if (str_contains(strtolower($jabatan), 'guru')) {
            return 'guru';
        }

        return 'tendik';
    }

    private function redirectByRole(string $role)
    {
        return match ($role) {
            'admin', 'kepsek', 'humas', 'kurikulum', 'sarpras', 'kesiswaan' => redirect()->route('survei.dashboard.index'),
            default => redirect()->route('survei.isi'),
        };
    }

    public function logout(Request $request)
    {
        $request->session()->forget('survei');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('survei.welcome');
    }
}