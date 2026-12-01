<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tahap 0 - Fondasi:
 * A. Role "Kepala Sekolah" (akses hasil seluruh sekolah, read-only, idempoten).
 * B. Tabel "target_partisipasi" (target responden per pasangan survei + kategori responden,
 *    tanpa data awal).
 *
 * Kolom aspek.bobot tetap khusus perhitungan IKM (bukan tingkat kepentingan).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // A1. Cegah duplikasi nama_role (login mencocokkan lewat nama_role).
        Schema::table('roles', function (Blueprint $table) {
            $table->unique('nama_role', 'uq_roles_nama_role');
        });

        // A2. Tambahkan role Kepala Sekolah bila belum ada.
        DB::unprepared(<<<SQL
            INSERT INTO `roles` (`nama_role`, `deskripsi`)
            SELECT 'Kepala Sekolah', 'Melihat seluruh hasil dan analisis survei sekolah secara read-only, tanpa hak mengelola konfigurasi sistem.'
            WHERE NOT EXISTS (
                SELECT 1 FROM `roles` WHERE `nama_role` = 'Kepala Sekolah'
            )
            SQL);

        // A3 tidak diperlukan: HasilController::ambilAspekAkses() sudah
        // memberikan akses seluruh aspek kepada kepsek melalui nilai null,
        // jadi pemetaan role_aspek untuk Kepala Sekolah tidak dibuat.

        // B. Target partisipasi per survei dan kategori responden (tanpa data awal).
        Schema::create('target_partisipasi', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_0900_ai_ci';
            $table->engine = 'InnoDB';

            $table->integer('target_partisipasi_id', true);
            $table->integer('survei_id');
            $table->integer('kategori_id');
            $table->unsignedInteger('target_responden');

            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();

            $table->unique(['survei_id', 'kategori_id'], 'uq_target_partisipasi_survei_kategori');
            $table->index('kategori_id', 'kategori_id');

            $table->foreign('survei_id', 'fk_target_partisipasi_survei')->references('survei_id')->on('survei')->onDelete('cascade');
            $table->foreign('kategori_id', 'fk_target_partisipasi_kategori')->references('kategori_id')->on('kategori_responden')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * Keamanan data diprioritaskan: role Kepala Sekolah dan pemetaan
     * role_aspek tidak dihapus saat rollback, karena migration ini tidak
     * dapat membedakan data yang ia buat dengan data yang sudah ada
     * sebelumnya. Rollback hanya membalik perubahan struktur.
     */
    public function down(): void
    {
        Schema::dropIfExists('target_partisipasi');

        // Lepas unique index hanya jika masih tersedia.
        $indexAda = ! empty(DB::select(
            "SELECT 1 FROM information_schema.statistics
             WHERE table_schema = DATABASE()
               AND table_name = 'roles'
               AND index_name = 'uq_roles_nama_role'
             LIMIT 1"
        ));

        if ($indexAda) {
            Schema::table('roles', function (Blueprint $table) {
                $table->dropUnique('uq_roles_nama_role');
            });
        }
    }
};
