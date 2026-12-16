<?php

namespace App\Http\Controllers;

use App\Models\UlasanWebsite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class UlasanController extends Controller
{
    public function index(): View
    {
        $ulasanList = collect();
        $rataRating = null;
        $totalUlasan = 0;

        if (Schema::hasTable('ulasan_website')) {
            $base = UlasanWebsite::query()->where('status', 'Tampil');
            $totalUlasan = (clone $base)->count();
            $rataRating = $totalUlasan > 0 ? round((float) (clone $base)->avg('rating'), 1) : null;
            $ulasanList = (clone $base)->orderByDesc('ulasan_id')->paginate(9);
        }

        return view('ulasan.index', compact('ulasanList', 'rataRating', 'totalUlasan'));
    }

    public function store(Request $request): RedirectResponse
    {
        // Honeypot anti-bot sederhana
        if ($request->filled('website_url')) {
            return back()->with('success', 'Terima kasih atas ulasan Anda.');
        }

        $rateKey = 'ulasan-website:' . sha1((string) $request->ip());
        if (RateLimiter::tooManyAttempts($rateKey, 3)) {
            $detik = RateLimiter::availableIn($rateKey);

            return back()
                ->withInput()
                ->withErrors(['komentar' => "Terlalu banyak pengiriman ulasan. Silakan coba lagi dalam {$detik} detik."]);
        }

        $data = $request->validate([
            'nama' => ['nullable', 'string', 'max:80'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'komentar' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'komentar.required' => 'Isi ulasan wajib diisi.',
            'komentar.min' => 'Isi ulasan minimal 5 karakter.',
            'komentar.max' => 'Isi ulasan maksimal 1000 karakter.',
            'rating.required' => 'Pilih penilaian bintang 1 sampai 5.',
        ]);

        $namaBersih = trim(strip_tags((string) ($data['nama'] ?? '')));
        $komentarBersih = trim(strip_tags((string) $data['komentar']));

        if (mb_strlen($komentarBersih) < 5) {
            return back()
                ->withInput()
                ->withErrors(['komentar' => 'Isi ulasan minimal 5 karakter yang valid.']);
        }

        DB::transaction(function () use ($namaBersih, $data, $komentarBersih, $request): void {
            UlasanWebsite::create([
                'nama' => $namaBersih !== '' ? $namaBersih : null,
                'rating' => (int) $data['rating'],
                'komentar' => $komentarBersih,
                'ip_hash' => hash('sha256', (string) $request->ip()),
                'status' => 'Tampil',
            ]);
        });

        RateLimiter::hit($rateKey, 600);

        return redirect()
            ->route('ulasan.index')
            ->with('success', 'Terima kasih! Ulasan Anda berhasil disimpan dan ditampilkan.');
    }
}
