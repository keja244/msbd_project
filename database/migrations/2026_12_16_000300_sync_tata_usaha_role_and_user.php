<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('users')) {
            return;
        }

        DB::transaction(function (): void {
            $now = now();
            $role = DB::table('roles')->where('nama_role', 'Tata Usaha')->first();

            if (! $role) {
                $roleId = (int) DB::table('roles')->insertGetId([
                    'nama_role' => 'Tata Usaha',
                    'deskripsi' => 'Mengelola direktori guru dan tenaga kependidikan sekolah.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $roleId = (int) $role->role_id;
            }

            $userExists = DB::table('users')
                ->where('username', 'tata_usaha')
                ->whereNull('deleted_at')
                ->exists();

            if (! $userExists) {
                $email = 'tata_usaha@sekolah.sch.id';
                if (DB::table('users')->where('email', $email)->exists()) {
                    $email = 'tata_usaha.'.time().'@sekolah.sch.id';
                }

                $row = [
                    'role_id' => $roleId,
                    'username' => 'tata_usaha',
                    'password' => Hash::make('password1234'),
                    'email' => $email,
                    'status' => 'Aktif',
                    'nama_lengkap' => 'Staff Tata Usaha',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (Schema::hasColumn('users', 'remember_token')) {
                    $row['remember_token'] = null;
                }

                DB::table('users')->insert($row);
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('users')) {
            DB::table('users')->where('username', 'tata_usaha')->delete();
        }
        if (Schema::hasTable('roles')) {
            DB::table('roles')->where('nama_role', 'Tata Usaha')->delete();
        }
    }
};
