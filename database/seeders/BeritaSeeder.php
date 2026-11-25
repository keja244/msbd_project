<?php

namespace Database\Seeders;

use App\Models\Berita;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BeritaSeeder extends Seeder
{
    public function run(): void
    {
        $contoh = [
            ['Juara 1 Olimpiade Sains (Contoh)',     'prestasi',   now()->startOfWeek()],
            ['Medali Emas Kejuaraan Basket (Contoh)', 'prestasi',   now()->startOfWeek()],
            ['Juara 2 Lomba Debat (Contoh)',          'prestasi',   now()->subWeek()],
            ['Upacara Hari Besar Nasional (Contoh)',  'kegiatan',   now()->subWeeks(2)],
            ['Jadwal Ujian Semester (Contoh)',        'pengumuman', now()->subWeeks(3)],
        ];

        foreach ($contoh as [$judul, $kategori, $tanggal]) {
            Berita::updateOrCreate(
                ['slug' => Str::slug($judul).'-'.$tanggal->toDateString()],
                [
                    'judul'          => $judul,
                    'kategori'       => $kategori,
                    'ringkasan'      => 'Ini ringkasan contoh berita. Ganti dengan ringkasan asli satu sampai dua kalimat.',
                    'isi'            => "Paragraf pertama berita contoh.\n\nParagraf kedua berita contoh. Pisahkan paragraf dengan satu baris kosong.",
                    'tanggal_terbit' => $tanggal->toDateString(),
                    'is_published'   => true,
                ]
            );
        }
    }
}