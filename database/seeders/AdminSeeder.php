<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@sman2medan.test'],
            ['name' => 'Admin Smanda', 'password' => 'password-sementara-123']
        );
    }
}