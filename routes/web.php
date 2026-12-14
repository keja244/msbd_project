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
use App\Http\Controllers\Survei\AkunController;
use App\Http\Controllers\Survei\AspekController;
use App\Http\Controllers\Survei\AuthController;
use App\Http\Controllers\Survei\DashboardController;
use App\Http\Controllers\Survei\EkskulController;
use App\Http\Controllers\Survei\HasilController;
use App\Http\Controllers\Survei\IsiController;
use App\Http\Controllers\Survei\Konten\AkademikKontenController;
use App\Http\Controllers\Survei\Konten\AlumniKontenController;
use App\Http\Controllers\Survei\Konten\ArtikelKontenController;
use App\Http\Controllers\Survei\Konten\BeritaKontenController;
use App\Http\Controllers\Survei\Konten\GaleriKontenController;
use App\Http\Controllers\Survei\Konten\GuruPegawaiController;
use App\Http\Controllers\Survei\Konten\PrestasiKontenController;
use App\Http\Controllers\Survei\Konten\SiswaKontenController;
use App\Http\Controllers\Survei\LaporanPreviewController;
use App\Http\Controllers\Survei\PartisipasiController;
use App\Http\Controllers\Survei\PeriodeController;
use App\Http\Controllers\Survei\PertanyaanController;
use App\Http\Controllers\Survei\SarprasController;
use App\Http\Controllers\Survei\TargetController;
use App\Http\Controllers\Survei\WelcomeController;
use App\Http\Middleware\RoleDatabaseConnection;
use App\Http\Middleware\SurveiRole;
use App\Support\PrestasiStatistik;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

// --- HALAMAN UTAMA & PROFIL ---
Route::get('/', [HomeController::class, 'index'])->name('home');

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
    Route::get('/silabus', function () {
        $konten = Schema::hasTable('halaman_konten')
            ? DB::table('halaman_konten')->where('kunci', 'rencana_pembelajaran')->first()
            : null;

        return view('akademik.rpm', compact('konten'));
    });

    // Kalender
    Route::get('/kalender', function () {
        $events = Schema::hasTable('kalender_kegiatan')
            ? DB::table('kalender_kegiatan')
                ->whereNull('deleted_at')
                ->orderBy('tanggal_mulai')
                ->get()
                ->map(fn ($e) => [
                    'judul' => $e->judul,
                    'tanggal_mulai' => $e->tanggal_mulai,
                    'tanggal_selesai' => $e->tanggal_selesai,
                    'kategori' => $e->kategori,
                    'deskripsi' => $e->deskripsi,
                ])
                ->all()
            : [];

        return view('akademik.kalender', compact('events'));
    })->name('kalender');

    Route::get('/kalender-tahunan', function () {
        $events = Schema::hasTable('kalender_kegiatan')
            ? DB::table('kalender_kegiatan')
                ->whereNull('deleted_at')
                ->orderBy('tanggal_mulai')
                ->get()
                ->map(fn ($e) => [
                    'judul' => $e->judul,
                    'tanggal_mulai' => $e->tanggal_mulai,
                    'tanggal_selesai' => $e->tanggal_selesai,
                    'kategori' => $e->kategori,
                    'deskripsi' => $e->deskripsi,
                ])
                ->all()
            : [];

        return view('akademik.kalender-tahunan', compact('events'));
    })->name('kalender.tahunan');

    Route::get('/prestasi', [PrestasiController::class, 'index'])->name('akademik.prestasi');

    Route::get('/artikel', [ArtikelController::class, 'index'])->name('artikel');
    Route::get('/artikel/{slug}', [ArtikelController::class, 'show'])
        ->where('slug', '[a-z0-9\-]+')
        ->name('artikel.show');
});

// --- DIREKTORI GURU & STAFF ---
Route::prefix('direktori')->group(function () {
    Route::get('/siswa', function () {
        $siswaList = Schema::hasTable('siswa')
            ? DB::table('siswa')
                ->whereNull('deleted_at')
                ->where('status', 'Aktif')
                ->orderBy('kelas')
                ->orderBy('nama_lengkap')
                ->get(['siswa_id', 'nis', 'nama_lengkap', 'kelas'])
            : collect();

        return view('direktori.siswa', compact('siswaList'));
    });
    Route::get('/guru', function () {
        $guruList = Schema::hasTable('guru_tendik')
            ? DB::table('guru_tendik')
                ->whereNull('deleted_at')
                ->when(
                    Schema::hasColumn('guru_tendik', 'status'),
                    fn ($q) => $q->where('status', 'Aktif')
                )
                ->get()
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
                ->values()
            : collect();

        return view('direktori.guru', compact('guruList'));
    });
    Route::get('/alumni', [AlumniController::class, 'index'])
        ->name('alumni');
});

// --- EKSTRAKURIKULER & OSIS ---
Route::get('/ekstrakurikuler', function () {
    $ekskulList = Schema::hasTable('ekskul_master')
        ? DB::table('ekskul_master as em')
            ->leftJoin('guru_tendik as gt', 'gt.tendik_id', '=', 'em.pembina_id')
            ->whereNull('em.deleted_at')
            ->where('em.status', 'Aktif')
            ->select('em.*', 'gt.nama_lengkap as nama_pembina')
            ->orderBy('em.nama_ekskul')
            ->get()
        : collect();

    return view('osis-ekskul.index', compact('ekskulList'));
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
Route::get('/kelulusan', function () {
    $konten = Schema::hasTable('halaman_konten')
        ? DB::table('halaman_konten')->where('kunci', 'pengumuman_siswa')->first()
        : null;

    return view('spmb.kelulusan', compact('konten'));
});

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
            SurveiRole::class.':admin,kepsek,humas,kurikulum,sarpras,kesiswaan',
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

        // Ekstrakurikuler & OSIS: khusus Kepala Ekskul, Super Admin, Humas.
        Route::middleware(SurveiRole::class.':kepala_ekskul,admin,humas')
            ->prefix('ekskul')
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

        // Manajemen Konten Portal Sekolah Berbasis Role (RBAC Ketat)
        Route::prefix('konten')->name('konten.')->group(function () {
            // Kelompok 1: Super Admin & Humas
            Route::middleware(SurveiRole::class.':admin,humas')->group(function () {
                Route::resource('berita', BeritaKontenController::class)->except(['show']);
                Route::resource('artikel', ArtikelKontenController::class)->except(['show']);
                Route::resource('galeri', GaleriKontenController::class)->except(['show']);
                Route::resource('guru', GuruPegawaiController::class)->except(['show']);
            });

            // Kelompok 2: Kesiswaan, Super Admin & Humas
            Route::middleware(SurveiRole::class.':kesiswaan,admin,humas')->group(function () {
                Route::resource('prestasi', PrestasiKontenController::class)->except(['show']);
                Route::post('siswa/mutasi-alumni', [SiswaKontenController::class, 'mutasiAlumniMassal'])->name('siswa.mutasi-alumni');
                Route::resource('siswa', SiswaKontenController::class)->except(['show']);
                Route::resource('alumni', AlumniKontenController::class)->except(['show']);
            });

            // Kelompok 3: Kurikulum, Super Admin & Humas
            Route::middleware(SurveiRole::class.':kurikulum,admin,humas')->prefix('akademik')->name('akademik.')->group(function () {
                Route::get('/', [AkademikKontenController::class, 'index'])->name('index');
                Route::put('/halaman/{kunci}', [AkademikKontenController::class, 'updateHalaman'])->name('halaman.update');
                Route::post('/kalender', [AkademikKontenController::class, 'storeKalender'])->name('kalender.store');
                Route::put('/kalender/{id}', [AkademikKontenController::class, 'updateKalender'])->name('kalender.update');
                Route::delete('/kalender/{id}', [AkademikKontenController::class, 'destroyKalender'])->name('kalender.destroy');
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