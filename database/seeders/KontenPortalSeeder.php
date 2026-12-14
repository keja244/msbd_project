<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KontenPortalSeeder extends Seeder
{
    public function run(): void
    {
        $now = '2026-12-01 08:00:00';

        if (Schema::hasTable('artikel')) {
            $artikels = [
                [
                    'artikel_id' => 1,
                    'user_id' => 2,
                    'judul' => 'Strategi Belajar Efektif Menghadapi Ujian Sekolah dan Seleksi PTN',
                    'slug' => 'strategi-belajar-efektif-menghadapi-ujian-sekolah-dan-seleksi-ptn',
                    'kategori' => 'Akademik',
                    'penulis' => 'Tim Kurikulum & Humas SMAN 2 Medan',
                    'ringkasan' => 'Panduan teknik belajar terstruktur seperti spaced repetition, active recall, dan manajemen waktu bagi siswa SMA.',
                    'konten' => '<p>Persiapan menghadapi ujian sekolah dan seleksi masuk perguruan tinggi membutuhkan strategi yang terukur. Siswa disarankan menerapkan metode <em>active recall</em> dan <em>spaced repetition</em> secara konsisten.</p><p>Selain penguasaan materi, manajemen waktu istirahat dan diskusi kelompok terarah di perpustakaan sekolah membantu memperkuat pemahaman konsep lintas mata pelajaran.</p>',
                    'gambar_utama' => 'images/slide1.jpeg',
                    'status' => 'Published',
                ],
                [
                    'artikel_id' => 2,
                    'user_id' => 2,
                    'judul' => 'Membangun Karakter Kepemimpinan Siswa Melalui Organisasi dan Ekstrakurikuler',
                    'slug' => 'membangun-karakter-kepemimpinan-siswa-melalui-organisasi-dan-ekstrakurikuler',
                    'kategori' => 'Kesiswaan',
                    'penulis' => 'Humas SMAN 2 Medan',
                    'ringkasan' => 'Keterlibatan aktif di OSIS dan ekstrakurikuler melatih tanggung jawab, kolaborasi, serta komunikasi publik siswa.',
                    'konten' => '<p>Kegiatan ekstrakurikuler dan OSIS di SMA Negeri 2 Medan menjadi ruang praktik kepemimpinan nyata. Siswa belajar merencanakan program kerja, mengelola anggaran kegiatan, dan mengevaluasi capaian tim.</p><p>Pengalaman berorganisasi terbukti meningkatkan kepercayaan diri dan keterampilan komunikasi saat siswa melanjutkan pendidikan ke jenjang yang lebih tinggi.</p>',
                    'gambar_utama' => 'images/slide1.jpeg',
                    'status' => 'Published',
                ],
            ];

            foreach ($artikels as $item) {
                DB::table('artikel')->updateOrInsert(
                    ['artikel_id' => $item['artikel_id']],
                    array_merge($item, [
                        'created_at' => $now,
                        'updated_at' => $now,
                        'deleted_at' => null,
                    ])
                );
            }
        }

        if (Schema::hasTable('galeri_media')) {
            $galeri = [
                [
                    'galeri_media_id' => 1,
                    'user_id' => 2,
                    'judul' => 'Upacara Hardiknas SMAN 2 Medan',
                    'tipe' => 'foto',
                    'kategori' => 'Kegiatan',
                    'path_file' => 'https://asset-2.tstatic.net/medan/foto/bank/images/Peringatan-Hari-Pendidikan-Nasional-di-SMA-Negeri-2-Medan.jpg',
                    'poster' => null,
                    'deskripsi' => 'Peringatan Hari Pendidikan Nasional di lapangan utama SMA Negeri 2 Medan.',
                    'status' => 'Published',
                ],
                [
                    'galeri_media_id' => 2,
                    'user_id' => 2,
                    'judul' => 'Lingkungan Sekolah Asri',
                    'tipe' => 'foto',
                    'kategori' => 'Lingkungan',
                    'path_file' => 'images/slide1.jpeg',
                    'poster' => null,
                    'deskripsi' => 'Suasana lingkungan hijau dan bersih SMA Negeri 2 Medan.',
                    'status' => 'Published',
                ],
                [
                    'galeri_media_id' => 3,
                    'user_id' => 2,
                    'judul' => 'Profil Resmi SMAN 2 Medan',
                    'tipe' => 'video',
                    'kategori' => 'Profil',
                    'path_file' => 'videos/contoh_video.mp4',
                    'poster' => 'images/slide1.jpeg',
                    'deskripsi' => 'Kenali lebih dekat fasilitas, lingkungan, dan program unggulan SMAN 2 Medan.',
                    'status' => 'Published',
                ],
            ];

            foreach ($galeri as $item) {
                DB::table('galeri_media')->updateOrInsert(
                    ['galeri_media_id' => $item['galeri_media_id']],
                    array_merge($item, [
                        'created_at' => $now,
                        'updated_at' => $now,
                        'deleted_at' => null,
                    ])
                );
            }
        }

        if (Schema::hasTable('halaman_konten')) {
            $halaman = [
                [
                    'kunci' => 'osis',
                    'judul' => 'OSIS SMA Negeri 2 Medan',
                    'subjudul' => 'Organisasi Siswa Intra Sekolah — Wadah Kepemimpinan & Aspirasi Siswa',
                    'isi' => '<p>OSIS SMA Negeri 2 Medan berperan aktif menggerakkan kegiatan kesiswaan, seni, olahraga, kepemimpinan, serta aksi sosial di lingkungan sekolah.</p>',
                    'metadata' => json_encode([
                        'periode' => '2026/2027',
                        'ketua' => 'Pengurus Inti OSIS SMAN 2 Medan',
                        'visi' => 'Mewujudkan siswa SMAN 2 Medan yang berprestasi, berkarakter, dan peduli lingkungan.',
                    ]),
                ],
                [
                    'kunci' => 'spmb',
                    'judul' => 'Sistem Penerimaan Murid Baru (SPMB)',
                    'subjudul' => 'Informasi resmi jalur pendaftaran dan ketentuan SPMB SMA Negeri 2 Medan',
                    'isi' => '<p>Penerimaan murid baru SMA Negeri 2 Medan dilaksanakan secara transparan melalui jalur Domisili, Afirmasi, Mutasi, dan Prestasi sesuai ketentuan Dinas Pendidikan Provinsi Sumatera Utara.</p>',
                    'metadata' => json_encode([
                        'tahun_ajaran' => '2026/2027',
                        'status_pendaftaran' => 'Dibuka Sesuai Jadwal Dinas',
                    ]),
                ],
                [
                    'kunci' => 'penerimaan_siswa_baru',
                    'judul' => 'Penerimaan Siswa Baru',
                    'subjudul' => 'Persyaratan administrasi, alur verifikasi berkas, dan jadwal daftar ulang',
                    'isi' => '<p>Calon peserta didik menyiapkan ijazah/SKL, kartu keluarga, rapor semester 1-5, serta dokumen pendukung jalur prestasi atau afirmasi.</p>',
                    'metadata' => json_encode(['kuota' => '360 Peserta Didik']),
                ],
                [
                    'kunci' => 'pengumuman_siswa',
                    'judul' => 'Pengumuman Siswa & Kelulusan',
                    'subjudul' => 'Informasi resmi kelulusan peserta didik dan pengumuman penerimaan',
                    'isi' => '<p>Selamat kepada peserta didik dan calon peserta didik yang dinyatakan lulus seleksi SMA Negeri 2 Medan Tahun Ajaran 2026/2027. Silakan lakukan daftar ulang sesuai jadwal yang ditetapkan panitia SPMB.</p>',
                    'metadata' => json_encode([
                        'tahun_lulus' => '2026',
                        'waktu_pengumuman' => '2026-06-25 15:00:00',
                    ]),
                ],
                [
                    'kunci' => 'rencana_pembelajaran',
                    'judul' => 'Rencana Pembelajaran Mendalam (RPM)',
                    'subjudul' => 'Struktur kurikulum, capaian pembelajaran, dan perangkat ajar SMAN 2 Medan',
                    'isi' => '<p>Kurikulum SMA Negeri 2 Medan menerapkan pembelajaran mendalam yang berfokus pada pemahaman bermakna, proyek penguatan profil pelajar, dan asesmen autentik.</p>',
                    'metadata' => json_encode(['kurikulum' => 'Kurikulum Merdeka']),
                ],
                [
                    'kunci' => 'kalender_akademik',
                    'judul' => 'Kalender Akademik SMAN 2 Medan',
                    'subjudul' => 'Agenda kegiatan pembelajaran, asesmen, dan hari efektif sekolah',
                    'isi' => '<p>Kalender akademik memuat jadwal semester ganjil dan genap, ujian tengah semester, penilaian akhir tahun, serta kegiatan kesiswaan.</p>',
                    'metadata' => json_encode(['tahun_ajaran' => '2026/2027']),
                ],
            ];

            foreach ($halaman as $item) {
                DB::table('halaman_konten')->updateOrInsert(
                    ['kunci' => $item['kunci']],
                    array_merge($item, [
                        'updated_by' => 5,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ])
                );
            }
        }

        if (Schema::hasTable('kalender_kegiatan')) {
            $kegiatan = [
                [
                    'kegiatan_id' => 1,
                    'user_id' => 5,
                    'judul' => 'Awal Tahun Ajaran & MPLS Siswa Baru',
                    'tanggal_mulai' => '2026-07-13',
                    'tanggal_selesai' => '2026-07-17',
                    'kategori' => 'Akademik',
                    'tahun_ajaran' => '2026/2027',
                    'deskripsi' => 'Masa Pengenalan Lingkungan Sekolah bagi peserta didik baru kelas X.',
                ],
                [
                    'kegiatan_id' => 2,
                    'user_id' => 5,
                    'judul' => 'Asesmen Sumatif Akhir Semester Ganjil',
                    'tanggal_mulai' => '2026-12-01',
                    'tanggal_selesai' => '2026-12-12',
                    'kategori' => 'Ujian',
                    'tahun_ajaran' => '2026/2027',
                    'deskripsi' => 'Pelaksanaan asesmen sumatif akhir semester ganjil seluruh jenjang kelas X, XI, dan XII.',
                ],
                [
                    'kegiatan_id' => 3,
                    'user_id' => 5,
                    'judul' => 'Pembagian Rapor Semester Ganjil',
                    'tanggal_mulai' => '2026-12-19',
                    'tanggal_selesai' => '2026-12-19',
                    'kategori' => 'Akademik',
                    'tahun_ajaran' => '2026/2027',
                    'deskripsi' => 'Penyerahan laporan hasil belajar peserta didik kepada orang tua/wali.',
                ],
            ];

            foreach ($kegiatan as $item) {
                DB::table('kalender_kegiatan')->updateOrInsert(
                    ['kegiatan_id' => $item['kegiatan_id']],
                    array_merge($item, [
                        'created_at' => $now,
                        'updated_at' => $now,
                        'deleted_at' => null,
                    ])
                );
            }
        }

        if (Schema::hasTable('kalender_akademik')) {
            $kalender = [
                [
                    'kalender_id' => 1,
                    'user_id' => 5,
                    'judul' => 'Awal Tahun Ajaran & MPLS Siswa Baru',
                    'tanggal_mulai' => '2026-07-13',
                    'tanggal_selesai' => '2026-07-17',
                    'kategori' => 'akademik',
                    'tahun_ajaran' => '2026/2027',
                    'deskripsi' => 'Masa Pengenalan Lingkungan Sekolah bagi peserta didik baru kelas X.',
                ],
                [
                    'kalender_id' => 2,
                    'user_id' => 5,
                    'judul' => 'Asesmen Sumatif Akhir Semester Ganjil',
                    'tanggal_mulai' => '2026-12-01',
                    'tanggal_selesai' => '2026-12-12',
                    'kategori' => 'ujian',
                    'tahun_ajaran' => '2026/2027',
                    'deskripsi' => 'Pelaksanaan asesmen sumatif akhir semester ganjil.',
                ],
                [
                    'kalender_id' => 3,
                    'user_id' => 5,
                    'judul' => 'Libur Semester Ganjil',
                    'tanggal_mulai' => '2026-12-21',
                    'tanggal_selesai' => '2027-01-02',
                    'kategori' => 'libur',
                    'tahun_ajaran' => '2026/2027',
                    'deskripsi' => 'Libur akhir semester ganjil Tahun Ajaran 2026/2027.',
                ],
                [
                    'kalender_id' => 4,
                    'user_id' => 5,
                    'judul' => 'Pentas Seni & Gelar Karya P5',
                    'tanggal_mulai' => '2026-12-16',
                    'tanggal_selesai' => '2026-12-17',
                    'kategori' => 'kegiatan',
                    'tahun_ajaran' => '2026/2027',
                    'deskripsi' => 'Pameran proyek penguatan profil pelajar dan pentas seni siswa.',
                ],
            ];

            foreach ($kalender as $item) {
                DB::table('kalender_akademik')->updateOrInsert(
                    ['kalender_id' => $item['kalender_id']],
                    array_merge($item, [
                        'created_at' => $now,
                        'updated_at' => $now,
                        'deleted_at' => null,
                    ])
                );
            }
        }

        if (Schema::hasTable('rencana_pembelajaran')) {
            $rpmList = [
                [
                    'rpm_id' => 1,
                    'user_id' => 5,
                    'mata_pelajaran' => 'Matematika',
                    'tingkat' => 'X',
                    'judul' => 'Eksponen, Logaritma, dan Fungsi Kuadrat',
                    'semester' => 'Ganjil',
                    'tahun_ajaran' => '2026/2027',
                    'deskripsi' => 'Perangkat ajar pembelajaran mendalam Matematika Fase E mencakup tujuan pembelajaran, alur aktivitas, dan asesmen formatif.',
                    'status' => 'Published',
                ],
                [
                    'rpm_id' => 2,
                    'user_id' => 5,
                    'mata_pelajaran' => 'Bahasa Indonesia',
                    'tingkat' => 'XI',
                    'judul' => 'Teks Argumentasi & Karya Ilmiah Remaja',
                    'semester' => 'Ganjil',
                    'tahun_ajaran' => '2026/2027',
                    'deskripsi' => 'Silabus dan RPM Bahasa Indonesia Fase F untuk penguatan literasi kritis dan penulisan ilmiah.',
                    'status' => 'Published',
                ],
                [
                    'rpm_id' => 3,
                    'user_id' => 5,
                    'mata_pelajaran' => 'Fisika',
                    'tingkat' => 'XII',
                    'judul' => 'Listrik Dinamis, Medan Magnet, & Induksi Elektromagnetik',
                    'semester' => 'Ganjil',
                    'tahun_ajaran' => '2026/2027',
                    'deskripsi' => 'Silabus dan rencana pembelajaran mendalam Fisika kelas XII berbasis eksperimen laboratorium.',
                    'status' => 'Published',
                ],
            ];

            foreach ($rpmList as $item) {
                DB::table('rencana_pembelajaran')->updateOrInsert(
                    ['rpm_id' => $item['rpm_id']],
                    array_merge($item, [
                        'created_at' => $now,
                        'updated_at' => $now,
                        'deleted_at' => null,
                    ])
                );
            }
        }
    }
}
