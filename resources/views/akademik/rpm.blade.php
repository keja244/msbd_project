@extends('layouts.app')

@section('title', 'Rencana Pembelajaran & Silabus - SMA Negeri 2 Medan')

@section('content')
<div class="bg-[#f8f9fa] dark:bg-gray-900 text-[#2d3748] dark:text-gray-100 font-sans pt-[105px] pb-[80px] transition-colors duration-300">
    <section class="max-w-[1200px] mx-auto px-[24px]">
        <div class="bg-white dark:bg-gray-800 rounded-[20px] p-[28px] sm:p-[40px] border border-gray-100 dark:border-gray-700 shadow-sm mb-8">
            <span class="text-xs font-bold tracking-[2px] text-smanda-green uppercase block mb-2">Kurikulum &amp; Akademik</span>
            <h1 class="text-[2rem] sm:text-[2.6rem] font-extrabold text-[#2d3748] dark:text-white leading-tight mb-3">
                {{ $konten->judul ?? 'Rencana Pembelajaran Mendalam (RPM) & Silabus' }}
            </h1>
            @if($konten && $konten->subjudul)
                <p class="text-[1rem] text-[#718096] dark:text-gray-300 mb-4">{{ $konten->subjudul }}</p>
            @endif
            <div class="prose dark:prose-invert max-w-none text-sm text-[#4a5568] dark:text-gray-300 leading-relaxed">
                {!! $konten->isi ?? '<p>Pilih tingkat kelas dan mata pelajaran di bawah ini untuk melihat serta mengunduh Silabus maupun Rencana Pembelajaran Mendalam (RPM).</p>' !!}
            </div>
        </div>

        <!-- Filter Tingkat & Mapel -->
        <form method="GET" action="{{ url('/akademik/silabus') }}" class="flex flex-col sm:flex-row sm:items-center gap-3 mb-6">
            <select name="tingkat" aria-label="Pilih tingkat" class="px-4 py-2.5 rounded-full border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-sm font-semibold">
                <option value="">Semua Tingkat</option>
                @foreach(['X', 'XI', 'XII'] as $t)
                    <option value="{{ $t }}" @selected(($tingkat ?? '') === $t)>Kelas {{ $t }}</option>
                @endforeach
            </select>

            <select name="mapel" aria-label="Pilih mata pelajaran" class="px-4 py-2.5 rounded-full border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-sm font-semibold">
                <option value="">Semua Mata Pelajaran</option>
                @foreach(($mapelList ?? collect()) as $m)
                    <option value="{{ $m }}" @selected(($mapel ?? '') === $m)>{{ $m }}</option>
                @endforeach
            </select>

            <button type="submit" class="px-5 py-2.5 rounded-full bg-smanda-green hover:bg-smanda-green-dark text-white text-xs font-bold uppercase tracking-wider transition">
                Tampilkan
            </button>
        </form>

        <!-- Daftar Pembelajaran & Tombol Unduh -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse(($rpmList ?? collect()) as $rpm)
                <article class="bg-white dark:bg-gray-800 rounded-[18px] p-6 border border-gray-100 dark:border-gray-700 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green">
                                Kelas {{ $rpm->tingkat }} • {{ $rpm->mata_pelajaran }}
                            </span>
                            <span class="text-xs text-gray-400">{{ $rpm->semester }}</span>
                        </div>
                        <h2 class="text-lg font-extrabold text-gray-900 dark:text-white mb-2">{{ $rpm->judul }}</h2>
                        <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed mb-4">
                            {{ $rpm->deskripsi ?? 'Perangkat pembelajaran resmi SMA Negeri 2 Medan.' }}
                        </p>
                    </div>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-700 flex flex-wrap gap-2">
                        <a href="{{ route('akademik.silabus.unduh', ['id' => $rpm->rpm_id, 'jenis' => 'silabus']) }}"
                           class="flex-1 text-center px-3.5 py-2 rounded-lg border border-smanda-green text-smanda-green hover:bg-smanda-green hover:text-white text-xs font-bold transition">
                            Unduh Silabus
                        </a>
                        <a href="{{ route('akademik.silabus.unduh', ['id' => $rpm->rpm_id, 'jenis' => 'rpm']) }}"
                           class="flex-1 text-center px-3.5 py-2 rounded-lg bg-smanda-green hover:bg-smanda-green-dark text-white text-xs font-bold transition">
                            Unduh RPM
                        </a>
                    </div>
                </article>
            @empty
                <div class="col-span-full bg-white dark:bg-gray-800 rounded-[16px] p-10 text-center border border-gray-100 dark:border-gray-700 text-gray-500">
                    Belum ada data rencana pembelajaran atau silabus yang tersedia.
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection
