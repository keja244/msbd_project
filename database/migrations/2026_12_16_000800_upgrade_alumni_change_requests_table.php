<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('alumni_change_requests')) {
            Schema::table('alumni_change_requests', function (Blueprint $table) {
                if (! Schema::hasColumn('alumni_change_requests', 'jenis_pengajuan')) {
                    $table->enum('jenis_pengajuan', ['perubahan', 'baru'])->default('perubahan')->after('id');
                }
                if (! Schema::hasColumn('alumni_change_requests', 'nisn')) {
                    $table->string('nisn', 20)->nullable()->after('nis');
                }
            });

            if (DB::getDriverName() === 'mysql') {
                DB::statement('ALTER TABLE `alumni_change_requests` MODIFY COLUMN `alumni_id` INT NULL');
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('alumni_change_requests')) {
            Schema::table('alumni_change_requests', function (Blueprint $table) {
                if (Schema::hasColumn('alumni_change_requests', 'jenis_pengajuan')) {
                    $table->dropColumn('jenis_pengajuan');
                }
                if (Schema::hasColumn('alumni_change_requests', 'nisn')) {
                    $table->dropColumn('nisn');
                }
            });
        }
    }
};
