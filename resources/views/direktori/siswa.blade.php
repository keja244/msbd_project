@extends('layouts.app')

@section('title', 'Direktori Siswa - SMAN 2 Medan')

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
    {{-- Hero / Header Landing Page Siswa --}}
    <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 sm:p-10 mb-10">
        <div class="max-w-3xl">
            <span class="inline-block px-3.5 py-1 text-xs font-semibold tracking-wider uppercase rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300 mb-4">
                Direktori Peserta Didik
            </span>
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-gray-900 dark:text-white leading-tight mb-4">
                Data &amp; Direktori Siswa SMAN 2 Medan
            </h1>
            <p class="text-sm sm:text-base text-gray-600 dark:text-gray-300 leading-relaxed mb-6">
                Informasi rekapitulasi rombongan belajar, keaktifan siswa, serta direktori peserta didik lintas jenjang dan peminatan di lingkungan SMAN 2 Medan.
            </p>
            <div class="flex flex-wrap items-center gap-3">
                <a href="#daftar-siswa"
                   class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition-colors">
                    Cari Data Siswa
                </a>
                <a href="{{ route('akademik.prestasi') }}"
                   class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-sm font-semibold transition-colors">
                    Lihat Prestasi Siswa
                </a>
            </div>
        </div>
    </div>

    {{-- Statistik Siswa --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-12">
        @foreach ($statistikSiswa as $stat)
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

    {{-- Filter Kelas, Pencarian & Daftar Siswa --}}
    <div id="daftar-siswa" class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 sm:p-8">
        <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4 pb-6 mb-6 border-b border-gray-100 dark:border-gray-700">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 dark:text-white">
                    Daftar Siswa
                </h2>
                <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                    Menampilkan <strong class="text-gray-900 dark:text-white">{{ count($siswaTersaring) }}</strong> data siswa
                    @if ($kelasDipilih !== 'Semua')
                        pada kelas <strong class="text-gray-900 dark:text-white">{{ $kelasDipilih }}</strong>
                    @endif
                    @if ($kataKunci !== '')
                        untuk pencarian <strong class="text-gray-900 dark:text-white">"{{ $kataKunci }}"</strong>
                    @endif
                    .
                </p>
            </div>

            <form action="{{ route('direktori.siswa') }}#daftar-siswa" method="GET" class="flex flex-col sm:flex-row gap-2.5 w-full lg:w-auto">
                <select name="kelas"
                        class="rounded-xl border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white px-3.5 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    @foreach ($daftarKelas as $kelas)
                        <option value="{{ $kelas }}" {{ $kelasDipilih === $kelas ? 'selected' : '' }}>
                            {{ $kelas === 'Semua' ? 'Semua Kelas' : $kelas }}
                        </option>
                    @endforeach
                </select>

                <input type="text"
                       name="q"
                       value="{{ $kataKunci }}"
                       placeholder="Cari nama atau NISN..."
                       class="rounded-xl border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">

                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition-colors">
                    Filter
                </button>

                @if ($kelasDipilih !== 'Semua' || $kataKunci !== '')
                    <a href="{{ route('direktori.siswa') }}#daftar-siswa"
                       class="px-4 py-2.5 rounded-xl border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-sm font-semibold text-center transition-colors">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse ($siswaTersaring as $siswa)
                @php
                    $badgeClass = $badgeMap[$siswa['warna']] ?? $badgeMap['blue'];
                @endphp
                <div class="rounded-2xl border border-gray-100 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-700/40 p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <span class="inline-block px-3 py-1 text-xs font-semibold rounded-full {{ $badgeClass }}">
                                {{ $siswa['kelas'] }} &bull; {{ $siswa['peminatan'] }}
                            </span>
                            <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                                {{ $siswa['status'] }}
                            </span>
                        </div>

                        <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-1">
                            {{ $siswa['nama'] }}
                        </h3>
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-3">
                            NISN: {{ $siswa['nisn'] }}
                        </p>
                        <p class="text-sm text-gray-600 dark:text-gray-300">
                            {{ $siswa['prestasi_singkat'] }}
                        </p>
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center py-10 text-sm text-gray-500 dark:text-gray-400">
                    Data siswa tidak ditemukan sesuai filter atau kata kunci yang dimasukkan.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection