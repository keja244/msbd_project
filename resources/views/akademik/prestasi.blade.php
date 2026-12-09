@extends('layouts.app')

@section('title', 'Prestasi Siswa & Sekolah - SMAN 2 Medan')

@section('content')
@php
    $badgeMap = [
        'blue' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300',
        'green' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
        'yellow' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
        'red' => 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300',
    ];
    $statNumberMap = [
        'blue' => 'text-blue-600 dark:text-blue-400',
        'green' => 'text-emerald-600 dark:text-emerald-400',
        'yellow' => 'text-amber-600 dark:text-amber-400',
        'red' => 'text-rose-600 dark:text-rose-400',
    ];
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-28 sm:pt-32 pb-16">
    {{-- Hero / Header Landing Page Prestasi --}}
    <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 sm:p-10 mb-10">
        <div class="max-w-3xl">
            <span class="inline-block px-3.5 py-1 text-xs font-semibold tracking-wider uppercase rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300 mb-4">
                Jejak Juara &amp; Kebanggaan Sekolah
            </span>
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-gray-900 dark:text-white leading-tight mb-4">
                Prestasi Akademik, Riset, Seni &amp; Olahraga
            </h1>
            <p class="text-sm sm:text-base text-gray-600 dark:text-gray-300 leading-relaxed mb-6">
                Dokumentasi pencapaian siswa dan civitas akademika SMAN 2 Medan di berbagai kompetisi tingkat kota, provinsi, nasional, hingga internasional sebagai wujud pembinaan karakter dan keunggulan berkelanjutan.
            </p>
            <div class="flex flex-wrap items-center gap-3">
                <a href="#daftar-prestasi"
                   class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition-colors">
                    Jelajahi Daftar Prestasi
                </a>
                <a href="{{ url('/akademik/berita') }}"
                   class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-sm font-semibold transition-colors">
                    Lihat Berita Sekolah
                </a>
            </div>
        </div>
    </div>

    {{-- Statistik Prestasi --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-12">
        @foreach ($statistik as $stat)
            @php
                $numClass = $statNumberMap[$stat['warna']] ?? 'text-emerald-600 dark:text-emerald-400';
            @endphp
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">
                    {{ $stat['label'] }}
                </p>
                <p class="text-3xl font-extrabold {{ $numClass }}">
                    {{ $stat['nilai'] }}
                </p>
            </div>
        @endforeach
    </div>

    {{-- Prestasi Unggulan --}}
    <div class="mb-14">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-2 mb-6">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">
                    Sorotan Utama
                </span>
                <h2 class="text-2xl sm:text-3xl font-bold text-gray-900 dark:text-white">
                    Prestasi Unggulan
                </h2>
            </div>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Pencapaian terbaik yang mengharumkan nama sekolah.
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            @foreach ($prestasiUnggulan as $unggulan)
                @php
                    $badgeClass = $badgeMap[$unggulan['warna']] ?? $badgeMap['blue'];
                @endphp
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-4">
                            <span class="inline-block px-3 py-1 text-xs font-semibold rounded-full {{ $badgeClass }}">
                                Tingkat {{ $unggulan['tingkat'] }}
                            </span>
                            <span class="text-xs font-semibold text-gray-400">
                                {{ $unggulan['tahun'] }}
                            </span>
                        </div>

                        <h3 class="text-lg font-bold text-gray-900 dark:text-white leading-snug mb-2">
                            {{ $unggulan['judul'] }}
                        </h3>
                        <p class="text-sm font-semibold text-emerald-600 dark:text-emerald-400 mb-3">
                            {{ $unggulan['peraih'] }}
                        </p>
                        <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed mb-4">
                            {{ $unggulan['ringkasan'] }}
                        </p>
                    </div>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-700 text-xs text-gray-500 dark:text-gray-400 flex items-center justify-between gap-2">
                        <span>{{ $unggulan['kategori'] }}</span>
                        <span class="truncate">{{ $unggulan['penyelenggara'] }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Daftar Prestasi Lengkap & Filter Kategori --}}
    <div id="daftar-prestasi" class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 sm:p-8">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-6 mb-6 border-b border-gray-100 dark:border-gray-700">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 dark:text-white">
                    Arsip &amp; Daftar Prestasi
                </h2>
                <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                    Menampilkan {{ count($prestasiTersaring) }} data prestasi untuk kategori:
                    <strong class="text-gray-900 dark:text-white">{{ $kategoriDipilih }}</strong>.
                </p>
            </div>

            {{-- Filter Kategori --}}
            <div class="flex flex-wrap gap-2">
                @foreach ($daftarKategori as $kat)
                    @php
                        $aktif = $kategoriDipilih === $kat;
                        $urlFilter = $kat === 'Semua'
                            ? route('akademik.prestasi') . '#daftar-prestasi'
                            : route('akademik.prestasi', ['kategori' => $kat]) . '#daftar-prestasi';
                    @endphp
                    <a href="{{ $urlFilter }}"
                       class="px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-colors {{ $aktif ? 'bg-emerald-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-200 dark:hover:bg-gray-600' }}">
                        {{ $kat }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse ($prestasiTersaring as $item)
                @php
                    $badgeClass = $badgeMap[$item['warna']] ?? $badgeMap['blue'];
                @endphp
                <div class="rounded-2xl border border-gray-100 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-700/40 p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <span class="inline-block px-3 py-1 text-xs font-semibold rounded-full {{ $badgeClass }}">
                                {{ $item['tingkat'] }}
                            </span>
                            <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">
                                {{ $item['tahun'] }}
                            </span>
                        </div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white mb-1.5">
                            {{ $item['judul'] }}
                        </h3>
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            {{ $item['peraih'] }}
                        </p>
                    </div>

                    <div class="pt-3 mt-2 border-t border-gray-200/70 dark:border-gray-600/60 text-xs text-gray-500 dark:text-gray-400 flex items-center justify-between gap-2">
                        <span>{{ $item['kategori'] }}</span>
                        <span class="truncate">{{ $item['penyelenggara'] }}</span>
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center py-10 text-sm text-gray-500 dark:text-gray-400">
                    Belum ada data prestasi pada kategori ini.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection