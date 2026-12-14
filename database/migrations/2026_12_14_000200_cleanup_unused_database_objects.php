<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Menghapus View, Stored Function, dan Stored Procedure yang tidak lagi
     * digunakan oleh aplikasi (sudah digantikan oleh Query Builder, Service,
     * atau View/SP inti yang lebih terstruktur).
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $unusedViews = [
            'v_hasil_survei_kesiswaan',
            'v_hasil_survei_kurikulum',
            'v_hasil_survei_sarpras',
            'v_hasil_survei_publik',
            'v_rekap_predikat_mutu_survei',
            'v_perbandingan_skor_per_kategori',
            'v_distribusi_skor_jawaban',
            'v_evaluasi_beban_pertanyaan_kritis',
            'v_evaluasi_pertanyaan_terendah',
            'v_riwayat_skor_antar_survei',
            'v_monitor_survei_berjalan',
            'v_ringkasan_progres_survei',
            'v_statistik_partisipasi_responden',
            'v_analisis_target_partisipasi_survei',
            'v_rekap_partisipasi_per_kategori_responden',
            'v_direktori_siswa_aktif_lengkap',
            'v_rekap_jumlah_siswa_per_kelas',
            'v_rekapitulasi_prestasi_per_siswa',
            'v_klasifikasi_prestasi_siswa_advanced',
            'v_prestasi_ekskul',
            'v_berita_ekskul',
            'v_inventaris_sarpras_aktif',
            'v_riwayat_aktivitas_pengguna_terbaru',
            'v_status_keaktifan_pengguna_sistem',
        ];

        foreach ($unusedViews as $view) {
            DB::unprepared("DROP VIEW IF EXISTS `{$view}`");
        }

        $unusedFunctions = [
            'fn_cek_status_akun',
            'fn_hitung_jumlah_siswa_per_kelas',
            'fn_hitung_rata_skor_fleksibel',
            'fn_hitung_sisa_hari_survei',
            'fn_is_survei_berjalan',
        ];

        foreach ($unusedFunctions as $fn) {
            DB::unprepared("DROP FUNCTION IF EXISTS `{$fn}`");
        }

        $unusedProcedures = [
            'sp_aktivitas_user_summary',
            'sp_bersihkan_log_lama',
            'sp_buat_akun_otomatis_siswa',
            'sp_pulihkan_akun_user',
            'sp_reset_password_user',
            'sp_ambil_saran_per_aspek',
            'sp_arsip_berita_kadaluarsa',
            'sp_cek_status_kelulusan_siswa',
            'sp_laporan_prestasi_sekolah',
            'sp_mutasi_siswa_lulus',
            'sp_proses_kenaikan_tingkat_kelas',
            'sp_salin_pertanyaan_survei',
        ];

        foreach ($unusedProcedures as $sp) {
            DB::unprepared("DROP PROCEDURE IF EXISTS `{$sp}`");
        }
    }

    public function down(): void
    {
        // Objek yang dihapus adalah objek non-aktif; pemulihan penuh dapat dijalankan
        // dengan me-rollback dan menjalankan ulang migration 000030-000035 bila diperlukan.
    }
};
