@extends('layouts.app')

@section('title', 'Ekstrakurikuler & OSIS - SMAN 2 Medan')

@section('content')
<div class="bg-[#f8f9fa] dark:bg-gray-900 text-[#2d3748] dark:text-gray-100 font-sans pt-[100px] pb-[80px] transition-colors duration-300">
    <section id="ekskul" class="max-w-[1280px] mx-auto px-[24px]">
        <div class="text-center mb-12">
            <span class="text-xs font-bold tracking-[2px] text-smanda-green uppercase block mb-2">Kesiswaan &amp; Bakat</span>
            <h1 class="text-[2.2rem] sm:text-[3rem] font-extrabold text-[#4a5568] dark:text-white leading-tight">
                Ekstrakurikuler <span class="text-smanda-green">SMAN 2 Medan</span>
            </h1>
            <p class="max-w-[680px] mx-auto mt-3 text-[0.98rem] text-[#718096] dark:text-gray-400">
                Wadah pengembangan minat, bakat, kepemimpinan, dan prestasi peserta didik di SMA Negeri 2 Medan.
            </p>
            <div class="mt-5">
                <a href="{{ url('/profil/osis') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full border border-smanda-green text-smanda-green hover:bg-smanda-green hover:text-white text-xs font-bold uppercase tracking-wider transition">
                    Lihat Profil OSIS &rarr;
                </a>
            </div>
        </div>

        @php
            $kelompokEkskul = ($ekskulList ?? collect())->groupBy('kategori_ekskul');
        @endphp

        @forelse($kelompokEkskul as $kategori => $daftar)
            <div class="mb-10">
                <h2 class="text-xl font-extrabold text-gray-900 dark:text-white mb-4 border-l-4 border-smanda-green pl-3">
                    {{ $kategori ?: 'Ekstrakurikuler' }}
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($daftar as $ek)
                        <a href="{{ url('/ekskul/' . ($ek->slug ?: $ek->ekskul_master_id)) }}"
                           class="bg-white dark:bg-gray-800 rounded-[18px] p-6 border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md hover:border-smanda-green transition-all flex flex-col justify-between no-underline">
                            <div>
                                <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green mb-3">
                                    {{ $ek->kategori_ekskul ?? 'Ekskul' }}
                                </span>
                                <h3 class="text-lg font-extrabold text-gray-900 dark:text-white mb-2">{{ $ek->nama_ekskul }}</h3>
                                <p class="text-sm text-gray-600 dark:text-gray-300 line-clamp-3 leading-relaxed">
                                    {{ $ek->deskripsi ?? 'Kegiatan pembinaan bakat dan prestasi siswa SMAN 2 Medan.' }}
                                </p>
                            </div>
                            <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-700 text-xs text-gray-500 flex items-center justify-between">
                                <span>{{ $ek->jadwal_latihan ?? 'Jadwal Terstruktur' }}</span>
                                <span class="font-bold text-smanda-green">Detail &rarr;</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="text-center py-12 bg-white dark:bg-gray-800 rounded-[16px] border border-gray-100 dark:border-gray-700 text-gray-500">
                Belum ada data ekstrakurikuler aktif.
            </div>
        @endforelse
    </section>
</div>
@endsection
