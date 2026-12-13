@extends('layouts.app')

@section('title', ($ekskul->nama_ekskul ?? ucfirst(str_replace('-', ' ', $nama))) . ' - SMAN 2 Medan')

@section('content')
<div class="bg-[#f8f9fa] dark:bg-gray-900 text-[#2d3748] dark:text-gray-100 font-sans pt-[100px] pb-[80px] transition-colors duration-300">
    <section class="max-w-[1140px] mx-auto px-[24px]">
        <div class="mb-6">
            <a href="{{ url('/ekstrakurikuler#ekskul') }}" class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-smanda-green hover:underline">
                &larr; Kembali ke Daftar Ekstrakurikuler
            </a>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-[20px] p-[28px] sm:p-[48px] border border-gray-100 dark:border-gray-700 shadow-sm mb-8">
            <span class="inline-block bg-emerald-100 dark:bg-emerald-900/40 text-smanda-green dark:text-emerald-300 text-xs font-bold px-3 py-1 rounded-full mb-3 uppercase">
                {{ $ekskul->kategori_ekskul ?? 'Ekstrakurikuler Resmi SMAN 2 Medan' }}
            </span>
            <h1 class="text-[2rem] sm:text-[2.6rem] font-extrabold text-[#2d3748] dark:text-white mb-4">
                {{ $ekskul->nama_ekskul ?? str_replace('-', ' ', $nama) }}
            </h1>
            <p class="text-[1rem] text-[#718096] dark:text-gray-300 leading-[1.8] mb-6">
                {{ $ekskul->deskripsi ?? 'Ekstrakurikuler unggulan SMA Negeri 2 Medan untuk pengembangan karakter, bakat, dan prestasi peserta didik.' }}
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 p-4 rounded-xl bg-gray-50 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-700 text-sm">
                <div><span class="block text-xs font-bold uppercase text-gray-400">Pembina</span><span class="font-semibold">{{ $ekskul->nama_pembina ?? 'Pembina Sekolah' }}</span></div>
                <div><span class="block text-xs font-bold uppercase text-gray-400">Jadwal Latihan</span><span class="font-semibold">{{ $ekskul->jadwal_latihan ?? 'Sesuai Jadwal Rutin' }}</span></div>
                <div><span class="block text-xs font-bold uppercase text-gray-400">Lokasi</span><span class="font-semibold">{{ $ekskul->lokasi_latihan ?? 'Lingkungan SMAN 2 Medan' }}</span></div>
            </div>
        </div>

        @if($ekskul && ($ekskul->visi || $ekskul->misi))
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @if($ekskul->visi)
                    <div class="bg-white dark:bg-gray-800 rounded-[18px] p-6 border border-gray-100 dark:border-gray-700 shadow-sm">
                        <h2 class="text-lg font-extrabold text-smanda-green mb-2">Visi</h2>
                        <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed">{{ $ekskul->visi }}</p>
                    </div>
                @endif
                @if($ekskul->misi)
                    <div class="bg-white dark:bg-gray-800 rounded-[18px] p-6 border border-gray-100 dark:border-gray-700 shadow-sm">
                        <h2 class="text-lg font-extrabold text-smanda-green mb-2">Misi</h2>
                        <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed">{{ $ekskul->misi }}</p>
                    </div>
                @endif
            </div>
        @endif
    </section>
</div>
@endsection
