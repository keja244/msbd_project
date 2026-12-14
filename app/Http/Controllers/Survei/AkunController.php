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

    /**
     * Pembuatan akun massal khusus Super Admin untuk siswa & guru/tendik
     * yang belum memiliki user_id, dieksekusi di dalam transaksi database.
     */
    public function buatAkunMassal(Request $request)
    {
        $data = $request->validate([
            'target' => ['required', 'in:siswa,guru_tendik,semua'],
        ]);

        $target = $data['target'];
        $dibuatSiswa = 0;
        $dilewatiSiswa = 0;
        $dibuatGuru = 0;
        $dilewatiGuru = 0;

        DB::transaction(function () use (
            $target,
            &$dibuatSiswa,
            &$dilewatiSiswa,
            &$dibuatGuru,
            &$dilewatiGuru
        ) {
            $now = now();

            if (in_array($target, ['siswa', 'semua'], true)) {
                $roleSiswaId = (int) (DB::table('roles')
                    ->where('nama_role', 'Siswa')
                    ->value('role_id') ?? 8);

                $daftarSiswa = DB::table('siswa')
                    ->whereNull('deleted_at')
                    ->whereNull('user_id')
                    ->where('status', 'Aktif')
                    ->get(['siswa_id', 'nis', 'nisn', 'nama_lengkap']);

                foreach ($daftarSiswa as $s) {
                    $nisn = trim((string) ($s->nisn ?? ''));
                    if ($nisn === '') {
                        $dilewatiSiswa++;
                        continue;
                    }

                    $nis = trim((string) ($s->nis ?? ''));
                    $baseUsername = $nis !== '' ? $nis : $nisn;
                    $username = $this->usernameUnikMassal($baseUsername, 's'.$s->siswa_id);
                    $email = $this->emailUnikMassal($username, 'siswa.sman2medan.sch.id', (int) $s->siswa_id);

                    $userId = DB::table('users')->insertGetId([
                        'role_id' => $roleSiswaId,
                        'username' => $username,
                        'password' => Hash::make($nisn),
                        'email' => $email,
                        'status' => 'Aktif',
                        'nama_lengkap' => $s->nama_lengkap,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    DB::table('siswa')
                        ->where('siswa_id', $s->siswa_id)
                        ->whereNull('user_id')
                        ->update([
                            'user_id' => $userId,
                            'updated_at' => $now,
                        ]);

                    $dibuatSiswa++;
                }
            }

            if (in_array($target, ['guru_tendik', 'semua'], true)) {
                $roleGuruId = (int) (DB::table('roles')
                    ->where('nama_role', 'Guru dan Tendik')
                    ->value('role_id') ?? 7);

                $daftarGuru = DB::table('guru_tendik')
                    ->whereNull('deleted_at')
                    ->whereNull('user_id')
                    ->get(['tendik_id', 'nip', 'nama_lengkap']);

                foreach ($daftarGuru as $gt) {
                    $nip = trim((string) ($gt->nip ?? ''));
                    if ($nip === '') {
                        $dilewatiGuru++;
                        continue;
                    }

                    $username = $this->usernameUnikMassal($nip, 'g'.$gt->tendik_id);
                    $email = $this->emailUnikMassal($username, 'guru.sman2medan.sch.id', (int) $gt->tendik_id);

                    $userId = DB::table('users')->insertGetId([
                        'role_id' => $roleGuruId,
                        'username' => $username,
                        'password' => Hash::make($nip),
                        'email' => $email,
                        'status' => 'Aktif',
                        'nama_lengkap' => $gt->nama_lengkap,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    DB::table('guru_tendik')
                        ->where('tendik_id', $gt->tendik_id)
                        ->whereNull('user_id')
                        ->update([
                            'user_id' => $userId,
                            'updated_at' => $now,
                        ]);

                    $dibuatGuru++;
                }
            }
        });

        $totalDibuat = $dibuatSiswa + $dibuatGuru;
        $totalDilewati = $dilewatiSiswa + $dilewatiGuru;

        return redirect()
            ->route('survei.dashboard.akun.index')
            ->with(
                'success',
                "Pembuatan akun massal selesai: {$dibuatSiswa} akun siswa & {$dibuatGuru} akun guru/tendik dibuat (total {$totalDibuat}), {$totalDilewati} data dilewati karena NISN/NIP kosong."
            );
    }

    private function usernameUnikMassal(string $base, string $fallbackSuffix): string
    {
        $kandidat = substr(preg_replace('/[^a-zA-Z0-9._-]/', '', $base), 0, 50) ?: $fallbackSuffix;
        if (! DB::table('users')->where('username', $kandidat)->exists()) {
            return $kandidat;
        }

        $counter = 1;
        do {
            $suffix = '-'.$fallbackSuffix.($counter > 1 ? '-'.$counter : '');
            $kandidat = substr(preg_replace('/[^a-zA-Z0-9._-]/', '', $base), 0, 50 - strlen($suffix)).$suffix;
            $counter++;
        } while (DB::table('users')->where('username', $kandidat)->exists());

        return $kandidat;
    }

    private function emailUnikMassal(string $username, string $domain, int $recordId): string
    {
        $local = strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '', $username)) ?: ('user'.$recordId);
        $kandidat = substr($local, 0, 99 - strlen($domain)).'@'.$domain;

        if (! DB::table('users')->where('email', $kandidat)->exists()) {
            return $kandidat;
        }

        $counter = 1;
        do {
            $suffix = '.'.$recordId.($counter > 1 ? '.'.$counter : '');
            $kandidat = substr($local, 0, 99 - strlen($domain) - strlen($suffix)).$suffix.'@'.$domain;
            $counter++;
        } while (DB::table('users')->where('email', $kandidat)->exists());

        return $kandidat;
    }
}
