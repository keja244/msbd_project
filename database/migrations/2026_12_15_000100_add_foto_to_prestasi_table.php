<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('prestasi')) {
            return;
        }

        Schema::table('prestasi', function (Blueprint $table) {
            if (! Schema::hasColumn('prestasi', 'foto')) {
                $table->string('foto', 255)->nullable()->after('keterangan');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('prestasi')) {
            return;
        }

        Schema::table('prestasi', function (Blueprint $table) {
            if (Schema::hasColumn('prestasi', 'foto')) {
                $table->dropColumn('foto');
            }
        });
    }
};
