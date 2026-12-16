<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('osis_items')) {
            Schema::create('osis_items', function (Blueprint $table) {
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_0900_ai_ci';
                $table->engine = 'InnoDB';

                $table->id();
                $table->string('judul', 150);
                $table->enum('kategori', ['pengurus', 'kegiatan'])->default('pengurus');
                $table->string('jabatan_divisi', 100)->nullable();
                $table->string('periode', 40)->nullable();
                $table->date('tanggal_kegiatan')->nullable();
                $table->text('deskripsi')->nullable();
                $table->string('foto', 255)->nullable();
                $table->enum('status', ['Aktif', 'Nonaktif'])->default('Aktif');
                $table->timestamps();
                $table->softDeletes();

                $table->index(['kategori', 'status'], 'idx_osis_kat_status');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('osis_items');
    }
};
