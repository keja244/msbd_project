<?php

namespace Database\Seeders;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class BeritaSeeder extends Seeder
{
    public function run(): void
    {
        $connectionName = config('database.default', 'mysql');
        $db = DB::connection($connectionName);

        $table = $this->resolveBeritaTable($connectionName);

        if ($table === null) {
            return;
        }

        $hasUserId = Schema::connection($connectionName)->hasColumn($table, 'user_id');
        $defaultUserId = $hasUserId
            ? $this->resolveDefaultUserId($db, $connectionName)
            : null;

        $items = [
            [
                'id' => 1,
                'judul' => 'Penerimaan Murid Baru Tahun Ajaran 2027/2028 Segera Dibuka',
                'slug' => 'penerimaan-murid-baru-tahun-ajaran-2027-2028-segera-dibuka',
                'kategori' => 'Pengumuman',
                'status' => 'Published',
                'gambar' => 'berita/ppdb-2027.jpg',
                'tanggal' => '2026-11-23 08:30:00',
                'ringkasan' => 'Tahapan penerimaan murid baru tahun ajaran 2027/2028 segera dibuka; pantau jadwal dan syarat resmi sekolah.',
                'konten' => "Panitia PPDB SMA Negeri 2 Medan menginformasikan bahwa tahapan penerimaan murid baru tahun ajaran 2027/2028 akan segera dibuka. Calon peserta didik dan orang tua diminta memantau jadwal, persyaratan, serta alur pendaftaran melalui website resmi sekolah.\n\nInformasi lengkap akan diperbarui secara berkala oleh panitia agar calon pendaftar tidak melewatkan setiap tahap seleksi.",
            ],
            [
                'id' => 2,
                'judul' => 'Siswa SMA Negeri 2 Medan Raih Juara 2 Olimpiade Sains Tingkat Provinsi',
                'slug' => 'siswa-sma-negeri-2-medan-raih-juara-2-olimpiade-sains-tingkat-provinsi',
                'kategori' => 'Prestasi',
                'status' => 'Published',
                'gambar' => 'berita/osn-provinsi.jpg',
                'tanggal' => now()->startOfWeek()->format('Y-m-d H:i:s'),
                'ringkasan' => 'Perwakilan siswa meraih Juara 2 olimpiade sains tingkat provinsi berkat pembinaan rutin dan latihan intensif.',
                'konten' => "Salah satu siswa kelas XII berhasil meraih Juara 2 pada ajang olimpiade sains tingkat provinsi bidang matematika. Keberhasilan ini merupakan buah dari bimbingan intensif guru pembina dan latihan rutin setiap pekan.\n\nPihak sekolah mengucapkan selamat dan berharap prestasi ini menginspirasi siswa lainnya untuk terus berprestasi di tingkat daerah maupun nasional.",
            ],
            [
                'id' => 3,
                'judul' => 'Pelaksanaan Asesmen Sumatif Akhir Semester Ganjil Berjalan Lancar',
                'slug' => 'pelaksanaan-asesmen-sumatif-akhir-semester-ganjil-berjalan-lancar',
                'kategori' => 'Akademik',
                'status' => 'Published',
                'gambar' => 'berita/asesmen-sumatif.jpg',
                'tanggal' => '2026-11-16 07:45:00',
                'ringkasan' => 'Asesmen sumatif akhir semester ganjil berlangsung tertib selama satu pekan sesuai jadwal kurikulum.',
                'konten' => "Asesmen sumatif akhir semester ganjil dilaksanakan selama satu pekan penuh dengan tertib dan lancar. Seluruh siswa mengikuti asesmen sesuai jadwal yang telah ditetapkan oleh wakil kepala sekolah bidang kurikulum.\n\nHasil asesmen akan dibagikan bersamaan dengan penyerahan laporan hasil belajar sesuai kalender akademik.",
            ],
            [
                'id' => 4,
                'judul' => 'Revitalisasi Laboratorium Komputer Rampung, Siap Dipakai untuk Pembelajaran Informatika',
                'slug' => 'revitalisasi-laboratorium-komputer-rampung-siap-dipakai-untuk-pembelajaran-informatika',
                'kategori' => 'Sarana Prasarana',
                'status' => 'Published',
                'gambar' => 'berita/lab-komputer.jpg',
                'tanggal' => '2026-10-19 13:00:00',
                'ringkasan' => 'Laboratorium komputer selesai direvitalisasi dengan perangkat terbaru untuk mendukung praktik informatika.',
                'konten' => "Laboratorium komputer SMA Negeri 2 Medan telah selesai direvitalisasi dengan penambahan unit komputer, perbaikan instalasi listrik, dan penataan ulang ruangan.\n\nFasilitas ini akan digunakan untuk pembelajaran informatika serta kegiatan ekstrakurikuler robotik dan pemrograman.",
            ],
            [
                'id' => 5,
                'judul' => 'Tim Basket Putra Melaju ke Semifinal Liga Pelajar Kota Medan',
                'slug' => 'tim-basket-putra-melaju-ke-semifinal-liga-pelajar-kota-medan',
                'kategori' => 'Prestasi',
                'status' => 'Published',
                'gambar' => 'berita/basket-semifinal.jpg',
                'tanggal' => now()->startOfWeek()->addDay()->format('Y-m-d H:i:s'),
                'ringkasan' => 'Tim basket putra melangkah ke semifinal Liga Pelajar Kota Medan setelah meraih kemenangan di perempat final.',
                'konten' => "Tim basket putra SMA Negeri 2 Medan berhasil melaju ke babak semifinal Liga Pelajar Kota Medan setelah menang dalam laga perempat final. Pelatih menyampaikan bahwa kekompakan tim dan latihan rutin menjadi kunci keberhasilan.\n\nDukungan dari seluruh warga sekolah sangat diharapkan pada pertandingan berikutnya.",
            ],
            [
                'id' => 6,
                'judul' => 'Perkemahan Sabtu-Minggu Gugus Depan Pramuka Berlangsung Meriah',
                'slug' => 'perkemahan-sabtu-minggu-gugus-depan-pramuka-berlangsung-meriah',
                'kategori' => 'Ekstrakurikuler',
                'status' => 'Published',
                'gambar' => 'berita/persami-pramuka.jpg',
                'tanggal' => '2026-10-12 18:00:00',
                'ringkasan' => 'Kegiatan Persami Pramuka diikuti puluhan anggota dengan agenda baris-berbaris, tali-temali, dan bakti lingkungan.',
                'konten' => "Gugus depan Pramuka SMA Negeri 2 Medan menggelar perkemahan Sabtu-Minggu yang diikuti puluhan anggota penggalang dan penegak. Kegiatan diisi dengan latihan baris-berbaris, tali-temali, kegiatan bakti lingkungan, dan api unggun.\n\nPembina berharap kegiatan ini memperkuat karakter disiplin dan kepedulian sosial.",
            ],
            [
                'id' => 7,
                'judul' => 'Kunjungan Edukasi Alumni: Berbagi Pengalaman Kuliah di Perguruan Tinggi Negeri',
                'slug' => 'kunjungan-edukasi-alumni-berbagi-pengalaman-kuliah-di-perguruan-tinggi-negeri',
                'kategori' => 'Kegiatan Sekolah',
                'status' => 'Published',
                'gambar' => 'berita/alumni-sharing.jpg',
                'tanggal' => '2026-10-30 11:00:00',
                'ringkasan' => 'Alumni berbagi wawasan jalur masuk PTN, SNBP, SNBT, dan kehidupan kampus kepada siswa kelas XII.',
                'konten' => "Sejumlah alumni hadir di sekolah untuk berbagi pengalaman seputar jalur masuk perguruan tinggi, strategi belajar, dan kehidupan kampus. Siswa kelas XII antusias bertanya mengenai jalur SNBP, SNBT, dan seleksi mandiri.\n\nKegiatan ini diselenggarakan oleh bidang kesiswaan bersama humas sekolah.",
            ],
            [
                'id' => 8,
                'judul' => 'Tim PMR Gelar Pelatihan Pertolongan Pertama untuk Siswa Baru',
                'slug' => 'tim-pmr-gelar-pelatihan-pertolongan-pertama-untuk-siswa-baru',
                'kategori' => 'Ekstrakurikuler',
                'status' => 'Published',
                'gambar' => 'berita/pmr-pelatihan.jpg',
                'tanggal' => '2026-09-22 09:40:00',
                'ringkasan' => 'PMR membekali siswa kelas X keterampilan dasar pertolongan pertama, pembalutan, dan evakuasi ringan.',
                'konten' => "Palang Merah Remaja SMA Negeri 2 Medan mengadakan pelatihan pertolongan pertama bagi siswa kelas X. Materi mencakup penanganan luka ringan, teknik pembalutan, dan evakuasi sederhana.\n\nPara peserta mengikuti kegiatan dengan antusias dan praktik langsung didampingi pembina.",
            ],
            [
                'id' => 9,
                'judul' => 'Jadwal Kegiatan Pembagian Laporan Hasil Belajar Semester Ganjil',
                'slug' => 'jadwal-kegiatan-pembagian-laporan-hasil-belajar-semester-ganjil',
                'kategori' => 'Pengumuman',
                'status' => 'Draft',
                'gambar' => null,
                'tanggal' => '2026-11-20 14:10:00',
                'ringkasan' => 'Rencana pembagian rapor semester ganjil menanti finalisasi jadwal setelah rapat dewan guru.',
                'konten' => "Pembagian laporan hasil belajar semester ganjil direncanakan akan dilaksanakan setelah seluruh proses penilaian selesai. Orang tua atau wali murid akan menerima undangan resmi melalui wali kelas masing-masing.\n\nJadwal final masih menunggu keputusan rapat dewan guru.",
            ],
            [
                'id' => 10,
                'judul' => 'Rencana Lomba Karya Ilmiah Remaja Antarkelas',
                'slug' => 'rencana-lomba-karya-ilmiah-remaja-antarkelas',
                'kategori' => 'Ekstrakurikuler',
                'status' => 'Draft',
                'gambar' => null,
                'tanggal' => '2026-11-22 10:05:00',
                'ringkasan' => 'KIR merancang lomba karya ilmiah antarkelas bertema lingkungan hidup dan teknologi tepat guna.',
                'konten' => "Ekstrakurikuler Karya Ilmiah Remaja merencanakan lomba karya ilmiah antarkelas dengan tema lingkungan hidup dan teknologi tepat guna.\n\nPendaftaran tim dan ketentuan lomba masih disusun oleh pembina bersama pengurus.",
            ],
        ];

        $schema = Schema::connection($connectionName);

        foreach ($items as $item) {
            $slug = $item['slug'] ?: Str::slug($item['judul']);
            $data = [];

            if ($schema->hasColumn($table, 'berita_id')) {
                $data['berita_id'] = $item['id'];
            }
            if ($schema->hasColumn($table, 'judul')) {
                $data['judul'] = $item['judul'];
            }
            if ($schema->hasColumn($table, 'slug')) {
                $data['slug'] = $slug;
            }
            if ($schema->hasColumn($table, 'ringkasan')) {
                $data['ringkasan'] = $item['ringkasan'];
            }
            if ($schema->hasColumn($table, 'konten')) {
                $data['konten'] = $item['konten'];
            }
            if ($schema->hasColumn($table, 'isi')) {
                $data['isi'] = $item['konten'];
            }
            if ($schema->hasColumn($table, 'kategori')) {
                $data['kategori'] = $item['kategori'];
            }
            if ($schema->hasColumn($table, 'status')) {
                $data['status'] = $item['status'];
            }
            if ($schema->hasColumn($table, 'is_published')) {
                $data['is_published'] = strtolower($item['status']) === 'published';
            }
            if ($schema->hasColumn($table, 'tanggal_terbit')) {
                $data['tanggal_terbit'] = substr($item['tanggal'], 0, 10);
            }
            if ($schema->hasColumn($table, 'gambar_utama')) {
                $data['gambar_utama'] = $item['gambar'];
            }
            if ($schema->hasColumn($table, 'gambar')) {
                $data['gambar'] = $item['gambar'];
            }
            if ($hasUserId && $defaultUserId !== null) {
                $data['user_id'] = $defaultUserId;
            }
            if ($schema->hasColumn($table, 'created_at')) {
                $data['created_at'] = $item['tanggal'];
            }
            if ($schema->hasColumn($table, 'updated_at')) {
                $data['updated_at'] = $item['tanggal'];
            }

            $lookup = $schema->hasColumn($table, 'slug')
                ? ['slug' => $slug]
                : ($schema->hasColumn($table, 'berita_id') ? ['berita_id' => $item['id']] : ['id' => $item['id']]);

            $db->table($table)->updateOrInsert($lookup, $data);
        }
    }

    private function resolveBeritaTable(string $connectionName): ?string
    {
        $schema = Schema::connection($connectionName);

        if ($schema->hasTable('berita')) {
            return 'berita';
        }

        if ($schema->hasTable('beritas')) {
            return 'beritas';
        }

        return null;
    }

    private function resolveDefaultUserId(ConnectionInterface $db, string $connectionName): ?int
    {
        $schema = Schema::connection($connectionName);

        if (! $schema->hasTable('users')) {
            return null;
        }

        $keyColumn = $schema->hasColumn('users', 'user_id') ? 'user_id' : 'id';

        $existingId = $db->table('users')
            ->whereNull('deleted_at')
            ->orderBy($keyColumn)
            ->value($keyColumn);

        if ($existingId !== null) {
            return (int) $existingId;
        }

        // Fallback aman hanya jika tabel users kosong dan role_id tersedia
        if ($schema->hasTable('roles')) {
            $roleId = $db->table('roles')->value('role_id');
            if ($roleId !== null) {
                $insertedId = $db->table('users')->insertGetId([
                    'role_id' => $roleId,
                    'username' => 'admin_seeder',
                    'email' => 'admin@sman2medan.test',
                    'password' => bcrypt('password1234'),
                    'nama_lengkap' => 'Admin Sekolah',
                    'status' => 'Aktif',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return (int) $insertedId;
            }
        }

        return null;
    }
}