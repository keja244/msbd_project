@extends('layouts.app')

@section('title', 'Prestasi Siswa & Sekolah - SMA Negeri 2 Medan')

@section('content')
<div class="bg-[#f8f9fa] dark:bg-gray-900 text-[#2d3748] dark:text-gray-100 font-sans pt-[100px] pb-[80px] transition-colors duration-300">
    <section class="max-w-[1280px] mx-auto px-[24px]">
        <div class="text-center mb-10">
            <span class="text-xs font-bold tracking-[2px] text-smanda-green uppercase block mb-2">Rekam Jejak Kejuaraan</span>
            <h1 class="text-[2.2rem] sm:text-[3rem] font-extrabold text-[#4a5568] dark:text-white leading-tight">
                Prestasi <span class="text-smanda-green">SMAN 2 Medan</span>
            </h1>
        </div>

        <!-- Ringkasan Statistik Otomatis dari Database View -->
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-10">
            <div class="bg-white dark:bg-gray-800 rounded-[16px] p-5 border border-gray-100 dark:border-gray-700 shadow-sm text-center">
                <div class="text-xs font-bold uppercase text-gray-400">Total Prestasi</div>
                <div class="text-3xl font-extrabold text-gray-900 dark:text-white mt-1">{{ $ringkasanPrestasi->total_prestasi }}</div>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-[16px] p-5 border border-gray-100 dark:border-gray-700 shadow-sm text-center">
                <div class="text-xs font-bold uppercase text-gray-400">Internasional</div>
                <div class="text-3xl font-extrabold text-amber-500 mt-1">{{ $ringkasanPrestasi->total_internasional }}</div>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-[16px] p-5 border border-gray-100 dark:border-gray-700 shadow-sm text-center">
                <div class="text-xs font-bold uppercase text-gray-400">Nasional</div>
                <div class="text-3xl font-extrabold text-smanda-green mt-1">{{ $ringkasanPrestasi->total_nasional }}</div>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-[16px] p-5 border border-gray-100 dark:border-gray-700 shadow-sm text-center">
                <div class="text-xs font-bold uppercase text-gray-400">Provinsi</div>
                <div class="text-3xl font-extrabold text-blue-600 mt-1">{{ $ringkasanPrestasi->total_provinsi }}</div>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-[16px] p-5 border border-gray-100 dark:border-gray-700 shadow-sm text-center col-span-2 lg:col-span-1">
                <div class="text-xs font-bold uppercase text-gray-400">Kabupaten/Kota</div>
                <div class="text-3xl font-extrabold text-gray-700 dark:text-gray-200 mt-1">{{ $ringkasanPrestasi->total_kabupaten }}</div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($prestasiList as $p)
                <article class="bg-white dark:bg-gray-800 rounded-[16px] p-6 border border-gray-100 dark:border-gray-700 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green">{{ $p->tingkat }}</span>
                            <span class="text-xs font-bold text-gray-400 tabular-nums">{{ $p->tahun }}</span>
                        </div>
                        <h2 class="text-lg font-extrabold text-gray-900 dark:text-white mb-2">{{ $p->nama_kejuaraan }}</h2>
                        <p class="text-sm font-bold text-amber-600 dark:text-amber-400 mb-2">{{ $p->juara }}</p>
                        @if($p->keterangan)
                            <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed">{{ $p->keterangan }}</p>
                        @endif
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-700 text-xs text-gray-500 flex justify-between">
                        <span>{{ $p->penyelenggara ?? 'Penyelenggara Resmi' }}</span>
                        @if($p->nama_ekskul)
                            <span class="font-semibold text-smanda-green">{{ $p->nama_ekskul }}</span>
                        @endif
                    </div>
                </article>
            @empty
                <div class="col-span-full text-center py-12 bg-white dark:bg-gray-800 rounded-[16px] border border-gray-100 dark:border-gray-700 text-gray-500">
                    Belum ada data prestasi yang dipublikasikan.
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection
