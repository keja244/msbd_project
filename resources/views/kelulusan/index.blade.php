@extends('layouts.app')

@section('title', 'Pengumuman Kelulusan - SMAN 2 Medan')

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
    {{-- Hero / Header Landing Page Kelulusan --}}
    <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 sm:p-10 mb-10">
        <div class="max-w-3xl">
            <div class="flex flex-wrap items-center gap-2 mb-4">
                <span class="inline-block px-3.5 py-1 text-xs font-semibold tracking-wider uppercase rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">
                    {{ $infoKelulusan['tahun_ajaran'] }}
                </span>
                <span class="inline-block px-3.5 py-1 text-xs font-semibold tracking-wider uppercase rounded-full bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">
                    Status: {{ $infoKelulusan['status_pengumuman'] }}
                </span>
            </div>

            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-gray-900 dark:text-white leading-tight mb-4">
                Informasi &amp; Pengumuman Kelulusan Siswa
            </h1>
            <p class="text-sm sm:text-base text-gray-600 dark:text-gray-300 leading-relaxed mb-6">
                Portal informasi resmi kelulusan peserta didik kelas XII SMAN 2 Medan. Gunakan fitur pencarian di bawah untuk mengecek status kelulusan berdasarkan nama, NISN, atau kelas.
            </p>

            <div class="flex flex-wrap items-center gap-3">
                <a href="#cek-kelulusan"
                   class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition-colors">
                    Cek Status Kelulusan
                </a>
                <a href="{{ url('/kontak') }}"
                   class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-sm font-semibold transition-colors">
                    Hubungi Tata Usaha
                </a>
            </div>
        </div>
    </div>

    {{-- Statistik Kelulusan --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-12">
        @foreach ($statistikKelulusan as $stat)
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

    {{-- Pencarian & Daftar Kelulusan --}}
    <div id="cek-kelulusan" class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 sm:p-8 mb-12">
        <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4 pb-6 mb-6 border-b border-gray-100 dark:border-gray-700">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 dark:text-white">
                    Pengecekan Data Kelulusan
                </h2>
                <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                    Menampilkan <strong class="text-gray-900 dark:text-white">{{ count($hasilKelulusan) }}</strong> data siswa
                    @if ($jurusanDipilih !== 'Semua')
                        peminatan <strong class="text-gray-900 dark:text-white">{{ $jurusanDipilih }}</strong>
                    @endif
                    @if ($kataKunci !== '')
                        untuk kata kunci <strong class="text-gray-900 dark:text-white">"{{ $kataKunci }}"</strong>
                    @endif
                    .
                </p>
            </div>

            <form action="{{ route('kelulusan.index') }}#cek-kelulusan" method="GET" class="flex flex-col sm:flex-row gap-2.5 w-full lg:w-auto">
                <select name="jurusan"
                        class="rounded-xl border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white px-3.5 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    @foreach ($daftarJurusan as $jurusan)
                        <option value="{{ $jurusan }}" {{ $jurusanDipilih === $jurusan ? 'selected' : '' }}>
                            {{ $jurusan === 'Semua' ? 'Semua Peminatan' : $jurusan }}
                        </option>
                    @endforeach
                </select>

                <input type="text"
                       name="q"
                       value="{{ $kataKunci }}"
                       placeholder="Masukkan nama, NISN, atau kelas..."
                       class="rounded-xl border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">

                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition-colors">
                    Cari
                </button>

                @if ($jurusanDipilih !== 'Semua' || $kataKunci !== '')
                    <a href="{{ route('kelulusan.index') }}#cek-kelulusan"
                       class="px-4 py-2.5 rounded-xl border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-sm font-semibold text-center transition-colors">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse ($hasilKelulusan as $siswa)
                @php
                    $badgeClass = $badgeMap[$siswa['warna']] ?? $badgeMap['green'];
                @endphp
                <div class="rounded-2xl border border-gray-100 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-700/40 p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <span class="inline-block px-3 py-1 text-xs font-semibold rounded-full {{ $badgeClass }}">
                                {{ $siswa['status'] }}
                            </span>
                            <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">
                                {{ $siswa['kelas'] }} &bull; {{ $siswa['jurusan'] }}
                            </span>
                        </div>

                        <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-1">
                            {{ $siswa['nama'] }}
                        </h3>
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-3">
                            NISN: {{ $siswa['nisn'] }}
                        </p>
                        <p class="text-sm text-gray-600 dark:text-gray-300">
                            {{ $siswa['keterangan'] }}
                        </p>
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center py-10 text-sm text-gray-500 dark:text-gray-400">
                    Data kelulusan tidak ditemukan. Periksa kembali penulisan nama atau NISN.
                </div>
            @endforelse
        </div>
    </div>

    {{-- Alur Administrasi Pasca-Kelulusan --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 sm:p-8">
        <div class="mb-6">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">
                Tahapan Administrasi Pasca-Kelulusan
            </h2>
            <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                Jadwal layanan SKL: <strong class="text-gray-900 dark:text-white">{{ $infoKelulusan['jadwal_unduh_skl'] }}</strong>. {{ $infoKelulusan['catatan_penting'] }}
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            @foreach ($prosedurPascaKelulusan as $prosedur)
                @php
                    $badgeClass = $badgeMap[$prosedur['warna']] ?? $badgeMap['blue'];
                @endphp
                <div class="rounded-2xl border border-gray-100 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-700/40 p-5">
                    <span class="inline-block px-3 py-1 text-xs font-bold rounded-full {{ $badgeClass }} mb-3">
                        Langkah {{ $prosedur['langkah'] }}
                    </span>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white mb-2">
                        {{ $prosedur['judul'] }}
                    </h3>
                    <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed">
                        {{ $prosedur['deskripsi'] }}
                    </p>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection