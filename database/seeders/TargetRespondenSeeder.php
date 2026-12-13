<?php

namespace Database\Seeders;

use App\Models\TargetResponden;
use Illuminate\Database\Seeder;

class TargetRespondenSeeder extends Seeder
{
    public function run(): void
    {
        $targets = [
            'siswa' => 'Siswa',
            'guru' => 'Guru',
            'tendik' => 'Tenaga Kependidikan',
            'orang_tua_wali' => 'Orang Tua/Wali',
            'masyarakat' => 'Masyarakat',
        ];

        foreach ($targets as $kode => $nama) {
            TargetResponden::updateOrCreate(
                ['kode' => $kode],
                ['nama' => $nama]
            );
        }
    }
}
