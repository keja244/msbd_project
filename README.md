# Sistem Informasi Sekolah & Survei IKM — SMA Negeri 2 Medan (`msbd_project`)

Aplikasi web berbasis **Laravel 13 + MySQL** untuk pengelolaan portal informasi sekolah SMA Negeri 2 Medan sekaligus sistem **Survei Indeks Kepuasan Masyarakat (IKM)** multi-responden dengan kontrol akses berbasis peran (**RBAC**) hingga level user MySQL.

---

## 1. Fitur Utama

### A. Portal Informasi Sekolah (Publik)
- **Profil & Akademik:** Beranda, Tentang Sekolah (termasuk statistik prestasi otomatis), Kepala Sekolah, Sarana & Prasarana, OSIS, Rencana Pembelajaran Mendalam (RPM), Kalender Akademik, SPMB & Pengumuman Kelulusan.
- **Informasi & Galeri:** Berita Sekolah (`/berita` & `/berita/{slug}`), Artikel Edukasi (`/akademik/artikel`), Galeri Foto & Video (`/profil/galeri`).
- **Direktori & Ekstrakurikuler:** Direktori Siswa (`/direktori/siswa` dengan `NIS` & `NISN`), Direktori Guru & Pegawai (`/direktori/guru`), Direktori Alumni (`/direktori/alumni` + tombol **Hubungi Sekolah** ke `/kontak`), serta Direktori Ekstrakurikuler dinamis (`/ekstrakurikuler`, `/ekskul/{slug}`).

### B. Sistem Survei IKM & Dashboard Pengelola
- **Login Khusus Pengelola (Footer):** Jalur `/pengelola/masuk` khusus untuk role pengelola (`superadmin`, `kepsek`, `humas`, `sarpras`, `kepala_ekskul`, `kurikulum`, `kesiswaan`). Role responden ditolak dengan pesan aman.
- **Keamanan Sesi:** Idle timeout 30 menit, absolute timeout 8 jam, header `Cache-Control: no-store` pada halaman privat, *anti-bfcache* (`pageshow`), dan invalidasi tuntas + pembersihan cookie saat Logout.
- **Survei Dinamis Berbasis Target Responden:** Pengelola pertanyaan wajib memilih target responden (`siswa`, `guru_tendik`, `orang_tua_masyarakat`). Responden hanya melihat dan hanya dapat mengirim jawaban untuk pertanyaan sesuai target rolenya, serta status sudah mengisi dicatat per `survei_id` aktif.
- **Akun Massal (Khusus `superadmin`):** Pembuatan akun otomatis untuk seluruh siswa (`username` = `nis` / fallback `nisn`, `password` = `nisn`) dan guru/tendik (`username` & `password` = `nip`) dalam satu transaksi database.
- **Laporan & Ekspor:** Preview snapshot laporan, ekspor PDF (`barryvdh/laravel-dompdf`), dan spreadsheet (`openspout/openspout`).

---

## 2. Hak Akses Berbasis Role (RBAC)

| Role | Hak Akses Utama |
| :--- | :--- |
| **`admin` (Super Admin)** | Akses penuh seluruh sistem: manajemen akun (termasuk buat akun massal), aspek, periode, target, pertanyaan, hasil semua aspek, serta seluruh konten portal. |
| **`kepsek` (Kepala Sekolah)** | Monitoring ringkasan eksekutif, partisipasi, perbandingan, kategori responden, ranking aspek, dan generator laporan. |
| **`humas` (Humas)** | Manajemen Berita, Artikel, Galeri Foto & Video, Direktori Guru & Pegawai, periode & target survei, pertanyaan, serta hasil survei seluruh aspek. |
| **`sarpras` (Sarpras)** | Manajemen Fasilitas Sarpras, pertanyaan survei aspek Sarpras, dan hasil survei aspek Sarpras (terisolasi via koneksi `mysql_sarpras`). |
| **`kesiswaan` (Kesiswaan)** | Manajemen Prestasi, Direktori Siswa, Direktori Alumni, pertanyaan & hasil aspek Kesiswaan (terisolasi via `mysql_kesiswaan`). |
| **`kurikulum` (Kurikulum)** | Manajemen SPMB, Penerimaan Siswa Baru, Pengumuman Siswa, Rencana Pembelajaran, Kalender Akademik, pertanyaan & hasil aspek Kurikulum (`mysql_kurikulum`). |
| **`kepala_ekskul` (Kepala Ekskul)** | Dashboard khusus Kepala Ekskul (`/survei/dashboard/ekskul`) untuk mengelola Ekstrakurikuler, Agenda Aktivitas, dan Halaman OSIS. |
| **`siswa`, `guru`, `tendik`, `tamu`** | Pengisian survei IKM aktif sesuai target pertanyaan masing-masing (diblokir dari login pengelola footer). |

---

## 3. Skema Database Penting

- **`siswa`:** Menyimpan `nisn` (unik), `nis` (`VARCHAR(30)` unik, aman untuk angka berawalan nol), `nama_lengkap`, `kelas`, `jenis_kelamin`, `tahun_masuk`, `status`, dan `user_id`.
- **`guru_tendik`:** Menyimpan `nip` (unik), `nama_lengkap`, `jenis_kelamin`, `jabatan`, `bidang_studi`, `no_telepon`, `foto`, `status`, dan `user_id`.
- **`partisipasi` & `jawaban`:** Mencatat partisipasi per `survei_id` dengan unique constraint `(survei_id, siswa_id)`, `(survei_id, guru_tendik_id)`, dan `(survei_id, identitas_hash)` sehingga responden tidak bisa mengisi ganda pada survei aktif yang sama, tetapi tetap bisa mengisi survei aktif lain.
- **`target_responden` & `pertanyaan_target_responden`:** Relasi many-to-many target responden per butir pertanyaan.
- **`artikel`, `galeri_media`, `halaman_konten`, `kalender_kegiatan`, `ekskul_master`, `prestasi`:** Tabel konten portal sekolah.

---

## 4. Daftar Objek Database (View, Function, Procedure, Trigger)

### A. Objek yang Dipertahankan & Digunakan
- **Database Views:**
  - `v_jawaban_sarpras`, `v_jawaban_kesiswaan`, `v_jawaban_kurikulum`, `v_pertanyaan_sarpras`, `v_pertanyaan_kesiswaan`, `v_pertanyaan_kurikulum` — dipakai aktif oleh `HasilController`, `PertanyaanController`, `SarprasController`, dan `SurveiReportService` untuk isolasi akses divisi di level DBMS.
  - `v_ringkasan_prestasi_sekolah`, `v_statistik_prestasi_tahunan` — dipakai aktif oleh `App\Support\PrestasiStatistik` (halaman `/akademik/prestasi`, `/profil/tentang`, dan dashboard kesiswaan).
  - `v_rekap_rata_rata_ikm_per_aspek`, `v_rekap_ikm_both`, `v_ranking_aspek_ikm`, `v_ikm_both_per_kategori` — view rekapitulasi IKM (didefinisikan di model `RekapRataRataIkmPerAspek` & dipakai untuk query pelaporan).
- **Stored Functions:**
  - `fn_konversi_ikm_both`, `fn_konversi_predikat_mutu`, `fn_hitung_rata_ikm` — dipakai di dalam SQL View IKM.
  - `fn_hitung_poin_prestasi_tingkat`, `fn_total_prestasi_siswa` — dipakai untuk perhitungan poin dan total prestasi.
- **Stored Procedures:**
  - `sp_rekap_statistik_prestasi` — dipanggil melalui `PrestasiStatistik::rekapTahun()` pada MySQL (dengan fallback aman untuk SQLite).
  - `sp_submit_partisipasi_mixed`, `sp_rekap_nilai_ikm`, `sp_mutasi_siswa_ke_alumni`, `sp_catat_percobaan_login` — prosedur transaksi atomik inti di layer DBMS.
- **Triggers:**
  - Validasi kuesioner & penguncian: `trg_validasi_jenis_jawaban_insert/update`, `trg_before_insert_validasi_model_responden`, `trg_before_insert_validasi_waktu_isi_survei`, `trg_before_update_kunci_partisipasi`, `trg_before_update_kunci_survei_selesai`, `trg_before_insert_validasi_tahun_prestasi`.
  - Proteksi akun/role utama & audit log otomatis: `trg_before_delete_proteksi_admin_utama`, `trg_before_update_cegah_ubah_admin_sistem`, `trg_before_delete_proteksi_role_utama`, serta trigger `trg_after_*` yang menulis ke `log_aktivitas`.

### B. Objek Tidak Terpakai yang Dihapus
Melalui migration `2026_12_14_000200_cleanup_unused_database_objects.php`, objek yang tidak pernah dipakai aplikasi (seperti `v_rekap_partisipasi_per_kategori_responden`, `v_inventaris_sarpras_aktif`, `fn_cek_status_akun`, `sp_aktivitas_user_summary`, dll.) dihapus agar skema tetap bersih dan terawat.

---

## 5. Panduan Instalasi & Pengujian

```powershell
# 1. Instal dependensi
composer install
npm install
npm run build

# 2. Jalankan migrasi & seeder
php artisan migrate
php artisan db:seed

# 3. Jalankan test suite (menggunakan SQLite :memory: sesuai phpunit.xml)
php artisan test
```

---

## 6. Strategi Backup & Recovery

1. **Backup Rutin (PowerShell + `mysqldump`):**
   ```powershell
   .\scripts\backup.ps1
   ```
   Skrip menyimpan dump lengkap (tabel, data, View, SP, Function, Trigger) ke `storage\backups\msbd_project_YYYYMMDD_HHMMSS.sql` dengan retensi otomatis 14 hari.
2. **Restore Database Penuh:**
   ```powershell
   .\scripts\restore.ps1 -SqlFile "storage\backups\msbd_project_20261214_190000.sql"
   ```
3. **Verifikasi Pasca-Restore:**
   - Jalankan `php artisan migrate:status` untuk memastikan seluruh migrasi tercatat.
   - Uji akses halaman publik (`/`, `/berita`, `/akademik/prestasi`, `/profil/tentang`) dan login pengelola (`/pengelola/masuk`).
