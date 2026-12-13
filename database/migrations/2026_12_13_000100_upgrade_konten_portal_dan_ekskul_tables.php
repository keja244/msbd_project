<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Memperluas skema portal sekolah agar konten artikel, galeri,
     * halaman akademik/SPMB/OSIS, kalender, dan detail ekstrakurikuler
     * terkelola penuh dari database dengan otorisasi berbasis role.
     */
    public function up(): void
    {
        if (Schema::hasTable('ekskul_master')) {
            Schema::table('ekskul_master', function (Blueprint $table) {
                if (! Schema::hasColumn('ekskul_master', 'slug')) {
                    $table->string('slug', 120)->nullable()->after('nama_ekskul');
                    $table->unique('slug', 'uq_ekskul_master_slug');
                }
                if (! Schema::hasColumn('ekskul_master', 'kategori_ekskul')) {
                    $table->string('kategori_ekskul', 60)->default('Keterampilan')->after('slug');
                }
                if (! Schema::hasColumn('ekskul_master', 'jadwal_latihan')) {
                    $table->string('jadwal_latihan', 120)->nullable()->after('deskripsi');
                }
                if (! Schema::hasColumn('ekskul_master', 'lokasi_latihan')) {
                    $table->string('lokasi_latihan', 120)->nullable()->after('jadwal_latihan');
                }
            });
        }

        if (! Schema::hasTable('artikel')) {
            Schema::create('artikel', function (Blueprint $table) {
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_0900_ai_ci';
                $table->engine = 'InnoDB';

                $table->integer('artikel_id', true);
                $table->integer('user_id')->nullable();
                $table->string('judul', 180);
                $table->string('slug', 200)->unique('uq_artikel_slug');
                $table->string('kategori', 60)->default('Edukasi');
                $table->string('penulis', 100)->nullable();
                $table->text('ringkasan')->nullable();
                $table->longText('konten');
                $table->string('gambar_utama', 255)->nullable();
                $table->enum('status', ['Draft', 'Published'])->default('Published');
                $table->timestamp('created_at')->nullable()->useCurrent();
                $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
                $table->softDeletes();

                $table->index(['status', 'created_at'], 'idx_artikel_status_created');
                $table->index('user_id', 'idx_artikel_user');

                $table->foreign('user_id', 'fk_artikel_user')
                    ->references('user_id')
                    ->on('users')
                    ->onDelete('set null');
            });
        }

        if (! Schema::hasTable('galeri_media')) {
            Schema::create('galeri_media', function (Blueprint $table) {
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_0900_ai_ci';
                $table->engine = 'InnoDB';

                $table->integer('galeri_media_id', true);
                $table->integer('user_id')->nullable();
                $table->string('judul', 180);
                $table->enum('tipe', ['foto', 'video'])->default('foto');
                $table->string('kategori', 60)->default('Kegiatan');
                $table->string('path_file', 255);
                $table->string('poster', 255)->nullable();
                $table->text('deskripsi')->nullable();
                $table->enum('status', ['Draft', 'Published'])->default('Published');
                $table->timestamp('created_at')->nullable()->useCurrent();
                $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
                $table->softDeletes();

                $table->index(['tipe', 'status'], 'idx_galeri_tipe_status');
                $table->index('user_id', 'idx_galeri_media_user');

                $table->foreign('user_id', 'fk_galeri_media_user')
                    ->references('user_id')
                    ->on('users')
                    ->onDelete('set null');
            });
        }

        if (! Schema::hasTable('halaman_konten')) {
            Schema::create('halaman_konten', function (Blueprint $table) {
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_0900_ai_ci';
                $table->engine = 'InnoDB';

                $table->integer('konten_id', true);
                $table->string('kunci', 80)->unique('uq_halaman_konten_kunci');
                $table->string('judul', 180);
                $table->string('subjudul', 255)->nullable();
                $table->longText('isi')->nullable();
                $table->json('metadata')->nullable();
                $table->integer('updated_by')->nullable();
                $table->timestamp('created_at')->nullable()->useCurrent();
                $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();

                $table->foreign('updated_by', 'fk_halaman_konten_user')
                    ->references('user_id')
                    ->on('users')
                    ->onDelete('set null');
            });
        }

        if (! Schema::hasTable('kalender_kegiatan')) {
            Schema::create('kalender_kegiatan', function (Blueprint $table) {
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_0900_ai_ci';
                $table->engine = 'InnoDB';

                $table->integer('kegiatan_id', true);
                $table->integer('user_id')->nullable();
                $table->string('judul', 180);
                $table->date('tanggal_mulai');
                $table->date('tanggal_selesai')->nullable();
                $table->string('kategori', 60)->default('Akademik');
                $table->string('tahun_ajaran', 20)->default('2026/2027');
                $table->text('deskripsi')->nullable();
                $table->timestamp('created_at')->nullable()->useCurrent();
                $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
                $table->softDeletes();

                $table->index(['tanggal_mulai', 'tanggal_selesai'], 'idx_kalender_tanggal');

                $table->foreign('user_id', 'fk_kalender_user')
                    ->references('user_id')
                    ->on('users')
                    ->onDelete('set null');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kalender_kegiatan');
        Schema::dropIfExists('halaman_konten');
        Schema::dropIfExists('galeri_media');
        Schema::dropIfExists('artikel');

        if (Schema::hasTable('ekskul_master')) {
            Schema::table('ekskul_master', function (Blueprint $table) {
                if (Schema::hasColumn('ekskul_master', 'slug')) {
                    $table->dropUnique('uq_ekskul_master_slug');
                    $table->dropColumn('slug');
                }
                foreach (['kategori_ekskul', 'jadwal_latihan', 'lokasi_latihan'] as $col) {
                    if (Schema::hasColumn('ekskul_master', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
