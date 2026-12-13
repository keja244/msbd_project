<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Pencabutan EXECUTE sp_ambil_saran_per_aspek dari u_humas@localhost.
 *
 * Latar: sp_ambil_saran_per_aspek ber-SECURITY DEFINER root@localhost dan
 * membaca kolom saran partisipasi (teks bebas berpotensi identitas) — akses
 * EXECUTE melewati privilege kolom M2. Tidak dipakai aplikasi Laravel
 * (grep nol). EXECUTE terverifikasi berasal HANYA dari level routine
 * (mysql.procs_priv): mysql.user.Execute_priv = N, tidak ada baris
 * mysql.db untuk u_humas, dan mysql.role_edges kosong — sehingga REVOKE
 * level routine cukup untuk menutup akses.
 *
 * ATURAN DELTA DAN ROLLBACK (pola M1/M2):
 * - up() hanya REVOKE bila EXECUTE benar-benar ada; hasilnya dicatat ke
 *   database/registry-privilege-akun.json (revoke_sp_saran.delta).
 * - down() MENGEMBALIKAN kondisi pra-migration dengan GRANT EXECUTE ulang,
 *   hanya bila pra_execute tercatat true dan EXECUTE saat ini tidak ada.
 * - Jika registri tidak ada/tidak valid, up() dan down() menolak berjalan.
 * - GRANT/REVOKE memakai DB::unprepared() (bukan prepared statement
 *   MySQL 8.4); nilai dari konstanta migration, bukan input pengguna.
 *
 * Tidak menyentuh routine lain (sp_arsip_berita_kadaluarsa,
 * sp_rekap_nilai_ikm), migration M1/M2, dan bagian registri lain.
 *
 * MIGRATION INI BELUM DIJALANKAN pada saat dibuat.
 */
return new class extends Migration
{
    private const DATABASE = 'msbd_project';
    private const ROUTINE = 'sp_ambil_saran_per_aspek';
    private const ROUTINE_TYPE = 'PROCEDURE';
    private const AKUN = ['user' => 'u_humas', 'host' => 'localhost'];

    public function up(): void
    {
        $this->pastikanKoneksiAman();

        if (!$this->punyaExecute()) {
            $this->catat('tidak_ada_perubahan', false);

            return;
        }

        DB::unprepared(sprintf(
            'REVOKE EXECUTE ON %s `%s`.`%s` FROM \'%s\'@\'%s\'',
            self::ROUTINE_TYPE,
            self::DATABASE,
            self::ROUTINE,
            self::AKUN['user'],
            self::AKUN['host']
        ));

        $this->catat('dijalankan', true);
    }

    public function down(): void
    {
        $this->pastikanKoneksiAman();

        // Rollback mengembalikan kondisi pra-migration: GRANT EXECUTE ulang
        // hanya bila pra-migration tercatat memilikinya dan sekarang tidak ada.
        if (!$this->praTercatatPunyaExecute() || $this->punyaExecute()) {
            return;
        }

        DB::unprepared(sprintf(
            'GRANT EXECUTE ON %s `%s`.`%s` TO \'%s\'@\'%s\'',
            self::ROUTINE_TYPE,
            self::DATABASE,
            self::ROUTINE,
            self::AKUN['user'],
            self::AKUN['host']
        ));

        $this->catat('di_rollback', true);
    }

    private function pastikanKoneksiAman(): void
    {
        if (DB::connection()->getDatabaseName() !== self::DATABASE) {
            throw new RuntimeException(
                'Migration pencabutan EXECUTE hanya boleh dijalankan pada database '
                .self::DATABASE.', bukan pada database pengujian.'
            );
        }

        try {
            DB::table('mysql.db')->limit(1)->get();
        } catch (Throwable $e) {
            throw new RuntimeException(
                'Koneksi aktif tidak memiliki akses ke tabel grant mysql.*. '
                .'Jalankan migration ini melalui koneksi mysql_auth (akun pengelola privilege).'
            );
        }
    }

    private function punyaExecute(): bool
    {
        return (bool) DB::table('mysql.procs_priv')
            ->where('Db', self::DATABASE)
            ->where('User', self::AKUN['user'])
            ->where('Host', self::AKUN['host'])
            ->where('Routine_name', self::ROUTINE)
            ->where('Routine_type', self::ROUTINE_TYPE)
            ->whereRaw("FIND_IN_SET('Execute', Proc_priv)")
            ->exists();
    }

    private function praTercatatPunyaExecute(): bool
    {
        $registri = $this->bacaRegistri();

        return (bool) ($registri['revoke_sp_saran']['pra_execute'] ?? false);
    }

    private function catat(string $status, bool $delta): void
    {
        $registri = $this->bacaRegistri();

        $registri['revoke_sp_saran'] = [
            'status' => $status,
            'delta' => $delta,
            'pra_execute' => $registri['revoke_sp_saran']['pra_execute'] ?? null,
            'dieksekusi_pada' => date('c'),
        ];

        $this->tulisRegistri($registri);
    }

    private function bacaRegistri(): array
    {
        $path = database_path('registry-privilege-akun.json');

        if (!is_file($path)) {
            throw new RuntimeException(
                'Registri database/registry-privilege-akun.json tidak ditemukan; '
                .'migration pencabutan EXECUTE tidak boleh berjalan tanpa catatan pra-migration.'
            );
        }

        $isi = json_decode((string) file_get_contents($path), true);

        if (!is_array($isi) || !isset($isi['revoke_sp_saran'])) {
            throw new RuntimeException(
                'Registri tidak memuat bagian revoke_sp_saran; migration pencabutan '
                .'EXECUTE tidak boleh berjalan tanpa catatan pra-migration.'
            );
        }

        return $isi;
    }

    private function tulisRegistri(array $registri): void
    {
        file_put_contents(
            database_path('registry-privilege-akun.json'),
            json_encode($registri, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n"
        );
    }
};
