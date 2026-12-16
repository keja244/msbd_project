@extends('layouts.app')

@section('title', 'Ulasan Website - SMA Negeri 2 Medan')

@section('content')
<div class="bg-[#f8f9fa] dark:bg-gray-900 text-[#2d3748] dark:text-gray-100 font-sans pt-[105px] pb-[80px] transition-colors duration-300">
    <div class="max-w-[1100px] mx-auto px-[20px]">
        <div class="text-center mb-10">
            <span class="text-xs font-bold tracking-[2px] text-smanda-green uppercase block mb-2">Umpan Balik Pengunjung</span>
            <h1 class="text-[2rem] sm:text-[2.75rem] font-extrabold text-[#4a5568] dark:text-white leading-tight">
                Ulasan Website <span class="text-smanda-green">SMAN 2 Medan</span>
            </h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-2 max-w-2xl mx-auto">
                Bagikan kesan, saran, atau pengalaman Anda saat mengakses portal SMA Negeri 2 Medan. Nama bersifat opsional (akan ditampilkan sebagai <strong>Anonim</strong> jika dikosongkan).
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <!-- FORM TULIS ULASAN -->
            <div class="lg:col-span-5 bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-2xl p-6 shadow-sm">
                <h2 class="text-lg font-extrabold text-gray-900 dark:text-white mb-4">Tulis Ulasan Anda</h2>

                @if(session('success'))
                    <div class="mb-4 p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-sm" role="status">
                        {{ session('success') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-4 p-3.5 rounded-xl bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 text-sm" role="alert">
                        <ul class="list-disc pl-5 space-y-0.5">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('ulasan.store') }}" class="space-y-4">
                    @csrf
                    <div class="hidden" aria-hidden="true">
                        <input type="text" name="website_url" tabindex="-1" autocomplete="off">
                    </div>

                    <div>
                        <label for="ulasan_nama" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-1.5">
                            Nama (Opsional)
                        </label>
                        <input type="text" id="ulasan_nama" name="nama" maxlength="80" value="{{ old('nama') }}"
                               placeholder="Kosongkan untuk tampil sebagai Anonim"
                               class="w-full rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-smanda-green">
                    </div>

                    <div>
                        <label for="ulasan_rating" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-1.5">
                            Penilaian <span class="text-red-500">*</span>
                        </label>
                        <select id="ulasan_rating" name="rating" required
                                class="w-full rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-smanda-green">
                            <option value="5" @selected((int) old('rating', 5) === 5)>★★★★★ (5 - Sangat Baik)</option>
                            <option value="4" @selected((int) old('rating') === 4)>★★★★☆ (4 - Baik)</option>
                            <option value="3" @selected((int) old('rating') === 3)>★★★☆☆ (3 - Cukup)</option>
                            <option value="2" @selected((int) old('rating') === 2)>★★☆☆☆ (2 - Kurang)</option>
                            <option value="1" @selected((int) old('rating') === 1)>★☆☆☆☆ (1 - Sangat Kurang)</option>
                        </select>
                    </div>

                    <div>
                        <label for="ulasan_komentar" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-1.5">
                            Ulasan / Komentar <span class="text-red-500">*</span>
                        </label>
                        <textarea id="ulasan_komentar" name="komentar" rows="4" required minlength="5" maxlength="1000"
                                  placeholder="Tuliskan pendapat Anda mengenai informasi, tampilan, atau layanan website sekolah..."
                                  class="w-full rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-smanda-green">{{ old('komentar') }}</textarea>
                    </div>

                    <button type="submit"
                            class="w-full py-2.5 px-5 rounded-xl bg-smanda-green hover:bg-smanda-green-dark text-white text-sm font-bold shadow-sm transition-colors">
                        Kirim Ulasan
                    </button>
                </form>
            </div>

            <!-- DAFTAR ULASAN -->
            <div class="lg:col-span-7 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-2xl p-4 shadow-sm">
                    <div class="text-sm font-bold text-gray-800 dark:text-gray-200">
                        Total Ulasan Masuk: <span class="text-smanda-green">{{ $totalUlasan }}</span>
                    </div>
                    @if($rataRating !== null)
                        <div class="px-3 py-1 rounded-full bg-amber-50 dark:bg-amber-900/30 border border-amber-200 dark:border-amber-700 text-xs font-extrabold text-amber-700 dark:text-amber-300">
                            ★ {{ number_format($rataRating, 1) }} / 5.0
                        </div>
                    @endif
                </div>

                @forelse($ulasanList as $u)
                    <article class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-2xl p-5 shadow-sm">
                        <div class="flex items-center justify-between gap-3 mb-2">
                            <div class="font-bold text-sm text-gray-900 dark:text-white">{{ $u->namaTampil() }}</div>
                            <span class="text-xs font-bold text-amber-500 shrink-0">{{ str_repeat('★', max(1, min(5, (int) $u->rating))) }}</span>
                        </div>
                        <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed whitespace-pre-line">{{ $u->komentar }}</p>
                        @if($u->created_at)
                            <div class="mt-3 pt-2 border-t border-gray-100 dark:border-gray-700 text-xs text-gray-400">
                                {{ $u->created_at->diffForHumans() }}
                            </div>
                        @endif
                    </article>
                @empty
                    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-2xl p-6 text-center text-sm text-gray-500">
                        Belum ada ulasan website. Jadilah yang pertama memberikan ulasan!
                    </div>
                @endforelse

                @if(method_exists($ulasanList, 'links'))
                    <div>{{ $ulasanList->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
