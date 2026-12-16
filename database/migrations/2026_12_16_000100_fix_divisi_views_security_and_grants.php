<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('roles')) {
            $exists = DB::table('roles')->where('nama_role', 'Tata Usaha')->exists();
            if (! $exists) {
                DB::table('roles')->insert([
                    'nama_role' => 'Tata Usaha',
                    'deskripsi' => 'Pengelola Direktori Guru & Tenaga Kependidikan.',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $db = (string) DB::getDatabaseName();
        $host = (string) env('DB_GRANT_HOST', 'localhost');
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $db)) {
            return;
        }

        // Perbaiki view divisi/ekskul/publik dari SQL SECURITY INVOKER -> SQL SECURITY DEFINER
        // agar akun divisi (u_kesiswaan, u_kurikulum, u_sarpras, u_ekskul) dapat membaca view
        // tanpa error 1356 (invoker lacks rights on base table) sambil tetap mempertahankan least privilege.
        $views = [
            "CREATE OR REPLACE SQL SECURITY DEFINER VIEW `{$db}`.`v_pertanyaan_sarpras` AS
             SELECT * FROM `{$db}`.`pertanyaan` WHERE `aspek_id` = 4 WITH CHECK OPTION",
            "CREATE OR REPLACE SQL SECURITY DEFINER VIEW `{$db}`.`v_hasil_survei_sarpras` AS
             SELECT * FROM `{$db}`.`v_rekap_rata_rata_ikm_per_aspek` WHERE `aspek_id` = 4",
            "CREATE OR REPLACE SQL SECURITY DEFINER VIEW `{$db}`.`v_pertanyaan_kesiswaan` AS
             SELECT * FROM `{$db}`.`pertanyaan` WHERE `aspek_id` IN (5, 6) WITH CHECK OPTION",
            "CREATE OR REPLACE SQL SECURITY DEFINER VIEW `{$db}`.`v_hasil_survei_kesiswaan` AS
             SELECT * FROM `{$db}`.`v_rekap_rata_rata_ikm_per_aspek` WHERE `aspek_id` IN (5, 6)",
            "CREATE OR REPLACE SQL SECURITY DEFINER VIEW `{$db}`.`v_pertanyaan_kurikulum` AS
             SELECT * FROM `{$db}`.`pertanyaan` WHERE `aspek_id` IN (7, 8) WITH CHECK OPTION",
            "CREATE OR REPLACE SQL SECURITY DEFINER VIEW `{$db}`.`v_hasil_survei_kurikulum` AS
             SELECT * FROM `{$db}`.`v_rekap_rata_rata_ikm_per_aspek` WHERE `aspek_id` IN (7, 8)",
            "CREATE OR REPLACE SQL SECURITY DEFINER VIEW `{$db}`.`v_berita_ekskul` AS
             SELECT * FROM `{$db}`.`berita` WHERE `kategori` = 'Ekstrakurikuler' WITH CHECK OPTION",
            "CREATE OR REPLACE SQL SECURITY DEFINER VIEW `{$db}`.`v_prestasi_ekskul` AS
             SELECT * FROM `{$db}`.`prestasi` WHERE `ekskul_id` IS NOT NULL WITH CHECK OPTION",
            "CREATE OR REPLACE SQL SECURITY DEFINER VIEW `{$db}`.`v_hasil_survei_publik` AS
             SELECT r.*
             FROM `{$db}`.`v_rekap_ikm_both` r
             JOIN `{$db}`.`survei` s ON r.`survei_id` = s.`survei_id`
             WHERE s.`status` = 'Selesai' AND s.`deleted_at` IS NULL",
        ];

        foreach ($views as $sql) {
            try {
                DB::unprepared($sql);
            } catch (\Throwable) {
                // Lewati jika koneksi migration tidak memiliki hak ALTER/CREATE VIEW.
            }
        }

        // Provision user u_tata_usaha dan lengkapi GRANT least-privilege seluruh role.
        $tuPass = str_replace("'", "''", (string) env('DB_PASS_TATA_USAHA', 'TataUsaha#2026!'));
        try {
            DB::unprepared("CREATE USER IF NOT EXISTS 'u_tata_usaha'@'{$host}' IDENTIFIED BY '{$tuPass}'");
        } catch (\Throwable) {
            return;
        }

        $grants = [
            // Tata Usaha: khusus kelola Direktori Guru & Tendik
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`guru_tendik` TO 'u_tata_usaha'@'{$host}'",
            "GRANT SELECT ON `{$db}`.`users` TO 'u_tata_usaha'@'{$host}'",
            "GRANT SELECT ON `{$db}`.`roles` TO 'u_tata_usaha'@'{$host}'",
            "GRANT INSERT ON `{$db}`.`log_aktivitas` TO 'u_tata_usaha'@'{$host}'",

            // Kesiswaan: tambahan akses pertanyaan_target_responden, ekskul_master (dropdown), prestasi views, survei_draf
            "GRANT SELECT ON `{$db}`.`pertanyaan_target_responden` TO 'u_kesiswaan'@'{$host}'",
            "GRANT SELECT ON `{$db}`.`ekskul_master` TO 'u_kesiswaan'@'{$host}'",
            "GRANT SELECT ON `{$db}`.`ekskul_aktivitas` TO 'u_kesiswaan'@'{$host}'",
            "GRANT SELECT ON `{$db}`.`v_pertanyaan_kesiswaan` TO 'u_kesiswaan'@'{$host}'",
            "GRANT SELECT ON `{$db}`.`v_hasil_survei_kesiswaan` TO 'u_kesiswaan'@'{$host}'",
            "GRANT SELECT ON `{$db}`.`v_rekap_statistik_prestasi` TO 'u_kesiswaan'@'{$host}'",
            "GRANT SELECT ON `{$db}`.`v_prestasi_per_tahun` TO 'u_kesiswaan'@'{$host}'",
            "GRANT INSERT ON `{$db}`.`log_aktivitas` TO 'u_kesiswaan'@'{$host}'",

            // Kurikulum: tambahan akses kalender_akademik, rpm_perangkat, halaman_konten, target responden
            "GRANT SELECT ON `{$db}`.`pertanyaan_target_responden` TO 'u_kurikulum'@'{$host}'",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`kalender_akademik` TO 'u_kurikulum'@'{$host}'",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`rpm_perangkat` TO 'u_kurikulum'@'{$host}'",
            "GRANT SELECT, INSERT, UPDATE ON `{$db}`.`halaman_konten` TO 'u_kurikulum'@'{$host}'",
            "GRANT SELECT ON `{$db}`.`v_pertanyaan_kurikulum` TO 'u_kurikulum'@'{$host}'",
            "GRANT SELECT ON `{$db}`.`v_hasil_survei_kurikulum` TO 'u_kurikulum'@'{$host}'",
            "GRANT INSERT ON `{$db}`.`log_aktivitas` TO 'u_kurikulum'@'{$host}'",

            // Sarpras: tambahan akses target responden & log
            "GRANT SELECT ON `{$db}`.`pertanyaan_target_responden` TO 'u_sarpras'@'{$host}'",
            "GRANT SELECT ON `{$db}`.`v_pertanyaan_sarpras` TO 'u_sarpras'@'{$host}'",
            "GRANT SELECT ON `{$db}`.`v_hasil_survei_sarpras` TO 'u_sarpras'@'{$host}'",
            "GRANT INSERT ON `{$db}`.`log_aktivitas` TO 'u_sarpras'@'{$host}'",

            // Ekskul (kepala_ekskul): akses penuh ekskul + OSIS halaman_konten + dropdown guru/siswa
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`ekskul_master` TO 'u_ekskul'@'{$host}'",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`ekskul_aktivitas` TO 'u_ekskul'@'{$host}'",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`ekskul_galeri` TO 'u_ekskul'@'{$host}'",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`ekskul_organisasi` TO 'u_ekskul'@'{$host}'",
            "GRANT SELECT, INSERT, UPDATE ON `{$db}`.`halaman_konten` TO 'u_ekskul'@'{$host}'",
            "GRANT SELECT ON `{$db}`.`guru_tendik` TO 'u_ekskul'@'{$host}'",
            "GRANT SELECT ON `{$db}`.`prestasi` TO 'u_ekskul'@'{$host}'",
            "GRANT INSERT ON `{$db}`.`log_aktivitas` TO 'u_ekskul'@'{$host}'",

            // Humas: tambahan akses tabel konten portal terbaru
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`artikel` TO 'u_humas'@'{$host}'",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`galeri_media` TO 'u_humas'@'{$host}'",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`kalender_akademik` TO 'u_humas'@'{$host}'",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`rpm_perangkat` TO 'u_humas'@'{$host}'",
            "GRANT SELECT, INSERT, UPDATE ON `{$db}`.`halaman_konten` TO 'u_humas'@'{$host}'",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`prestasi` TO 'u_humas'@'{$host}'",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`ekskul_master` TO 'u_humas'@'{$host}'",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`ekskul_aktivitas` TO 'u_humas'@'{$host}'",
            "GRANT SELECT ON `{$db}`.`v_rekap_statistik_prestasi` TO 'u_humas'@'{$host}'",
            "GRANT SELECT ON `{$db}`.`v_prestasi_per_tahun` TO 'u_humas'@'{$host}'",

            // Responden: akses survei_draf agar fitur simpan draf responden bekerja dengan akun role
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`survei_draf` TO 'u_siswa'@'{$host}'",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`survei_draf` TO 'u_guru_tendik'@'{$host}'",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$db}`.`survei_draf` TO 'u_masyarakat'@'{$host}'",
        ];

        foreach ($grants as $sql) {
            try {
                DB::unprepared($sql);
            } catch (\Throwable) {
                // Abaikan bila tabel/view tertentu belum dibuat atau hak GRANT terbatas.
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('roles')) {
            DB::table('roles')->where('nama_role', 'Tata Usaha')->delete();
        }
    }
};
