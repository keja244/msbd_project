@extends('layouts.app')

@section('title', 'Rencana Pembelajaran Mendalam - SMA Negeri 2 Medan')

@section('content')
<div class="bg-[#f8f9fa] dark:bg-gray-900 text-[#2d3748] dark:text-gray-100 font-sans pt-[100px] pb-[80px] transition-colors duration-300">
    <section class="max-w-[1100px] mx-auto px-[24px]">
        <div class="bg-white dark:bg-gray-800 rounded-[20px] p-[28px] sm:p-[48px] border border-gray-100 dark:border-gray-700 shadow-sm">
            <span class="text-xs font-bold tracking-[2px] text-smanda-green uppercase block mb-2">Kurikulum &amp; Akademik</span>
            <h1 class="text-[2rem] sm:text-[2.6rem] font-extrabold text-[#2d3748] dark:text-white leading-tight mb-3">
                {{ $konten->judul ?? 'Rencana Pembelajaran Mendalam (RPM)' }}
            </h1>
            @if($konten && $konten->subjudul)
                <p class="text-[1rem] text-[#718096] dark:text-gray-300 mb-6">{{ $konten->subjudul }}</p>
            @endif
            <div class="prose dark:prose-invert max-w-none text-[#4a5568] dark:text-gray-300 leading-relaxed">
                {!! $konten->isi ?? '<p>Struktur kurikulum dan rencana pembelajaran SMA Negeri 2 Medan disusun untuk mendorong pembelajaran mendalam dan penguatan karakter.</p>' !!}
            </div>
        </div>
    </section>
</div>
@endsection
