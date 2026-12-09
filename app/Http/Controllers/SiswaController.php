<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class SiswaController extends Controller
{
    public function index(Request $request): View
    {
        $kelasDipilih = $request->query('kelas', 'Semua');
        $kataKunci = trim((string) $request->query('q', ''));

        $statistikSiswa = [
            ['label' => 'Total Siswa Aktif', 'nilai' => '1.152', 'warna' => 'green'],
            ['label' => 'Rombongan Belajar (Rombel)', 'nilai' => '36', 'warna' => 'blue'],
            ['label' => 'Kelas X, XI & XII', 'nilai' => '3 Jenjang', 'warna' => 'yellow'],
            ['label' => 'Siswa Berprestasi & Aktif Organisasi', 'nilai' => '340+', 'warna' => 'red'],
        ];

        $daftarKelas = [
            'Semua',
            'X IPA 1',
            'XI IPA 1',
            'XI IPA 2',
            'XI IPS 1',
            'XII IPA 1',
        ];

        $dataSiswa = [
            [
                'nama' => 'Jonathan Wijaya',
                'nisn' => '0081234561',
                'kelas' => 'XII IPA 1',
                'peminatan' => 'MIPA',
                'status' => 'Aktif',
                'prestasi_singkat' => 'Medali Emas OSN Informatika',
                'warna' => 'blue',
            ],
            [
                'nama' => 'M. Rafi Pratama',
                'nisn' => '0092345672',
                'kelas' => 'XI IPA 1',
                'peminatan' => 'MIPA',
                'status' => 'Aktif',
                'prestasi_singkat' => 'Ketua OSIS & Finalis Hackathon Pelajar',
                'warna' => 'green',
            ],
            [
                'nama' => 'Clarissa Angelica Putri',
                'nisn' => '0093456783',
                'kelas' => 'XI IPA 2',
                'peminatan' => 'MIPA',
                'status' => 'Aktif',
                'prestasi_singkat' => 'Wakil Ketua OSIS & Juara Olimpiade Sains',
                'warna' => 'yellow',
            ],
            [
                'nama' => 'Aulia Rahmah',
                'nisn' => '0094567894',
                'kelas' => 'XI IPS 1',
                'peminatan' => 'IPS',
                'status' => 'Aktif',
                'prestasi_singkat' => 'Sekretaris OSIS & Medali Perak Astronomi',
                'warna' => 'red',
            ],
            [
                'nama' => 'Kevin Immanuel Siregar',
                'nisn' => '0095678905',
                'kelas' => 'XI IPA 1',
                'peminatan' => 'MIPA',
                'status' => 'Aktif',
                'prestasi_singkat' => 'Bendahara OSIS & Tim Riset Smandu',
                'warna' => 'blue',
            ],
            [
                'nama' => 'Dinda Maharani',
                'nisn' => '0106789016',
                'kelas' => 'X IPA 1',
                'peminatan' => 'MIPA',
                'status' => 'Aktif',
                'prestasi_singkat' => 'Koordinator Jurnalistik & Karya Tulis',
                'warna' => 'green',
            ],
        ];

        $siswaTersaring = array_values(array_filter(
            $dataSiswa,
            function (array $siswa) use ($kelasDipilih, $kataKunci): bool {
                $cocokKelas = $kelasDipilih === 'Semua' || $siswa['kelas'] === $kelasDipilih;

                if (! $cocokKelas) {
                    return false;
                }

                if ($kataKunci === '') {
                    return true;
                }

                $needle = mb_strtolower($kataKunci);

                return str_contains(mb_strtolower($siswa['nama']), $needle)
                    || str_contains(mb_strtolower($siswa['nisn']), $needle)
                    || str_contains(mb_strtolower($siswa['kelas']), $needle);
            }
        ));

        return view('direktori.siswa', compact(
            'statistikSiswa',
            'daftarKelas',
            'siswaTersaring',
            'kelasDipilih',
            'kataKunci'
        ));
    }
}