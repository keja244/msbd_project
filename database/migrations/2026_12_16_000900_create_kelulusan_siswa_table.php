<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kelulusan_siswa')) {
            Schema::create('kelulusan_siswa', function (Blueprint $table) {
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_0900_ai_ci';
                $table->engine = 'InnoDB';

                $table->id();
                $table->string('nama', 120);
                $table->string('nisn', 20)->unique('uq_kelulusan_nisn');
                $table->string('kelas_jurusan', 60)->nullable();
                $table->enum('status_lulus', ['Lulus', 'Tidak Lulus'])->default('Lulus');
                $table->string('nomor_surat', 80)->nullable();
                $table->text('keterangan')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['status_lulus', 'nama'], 'idx_kelulusan_status_nama');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kelulusan_siswa');
    }
};
