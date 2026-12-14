@extends('layouts.app')

@section('title', 'OSIS - SMA Negeri 2 Medan')

@section('content')
@php
    $meta = ($konten && $konten->metadata) ? json_decode($konten->metadata, true) : [];
@endphp
<div class="bg-[#f8f9fa] dark:bg-gray-900 text-[#2d3748] dark:text-gray-100 font-sans pt-[100px] pb-[80px] transition-colors duration-300">
    <section class="max-w-[1100px] mx-auto px-[24px]">
        <div class="bg-white dark:bg-gray-800 rounded-[20px] p-[28px] sm:p-[48px] border border-gray-100 dark:border-gray-700 shadow-sm mb-8">
            <span class="text-xs font-bold tracking-[2px] text-smanda-green uppercase block mb-2">Organisasi Siswa</span>
            <h1 class="text-[2rem] sm:text-[2.6rem] font-extrabold text-[#2d3748] dark:text-white leading-tight mb-3">
                {{ $konten->judul ?? 'OSIS SMA Negeri 2 Medan' }}
            </h1>
            @if($konten && $konten->subjudul)
                <p class="text-[1rem] text-[#718096] dark:text-gray-300 mb-6">{{ $konten->subjudul }}</p>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6 p-4 rounded-xl bg-emerald-50/70 dark:bg-gray-900/50 border border-emerald-100 dark:border-gray-700 text-sm">
                <div><span class="font-bold text-gray-500">Periode:</span> {{ $meta['periode'] ?? '2026/2027' }}</div>
                <div><span class="font-bold text-gray-500">Pengurus:</span> {{ $meta['ketua'] ?? 'Pengurus Inti OSIS' }}</div>
            </div>

            @if(!empty($meta['visi']))
                <div class="mb-6 p-4 rounded-xl bg-gray-50 dark:bg-gray-900/40 border-l-4 border-smanda-green">
                    <div class="text-xs font-bold uppercase text-smanda-green mb-1">Visi OSIS</div>
                    <p class="italic text-gray-700 dark:text-gray-300">{{ $meta['visi'] }}</p>
                </div>
            @endif

            <div class="prose dark:prose-invert max-w-none text-[#4a5568] dark:text-gray-300 leading-relaxed">
                {!! $konten->isi ?? '<p>OSIS SMA Negeri 2 Medan merupakan wadah pembinaan kepemimpinan dan kreativitas peserta didik.</p>' !!}
            </div>

            <div class="mt-8 pt-6 border-t border-gray-100 dark:border-gray-700">
                <a href="{{ url('/ekstrakurikuler') }}" class="inline-flex items-center gap-2 bg-smanda-green hover:bg-smanda-green-dark text-white font-bold text-xs uppercase tracking-wider px-6 py-3 rounded-full transition">
                    Lihat Direktori Ekstrakurikuler &rarr;
                </a>
            </div>
        </div>
    </section>
</div>
@endsection
