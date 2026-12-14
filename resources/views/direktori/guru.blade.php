@extends('layouts.app')

@section('title', 'Direktori Guru & Pegawai - SMAN 2 Medan')

@section('content')
<div class="bg-[#f8f9fa] dark:bg-gray-900 text-[#2d3748] dark:text-gray-100 font-sans pt-[90px] sm:pt-[100px] pb-[80px] transition-colors duration-300">
    <section class="max-w-[1280px] mx-auto px-[24px] pt-[20px] pb-[40px] text-center">
        <span class="text-xs font-bold tracking-[2px] text-smanda-green uppercase block mb-[8px]">Direktori Akademik</span>
        <h1 class="text-[2.2rem] sm:text-[3.2rem] font-extrabold text-[#4a5568] dark:text-gray-100 leading-[1.2] mb-[16px]">
            Direktori Guru &amp; Pegawai <br>
            <span class="text-smanda-green">SMA Negeri 2 Medan</span>
        </h1>
    </section>

    <div class="max-w-[1280px] mx-auto px-[16px] sm:px-[24px] space-y-[40px]">
        @php
            $kelompokJabatan = ($guruList ?? collect())->groupBy(function ($g) {
                $jab = trim((string) ($g->jabatan ?? ''));
                $low = strtolower($jab);
                if (str_contains($low, 'wakil') || str_contains($low, 'wakasek')) {
                    return 'Wakil Kepala Sekolah';
                }

                return $jab !== '' ? $jab : 'Tenaga Pendidik';
            });
        @endphp

        @forelse($kelompokJabatan as $jabatan => $anggota)
            <div>
                <div class="text-center mb-[20px]">
                    <h2 class="text-[1.4rem] sm:text-[1.6rem] font-extrabold text-[#4a5568] dark:text-gray-100 inline-block border-b-2 border-smanda-green pb-1">
                        {{ $jabatan ?: 'Tenaga Pendidik' }}
                    </h2>
                </div>
                <div class="max-w-[1200px] mx-auto flex flex-wrap justify-center gap-[16px] sm:gap-[28px]">
                    @foreach($anggota as $g)
                        @php
                            $fotoVal = $g->foto ?? null;
                            $fotoAda = $fotoVal && (str_starts_with($fotoVal, 'http://') || str_starts_with($fotoVal, 'https://') || file_exists(public_path($fotoVal)));
                        @endphp
                        <div class="w-[46%] sm:w-[240px] md:w-[260px] bg-white dark:bg-gray-800 rounded-[12px] shadow-sm border border-gray-100 dark:border-gray-700 flex flex-col overflow-hidden transition-all duration-300 hover:bg-smanda-green hover:text-white group">
                            <div class="w-full aspect-[4/5] bg-gray-100 dark:bg-gray-900 overflow-hidden flex items-center justify-center">
                                @if($fotoAda)
                                    <img src="{{ str_starts_with($fotoVal, 'http') ? $fotoVal : asset($fotoVal) }}" alt="{{ $g->nama_lengkap }}" class="w-full h-full object-cover">
                                @else
                                    <div class="w-20 h-20 rounded-full bg-emerald-100 dark:bg-gray-700 text-smanda-green group-hover:bg-white/20 group-hover:text-white font-extrabold flex items-center justify-center text-3xl">
                                        {{ mb_strtoupper(mb_substr($g->nama_lengkap, 0, 1)) }}
                                    </div>
                                @endif
                            </div>
                            <div class="p-[14px] sm:p-[18px]">
                                <h3 class="font-bold text-[0.95rem] sm:text-[1.02rem] text-gray-900 dark:text-white group-hover:text-white mb-[4px]">
                                    {{ $g->nama_lengkap }}
                                </h3>
                                <p class="text-xs text-[#718096] dark:text-gray-400 group-hover:text-emerald-100 font-medium">
                                    {{ $g->jabatan ?: 'Tenaga Pendidik' }}
                                </p>
                                @if(!empty($g->bidang_studi))
                                    <p class="text-xs text-smanda-green group-hover:text-white mt-1 font-semibold">
                                        {{ $g->bidang_studi }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="text-center py-12 bg-white dark:bg-gray-800 rounded-[16px] border border-gray-100 dark:border-gray-700 text-gray-500">
                Belum ada data guru dan pegawai yang tersedia.
            </div>
        @endforelse
    </div>
</div>
@endsection
