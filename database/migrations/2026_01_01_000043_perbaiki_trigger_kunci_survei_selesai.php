<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS `trg_before_update_kunci_survei_selesai`');

        // Selesai -> Arsip diizinkan (arsip hanya retensi data);
        // Selesai -> Aktif tetap diblokir agar hasil survei yang sudah
        // ditutup tidak dapat diubah lewat reaktivasi.
        DB::unprepared(<<<SQL
            CREATE TRIGGER `trg_before_update_kunci_survei_selesai` BEFORE UPDATE ON `survei` FOR EACH ROW BEGIN
                IF OLD.status = 'Selesai' AND NEW.status = 'Aktif' THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Gagal: Survei yang sudah berstatus Selesai tidak dapat diaktifkan kembali!';
                END IF;
            END
            SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS `trg_before_update_kunci_survei_selesai`');

        // Kembalikan definisi trigger lama dari migrasi 000038
        // agar rollback tidak menghilangkan perlindungan status survei.
        DB::unprepared(<<<SQL
            CREATE TRIGGER `trg_before_update_kunci_survei_selesai` BEFORE UPDATE ON `survei` FOR EACH ROW BEGIN
                IF OLD.status = 'Selesai' AND NEW.status != 'Selesai' THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Gagal: Survei yang sudah berstatus Selesai tidak dapat diubah kembali!';
                END IF;
            END
            SQL);
    }
};
