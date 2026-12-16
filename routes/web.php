<?php

use App\Http\Controllers\Admin\BeritaController as AdminBeritaController;
use App\Http\Controllers\AlumniController;
use App\Http\Controllers\ArtikelController;
use App\Http\Controllers\BeritaController;
use App\Http\Controllers\GaleriController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KalenderController;
use App\Http\Controllers\KepalaSekolahController;
use App\Http\Controllers\PengelolaAuthController;
use App\Http\Controllers\PrestasiController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublikKelulusanController;
use App\Http\Controllers\UlasanController;
use App\Http\Controllers\Survei\AkunController;
use App\Http\Controllers\Survei\AspekController;
use App\Http\Controllers\Survei\AuthController;
use App\Http\Controllers\Survei\DashboardController;
use App\Http\Controllers\Survei\EkskulController;
use App\Http\Controllers\Survei\HasilController;
use App\Http\Controllers\Survei\IsiController;
use App\Http\Controllers\Survei\Konten\AkademikKontenController;
use App\Http\Controllers\Survei\Konten\AlumniChangeRequestController;
use App\Http\Controllers\Survei\Konten\AlumniKontenController;
use App\Http\Controllers\Survei\Konten\ArtikelKontenController;
use App\Http\Controllers\Survei\Konten\BeritaKontenController;
use App\Http\Controllers\Survei\Konten\GaleriKontenController;
use App\Http\Controllers\Survei\Konten\GuruPegawaiController;
use App\Http\Controllers\Survei\Konten\KelulusanController;
use App\Http\Controllers\Survei\Konten\PrestasiKontenController;
use App\Http\Controllers\Survei\Konten\SiswaKontenController;
use App\Http\Controllers\Survei\OsisController;
use App\Http\Controllers\Survei\LaporanPreviewController;
use App\Http\Controllers\Survei\PartisipasiController;
use App\Http\Controllers\Survei\PeriodeController;
use App\Http\Controllers\Survei\PertanyaanController;
use App\Http\Controllers\Survei\SarprasController;
use App\Http\Controllers\Survei\TargetController;
use App\Http\Controllers\Survei\WelcomeController;
use App\Http\Middleware\RoleDatabaseConnection;
use App\Http\Middleware\SurveiRole;
use App\Models\RencanaPembelajaran;
use App\Support\PrestasiStatistik;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

// --- HALAMAN UTAMA & PROFIL ---
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/ulasan', [UlasanController::class, 'index'])->name('ulasan.index');
Route::post('/ulasan', [UlasanController::class, 'store'])->middleware('throttle:5,1')->name('ulasan.store');

Route::prefix('profil')->group(function () {
    Route::get('/tentang', function () {
        $ringkasanPrestasi = PrestasiStatistik::ringkasan();

        return view('profil-sekolah.tentang', compact('ringkasanPrestasi'));
    })->name('profil.tentang');

    Route::get('/kepala-sekolah', [KepalaSekolahController::class, 'index'])
        ->name('profil.kepala-sekolah');

    Route::get('/sarpras', function () {
        $fasilitas = DB::table('sarana_prasarana')
            ->whereNull('deleted_at')
            ->orderBy('sarpras_id')
            ->get();

        return view('profil-sekolah.sarpras', compact('fasilitas'));
    })->name('profil.sarpras');

    Route::get('/osis', function () {
        $konten = Schema::hasTable('halaman_konten')
            ? DB::table('halaman_konten')->where('kunci', 'osis')->first()
            : null;

        return view('profil-sekolah.osis', compact('konten'));
    })->name('profil.osis');

    // Galeri foto & video (satu halaman, tab awal ditentukan dari alamat)
    Route::get('/galeri', [GaleriController::class, 'index'])->defaults('tab', 'semua')->name('galeri');
    Route::get('/galeri-foto', [GaleriController::class, 'index'])->defaults('tab', 'foto')->name('galeri.foto');
    Route::get('/galeri-video', [GaleriController::class, 'index'])->defaults('tab', 'video')->name('galeri.video');
    Route::get('/galeri-foto/semua', [GaleriController::class, 'semuaFoto'])->name('galeri.foto.semua');
    Route::get('/galeri-video/semua', [GaleriController::class, 'semuaVideo'])->name('galeri.video.semua');
});

// --- BERITA (PUBLIK) ---
Route::get('/berita', [BeritaController::class, 'index'])->name('berita.index');
Route::get('/berita/{slug}', [BeritaController::class, 'show'])->name('berita.show');
Route::redirect('/akademik/berita', '/berita');

// --- AKADEMIK & INFORMASI ---
Route::prefix('akademik')->group(function () {
    Route::get('/silabus', function (\Illuminate\Http\Request $request) {
        $konten = Schema::hasTable('halaman_konten')
            ? DB::table('halaman_konten')->where('kunci', 'rencana_pembelajaran')->first()
            : null;

        $tingkat = (string) $request->query('tingkat', '');
        $mapel = (string) $request->query('mapel', '');
        $rpmList = collect();
        $mapelList = collect();

        if (Schema::hasTable('rencana_pembelajaran')) {
            $mapelList = RencanaPembelajaran::query()
                ->where('status', 'Published')
                ->distinct()
                ->orderBy('mata_pelajaran')
                ->pluck('mata_pelajaran');

            $rpmList = RencanaPembelajaran::query()
                ->where('status', 'Published')
                ->when(in_array($tingkat, ['X', 'XI', 'XII'], true), fn ($q) => $q->where('tingkat', $tingkat))
                ->when($mapel !== '', fn ($q) => $q->where('mata_pelajaran', $mapel))
                ->orderBy('tingkat')
                ->orderBy('mata_pelajaran')
                ->get();
        }

        return view('akademik.rpm', compact('konten', 'rpmList', 'mapelList', 'tingkat', 'mapel'));
    });

    Route::get('/silabus/{id}/unduh/{jenis}', function (int $id, string $jenis) {
        abort_unless(in_array($jenis, ['silabus', 'rpm'], true), 404);
        abort_unless(Schema::hasTable('rencana_pembelajaran'), 404);

        $rpm = RencanaPembelajaran::query()
            ->where('status', 'Published')
            ->findOrFail($id);

        $filePath = $jenis === 'silabus' ? $rpm->file_silabus : $rpm->file_rpm;
        if ($filePath && file_exists(public_path($filePath))) {
            return response()->download(public_path($filePath));
        }

        $judulJenis = $jenis === 'silabus' ? 'SILABUS' : 'RENCANA PEMBELAJARAN MENDALAM (RPM)';
        $slugNama = \Illuminate\Support\Str::slug($jenis.'-kelas-'.$rpm->tingkat.'-'.$rpm->mata_pelajaran).'.txt';
        $isiTeks = implode(PHP_EOL, [
            'SMA NEGERI 2 MEDAN',
            $judulJenis,
            str_repeat('=', 60),
            'Judul           : '.$rpm->judul,
            'Mata Pelajaran  : '.$rpm->mata_pelajaran,
            'Tingkat / Kelas : '.$rpm->tingkat,
            'Semester        : '.$rpm->semester,
            'Tahun Ajaran    : '.$rpm->tahun_ajaran,
            str_repeat('-', 60),
            'Deskripsi / Ringkasan Materi:',
            (string) ($rpm->deskripsi ?? 'Perangkat ajar resmi SMA Negeri 2 Medan.'),
            '',
        ]);

        return response($isiTeks, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$slugNama.'"',
        ]);
    })->whereNumber('id')->name('akademik.silabus.unduh');

    // Kalender
    Route::get('/kalender', [KalenderController::class, 'bulanan'])->name('kalender');
    Route::get('/kalender-tahunan', [KalenderController::class, 'tahunan'])->name('kalender.tahunan');
    Route::get('/kalender/pdf-semester', [KalenderController::class, 'downloadSemesterPdf'])->name('kalender.pdf');

    Route::get('/prestasi', [PrestasiController::class, 'index'])->name('akademik.prestasi');

    Route::get('/artikel', [ArtikelController::class, 'index'])->name('artikel');
    Route::get('/artikel/{slug}', [ArtikelController::class, 'show'])
        ->where('slug', '[a-z0-9\-]+')
        ->name('artikel.show');
});

// --- DIREKTORI GURU & STAFF ---
Route::prefix('direktori')->group(function () {
    Route::get('/siswa', function (\Illuminate\Http\Request $request) {
        $angkatan = $request->query('angkatan');
        $cari = trim((string) $request->query('q', ''));
        $angkatanList = collect();
        $siswaList = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 15);

        if (Schema::hasTable('siswa')) {
            $angkatanList = DB::table('siswa')
                ->whereNull('deleted_at')
                ->where('status', 'Aktif')
                ->selectRaw('COALESCE(angkatan, tahun_masuk) as angkatan_val')
                ->distinct()
                ->orderByDesc('angkatan_val')
                ->pluck('angkatan_val')
                ->filter();

            $siswaList = DB::table('siswa')
                ->whereNull('deleted_at')
                ->where('status', 'Aktif')
                ->when(is_numeric($angkatan), function ($q) use ($angkatan): void {
                    $q->where(function ($sub) use ($angkatan): void {
                        $sub->where('angkatan', (int) $angkatan)
                            ->orWhere('tahun_masuk', (int) $angkatan);
                    });
                })
                ->when($cari !== '', function ($q) use ($cari): void {
                    $like = '%'.addcslashes($cari, '%_\\').'%';
                    $q->where(function ($sub) use ($like): void {
                        $sub->where('nama_lengkap', 'like', $like)
                            ->orWhere('nis', 'like', $like);
                    });
                })
                ->orderBy('nama_lengkap')
                ->paginate(15, ['siswa_id', 'nis', 'nama_lengkap', 'angkatan', 'tahun_masuk'])
                ->withQueryString();
        }

        return view('direktori.siswa', compact('siswaList', 'angkatanList', 'angkatan', 'cari'));
    })->name('direktori.siswa');
    Route::get('/guru', function () {
        $rows = Schema::hasTable('guru_tendik')
            ? DB::table('guru_tendik')
                ->whereNull('deleted_at')
                ->when(
                    Schema::hasColumn('guru_tendik', 'status'),
                    fn ($q) => $q->whereIn('status', ['Aktif', 'Purnabakti'])
                )
                ->get()
            : collect();

        $guruList = $rows
            ->filter(fn ($g) => ($g->status ?? 'Aktif') !== 'Purnabakti')
            ->sortBy(function ($g) {
                $jab = strtolower(trim((string) ($g->jabatan ?? '')));
                $rank = match (true) {
                    str_contains($jab, 'kepala sekolah') => 1,
                    str_contains($jab, 'wakil') || str_contains($jab, 'wakasek') => 2,
                    str_contains($jab, 'humas') || str_contains($jab, 'kurikulum') || str_contains($jab, 'kesiswaan') || str_contains($jab, 'sarpras') || str_contains($jab, 'koordinator') => 3,
                    str_contains($jab, 'guru') => 4,
                    default => 5,
                };
                $mapel = strtolower(trim((string) ($g->bidang_studi ?? '')));
                $nama = strtolower(trim((string) ($g->nama_lengkap ?? '')));

                return sprintf('%02d|%s|%s', $rank, $mapel !== '' ? $mapel : 'zzz', $nama);
            })
            ->values();

        $guruPurnabakti = $rows
            ->filter(fn ($g) => ($g->status ?? '') === 'Purnabakti')
            ->sortBy(fn ($g) => strtolower(trim((string) ($g->nama_lengkap ?? ''))))
            ->values();

        return view('direktori.guru', compact('guruList', 'guruPurnabakti'));
    });
    Route::get('/alumni', [AlumniController::class, 'index'])
        ->name('alumni');
    Route::post('/alumni/ajukan-perubahan', [AlumniController::class, 'ajukanPerubahan'])
        ->middleware('throttle:10,1')
        ->name('alumni.ajukan-perubahan');
});

// --- EKSTRAKURIKULER & OSIS ---
Route::get('/ekstrakurikuler', function () {
    $osisKonten = Schema::hasTable('halaman_konten')
        ? DB::table('halaman_konten')->where('kunci', 'osis')->first()
        : null;

    $ekskulList = Schema::hasTable('ekskul_master')
        ? DB::table('ekskul_master as em')
            ->leftJoin('guru_tendik as gt', 'gt.tendik_id', '=', 'em.pembina_id')
            ->whereNull('em.deleted_at')
            ->where('em.status', 'Aktif')
            ->select('em.*', 'gt.nama_lengkap as nama_pembina')
            ->orderBy('em.nama_ekskul')
            ->get()
        : collect();

    return view('osis-ekskul.index', compact('osisKonten', 'ekskulList'));
});

Route::get('/ekskul/{nama}', function ($nama) {
    $ekskul = Schema::hasTable('ekskul_master')
        ? DB::table('ekskul_master as em')
            ->leftJoin('guru_tendik as gt', 'gt.tendik_id', '=', 'em.pembina_id')
            ->whereNull('em.deleted_at')
            ->where(function ($q) use ($nama): void {
                $q->where('em.slug', $nama)
                    ->orWhere('em.ekskul_master_id', is_numeric($nama) ? (int) $nama : -1);
            })
            ->select('em.*', 'gt.nama_lengkap as nama_pembina')
            ->first()
        : null;

    return view('osis-ekskul.detail', [
        'nama' => $ekskul->nama_ekskul ?? $nama,
        'ekskul' => $ekskul,
    ]);
});

// --- SPMB & KELULUSAN ---
Route::get('/spmb', function () {
    $konten = Schema::hasTable('halaman_konten')
        ? DB::table('halaman_konten')->where('kunci', 'spmb')->first()
        : null;
    $penerimaan = Schema::hasTable('halaman_konten')
        ? DB::table('halaman_konten')->where('kunci', 'penerimaan_siswa_baru')->first()
        : null;

    return view('spmb.penerimaan', compact('konten', 'penerimaan'));
});

Route::get('/ppdb/{jalur}', function (string $jalur) {
    $semuaJalur = [
        'domisili' => [
            'judul' => 'Domisili',
            'ringkasan' => 'Jalur penerimaan peserta didik baru berdasarkan jarak domisili tempat tinggal calon siswa dengan SMA Negeri 2 Medan.',
            'jadwal' => '1 - 10 Juni 2026',
            'kuota' => 'Minimal 50% dari daya tampung sekolah',
            'syarat' => [
                'Kartu Keluarga (KK) yang diterbitkan minimal 1 tahun sebelum tanggal pendaftaran.',
                'Surat Keterangan Lulus (SKL) atau Ijazah SMP/MTs sederajat.',
                'Titik koordinat alamat tempat tinggal terverifikasi pada sistem SPMB.',
            ],
            'ketentuan' => 'Seleksi memprioritaskan jarak terdekat dari alamat pada Kartu Keluarga ke sekolah, dan apabila jarak sama maka diprioritaskan usia yang lebih tua.',
        ],
        'prestasi' => [
            'judul' => 'Prestasi',
            'ringkasan' => 'Jalur seleksi bagi calon peserta didik yang memiliki capaian nilai rapor unggul atau prestasi kejuaraan akademik maupun non-akademik.',
            'jadwal' => '12 - 18 Juni 2026',
            'kuota' => 'Maksimal 30% dari daya tampung sekolah',
            'syarat' => [
                'Nilai rapor SMP/MTs semester 1 sampai semester 5 yang dilegalisasi.',
                'Sertifikat/piagam kejuaraan tingkat Kabupaten/Kota, Provinsi, Nasional, atau Internasional (maksimal 3 tahun terakhir).',
                'Surat Keterangan Lulus (SKL) atau Ijazah SMP/MTs sederajat.',
            ],
            'ketentuan' => 'Penilaian dilakukan dengan pembobotan akumulasi nilai rapor dan skor sertifikat prestasi tertinggi yang diakui panitia.',
        ],
        'afirmasi' => [
            'judul' => 'Afirmasi',
            'ringkasan' => 'Jalur khusus bagi calon peserta didik dari keluarga ekonomi tidak mampu dan penyandang disabilitas.',
            'jadwal' => '20 - 25 Juni 2026',
            'kuota' => 'Minimal 15% dari daya tampung sekolah',
            'syarat' => [
                'Kartu Indonesia Pintar (KIP), Program Keluarga Harapan (PKH), atau terdaftar pada DTKS Dinas Sosial.',
                'Surat keterangan dokter/psikolog bagi calon peserta didik penyandang disabilitas.',
                'Kartu Keluarga dan Surat Keterangan Lulus (SKL) SMP/MTs sederajat.',
            ],
            'ketentuan' => 'Calon peserta didik jalur afirmasi tidak dibatasi oleh jarak domisili terdekat selama memenuhi bukti keikutsertaan program bantuan resmi pemerintah.',
        ],
        'mutasi' => [
            'judul' => 'Mutasi',
            'ringkasan' => 'Jalur pendaftaran bagi calon peserta didik yang mengikuti perpindahan tugas orang tua/wali atau anak guru/tenaga kependidikan.',
            'jadwal' => '26 - 30 Juni 2026',
            'kuota' => 'Maksimal 5% dari daya tampung sekolah',
            'syarat' => [
                'Surat penugasan/SK pindah tugas orang tua/wali dari instansi, lembaga, atau perusahaan resmi.',
                'Surat keterangan domisili dari lurah/kepala desa setempat.',
                'Kartu Keluarga dan Surat Keterangan Lulus (SKL) SMP/MTs sederajat.',
            ],
            'ketentuan' => 'Kuota jalur mutasi yang tidak terpenuhi dapat dialihkan sesuai ketentuan petunjuk teknis SPMB Dinas Pendidikan Provinsi.',
        ],
    ];

    abort_unless(isset($semuaJalur[$jalur]), 404);

    return view('spmb.jalur', [
        'jalur' => $jalur,
        'info' => $semuaJalur[$jalur],
        'semuaJalur' => $semuaJalur,
    ]);
})->name('ppdb.jalur');

Route::get('/kelulusan', [PublikKelulusanController::class, 'index'])->name('kelulusan');
Route::post('/kelulusan/cek', [PublikKelulusanController::class, 'cek'])->name('kelulusan.cek');
Route::get('/kelulusan/pdf', [PublikKelulusanController::class, 'exportPdf'])->name('kelulusan.pdf');

// --- KONTAK ---
Route::get('/kontak', function () {
    return view('kontak');
})->name('kontak');

Route::post('/kontak', function (\Illuminate\Http\Request $request) {
    $data = $request->validate([
        'nama' => ['required', 'string', 'max:100'],
        'kontak' => ['required', 'string', 'max:100'],
        'topik' => ['required', 'in:alumni,umum,ppdb'],
        'angkatan' => ['nullable', 'string', 'max:20'],
        'pesan' => ['required', 'string', 'max:2000'],
    ]);

    try {
        if (Schema::hasTable('log_aktivitas')) {
            DB::table('log_aktivitas')->insert([
                'user_id' => null,
                'aksi' => 'KONTAK ['.$data['topik'].']: '.$data['nama'].' ('.$data['kontak'].')',
                'tabel_terkait' => 'kontak_publik',
                'record_id' => 0,
                'ip_address' => $request->ip() ?? '127.0.0.1',
                'created_at' => now(),
            ]);
        }
    } catch (\Throwable) {
        // Tetap lanjutkan respons sukses bila log tidak tersedia
    }

    return redirect()
        ->route('kontak', ['topik' => $data['topik']])
        ->with('success', 'Terima kasih, permohonan Anda telah dicatat. Tim Tata Usaha/Kesiswaan akan menindaklanjuti melalui kontak yang Anda cantumkan.');
})->name('kontak.kirim');

// --- LOGIN KHUSUS PENGELOLA (DARI FOOTER) ---
Route::prefix('pengelola')->name('pengelola.')->group(function () {
    Route::get('/masuk', [PengelolaAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/masuk', [PengelolaAuthController::class, 'login'])->name('login.proses');
    Route::post('/keluar', [PengelolaAuthController::class, 'logout'])->name('keluar');
});

// --- ADMIN (WAJIB LOGIN) ---
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::resource('berita', AdminBeritaController::class)->except('show');
});

// --- SURVEI KEPUASAN ---
Route::prefix('survei')->name('survei.')->group(function () {
    // Halaman publik
    Route::get('/', [WelcomeController::class, 'index'])->name('welcome');
    Route::view('/qr', 'survei.publik.qr')->name('qr');

    // Login, tamu, dan logout
    Route::post('/masuk', [AuthController::class, 'login'])->name('masuk.proses');
    Route::post('/tamu', [AuthController::class, 'tamu'])->name('tamu.proses');
    Route::post('/keluar', [AuthController::class, 'logout'])->name('keluar');

    // Halaman responden (SurveiRole dulu di mysql_auth, lalu RoleDatabaseConnection)
    Route::middleware([
        SurveiRole::class.':siswa,guru,tendik,tamu',
        RoleDatabaseConnection::class,
    ])->group(function () {
        Route::get('/isi/review', [IsiController::class, 'review'])->name('isi.review');
        Route::post('/isi/autosave', [IsiController::class, 'autoSave'])->name('isi.autosave');
        Route::post('/isi/draft', [IsiController::class, 'simpanDraft'])->name('isi.draft');
        Route::get('/isi', [IsiController::class, 'index'])->name('isi');
        Route::post('/isi', [IsiController::class, 'store'])->name('isi.simpan');
        Route::get('/terima-kasih', [IsiController::class, 'selesai'])->name('selesai');
    });

    // Dashboard pengelola
    Route::prefix('dashboard')->name('dashboard.')->group(function () {

        // Semua pengelola. Urutan middleware: SurveiRole memvalidasi role
        // (query mysql_auth eksplisit), lalu RoleDatabaseConnection memindah
        // koneksi default HANYA untuk role divisi; admin/kepsek/humas lewat
        // tanpa perubahan koneksi.
        Route::middleware([
            SurveiRole::class.':admin,kepsek,humas,kurikulum,sarpras,kesiswaan,tata_usaha',
            RoleDatabaseConnection::class,
        ])->group(function () {
            Route::get('/', [DashboardController::class, 'index'])->name('index');
            Route::get('/hasil', [HasilController::class, 'index'])->name('hasil');

            // Sub-route statis analisis (harus sebelum route dinamis {aspek})
            Route::get('/hasil/pertanyaan', [HasilController::class, 'pertanyaan'])->name('hasil.pertanyaan');
            Route::get('/hasil/rekomendasi', [HasilController::class, 'rekomendasi'])->name('hasil.rekomendasi');

            Route::get('/laporan/preview', [LaporanPreviewController::class, 'index'])
                ->name('laporan.preview');
            Route::post('/laporan/preview', [LaporanPreviewController::class, 'store'])
                ->name('laporan.preview.store');
            Route::get('/laporan/preview/{token}/pdf', [LaporanPreviewController::class, 'exportPdf'])
                ->where('token', '[a-f0-9]{64}')
                ->name('laporan.preview.pdf');
            Route::get('/laporan/preview/{token}', [LaporanPreviewController::class, 'show'])
                ->where('token', '[a-f0-9]{64}')
                ->name('laporan.preview.snapshot');

            // {aspek} dibatasi numerik agar tidak menelan sub-route statis
            // analisis (mis. /hasil/perbandingan).
            Route::get('/hasil/{aspek}', [HasilController::class, 'show'])
                ->name('hasil.aspek')
                ->whereNumber('aspek');
        });

        // Analisis seluruh sekolah: Super Admin, Kepsek, Humas
        Route::middleware([
            SurveiRole::class.':admin,kepsek,humas',
            RoleDatabaseConnection::class,
        ])->group(function () {
            Route::get('/hasil/perbandingan', [HasilController::class, 'perbandingan'])->name('hasil.perbandingan');
            Route::get('/hasil/kategori', [HasilController::class, 'kategori'])->name('hasil.kategori');
            Route::get('/hasil/ranking', [HasilController::class, 'ranking'])->name('hasil.ranking');
        });

        // Partisipasi
        Route::middleware([
            SurveiRole::class.':admin,kepsek,humas',
            RoleDatabaseConnection::class,
        ])->group(function () {
            Route::get('/partisipasi', [PartisipasiController::class, 'index'])->name('partisipasi');
        });

        // Periode dan target partisipasi: Super Admin dan Humas.
        // Mengaktifkan periode (status Aktif) tetap khusus Super Admin —
        // divalidasi di PeriodeController, bukan hanya di sini.
        Route::middleware([
            SurveiRole::class.':admin,humas',
            RoleDatabaseConnection::class,
        ])->group(function () {
            Route::resource('periode', PeriodeController::class)->except(['show']);

            // Target partisipasi per kelompok responden
            Route::get('target', [TargetController::class, 'index'])->name('target');
            Route::post('target', [TargetController::class, 'simpan'])->name('target.simpan');
        });

        // Aspek dan manajemen akun: khusus Super Admin
        Route::middleware([
            SurveiRole::class.':admin',
            RoleDatabaseConnection::class,
        ])->group(function () {
            Route::resource('aspek', AspekController::class)->except(['show']);
            Route::post('akun/massal', [AkunController::class, 'buatAkunMassal'])->name('akun.massal');
            Route::resource('akun', AkunController::class)->except(['show']);
        });

        // Pertanyaan untuk pengelola masing-masing divisi (urutan sama:
        // SurveiRole dulu, lalu RoleDatabaseConnection untuk role divisi).
        Route::middleware([
            SurveiRole::class.':admin,humas,kurikulum,kesiswaan',
            RoleDatabaseConnection::class,
        ])->group(function () {
            Route::resource('pertanyaan', PertanyaanController::class)->except(['show']);
        });

        // Fasilitas sarpras dapat dikelola Sarpras dan Super Admin.
        Route::middleware([
            SurveiRole::class.':sarpras,admin',
            RoleDatabaseConnection::class,
        ])->prefix('sarpras')->name('sarpras.')->group(function () {
            Route::get('/fasilitas', [SarprasController::class, 'index'])->name('index');
            Route::get('/fasilitas/tambah', [SarprasController::class, 'create'])->name('create');
            Route::post('/fasilitas', [SarprasController::class, 'store'])->name('store');
            Route::get('/fasilitas/{id}/edit', [SarprasController::class, 'edit'])->name('edit');
            Route::put('/fasilitas/{id}', [SarprasController::class, 'update'])->name('update');
            Route::delete('/fasilitas/{id}', [SarprasController::class, 'destroy'])->name('destroy');
        });

        // Pertanyaan Sarpras hanya dapat dikelola role Sarpras.
        Route::middleware([
            SurveiRole::class.':sarpras',
            RoleDatabaseConnection::class,
        ])->prefix('sarpras')->name('sarpras.')->group(function () {
            Route::get('/pertanyaan', [SarprasController::class, 'pertanyaanIndex'])->name('pertanyaan');
            Route::get('/pertanyaan/tambah', [SarprasController::class, 'pertanyaanCreate'])->name('pertanyaan.create');
            Route::post('/pertanyaan', [SarprasController::class, 'pertanyaanStore'])->name('pertanyaan.store');
            Route::get('/pertanyaan/{id}/edit', [SarprasController::class, 'pertanyaanEdit'])->name('pertanyaan.edit');
            Route::put('/pertanyaan/{id}', [SarprasController::class, 'pertanyaanUpdate'])->name('pertanyaan.update');
            Route::delete('/pertanyaan/{id}', [SarprasController::class, 'pertanyaanDestroy'])->name('pertanyaan.destroy');
        });

        // Ekstrakurikuler & OSIS (Dipisah menjadi 2 modul): khusus Kepala Ekskul, Super Admin, Humas.
        Route::middleware([
            SurveiRole::class.':kepala_ekskul,admin,humas',
            RoleDatabaseConnection::class,
        ])->group(function () {
            Route::prefix('ekskul')
                ->name('ekskul.')
                ->group(function () {
                    Route::get('/', [EkskulController::class, 'index'])->name('index');
                    Route::post('/', [EkskulController::class, 'store'])->name('store');
                    Route::get('/{id}/edit', [EkskulController::class, 'edit'])->name('edit');
                    Route::put('/{id}', [EkskulController::class, 'update'])->name('update');
                    Route::delete('/{id}', [EkskulController::class, 'destroy'])->name('destroy');
                    Route::post('/aktivitas', [EkskulController::class, 'storeAktivitas'])->name('aktivitas.store');
                    Route::delete('/aktivitas/{id}', [EkskulController::class, 'destroyAktivitas'])->name('aktivitas.destroy');
                    Route::put('/osis/konten', [EkskulController::class, 'updateOsis'])->name('osis.update');
                });

            Route::prefix('osis')
                ->name('osis.')
                ->group(function () {
                    Route::get('/', [OsisController::class, 'index'])->name('index');
                    Route::post('/', [OsisController::class, 'store'])->name('store');
                    Route::get('/{id}/edit', [OsisController::class, 'edit'])->whereNumber('id')->name('edit');
                    Route::put('/{id}', [OsisController::class, 'update'])->whereNumber('id')->name('update');
                    Route::delete('/{id}', [OsisController::class, 'destroy'])->whereNumber('id')->name('destroy');
                    Route::put('/profil', [OsisController::class, 'updateProfil'])->name('profil.update');
                });
        });

        // Manajemen Konten Portal Sekolah Berbasis Role (RBAC Ketat)
        Route::prefix('konten')->name('konten.')->group(function () {
            // Kelompok 1: Super Admin & Humas
            Route::middleware(SurveiRole::class.':admin,humas')->group(function () {
                Route::resource('berita', BeritaKontenController::class)->except(['show']);
                Route::resource('artikel', ArtikelKontenController::class)->except(['show']);
                Route::resource('galeri', GaleriKontenController::class)->except(['show']);
            });

            // Direktori Guru & Pegawai: Super Admin, Humas, & Tata Usaha
            Route::middleware(SurveiRole::class.':admin,humas,tata_usaha')->group(function () {
                Route::resource('guru', GuruPegawaiController::class)->except(['show']);
            });

            // Kelompok 2: Kesiswaan, Super Admin & Humas
            Route::middleware(SurveiRole::class.':kesiswaan,admin,humas')->group(function () {
                Route::resource('prestasi', PrestasiKontenController::class)->except(['show']);
                Route::post('siswa/mutasi-alumni', [SiswaKontenController::class, 'mutasiAlumniMassal'])->name('siswa.mutasi-alumni');
                Route::get('siswa/template-excel', [SiswaKontenController::class, 'templateExcel'])->name('siswa.template-excel');
                Route::post('siswa/import-excel', [SiswaKontenController::class, 'importExcel'])->name('siswa.import-excel');
                Route::resource('siswa', SiswaKontenController::class)->except(['show']);
                Route::resource('alumni', AlumniKontenController::class)->except(['show']);
                Route::get('alumni-perubahan', [AlumniChangeRequestController::class, 'index'])->name('alumni-perubahan.index');
                Route::post('alumni-perubahan/{id}/approve', [AlumniChangeRequestController::class, 'approve'])->whereNumber('id')->name('alumni-perubahan.approve');
                Route::post('alumni-perubahan/{id}/reject', [AlumniChangeRequestController::class, 'reject'])->whereNumber('id')->name('alumni-perubahan.reject');
            });

            // Pengumuman Kelulusan (Dipisah dari SNPMB): Kurikulum, Super Admin, Humas, & Kesiswaan
            Route::middleware(SurveiRole::class.':kurikulum,admin,humas,kesiswaan')
                ->prefix('kelulusan')
                ->name('kelulusan.')
                ->group(function () {
                    Route::get('/', [KelulusanController::class, 'index'])->name('index');
                    Route::put('/jadwal', [KelulusanController::class, 'updateJadwal'])->name('jadwal');
                    Route::post('/', [KelulusanController::class, 'store'])->name('store');
                    Route::put('/{id}', [KelulusanController::class, 'update'])->whereNumber('id')->name('update');
                    Route::delete('/{id}', [KelulusanController::class, 'destroy'])->whereNumber('id')->name('destroy');
                    Route::get('/template-excel', [KelulusanController::class, 'templateExcel'])->name('template-excel');
                    Route::post('/import-excel', [KelulusanController::class, 'importExcel'])->name('import-excel');
                });

            // Kelompok 3: Kurikulum, Super Admin & Humas (Dipisah: SNPMB, RPM, & Kalender Akademik)
            Route::middleware(SurveiRole::class.':kurikulum,admin,humas')->group(function () {
                Route::get('/akademik', [AkademikKontenController::class, 'index'])->name('akademik.index');

                Route::prefix('snpmb')->name('snpmb.')->group(function () {
                    Route::get('/', [AkademikKontenController::class, 'snpmb'])->name('index');
                    Route::put('/{kunci}', [AkademikKontenController::class, 'updateSnpmb'])->name('update');
                });

                Route::prefix('rpm')->name('rpm.')->group(function () {
                    Route::get('/', [AkademikKontenController::class, 'rpm'])->name('index');
                    Route::put('/halaman', [AkademikKontenController::class, 'updateHalamanRpm'])->name('halaman.update');
                    Route::post('/', [AkademikKontenController::class, 'storeRpm'])->name('store');
                    Route::get('/{id}/edit', [AkademikKontenController::class, 'editRpm'])->whereNumber('id')->name('edit');
                    Route::put('/{id}', [AkademikKontenController::class, 'updateRpm'])->whereNumber('id')->name('update');
                    Route::delete('/{id}', [AkademikKontenController::class, 'destroyRpm'])->name('destroy');
                });

                Route::prefix('kalender')->name('kalender.')->group(function () {
                    Route::get('/', [AkademikKontenController::class, 'kalender'])->name('index');
                    Route::post('/', [AkademikKontenController::class, 'storeKalender'])->name('store');
                    Route::post('/import-csv', [AkademikKontenController::class, 'importKalenderCsv'])->name('import');
                    Route::get('/template-csv', [AkademikKontenController::class, 'templateKalenderCsv'])->name('template');
                    Route::delete('/{id}', [AkademikKontenController::class, 'destroyKalender'])->name('destroy');
                });
            });
        });

    });
});

// --- DASHBOARD & PROFILE BAWAAN BREEZE ---
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';