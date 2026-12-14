<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kalender_akademik')) {
            Schema::create('kalender_akademik', function (Blueprint $table) {
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_0900_ai_ci';
                $table->engine = 'InnoDB';

                $table->integer('kalender_id', true);
                $table->integer('user_id')->nullable();
                $table->string('judul', 180);
                $table->date('tanggal_mulai');
                $table->date('tanggal_selesai')->nullable();
                $table->enum('kategori', ['akademik', 'ujian', 'libur', 'kegiatan'])->default('akademik');
                $table->string('tahun_ajaran', 20)->default('2026/2027');
                $table->text('deskripsi')->nullable();
                $table->timestamp('created_at')->nullable()->useCurrent();
                $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
                $table->softDeletes();

                $table->index(['tanggal_mulai', 'tanggal_selesai'], 'idx_kal_akademik_tgl');
                $table->foreign('user_id', 'fk_kal_akademik_user')
                    ->references('user_id')
                    ->on('users')
                    ->onDelete('set null');
            });
        }

        if (! Schema::hasTable('rencana_pembelajaran')) {
            Schema::create('rencana_pembelajaran', function (Blueprint $table) {
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_0900_ai_ci';
                $table->engine = 'InnoDB';

                $table->integer('rpm_id', true);
                $table->integer('user_id')->nullable();
                $table->string('mata_pelajaran', 100);
                $table->enum('tingkat', ['X', 'XI', 'XII'])->default('X');
                $table->string('judul', 180);
                $table->enum('semester', ['Ganjil', 'Genap'])->default('Ganjil');
                $table->string('tahun_ajaran', 20)->default('2026/2027');
                $table->text('deskripsi')->nullable();
                $table->string('file_silabus', 255)->nullable();
                $table->string('file_rpm', 255)->nullable();
                $table->enum('status', ['Draft', 'Published'])->default('Published');
                $table->timestamp('created_at')->nullable()->useCurrent();
                $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
                $table->softDeletes();

                $table->index(['tingkat', 'mata_pelajaran'], 'idx_rpm_tingkat_mapel');
                $table->foreign('user_id', 'fk_rpm_user')
                    ->references('user_id')
                    ->on('users')
                    ->onDelete('set null');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rencana_pembelajaran');
        Schema::dropIfExists('kalender_akademik');
    }
};
