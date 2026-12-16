<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('guru_tendik') && Schema::hasColumn('guru_tendik', 'status')) {
            if (DB::getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE `guru_tendik` MODIFY COLUMN `status` ENUM('Aktif', 'Nonaktif', 'Purnabakti') NOT NULL DEFAULT 'Aktif'");
            }
        }

        if (! Schema::hasTable('pengunjung_harian')) {
            Schema::create('pengunjung_harian', function (Blueprint $table) {
                $table->id();
                $table->date('tanggal')->unique();
                $table->unsignedInteger('jumlah_kunjungan')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pengunjung_harian');

        if (Schema::hasTable('guru_tendik') && Schema::hasColumn('guru_tendik', 'status') && DB::getDriverName() === 'mysql') {
            DB::table('guru_tendik')->where('status', 'Purnabakti')->update(['status' => 'Nonaktif']);
            DB::statement("ALTER TABLE `guru_tendik` MODIFY COLUMN `status` ENUM('Aktif', 'Nonaktif') NOT NULL DEFAULT 'Aktif'");
        }
    }
};
