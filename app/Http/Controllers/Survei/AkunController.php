<?php

namespace App\Http\Controllers\Survei;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SurveiRole;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AkunController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [SurveiRole::class . ':admin'];
    }

    public function index()
    {
        $akun = DB::table('users as u')
            ->leftJoin('roles as r', 'u.role_id', '=', 'r.role_id')
            ->leftJoin('siswa as s', 'u.user_id', '=', 's.user_id')
            ->leftJoin('guru_tendik as gt', 'u.user_id', '=', 'gt.user_id')
            ->whereNull('u.deleted_at')
            ->select(
                'u.user_id',
                'u.username',
                'u.email',
                'u.nama_lengkap',
                'u.status',
                'r.nama_role',
                's.nisn',
                's.kelas',
                'gt.nip',
                'gt.jabatan'
            )
            ->orderBy('u.user_id')
            ->get();

        return view('survei.pengelola.akun', compact('akun'));
    }

    public function create()
    {
        $roles = DB::table('roles')
            ->whereNotIn('role_id', [6])
            ->orderBy('role_id')
            ->get();

        return view('survei.pengelola.akun-form', compact('roles'));
    }

    public function edit($id)
    {
        $akun = DB::table('users')
            ->where('user_id', $id)
            ->whereNull('deleted_at')
            ->first();

        if (!$akun) {
            abort(404);
        }

        $siswa = DB::table('siswa')
            ->where('user_id', $id)
            ->whereNull('deleted_at')
            ->first();

        $guruTendik = DB::table('guru_tendik')
            ->where('user_id', $id)
            ->whereNull('deleted_at')
            ->first();

        return view('survei.pengelola.akun-edit', compact(
            'akun',
            'siswa',
            'guruTendik'
        ));
    }


    public function update(Request $request, $id)
    {
        $akun = DB::table('users')
            ->where('user_id', $id)
            ->whereNull('deleted_at')
            ->first();

        if (!$akun) {
            abort(404);
        }

        $rules = [
            'nama_lengkap' => 'required|string|max:100',
            'username' => 'required|string|max:50|unique:users,username,' . $id . ',user_id',
            'email' => 'required|email|max:100|unique:users,email,' . $id . ',user_id',
            'password' => 'nullable|string|min:8',
            'status' => 'required|in:Aktif,Nonaktif',
        ];

        if ($akun->role_id == 8) {
            $rules = array_merge($rules, [
                'nisn' => 'required|string|max:20|unique:siswa,nisn,' . $id . ',user_id',
                'kelas' => 'required|string|max:20',
                'jenis_kelamin' => 'required|in:L,P',
                'tahun_masuk' => 'required|integer|between:2000,' . date('Y'),
            ]);
        }

        if ($akun->role_id == 7) {
            $rules = array_merge($rules, [
                'nip' => 'required|string|max:30|unique:guru_tendik,nip,' . $id . ',user_id',
                'jenis_kelamin_guru' => 'required|in:L,P',
                'jabatan' => 'required|string|max:50',
                'bidang_studi' => 'nullable|string|max:50',
                'no_telepon' => 'nullable|string|max:20',
            ]);
        }

        $data = $request->validate($rules);

        DB::transaction(function () use ($data, $akun, $id) {
            $updateUser = [
                'nama_lengkap' => $data['nama_lengkap'],
                'username' => $data['username'],
                'email' => $data['email'],
                'status' => $data['status'],
                'updated_at' => now(),
            ];

            if (!empty($data['password'])) {
                $updateUser['password'] = Hash::make($data['password']);
            }

            DB::table('users')
                ->where('user_id', $id)
                ->update($updateUser);

            if ($akun->role_id == 8) {
                DB::table('siswa')
                    ->where('user_id', $id)
                    ->update([
                        'nisn' => $data['nisn'],
                        'nama_lengkap' => $data['nama_lengkap'],
                        'kelas' => $data['kelas'],
                        'jenis_kelamin' => $data['jenis_kelamin'],
                        'tahun_masuk' => $data['tahun_masuk'],
                        'updated_at' => now(),
                    ]);
            }

            if ($akun->role_id == 7) {
                DB::table('guru_tendik')
                    ->where('user_id', $id)
                    ->update([
                        'nip' => $data['nip'],
                        'nama_lengkap' => $data['nama_lengkap'],
                        'jenis_kelamin' => $data['jenis_kelamin_guru'],
                        'jabatan' => $data['jabatan'],
                        'bidang_studi' => $data['bidang_studi'] ?? null,
                        'no_telepon' => $data['no_telepon'] ?? null,
                        'updated_at' => now(),
                    ]);
            }
        });

        return redirect()
            ->route('survei.dashboard.akun.index')
            ->with('success', 'Akun berhasil diperbarui.');
    }

    
    public function destroy($id)
    {
        $akun = DB::table('users')
            ->where('user_id', $id)
            ->whereNull('deleted_at')
            ->first();

        if (!$akun) {
            abort(404);
        }

        // Mencegah Super Admin menghapus akunnya sendiri.
        if ((int) session('survei.user_id') === (int) $id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        DB::transaction(function () use ($id, $akun) {
            DB::table('users')
                ->where('user_id', $id)
                ->update([
                    'deleted_at' => now(),
                    'updated_at' => now(),
                ]);

            if ($akun->role_id == 8) {
                DB::table('siswa')
                    ->where('user_id', $id)
                    ->update(['deleted_at' => now()]);
            }

            if ($akun->role_id == 7) {
                DB::table('guru_tendik')
                    ->where('user_id', $id)
                    ->update(['deleted_at' => now()]);
            }
        });

        return redirect()
            ->route('survei.dashboard.akun.index')
            ->with('success', 'Akun berhasil dihapus.');
    }


    public function store(Request $request)
    {
        $roleId = (int) $request->role_id;

        $rules = [
            'role_id' => 'required|exists:roles,role_id|not_in:6',
            'nama_lengkap' => 'required|string|max:100',
            'username' => 'required|string|max:50|unique:users,username',
            'email' => 'required|email|max:100|unique:users,email',
            'password' => 'required|string|min:8',
        ];

        if ($roleId === 8) {
            $rules = array_merge($rules, [
                'nisn' => 'required|string|max:20|unique:siswa,nisn',
                'kelas' => 'required|string|max:20',
                'jenis_kelamin' => 'required|in:L,P',
                'tahun_masuk' => 'required|integer|between:2000,' . date('Y'),
            ]);
        }

        if ($roleId === 7) {
            $rules = array_merge($rules, [
                'nip' => 'required|string|max:30|unique:guru_tendik,nip',
                'jenis_kelamin_guru' => 'required|in:L,P',
                'jabatan' => 'required|string|max:50',
                'bidang_studi' => 'nullable|string|max:50',
                'no_telepon' => 'nullable|string|max:20',
            ]);
        }

        $data = $request->validate($rules);

        DB::transaction(function () use ($data, $roleId) {
            $userId = DB::table('users')->insertGetId([
                'role_id' => $roleId,
                'username' => $data['username'],
                'password' => Hash::make($data['password']),
                'email' => $data['email'],
                'nama_lengkap' => $data['nama_lengkap'],
                'status' => 'Aktif',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($roleId === 8) {
                DB::table('siswa')->insert([
                    'user_id' => $userId,
                    'nisn' => $data['nisn'],
                    'nama_lengkap' => $data['nama_lengkap'],
                    'kelas' => $data['kelas'],
                    'jenis_kelamin' => $data['jenis_kelamin'],
                    'tahun_masuk' => $data['tahun_masuk'],
                    'status' => 'Aktif',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if ($roleId === 7) {
                DB::table('guru_tendik')->insert([
                    'user_id' => $userId,
                    'nip' => $data['nip'],
                    'nama_lengkap' => $data['nama_lengkap'],
                    'jenis_kelamin' => $data['jenis_kelamin_guru'],
                    'jabatan' => $data['jabatan'],
                    'bidang_studi' => $data['bidang_studi'] ?? null,
                    'no_telepon' => $data['no_telepon'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return redirect()
            ->route('survei.dashboard.akun.index')
            ->with('success', 'Akun berhasil ditambahkan.');
    }
}
