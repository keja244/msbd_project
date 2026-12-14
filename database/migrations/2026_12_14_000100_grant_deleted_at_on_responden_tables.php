<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $database = DB::getDatabaseName();

        DB::statement("GRANT SELECT (deleted_at, status) ON `{$database}`.`siswa` TO 'u_siswa'@'localhost'");
        DB::statement("GRANT SELECT (deleted_at) ON `{$database}`.`guru_tendik` TO 'u_guru_tendik'@'localhost'");
        DB::statement('FLUSH PRIVILEGES');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $database = DB::getDatabaseName();

        DB::statement("REVOKE SELECT (deleted_at, status) ON `{$database}`.`siswa` FROM 'u_siswa'@'localhost'");
        DB::statement("REVOKE SELECT (deleted_at) ON `{$database}`.`guru_tendik` FROM 'u_guru_tendik'@'localhost'");
        DB::statement('FLUSH PRIVILEGES');
    }
};