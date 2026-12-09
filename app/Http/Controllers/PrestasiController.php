<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class PrestasiController extends Controller
{
    public function index(Request $request): View
    {
        $kategoriDipilih = $request->query('kategori', 'Semua');

        $statistik = [
            ['label' => 'Total Prestasi Tercatat', 'nilai' => '128+', 'warna' => 'green'],
            ['label' => 'Tingkat Nasional & Internasional', 'nilai' => '42', 'warna' => 'blue'],
            ['label' => 'Bidang Akademik & Olimpiade', 'nilai' => '64', 'warna' => 'yellow'],
            ['label' => 'Bidang Seni, Olahraga & Riset', 'nilai' => '64', 'warna' => 'red'],
        ];

        $prestasiUnggulan = [
            [
                'judul' => 'Medali Emas Olimpiade Sains Nasional (OSN) Bidang Informatika',
                'peraih' => 'Jonathan Wijaya (XII IPA 1)',
                'tingkat' => 'Nasional',
                'kategori' => 'Akademik',
                'tahun' => '2026',
                'penyelenggara' => 'Balai Pengembangan Talenta Indonesia (BPTI)',
                'ringkasan' => 'Meraih juara pertama melalui penyelesaian algoritma optimasi dan pemrograman kompetitif tingkat nasional.',
                'warna' => 'blue',
            ],
            [
                'judul' => 'Juara 1 Lomba Karya Tulis Ilmiah & Inovasi Teknologi Hijau',
                'peraih' => 'Tim Riset Smandu (Nadia, Kevin, Tasya)',
                'tingkat' => 'Internasional',
                'kategori' => 'Riset & Teknologi',
                'tahun' => '2026',
                'penyelenggara' => 'ASEAN Young Innovators Expo',
                'ringkasan' => 'Mengembangkan prototipe pemantauan kualitas air dan pengolahan limbah ramah lingkungan berbasis sensor.',
                'warna' => 'green',
            ],
            [
                'judul' => 'Juara Umum Festival Seni, Paduan Suara & Budaya Nusantara',
                'peraih' => 'Tim Seni & Budaya SMAN 2 Medan',
                'tingkat' => 'Provinsi',
                'kategori' => 'Seni & Olahraga',
                'tahun' => '2026',
                'penyelenggara' => 'Dinas Pendidikan Sumatera Utara',
                'ringkasan' => 'Menampilkan aransemen lagu daerah dan koreografi kolaboratif dengan perolehan nilai tertinggi.',
                'warna' => 'yellow',
            ],
        ];

        $semuaPrestasi = [
            [
                'judul' => 'Juara 1 Olimpiade Matematika & Sains Tingkat Provinsi',
                'peraih' => 'Clarissa Angelica Putri (XI IPA 2)',
                'tingkat' => 'Provinsi',
                'kategori' => 'Akademik',
                'tahun' => '2026',
                'penyelenggara' => 'Musyawarah Guru Mata Pelajaran (MGMP) Sumut',
                'warna' => 'blue',
            ],
            [
                'judul' => 'Juara 2 Hackathon Pelajar & Pengembangan Aplikasi Edukasi',
                'peraih' => 'M. Rafi Pratama & Tim (XI IPA 1)',
                'tingkat' => 'Nasional',
                'kategori' => 'Riset & Teknologi',
                'tahun' => '2026',
                'penyelenggara' => 'Kompetisi Teknologi Pelajar Indonesia',
                'warna' => 'green',
            ],
            [
                'judul' => 'Juara 1 Kejuaraan Atletik & Renang Pelajar Kota Medan',
                'peraih' => 'Bagas Aditya (XI IPS 2)',
                'tingkat' => 'Kota/Kabupaten',
                'kategori' => 'Seni & Olahraga',
                'tahun' => '2026',
                'penyelenggara' => 'KONI & Dinas Pemuda dan Olahraga Kota Medan',
                'warna' => 'red',
            ],
            [
                'judul' => 'Medali Perak Olimpiade Astronomi & Kebumian',
                'peraih' => 'Aulia Rahmah (XI IPS 1)',
                'tingkat' => 'Nasional',
                'kategori' => 'Akademik',
                'tahun' => '2025',
                'penyelenggara' => 'Kompetisi Sains Pelajar Nasional',
                'warna' => 'yellow',
            ],
            [
                'judul' => 'Juara Harapan 1 Lomba Debat Bahasa Inggris & Argumentasi',
                'peraih' => 'Tim English Club SMAN 2 Medan',
                'tingkat' => 'Provinsi',
                'kategori' => 'Akademik',
                'tahun' => '2025',
                'penyelenggara' => 'Forum Pelajar Sumatera Utara',
                'warna' => 'blue',
            ],
            [
                'judul' => 'Juara 1 Festival Tari Tradisional Kreasi Daerah',
                'peraih' => 'Sanggar Tari SMAN 2 Medan',
                'tingkat' => 'Provinsi',
                'kategori' => 'Seni & Olahraga',
                'tahun' => '2025',
                'penyelenggara' => 'Apresiasi Seni Pelajar Sumatera Utara',
                'warna' => 'green',
            ],
        ];

        $daftarKategori = [
            'Semua',
            'Akademik',
            'Riset & Teknologi',
            'Seni & Olahraga',
        ];

        $prestasiTersaring = $kategoriDipilih === 'Semua'
            ? $semuaPrestasi
            : array_values(array_filter(
                $semuaPrestasi,
                fn (array $item): bool => $item['kategori'] === $kategoriDipilih
            ));

        return view('akademik.prestasi', compact(
            'statistik',
            'prestasiUnggulan',
            'prestasiTersaring',
            'daftarKategori',
            'kategoriDipilih'
        ));
    }
}