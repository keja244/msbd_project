<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class OsisController extends Controller
{
    public function index(): View
    {
        $periodeOsis = [
            'nama_organisasi' => 'OSIS SMAN 2 Medan',
            'periode' => 'Masa Bakti 2026 / 2027',
            'tagline' => 'Berintegritas, Kolaboratif, dan Berprestasi',
            'pembina' => 'Drs. Rahmat Hidayat, M.Pd.',
            'ketua_umum' => 'M. Rafi Pratama',
            'wakil_ketua' => 'Clarissa Angelica Putri',
        ];

        $pengurusInti = [
            [
                'jabatan' => 'Ketua OSIS',
                'nama' => 'M. Rafi Pratama',
                'kelas' => 'XI IPA 1',
                'badge' => 'blue',
            ],
            [
                'jabatan' => 'Wakil Ketua OSIS',
                'nama' => 'Clarissa Angelica Putri',
                'kelas' => 'XI IPA 2',
                'badge' => 'green',
            ],
            [
                'jabatan' => 'Sekretaris Umum',
                'nama' => 'Aulia Rahmah',
                'kelas' => 'XI IPS 1',
                'badge' => 'yellow',
            ],
            [
                'jabatan' => 'Bendahara Umum',
                'nama' => 'Kevin Immanuel Siregar',
                'kelas' => 'XI IPA 3',
                'badge' => 'red',
            ],
        ];

        $divisiOsis = [
            [
                'id' => 'sekbid-1',
                'kode' => 'Sekbid 1',
                'nama' => 'Ketakwaan & Budi Pekerti Luhur',
                'koordinator' => 'Nabila Syahputri (XI IPA 4)',
                'warna' => 'green',
                'deskripsi' => 'Membina kegiatan keagamaan, toleransi antarumat beragama, serta penguatan karakter dan etika siswa.',
                'program_kerja' => [
                    'Kajian Rutin Jumat & Peringatan Hari Besar Keagamaan',
                    'Bakti Sosial & Berbagi Ramadan',
                    'Gerakan Salam, Senyum, Sapa, dan Literasi Karakter',
                ],
            ],
            [
                'id' => 'sekbid-2',
                'kode' => 'Sekbid 2',
                'nama' => 'Kepemimpinan, Bela Negara & Kedisiplinan',
                'koordinator' => 'Rizky Ramadhan (XI IPA 1)',
                'warna' => 'blue',
                'deskripsi' => 'Menanamkan jiwa kepemimpinan, cinta tanah air, dan ketertiban lingkungan sekolah.',
                'program_kerja' => [
                    'Latihan Dasar Kepemimpinan Siswa (LDKS)',
                    'Koordinasi Petugas Upacara Bendera & Hari Kemerdekaan',
                    'Sosialisasi Tata Tertib & Budaya Disiplin Siswa',
                ],
            ],
            [
                'id' => 'sekbid-3',
                'kode' => 'Sekbid 3',
                'nama' => 'Akademik, Sains, TIK & Jurnalistik',
                'koordinator' => 'Dinda Maharani (XI IPA 2)',
                'warna' => 'yellow',
                'deskripsi' => 'Mendukung budaya riset, kompetisi akademik, literasi digital, dan publikasi kegiatan siswa.',
                'program_kerja' => [
                    'Klub Pers & Majalah/Buletin Digital Siswa',
                    'Seminar Persiapan Olimpiade & Studi Lanjut',
                    'Kompetisi Karya Tulis & Kreativitas Digital',
                ],
            ],
            [
                'id' => 'sekbid-4',
                'kode' => 'Sekbid 4',
                'nama' => 'Seni, Budaya, Olahraga & Minat Bakat',
                'koordinator' => 'Bagas Aditya (XI IPS 2)',
                'warna' => 'red',
                'deskripsi' => 'Menyalurkan bakat seni, budaya daerah, dan olahraga siswa melalui event internal maupun antar-sekolah.',
                'program_kerja' => [
                    'Classmeeting Semester Ganjil & Genap',
                    'Pentas Seni & Apresiasi Budaya Nusantara',
                    'Dokumentasi & Pendampingan Ekstrakurikuler',
                ],
            ],
            [
                'id' => 'sekbid-5',
                'kode' => 'Sekbid 5',
                'nama' => 'Humas, Aspirasi Siswa & Lingkungan Hidup',
                'koordinator' => 'Tasya Amelia (XI IPS 1)',
                'warna' => 'blue',
                'deskripsi' => 'Menjadi jembatan aspirasi siswa kepada pihak sekolah serta menggerakkan kepedulian lingkungan.',
                'program_kerja' => [
                    'Kanal Aspirasi & Kotak Saran Siswa Berkala',
                    'Jumat Bersih, Pilah Sampah & Penghijauan Sekolah',
                    'Publikasi & Dokumentasi Event OSIS',
                ],
            ],
        ];

        return view('profil.osis', compact('periodeOsis', 'pengurusInti', 'divisiOsis'));
    }
}