<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ulasan_website')) {
            Schema::create('ulasan_website', function (Blueprint $table) {
                $table->id('ulasan_id');
                $table->string('nama', 80)->nullable();
                $table->unsignedTinyInteger('rating')->default(5);
                $table->text('komentar');
                $table->string('ip_hash', 64)->nullable()->index();
                $table->string('status', 20)->default('Tampil')->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ulasan_website');
    }
};
