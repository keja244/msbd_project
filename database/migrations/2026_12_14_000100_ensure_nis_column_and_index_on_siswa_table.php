<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Memastikan kolom `nis` bertipe varchar(30) (aman untuk angka berawalan nol)
     * beserta unique index tersedia pada tabel `siswa`.
     */
    public function up(): void
    {
        if (! Schema::hasTable('siswa')) {
            return;
        }

        if (! Schema::hasColumn('siswa', 'nis')) {
            Schema::table('siswa', function (Blueprint $table) {
                $table->string('nis', 30)->nullable()->after('nisn');
                $table->unique('nis', 'uq_siswa_nis');
            });
        }
    }

    public function down(): void
    {
        // Kolom `nis` merupakan bagian dari skema inti siswa; tidak didrop otomatis saat rollback parsial.
    }
};
