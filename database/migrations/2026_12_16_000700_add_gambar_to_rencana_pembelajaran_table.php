<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rencana_pembelajaran') && ! Schema::hasColumn('rencana_pembelajaran', 'gambar')) {
            Schema::table('rencana_pembelajaran', function (Blueprint $table) {
                $table->string('gambar', 255)->nullable()->after('deskripsi');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('rencana_pembelajaran') && Schema::hasColumn('rencana_pembelajaran', 'gambar')) {
            Schema::table('rencana_pembelajaran', function (Blueprint $table) {
                $table->dropColumn('gambar');
            });
        }
    }
};
