# 1. Periksa jumlah baris dan baris sekitar 1-15 serta 85-100 pada file aktual
Get-Content "C:\laragon\www\msbd_project\database\migrations\2026_01_01_000040_create_mysql_users_and_grants.php" | Select-Object -First 15

# 2. Tulis ulang file secara utuh menggunakan UTF-8 tanpa BOM agar tidak ada sisa karakter lama
$migrationCode = @'
<?php

use Illuminate\Database\Connection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const ALLOWED_HOSTS = ['localhost', '127.0.0.1', '%'];

    public function up(): void
    {
        $connectionName = config('database.default', 'mysql');
        $connection = DB::connection($connectionName);

        $db = $this->resolveValidatedDatabaseName($connection);
        $host = $this->resolveValidatedHost();

        $this->createRestrictedViews($connection, $db);
        $this->provisionUsers($connection, $db, $host);

        $connection->unprepared('FLUSH PRIVILEGES;');
    }

    public function down(): void
    {
        $connectionName = config('database.default', 'mysql');
        $connection = DB::connection($connectionName);

        $db = $this->resolveValidatedDatabaseName($connection);
        $host = $this->resolveValidatedHost();

        $views = [
            'v_pertanyaan_sarpras',
            'v_hasil_survei_sarpras',
            'v_pertanyaan_kesiswaan',
            'v_hasil_survei_kesiswaan',
            'v_pertanyaan_kurikulum',
            'v_hasil_survei_kurikulum',
            'v_berita_ekskul',
            'v_prestasi_ekskul',
            'v_hasil_survei_publik',
        ];

        foreach ($views as $view) {
            $connection->unprepared("DROP VIEW IF EXISTS `{$db}`.`{$view}`;");
        }

        foreach (array_keys($this->userCredentials()) as $username) {
            $this->assertSafeIdentifier($username, 'username');
            $connection->unprepared("DROP USER IF EXISTS '{$username}'@'{$host}';");
        }

        $connection->unprepared('FLUSH PRIVILEGES;');
    }

    private function resolveValidatedDatabaseName(Connection $connection): string
    {
        $db = $connection->getDatabaseName() ?: config("database.connections.{$connection->getName()}.database");

        if (!is_string($db) || $db === '') {
            throw new \RuntimeException('Nama database tidak ditemukan pada konfigurasi koneksi aktif.');
        }

        $this->assertSafeIdentifier($db, 'database');

        $exists = $connection->selectOne(
            'SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?',
            [$db]
        );

        if ($exists === null) {
            throw new \RuntimeException("Database '{$db}' belum tersedia di server MySQL.");
        }

        return $db;
    }

    private function resolveValidatedHost(): string
    {
        $host = (string) env('DB_GRANT_HOST', 'localhost');

        if (!in_array($host, self::ALLOWED_HOSTS, true)) {
            throw new \InvalidArgumentException("Host grant '{$host}' tidak diizinkan.");
        }

        return $host;
    }

    private function assertSafeIdentifier(string $value, string $label): void
    {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $value)) {
            throw new \InvalidArgumentException("Identifier {$label} '{$value}' mengandung karakter tidak valid.");
        }
    }

    private function createRestrictedViews(Connection $connection, string $db): void
    {
        $viewStatements = [
            "CREATE OR REPLACE SQL SECURITY INVOKER VIEW `{$db}`.`v_pertanyaan_sarpras` AS
             SELECT * FROM `{$db}`.`pertanyaan` WHERE `aspek_id` = 4 WITH CHECK OPTION;",
            "CREATE OR REPLACE SQL SECURITY INVOKER VIEW `{$db}`.`v_hasil_survei_sarpras` AS
             SELECT * FROM `{$db}`.`v_rekap_rata_rata_ikm_per_aspek` WHERE `aspek_id` = 4;",
            "CREATE OR REPLACE SQL SECURITY INVOKER VIEW `{$db}`.`v_pertanyaan_kesiswaan` AS
             SELECT * FROM `{$db}`.`pertanyaan` WHERE `aspek_id` IN (5, 6) WITH CHECK OPTION;",
            "CREATE OR REPLACE SQL SECURITY INVOKER VIEW `{$db}`.`v_hasil_survei_kesiswaan` AS
             SELECT * FROM `{$db}`.`v_rekap_rata_rata_ikm_per_aspek` WHERE `aspek_id` IN (5, 6);",
            "CREATE OR REPLACE SQL SECURITY INVOKER VIEW `{$db}`.`v_pertanyaan_kurikulum` AS
             SELECT * FROM `{$db}`.`pertanyaan` WHERE `aspek_id` IN (7, 8) WITH CHECK OPTION;",
            "CREATE OR REPLACE SQL SECURITY INVOKER VIEW `{$db}`.`v_hasil_survei_kurikulum` AS
             SELECT * FROM `{$db}`.`v_rekap_rata_rata_ikm_per_aspek` WHERE `aspek_id` IN (7, 8);",
            "CREATE OR REPLACE SQL SECURITY INVOKER VIEW `{$db}`.`v_berita_ekskul` AS
             SELECT * FROM `{$db}`.`berita` WHERE `kategori` = 'Ekstrakurikuler' WITH CHECK OPTION;",
            "CREATE OR REPLACE SQL SECURITY INVOKER VIEW `{$db}`.`v_prestasi_ekskul` AS
             SELECT * FROM `{$db}`.`prestasi` WHERE `ekskul_id` IS NOT NULL WITH CHECK OPTION;",
            "CREATE OR REPLACE SQL SECURITY INVOKER VIEW `{$db}`.`v_hasil_survei_publik` AS
             SELECT r.*
             FROM `{$db}`.`v_rekap_ikm_both` r
             JOIN `{$db}`.`survei` s ON r.`survei_id` = s.`survei_id`
             WHERE s.`status` = 'Selesai' AND s.`deleted_at` IS NULL;",
        ];

        foreach ($viewStatements as $sql) {
            $connection->unprepared($sql);
        }
    }

    private function provisionUsers(Connection $connection, string $db, string $host): void
    {
        foreach ($this->userCredentials() as $username => $password) {
            $this->assertSafeIdentifier($username, 'username');
            $escapedPassword = str_replace("'", "''", $password);

            $connection->unprepared("DROP USER IF EXISTS '{$username}'@'{$host}';");
            $connection->unprepared("CREATE USER '{$username}'@'{$host}' IDENTIFIED BY '{$escapedPassword}';");
        }

        $grants = [
            "GRANT ALL PRIVILEGES ON `{$db}`.* TO 'u_superadmin'@'{$host}' WITH GRANT OPTION;",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`berita` TO 'u_humas'@'{$host}';",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`berita_foto` TO 'u_humas'@'{$host}';",
            "GRANT EXECUTE ON PROCEDURE `{$db}`.`sp_arsip_berita_kadaluarsa` TO 'u_humas'@'{$host}';",
            "GRANT SELECT, INSERT, UPDATE ON `{$db}`.`guru_tendik` TO 'u_humas'@'{$host}';",
            "GRANT SELECT, INSERT, UPDATE ON `{$db}`.`survei` TO 'u_humas'@'{$host}';",
            "GRANT SELECT, INSERT, UPDATE ON `{$db}`.`aspek_kategori` TO 'u_humas'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`aspek` TO 'u_humas'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`pertanyaan` TO 'u_humas'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`pertanyaan_opsi` TO 'u_humas'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`kategori_responden` TO 'u_humas'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`v_rekap_ikm_both` TO 'u_humas'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`v_rekap_rata_rata_ikm_per_aspek` TO 'u_humas'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`v_rekap_predikat_mutu_survei` TO 'u_humas'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`v_ikm_both_per_kategori` TO 'u_humas'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`v_ranking_aspek_ikm` TO 'u_humas'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`v_statistik_partisipasi_responden` TO 'u_humas'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`v_ringkasan_progres_survei` TO 'u_humas'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`v_analisis_target_partisipasi_survei` TO 'u_humas'@'{$host}';",
            "GRANT EXECUTE ON PROCEDURE `{$db}`.`sp_rekap_nilai_ikm` TO 'u_humas'@'{$host}';",
            "GRANT EXECUTE ON PROCEDURE `{$db}`.`sp_ambil_saran_per_aspek` TO 'u_humas'@'{$host}';",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`sarana_prasarana` TO 'u_sarpras'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`v_inventaris_sarpras_aktif` TO 'u_sarpras'@'{$host}';",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`v_pertanyaan_sarpras` TO 'u_sarpras'@'{$host}';",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`pertanyaan_opsi` TO 'u_sarpras'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`survei` TO 'u_sarpras'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`aspek` TO 'u_sarpras'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`v_hasil_survei_sarpras` TO 'u_sarpras'@'{$host}';",
            "GRANT SELECT, INSERT, UPDATE ON `{$db}`.`siswa` TO 'u_kesiswaan'@'{$host}';",
            "GRANT SELECT, INSERT, UPDATE ON `{$db}`.`alumni` TO 'u_kesiswaan'@'{$host}';",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`prestasi` TO 'u_kesiswaan'@'{$host}';",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`prestasi_siswa` TO 'u_kesiswaan'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`v_direktori_siswa_aktif_lengkap` TO 'u_kesiswaan'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`v_rekapitulasi_prestasi_per_siswa` TO 'u_kesiswaan'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`v_klasifikasi_prestasi_siswa_advanced` TO 'u_kesiswaan'@'{$host}';",
            "GRANT EXECUTE ON PROCEDURE `{$db}`.`sp_mutasi_siswa_ke_alumni` TO 'u_kesiswaan'@'{$host}';",
            "GRANT EXECUTE ON PROCEDURE `{$db}`.`sp_buat_akun_otomatis_siswa` TO 'u_kesiswaan'@'{$host}';",
            "GRANT EXECUTE ON PROCEDURE `{$db}`.`sp_laporan_prestasi_sekolah` TO 'u_kesiswaan'@'{$host}';",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`v_pertanyaan_kesiswaan` TO 'u_kesiswaan'@'{$host}';",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`pertanyaan_opsi` TO 'u_kesiswaan'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`survei` TO 'u_kesiswaan'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`aspek` TO 'u_kesiswaan'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`v_hasil_survei_kesiswaan` TO 'u_kesiswaan'@'{$host}';",
            "GRANT SELECT, INSERT, UPDATE ON `{$db}`.`siswa` TO 'u_kurikulum'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`guru_tendik` TO 'u_kurikulum'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`v_rekap_jumlah_siswa_per_kelas` TO 'u_kurikulum'@'{$host}';",
            "GRANT EXECUTE ON PROCEDURE `{$db}`.`sp_proses_kenaikan_tingkat_kelas` TO 'u_kurikulum'@'{$host}';",
            "GRANT EXECUTE ON PROCEDURE `{$db}`.`sp_mutasi_siswa_lulus` TO 'u_kurikulum'@'{$host}';",
            "GRANT EXECUTE ON PROCEDURE `{$db}`.`sp_cek_status_kelulusan_siswa` TO 'u_kurikulum'@'{$host}';",
            "GRANT EXECUTE ON FUNCTION `{$db}`.`fn_hitung_jumlah_siswa_per_kelas` TO 'u_kurikulum'@'{$host}';",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`v_pertanyaan_kurikulum` TO 'u_kurikulum'@'{$host}';",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`pertanyaan_opsi` TO 'u_kurikulum'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`survei` TO 'u_kurikulum'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`aspek` TO 'u_kurikulum'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`v_hasil_survei_kurikulum` TO 'u_kurikulum'@'{$host}';",
            "GRANT SELECT, INSERT, UPDATE ON `{$db}`.`ekskul_master` TO 'u_ekskul'@'{$host}';",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`ekskul_aktivitas` TO 'u_ekskul'@'{$host}';",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`ekskul_galeri` TO 'u_ekskul'@'{$host}';",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`ekskul_organisasi` TO 'u_ekskul'@'{$host}';",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`v_prestasi_ekskul` TO 'u_ekskul'@'{$host}';",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`prestasi_siswa` TO 'u_ekskul'@'{$host}';",
            "GRANT SELECT ON `{$db}`.`siswa` TO 'u_ekskul'@'{$host}';",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`v_berita_ekskul` TO 'u_ekskul'@'{$host}';",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`berita_foto` TO 'u_ekskul'@'{$host}';",
        ];

        foreach ($grants as $sql) {
            $connection->unprepared($sql);
        }

        $respondenUsers = ['u_guru_tendik', 'u_siswa', 'u_masyarakat'];
        foreach ($respondenUsers as $rUser) {
            $this->assertSafeIdentifier($rUser, 'responden user');
            $respondenGrants = [
                "GRANT SELECT ON `{$db}`.`berita` TO '{$rUser}'@'{$host}';",
                "GRANT SELECT ON `{$db}`.`berita_foto` TO '{$rUser}'@'{$host}';",
                "GRANT SELECT ON `{$db}`.`v_inventaris_sarpras_aktif` TO '{$rUser}'@'{$host}';",
                "GRANT SELECT ON `{$db}`.`ekskul_master` TO '{$rUser}'@'{$host}';",
                "GRANT SELECT ON `{$db}`.`ekskul_aktivitas` TO '{$rUser}'@'{$host}';",
                "GRANT SELECT ON `{$db}`.`ekskul_galeri` TO '{$rUser}'@'{$host}';",
                "GRANT SELECT ON `{$db}`.`prestasi` TO '{$rUser}'@'{$host}';",
                "GRANT SELECT ON `{$db}`.`survei` TO '{$rUser}'@'{$host}';",
                "GRANT SELECT ON `{$db}`.`aspek` TO '{$rUser}'@'{$host}';",
                "GRANT SELECT ON `{$db}`.`pertanyaan` TO '{$rUser}'@'{$host}';",
                "GRANT SELECT ON `{$db}`.`pertanyaan_opsi` TO '{$rUser}'@'{$host}';",
                "GRANT SELECT ON `{$db}`.`kategori_responden` TO '{$rUser}'@'{$host}';",
                "GRANT INSERT ON `{$db}`.`partisipasi` TO '{$rUser}'@'{$host}';",
                "GRANT INSERT ON `{$db}`.`jawaban` TO '{$rUser}'@'{$host}';",
                "GRANT EXECUTE ON PROCEDURE `{$db}`.`sp_submit_partisipasi_mixed` TO '{$rUser}'@'{$host}';",
                "GRANT SELECT ON `{$db}`.`v_hasil_survei_publik` TO '{$rUser}'@'{$host}';",
            ];

            foreach ($respondenGrants as $sql) {
                $connection->unprepared($sql);
            }
        }
    }

    /**
     * @return array<string, string>
     */
    private function userCredentials(): array
    {
        return [
            'u_superadmin'  => (string) env('DB_PASS_SUPERADMIN', 'SuperAdmin#2026!'),
            'u_humas'       => (string) env('DB_PASS_HUMAS', 'Humas#2026!'),
            'u_sarpras'     => (string) env('DB_PASS_SARPRAS', 'Sarpras#2026!'),
            'u_kesiswaan'   => (string) env('DB_PASS_KESISWAAN', 'Kesiswaan#2026!'),
            'u_kurikulum'   => (string) env('DB_PASS_KURIKULUM', 'Kurikulum#2026!'),
            'u_ekskul'      => (string) env('DB_PASS_EKSKUL', 'Ekskul#2026!'),
            'u_guru_tendik' => (string) env('DB_PASS_GURU_TENDIK', 'GuruTendik#2026!'),
            'u_siswa'       => (string) env('DB_PASS_SISWA', 'Siswa#2026!'),
            'u_masyarakat'  => (string) env('DB_PASS_MASYARAKAT', 'Masyarakat#2026!'),
        ];
    }
};