<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class KelulusanController extends Controller
{
    public function index(Request $request): View
    {
        $kataKunci = trim((string) $request->query('q', ''));
        $jurusanDipilih = $request->query('jurusan', 'Semua');

        $infoKelulusan = [
            'tahun_ajaran' => 'Tahun Pelajaran 2025 / 2026',
            'status_pengumuman' => 'Resmi Dirilis',
            'jadwal_unduh_skl' => 'Mulai 10 Desember 2026 (08.00 WIB)',
            'catatan_penting' => 'Siswa yang dinyatakan lulus wajib menjaga ketertiban lingkungan sekolah dan melengkapi berkas administrasi di Tata Usaha.',
        ];

        $statistikKelulusan = [
            ['label' => 'Tingkat Kelulusan', 'nilai' => '100%', 'warna' => 'green'],
            ['label' => 'Peserta Ujian Akhir', 'nilai' => '384', 'warna' => 'blue'],
            ['label' => 'Lulus Jalur SNBP & Prestasi', 'nilai' => '146', 'warna' => 'yellow'],
            ['label' => 'Rombongan Kelas XII', 'nilai' => '12 Kelas', 'warna' => 'red'],
        ];

        $daftarJurusan = [
            'Semua',
            'MIPA',
            'IPS',
        ];

        $dataKelulusan = [
            [
                'nama' => 'Jonathan Wijaya',
                'nisn' => '0081234561',
                'kelas' => 'XII IPA 1',
                'jurusan' => 'MIPA',
                'status' => 'LULUS',
                'keterangan' => 'Diterima SNBP — Teknik Informatika',
                'warna' => 'green',
            ],
            [
                'nama' => 'Nadya Kusuma Wardani',
                'nisn' => '0081234562',
                'kelas' => 'XII IPA 1',
                'jurusan' => 'MIPA',
                'status' => 'LULUS',
                'keterangan' => 'Memenuhi seluruh kriteria kelulusan satuan pendidikan',
                'warna' => 'blue',
            ],
            [
                'nama' => 'Samuel Hutabarat',
                'nisn' => '0081234563',
                'kelas' => 'XII IPA 2',
                'jurusan' => 'MIPA',
                'status' => 'LULUS',
                'keterangan' => 'Memenuhi seluruh kriteria kelulusan satuan pendidikan',
                'warna' => 'green',
            ],
            [
                'nama' => 'Putri Maharani Nasution',
                'nisn' => '0081234564',
                'kelas' => 'XII IPS 1',
                'jurusan' => 'IPS',
                'status' => 'LULUS',
                'keterangan' => 'Diterima SNBP — Manajemen',
                'warna' => 'yellow',
            ],
            [
                'nama' => 'Fajar Pratama Siregar',
                'nisn' => '0081234565',
                'kelas' => 'XII IPS 2',
                'jurusan' => 'IPS',
                'status' => 'LULUS',
                'keterangan' => 'Memenuhi seluruh kriteria kelulusan satuan pendidikan',
                'warna' => 'blue',
            ],
        ];

        $hasilKelulusan = array_values(array_filter(
            $dataKelulusan,
            function (array $item) use ($kataKunci, $jurusanDipilih): bool {
                $cocokJurusan = $jurusanDipilih === 'Semua' || $item['jurusan'] === $jurusanDipilih;

                if (! $cocokJurusan) {
                    return false;
                }

                if ($kataKunci === '') {
                    return true;
                }

                $needle = mb_strtolower($kataKunci);

                return str_contains(mb_strtolower($item['nama']), $needle)
                    || str_contains(mb_strtolower($item['nisn']), $needle)
                    || str_contains(mb_strtolower($item['kelas']), $needle);
            }
        ));

        $prosedurPascaKelulusan = [
            [
                'langkah' => '01',
                'judul' => 'Verifikasi Data & Identitas',
                'deskripsi' => 'Pastikan nama lengkap, NISN, dan tanggal lahir sesuai dengan dokumen resmi (Kartu Keluarga / Akta Kelahiran / Rapor).',
                'warna' => 'blue',
            ],
            [
                'langkah' => '02',
                'judul' => 'Pengambilan Surat Keterangan Lulus (SKL)',
                'deskripsi' => 'Unduh atau ambil SKL melalui layanan administrasi sekolah sesuai jadwal yang ditetapkan pihak sekolah.',
                'warna' => 'green',
            ],
            [
                'langkah' => '03',
                'judul' => 'Penyelesaian Administrasi & Perpustakaan',
                'deskripsi' => 'Pastikan tidak ada tanggungan peminjaman buku perpustakaan maupun administrasi kesiswaan sebelum pengambilan dokumen resmi.',
                'warna' => 'yellow',
            ],
        ];

        return view('kelulusan.index', compact(
            'infoKelulusan',
            'statistikKelulusan',
            'daftarJurusan',
            'jurusanDipilih',
            'kataKunci',
            'hasilKelulusan',
            'prosedurPascaKelulusan'
        ));
    }
}