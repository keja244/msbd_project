<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('guru_tendik')) {
            Schema::table('guru_tendik', function (Blueprint $table) {
                if (! Schema::hasColumn('guru_tendik', 'foto')) {
                    $table->string('foto', 255)->nullable()->after('no_telepon');
                }
                if (! Schema::hasColumn('guru_tendik', 'status')) {
                    $table->enum('status', ['Aktif', 'Nonaktif'])->default('Aktif')->after('foto');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('guru_tendik')) {
            Schema::table('guru_tendik', function (Blueprint $table) {
                foreach (['status', 'foto'] as $col) {
                    if (Schema::hasColumn('guru_tendik', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
