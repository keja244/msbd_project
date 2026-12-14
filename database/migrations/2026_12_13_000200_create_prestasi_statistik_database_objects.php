<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Objek database untuk perhitungan statistik prestasi secara otomatis:
     * 1. View `v_ringkasan_prestasi_sekolah` -> agregat global aman nilai nol (COALESCE).
     * 2. View `v_statistik_prestasi_tahunan` -> agregat prestasi per tahun dan tingkat.
     * 3. Stored Function `fn_hitung_poin_prestasi_tingkat` & `fn_total_prestasi_siswa`.
     * 4. Stored Procedure `sp_rekap_statistik_prestasi`.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW `v_ringkasan_prestasi_sekolah` AS
            SELECT
                COALESCE(COUNT(`p`.`prestasi_id`), 0) AS `total_prestasi`,
                COALESCE(SUM(CASE WHEN `p`.`tingkat` = 'Internasional' THEN 1 ELSE 0 END), 0) AS `total_internasional`,
                COALESCE(SUM(CASE WHEN `p`.`tingkat` = 'Nasional' THEN 1 ELSE 0 END), 0) AS `total_nasional`,
                COALESCE(SUM(CASE WHEN `p`.`tingkat` = 'Provinsi' THEN 1 ELSE 0 END), 0) AS `total_provinsi`,
                COALESCE(SUM(CASE WHEN `p`.`tingkat` = 'Kabupaten' THEN 1 ELSE 0 END), 0) AS `total_kabupaten`,
                COALESCE(SUM(CASE WHEN `p`.`ekskul_id` IS NOT NULL THEN 1 ELSE 0 END), 0) AS `total_prestasi_ekskul`,
                COALESCE(SUM(CASE WHEN `p`.`ekskul_id` IS NULL THEN 1 ELSE 0 END), 0) AS `total_prestasi_akademik`,
                COALESCE(MAX(`p`.`tahun`), YEAR(CURDATE())) AS `tahun_terbaru`,
                COALESCE((
                    SELECT COUNT(DISTINCT `ps`.`siswa_id`)
                    FROM `prestasi_siswa` `ps`
                    INNER JOIN `prestasi` `p2` ON `p2`.`prestasi_id` = `ps`.`prestasi_id`
                    WHERE `p2`.`deleted_at` IS NULL
                ), 0) AS `total_siswa_berprestasi`
            FROM `prestasi` `p`
            WHERE `p`.`deleted_at` IS NULL
            SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW `v_statistik_prestasi_tahunan` AS
            SELECT
                `p`.`tahun` AS `tahun`,
                `p`.`tingkat` AS `tingkat`,
                COUNT(`p`.`prestasi_id`) AS `jumlah_prestasi`,
                COALESCE(SUM(CASE WHEN `p`.`ekskul_id` IS NOT NULL THEN 1 ELSE 0 END), 0) AS `jumlah_ekskul`,
                COALESCE(SUM(CASE WHEN `p`.`ekskul_id` IS NULL THEN 1 ELSE 0 END), 0) AS `jumlah_non_ekskul`,
                COALESCE(SUM(
                    CASE `p`.`tingkat`
                        WHEN 'Internasional' THEN 100
                        WHEN 'Nasional' THEN 75
                        WHEN 'Provinsi' THEN 50
                        WHEN 'Kabupaten' THEN 25
                        ELSE 10
                    END
                ), 0) AS `total_poin_prestasi`
            FROM `prestasi` `p`
            WHERE `p`.`deleted_at` IS NULL
            GROUP BY `p`.`tahun`, `p`.`tingkat`
            SQL);

        DB::unprepared('DROP FUNCTION IF EXISTS `fn_hitung_poin_prestasi_tingkat`');
        DB::unprepared(<<<'SQL'
            CREATE FUNCTION `fn_hitung_poin_prestasi_tingkat` (`p_tingkat` VARCHAR(30))
            RETURNS INT
            DETERMINISTIC
            BEGIN
                RETURN CASE `p_tingkat`
                    WHEN 'Internasional' THEN 100
                    WHEN 'Nasional' THEN 75
                    WHEN 'Provinsi' THEN 50
                    WHEN 'Kabupaten' THEN 25
                    ELSE 0
                END;
            END
            SQL);

        DB::unprepared('DROP FUNCTION IF EXISTS `fn_total_prestasi_siswa`');
        DB::unprepared(<<<'MYSQL'
            CREATE FUNCTION `fn_total_prestasi_siswa` (`p_siswa_id` INT)
            RETURNS INT
            READS SQL DATA
            SQL SECURITY INVOKER
            BEGIN
                DECLARE v_total INT DEFAULT 0;
                SELECT COALESCE(COUNT(DISTINCT `ps`.`prestasi_id`), 0) INTO v_total
                FROM `prestasi_siswa` `ps`
                INNER JOIN `prestasi` `p` ON `p`.`prestasi_id` = `ps`.`prestasi_id`
                WHERE `ps`.`siswa_id` = `p_siswa_id`
                  AND `p`.`deleted_at` IS NULL;
                RETURN COALESCE(v_total, 0);
            END
            MYSQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_rekap_statistik_prestasi`');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE `sp_rekap_statistik_prestasi` (IN `p_tahun` INT)
            BEGIN
                SELECT
                    COALESCE(COUNT(`p`.`prestasi_id`), 0) AS `total_prestasi`,
                    COALESCE(SUM(CASE WHEN `p`.`tingkat` = 'Internasional' THEN 1 ELSE 0 END), 0) AS `total_internasional`,
                    COALESCE(SUM(CASE WHEN `p`.`tingkat` = 'Nasional' THEN 1 ELSE 0 END), 0) AS `total_nasional`,
                    COALESCE(SUM(CASE WHEN `p`.`tingkat` = 'Provinsi' THEN 1 ELSE 0 END), 0) AS `total_provinsi`,
                    COALESCE(SUM(CASE WHEN `p`.`tingkat` = 'Kabupaten' THEN 1 ELSE 0 END), 0) AS `total_kabupaten`,
                    COALESCE(SUM(`fn_hitung_poin_prestasi_tingkat`(`p`.`tingkat`)), 0) AS `total_poin`
                FROM `prestasi` `p`
                WHERE `p`.`deleted_at` IS NULL
                  AND (`p_tahun` IS NULL OR `p`.`tahun` = `p_tahun`);
            END
            SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_rekap_statistik_prestasi`');
        DB::unprepared('DROP FUNCTION IF EXISTS `fn_total_prestasi_siswa`');
        DB::unprepared('DROP FUNCTION IF EXISTS `fn_hitung_poin_prestasi_tingkat`');
        DB::unprepared('DROP VIEW IF EXISTS `v_statistik_prestasi_tahunan`');
        DB::unprepared('DROP VIEW IF EXISTS `v_ringkasan_prestasi_sekolah`');
    }
};
