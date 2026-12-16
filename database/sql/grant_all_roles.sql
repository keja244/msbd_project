-- ============================================================================
-- AUDIT & KELENGKAPAN GRANT MYSQL SELURUH ROLE (LEAST PRIVILEGE)
-- Database: msbd_project
-- Jalankan sebagai user admin/root MySQL bila diperlukan di server produksi/lokal.
-- ============================================================================

-- 1. Pastikan user tata_usaha tersedia
CREATE USER IF NOT EXISTS 'u_tata_usaha'@'localhost' IDENTIFIED BY 'TataUsaha#2026!';

-- 2. Super Admin
GRANT ALL PRIVILEGES ON `msbd_project`.* TO 'u_superadmin'@'localhost' WITH GRANT OPTION;

-- 3. Tata Usaha (khusus Direktori Guru & Tendik)
GRANT SELECT, INSERT, UPDATE, DELETE ON `msbd_project`.`guru_tendik` TO 'u_tata_usaha'@'localhost';
GRANT SELECT ON `msbd_project`.`users` TO 'u_tata_usaha'@'localhost';
GRANT SELECT ON `msbd_project`.`roles` TO 'u_tata_usaha'@'localhost';
GRANT INSERT ON `msbd_project`.`log_aktivitas` TO 'u_tata_usaha'@'localhost';

-- 4. Kepala Ekstrakurikuler (u_ekskul)
GRANT SELECT, INSERT, UPDATE, DELETE ON `msbd_project`.`ekskul_master` TO 'u_ekskul'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `msbd_project`.`ekskul_aktivitas` TO 'u_ekskul'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `msbd_project`.`ekskul_galeri` TO 'u_ekskul'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `msbd_project`.`ekskul_organisasi` TO 'u_ekskul'@'localhost';
GRANT SELECT, INSERT, UPDATE ON `msbd_project`.`halaman_konten` TO 'u_ekskul'@'localhost';
GRANT SELECT ON `msbd_project`.`guru_tendik` TO 'u_ekskul'@'localhost';
GRANT SELECT ON `msbd_project`.`siswa` TO 'u_ekskul'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `msbd_project`.`v_prestasi_ekskul` TO 'u_ekskul'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `msbd_project`.`v_berita_ekskul` TO 'u_ekskul'@'localhost';
GRANT INSERT ON `msbd_project`.`log_aktivitas` TO 'u_ekskul'@'localhost';

-- 5. Kesiswaan (u_kesiswaan)
GRANT SELECT, INSERT, UPDATE, DELETE ON `msbd_project`.`v_pertanyaan_kesiswaan` TO 'u_kesiswaan'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `msbd_project`.`pertanyaan_opsi` TO 'u_kesiswaan'@'localhost';
GRANT SELECT ON `msbd_project`.`pertanyaan_target_responden` TO 'u_kesiswaan'@'localhost';
GRANT SELECT ON `msbd_project`.`v_jawaban_kesiswaan` TO 'u_kesiswaan'@'localhost';
GRANT SELECT ON `msbd_project`.`v_hasil_survei_kesiswaan` TO 'u_kesiswaan'@'localhost';
GRANT SELECT ON `msbd_project`.`survei` TO 'u_kesiswaan'@'localhost';
GRANT SELECT ON `msbd_project`.`aspek` TO 'u_kesiswaan'@'localhost';
GRANT SELECT ON `msbd_project`.`kategori_responden` TO 'u_kesiswaan'@'localhost';
GRANT SELECT, INSERT, UPDATE ON `msbd_project`.`siswa` TO 'u_kesiswaan'@'localhost';
GRANT SELECT, INSERT, UPDATE ON `msbd_project`.`alumni` TO 'u_kesiswaan'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `msbd_project`.`prestasi` TO 'u_kesiswaan'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `msbd_project`.`prestasi_siswa` TO 'u_kesiswaan'@'localhost';
GRANT SELECT ON `msbd_project`.`ekskul_master` TO 'u_kesiswaan'@'localhost';
GRANT SELECT ON `msbd_project`.`ekskul_aktivitas` TO 'u_kesiswaan'@'localhost';
GRANT SELECT ON `msbd_project`.`v_rekap_statistik_prestasi` TO 'u_kesiswaan'@'localhost';
GRANT SELECT ON `msbd_project`.`v_prestasi_per_tahun` TO 'u_kesiswaan'@'localhost';
GRANT INSERT ON `msbd_project`.`log_aktivitas` TO 'u_kesiswaan'@'localhost';

-- 6. Kurikulum (u_kurikulum)
GRANT SELECT, INSERT, UPDATE, DELETE ON `msbd_project`.`v_pertanyaan_kurikulum` TO 'u_kurikulum'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `msbd_project`.`pertanyaan_opsi` TO 'u_kurikulum'@'localhost';
GRANT SELECT ON `msbd_project`.`pertanyaan_target_responden` TO 'u_kurikulum'@'localhost';
GRANT SELECT ON `msbd_project`.`v_jawaban_kurikulum` TO 'u_kurikulum'@'localhost';
GRANT SELECT ON `msbd_project`.`v_hasil_survei_kurikulum` TO 'u_kurikulum'@'localhost';
GRANT SELECT ON `msbd_project`.`survei` TO 'u_kurikulum'@'localhost';
GRANT SELECT ON `msbd_project`.`aspek` TO 'u_kurikulum'@'localhost';
GRANT SELECT ON `msbd_project`.`kategori_responden` TO 'u_kurikulum'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `msbd_project`.`kalender_akademik` TO 'u_kurikulum'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `msbd_project`.`rpm_perangkat` TO 'u_kurikulum'@'localhost';
GRANT SELECT, INSERT, UPDATE ON `msbd_project`.`halaman_konten` TO 'u_kurikulum'@'localhost';
GRANT INSERT ON `msbd_project`.`log_aktivitas` TO 'u_kurikulum'@'localhost';

-- 7. Sarpras (u_sarpras)
GRANT SELECT, INSERT, UPDATE, DELETE ON `msbd_project`.`sarana_prasarana` TO 'u_sarpras'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `msbd_project`.`v_pertanyaan_sarpras` TO 'u_sarpras'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `msbd_project`.`pertanyaan_opsi` TO 'u_sarpras'@'localhost';
GRANT SELECT ON `msbd_project`.`pertanyaan_target_responden` TO 'u_sarpras'@'localhost';
GRANT SELECT ON `msbd_project`.`v_jawaban_sarpras` TO 'u_sarpras'@'localhost';
GRANT SELECT ON `msbd_project`.`v_hasil_survei_sarpras` TO 'u_sarpras'@'localhost';
GRANT SELECT ON `msbd_project`.`survei` TO 'u_sarpras'@'localhost';
GRANT SELECT ON `msbd_project`.`aspek` TO 'u_sarpras'@'localhost';
GRANT SELECT ON `msbd_project`.`kategori_responden` TO 'u_sarpras'@'localhost';
GRANT INSERT ON `msbd_project`.`log_aktivitas` TO 'u_sarpras'@'localhost';

-- 8. Responden (u_siswa, u_guru_tendik, u_masyarakat) - Draf Survei
GRANT SELECT, INSERT, UPDATE, DELETE ON `msbd_project`.`survei_draf` TO 'u_siswa'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `msbd_project`.`survei_draf` TO 'u_guru_tendik'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `msbd_project`.`survei_draf` TO 'u_masyarakat'@'localhost';

FLUSH PRIVILEGES;
