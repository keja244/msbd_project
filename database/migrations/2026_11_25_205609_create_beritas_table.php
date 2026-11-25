<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('beritas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('judul');
            $table->string('slug')->unique();
            $table->string('kategori')->default('prestasi');
            $table->string('ringkasan', 300);
            $table->longText('isi');
            $table->string('gambar')->nullable();
            $table->date('tanggal_terbit');
            $table->boolean('is_published')->default(false);
            $table->timestamps();

            $table->index(['is_published', 'tanggal_terbit']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beritas');
    }
};