<?php

namespace App\Http\Controllers\Survei;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SurveiRole;
use App\Support\DataSurvei;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    private const PESAN_SALAH = 'NIS / NIP / Username atau kata sandi salah.';

    private const PESAN_SURVEI_TIDAK_AKTIF = 'Saat ini belum ada periode survei yang aktif. Silakan kembali saat periode survei dibuka.';

    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $identifier = trim($data['username']);
        $password = $data['password'];

        [$user, $error] = $this->autentikasiPengguna($identifier, $password);

        if ($error !== null || ! $user) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'username' => $error ?? self::PESAN_SALAH,
                ]);
        }

        // Pemetaan nama_role (DB) -> role session. Role di luar daftar
        // (mis. Ekstrakulikuler, khusus website sekolah) tidak punya akses
        // ke modul survei.
        $role = SurveiRole::roleDariNamaRole($user->nama_role);

        if (! $role) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'username' => 'Role akun belum memiliki akses ke sistem survei.',
                ]);
        }

        // Ekstrakurikuler & Tata Usaha adalah role pengelola: wajib masuk via jalur login pengelola.
        if (in_array($role, ['kepala_ekskul', 'tata_usaha'], true)) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'username' => 'Akun pengelola (Ekstrakurikuler / Tata Usaha) hanya dapat masuk melalui halaman Login Pengelola.',
                ]);
        }

        if ($role === 'siswa') {
            $statusSiswa = DB::connection('mysql_auth')
                ->table('siswa')
                ->where('user_id', (int) $user->user_id)
                ->whereNull('deleted_at')
                ->value('status');

            if ($statusSiswa === 'Alumni') {
                return back()
                    ->withInput($request->only('username'))
                    ->withErrors([
                        'username' => 'Anda sudah bukan siswa, silahkan masuk lewat tamu',
                    ]);
            }

            if ($statusSiswa !== null && $statusSiswa !== 'Aktif') {
                return back()
                    ->withInput($request->only('username'))
                    ->withErrors([
                        'username' => 'Status siswa tidak aktif untuk mengisi survei.',
                    ]);
            }
        }

        if ($role === 'guru_tendik') {
            $role = SurveiRole::roleGuruTendik((int) $user->user_id) ?? '';

            if ($role === '') {
                return back()
                    ->withInput($request->only('username'))
                    ->withErrors([
                        'username' => 'Data jabatan Guru atau Tendik tidak ditemukan.',
                    ]);
            }
        }

        if (in_array($role, ['siswa', 'guru', 'tendik'], true) && ! DataSurvei::surveiAktif()) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'survei' => self::PESAN_SURVEI_TIDAK_AKTIF,
                ]);
        }

        $request->session()->regenerate();

        $request->session()->forget([
            'survei.kontak',
            'survei.kategori',
            'survei.jenis_responden_eksternal',
            'survei.responden.selesai',
            'survei.jawaban',
        ]);

        $now = now()->timestamp;

        $request->session()->put([
            'survei.user_id' => $user->user_id,
            'survei.username' => $user->username,
            'survei.nama' => $user->nama_lengkap,
            'survei.role' => $role,
            'survei.auth_at' => $now,
            'survei.last_activity' => $now,
        ]);

        return in_array($role, ['siswa', 'guru', 'tendik'], true)
            ? redirect()->route('survei.isi')
            : redirect()->route('survei.dashboard.index');
    }

    /**
     * Cari dan verifikasi akun berdasarkan username, NIS/NISN siswa, atau NIP guru/tendik.
     *
     * @return array{0: ?object, 1: ?string}
     */
    private function autentikasiPengguna(string $identifier, string $password): array
    {
        if ($identifier === '') {
            return [null, self::PESAN_SALAH];
        }

        $user = $this->cariUserByKolom('users.username', $identifier);
        if ($user) {
            return $this->verifikasiUserTerdaftar($user, $password);
        }

        $siswa = $this->cariSiswa($identifier);
        if ($siswa) {
            return $this->autentikasiSiswa($siswa, $password);
        }

        $guruTendik = DB::connection('mysql_auth')
            ->table('guru_tendik')
            ->where('nip', $identifier)
            ->whereNull('deleted_at')
            ->first();

        if ($guruTendik) {
            return $this->autentikasiGuruTendik($guruTendik, $password);
        }

        return [null, self::PESAN_SALAH];
    }

    private function cariSiswa(string $identifier): ?object
    {
        $db = DB::connection('mysql_auth');

        return $db->table('siswa')
            ->where('nis', $identifier)
            ->whereNull('deleted_at')
            ->first()
            ?? $db->table('siswa')
                ->where('nisn', $identifier)
                ->whereNull('deleted_at')
                ->first();
    }

    private function autentikasiSiswa(object $siswa, string $password): array
    {
        if ($siswa->status === 'Alumni') {
            return [null, 'Anda sudah bukan siswa, silahkan masuk lewat tamu'];
        }

        if ($siswa->status !== 'Aktif') {
            return [null, 'Status siswa tidak aktif untuk mengisi survei.'];
        }

        if ($siswa->user_id !== null) {
            $user = $this->cariUserByKolom('users.user_id', (int) $siswa->user_id);

            return $user
                ? $this->verifikasiUserTerdaftar($user, $password)
                : [null, 'Akun siswa tidak ditemukan.'];
        }

        $kandidatAwal = array_values(array_filter([$siswa->nis, $siswa->nisn]));
        if (! in_array($password, $kandidatAwal, true)) {
            return [null, self::PESAN_SALAH];
        }

        $userId = $this->buatAkunOtomatis(
            tabel: 'siswa',
            primaryKey: 'siswa_id',
            recordId: (int) $siswa->siswa_id,
            namaRole: 'Siswa',
            roleFallback: 8,
            baseUsername: $siswa->nis ?: $siswa->nisn,
            domainEmail: 'siswa.sekolah.sch.id',
            namaLengkap: $siswa->nama_lengkap,
            password: $password
        );

        $user = $this->cariUserByKolom('users.user_id', $userId);

        return $user
            ? [$user, null]
            : [null, 'Gagal menyiapkan akun siswa.'];
    }

    private function autentikasiGuruTendik(object $guruTendik, string $password): array
    {
        if ($guruTendik->user_id !== null) {
            $user = $this->cariUserByKolom('users.user_id', (int) $guruTendik->user_id);

            return $user
                ? $this->verifikasiUserTerdaftar($user, $password)
                : [null, 'Akun guru atau tendik tidak ditemukan.'];
        }

        if ($password !== $guruTendik->nip) {
            return [null, self::PESAN_SALAH];
        }

        $userId = $this->buatAkunOtomatis(
            tabel: 'guru_tendik',
            primaryKey: 'tendik_id',
            recordId: (int) $guruTendik->tendik_id,
            namaRole: 'Guru dan Tendik',
            roleFallback: 7,
            baseUsername: $guruTendik->nip,
            domainEmail: 'tendik.sekolah.sch.id',
            namaLengkap: $guruTendik->nama_lengkap,
            password: $password
        );

        $user = $this->cariUserByKolom('users.user_id', $userId);

        return $user
            ? [$user, null]
            : [null, 'Gagal menyiapkan akun guru atau tendik.'];
    }

    private function cariUserByKolom(string $kolom, mixed $nilai): ?object
    {
        return DB::connection('mysql_auth')
            ->table('users')
            ->join('roles', 'users.role_id', '=', 'roles.role_id')
            ->where($kolom, $nilai)
            ->whereNull('users.deleted_at')
            ->select(
                'users.user_id',
                'users.username',
                'users.password',
                'users.nama_lengkap',
                'users.role_id',
                'users.status',
                'roles.nama_role'
            )
            ->first();
    }

    private function verifikasiUserTerdaftar(object $user, string $password): array
    {
        if ($user->status !== 'Aktif') {
            return [null, 'Akun Anda sedang nonaktif.'];
        }

        if (! Hash::check($password, $user->password)) {
            return [null, self::PESAN_SALAH];
        }

        return [$user, null];
    }

    /**
     * Buat akun users secara otomatis bagi siswa atau guru/tendik yang
     * sudah terdaftar di data sekolah namun belum memiliki user_id.
     */
    private function buatAkunOtomatis(
        string $tabel,
        string $primaryKey,
        int $recordId,
        string $namaRole,
        int $roleFallback,
        string $baseUsername,
        string $domainEmail,
        string $namaLengkap,
        string $password
    ): int {
        $db = DB::connection('mysql_auth');

        return $db->transaction(function () use (
            $db,
            $tabel,
            $primaryKey,
            $recordId,
            $namaRole,
            $roleFallback,
            $baseUsername,
            $domainEmail,
            $namaLengkap,
            $password
        ) {
            $existingUserId = $db->table($tabel)
                ->where($primaryKey, $recordId)
                ->lockForUpdate()
                ->value('user_id');

            if ($existingUserId !== null) {
                return (int) $existingUserId;
            }

            $roleId = (int) ($db->table('roles')
                ->where('nama_role', $namaRole)
                ->value('role_id') ?? $roleFallback);

            $username = $this->buatUsernameUnik($db, $baseUsername, $recordId);
            $email = $this->buatEmailUnik($db, $username, $domainEmail, $recordId);
            $now = now();

            $userId = (int) $db->table('users')->insertGetId([
                'role_id' => $roleId,
                'username' => $username,
                'password' => Hash::make($password),
                'email' => $email,
                'status' => 'Aktif',
                'nama_lengkap' => $namaLengkap,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $db->table($tabel)
                ->where($primaryKey, $recordId)
                ->whereNull('user_id')
                ->update([
                    'user_id' => $userId,
                    'updated_at' => $now,
                ]);

            return $userId;
        });
    }

    private function buatUsernameUnik($db, string $baseUsername, int $recordId): string
    {
        $kandidat = substr($baseUsername, 0, 50);

        if (! $db->table('users')->where('username', $kandidat)->exists()) {
            return $kandidat;
        }

        $suffix = '-' . $recordId;
        $kandidat = substr($baseUsername, 0, 50 - strlen($suffix)) . $suffix;

        $counter = 1;
        while ($db->table('users')->where('username', $kandidat)->exists()) {
            $suffix = '-' . $recordId . '-' . $counter++;
            $kandidat = substr($baseUsername, 0, 50 - strlen($suffix)) . $suffix;
        }

        return $kandidat;
    }

    private function buatEmailUnik($db, string $username, string $domain, int $recordId): string
    {
        $local = strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '', $username)) ?: ('user' . $recordId);
        $kandidat = substr($local, 0, 99 - strlen($domain)) . '@' . $domain;

        if (! $db->table('users')->where('email', $kandidat)->exists()) {
            return $kandidat;
        }

        $counter = 1;
        do {
            $suffix = '.' . $recordId . ($counter > 1 ? '.' . $counter : '');
            $kandidat = substr($local, 0, 99 - strlen($domain) - strlen($suffix)) . $suffix . '@' . $domain;
            $counter++;
        } while ($db->table('users')->where('email', $kandidat)->exists());

        return $kandidat;
    }

    public function tamu(Request $request)
    {
        $data = $request->validate([
            'kategori' => 'required|in:orang_tua,masyarakat',
            'nama' => 'required|string|max:100',
            'kontak' => 'required|string|max:20',
        ]);

        if (! DataSurvei::surveiAktif()) {
            return back()
                ->withInput($request->only('mode', 'kategori', 'nama', 'kontak'))
                ->withErrors([
                    'survei' => self::PESAN_SURVEI_TIDAK_AKTIF,
                ]);
        }

        $jenisResponden = match ($data['kategori']) {
            'orang_tua' => 'Orang Tua/Wali',
            'masyarakat' => 'Masyarakat',
        };

        $request->session()->regenerate();

        $request->session()->forget([
            'survei.user_id',
            'survei.username',
            'survei.responden.selesai',
            'survei.jawaban',
        ]);

        $request->session()->put([
            'survei.role' => 'tamu',
            'survei.kategori' => 3,
            'survei.jenis_responden_eksternal' => $jenisResponden,
            'survei.nama' => $data['nama'],
            'survei.kontak' => $data['kontak'],
        ]);

        return redirect()->route('survei.isi');
    }

    public function logout(Request $request)
    {
        $adalahPengelola = $request->session()->get('survei.portal') === 'pengelola'
            || SurveiRole::adalahRolePengelola($request->session()->get('survei.role'));

        SurveiRole::bersihkanSession($request);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $redirect = $adalahPengelola
            ? redirect()->route('home')
            : redirect()->route('survei.welcome');

        return $redirect
            ->withCookie(Cookie::forget((string) config('session.cookie')))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private')
            ->header('Pragma', 'no-cache');
    }
}