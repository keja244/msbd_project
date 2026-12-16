<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $timestamp = '2026-11-21 00:47:02';

        $roles = [
            [1, 'Super Admin', 'Memiliki hak akses penuh untuk mengelola seluruh fitur, data, pengguna, role, dan seluruh aktivitas sistem website sekolah.'],
            [2, 'Humas', 'Mengelola berita sekolah, artikel, galeri, guru & tendik, mengunggah survei, serta melihat hasil survei dari seluruh aspek.'],
            [3, 'Sarpras', 'Mengelola informasi sarana dan prasarana sekolah, membuat pertanyaan survei aspek sarpras, serta melihat hasil survei khusus aspek sarpras.'],
            [4, 'Kesiswaan', 'Mengelola data siswa, alumni, dan prestasi siswa, membuat pertanyaan survei aspek kesiswaan, serta melihat hasil survei khusus aspek kesiswaan.'],
            [5, 'Kurikulum', 'Mengelola seluruh proses SPMB, rencana pembelajaran, kalender, dan data akademik sekolah, membuat pertanyaan survei aspek kurikulum, serta melihat hasil survei khusus aspek kurikulum.'],
            [6, 'Ekstrakulikuler', 'Mengelola seluruh kegiatan ekstrakurikuler dan OSIS di sekolah (Kepala Ekskul).'],
            [7, 'Guru dan Tendik', 'Memiliki akses untuk melihat halaman website sekolah, mengisi survei, serta melihat hasil survei yang telah dipublikasikan oleh pengelola.'],
            [8, 'Siswa', 'Memiliki akses untuk melihat halaman website sekolah, mengisi survei, serta melihat hasil survei yang telah dipublikasikan oleh pengelola.'],
            [9, 'Kepala Sekolah', 'Memantau ringkasan eksekutif, hasil survei seluruh aspek, dan partisipasi sekolah.'],
            [10, 'Tata Usaha', 'Mengelola direktori guru dan tenaga kependidikan sekolah.'],
        ];

        foreach ($roles as [$id, $nama, $deskripsi]) {
            DB::table('roles')->updateOrInsert(
                ['role_id' => $id],
                [
                    'nama_role' => $nama,
                    'deskripsi' => $deskripsi,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]
            );
        }
    }
}
