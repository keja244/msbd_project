<?php

use App\Http\Controllers\Admin\BeritaController as AdminBeritaController;
use App\Http\Controllers\BeritaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KepalaSekolahController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// --- HALAMAN UTAMA & PROFIL ---
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::prefix('profil')->group(function () {
    Route::get('/tentang', function () {
        return view('halaman.tentang');
    })->name('profil.tentang');

    Route::get('/kepala-sekolah', [KepalaSekolahController::class, 'index'])
        ->name('profil.kepala-sekolah');

    Route::get('/sarpras', function () {
        return view('halaman.sarpras');
    })->name('profil.sarpras');

    Route::get('/osis', function () {
        return view('halaman.osis');
    })->name('profil.osis');

    Route::get('/galeri-foto', function () {
        return view('halaman.galeri-foto');
    })->name('profil.galeri-foto');

    Route::get('/galeri-video', function () {
        return view('halaman.galeri-video');
    })->name('profil.galeri-video');
});

// --- BERITA (PUBLIK) ---
Route::get('/berita', [BeritaController::class, 'index'])->name('berita.index');
Route::get('/berita/{slug}', [BeritaController::class, 'show'])->name('berita.show');
Route::redirect('/akademik/berita', '/berita');

// --- AKADEMIK & INFORMASI ---
Route::prefix('akademik')->group(function () {
    Route::get('/silabus', function () {
        return view('akademik.silabus');
    });
    Route::get('/kalender', function () {
        return view('akademik.kalender');
    });
    Route::get('/prestasi', function () {
        return view('akademik.prestasi');
    });
    Route::get('/artikel', function () {
        return view('akademik.artikel');
    });
});

// --- DIREKTORI ---
Route::prefix('direktori')->group(function () {
    Route::get('/siswa', function () {
        return view('direktori.siswa');
    });
    Route::get('/guru', function () {
        return view('direktori.guru');
    });
    Route::get('/alumni', function () {
        return view('direktori.alumni');
    });
});

// --- EKSTRAKURIKULER ---
Route::get('/ekstrakurikuler', function () {
    return view('ekstrakurikuler.index');
});
Route::get('/ekskul/{nama}', function ($nama) {
    return view('ekstrakurikuler.detail', ['nama' => $nama]);
});

// --- SPMB & KELULUSAN ---
Route::get('/spmb', function () {
    return view('spmb.index');
});
Route::get('/kelulusan', function () {
    return view('spmb.kelulusan');
});

// --- KONTAK ---
Route::get('/kontak', function () {
    return view('kontak');
});

// --- ADMIN (WAJIB LOGIN) ---
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::resource('berita', AdminBeritaController::class)->except('show');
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