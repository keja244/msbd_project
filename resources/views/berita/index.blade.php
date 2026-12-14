@extends('layouts.app')

@section('title', 'Berita Terkini - SMA Negeri 2 Medan')

@section('content')
<div class="bg-[#f8f9fa] dark:bg-gray-900 text-[#2d3748] dark:text-gray-100 font-sans pt-[100px] sm:pt-[110px] pb-[80px] transition-colors duration-300">
    <section class="max-w-[1280px] mx-auto px-[24px]">
        <!-- Header -->
        <div class="text-center mb-10">
            <span class="text-xs font-bold tracking-[2px] text-smanda-green uppercase block mb-2">Pusat Informasi</span>
            <h1 class="text-[2.2rem] sm:text-[3rem] font-extrabold text-[#4a5568] dark:text-white leading-tight">
                Berita <span class="text-smanda-green">SMAN 2 Medan</span>
            </h1>
            <p class="max-w-[680px] mx-auto mt-3 text-[0.98rem] text-[#718096] dark:text-gray-400">
                Informasi kegiatan sekolah, pengumuman resmi, agenda akademik, dan capaian prestasi peserta didik.
            </p>
        </div>

        <!-- Filter Kategori & Pencarian -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-8">
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('berita.index', $cari !== '' ? ['q' => $cari] : []) }}"
                   class="px-4 py-2 rounded-full text-xs font-bold uppercase tracking-wider border transition-colors {{ $kategori === null ? 'bg-smanda-green text-white border-smanda-green' : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:border-smanda-green' }}">
                    Semua
                </a>
                @foreach(\App\Models\Berita::KATEGORI as $key => $label)
                    <a href="{{ route('berita.index', array_filter(['kategori' => $key, 'q' => $cari !== '' ? $cari : null])) }}"
                       class="px-4 py-2 rounded-full text-xs font-bold uppercase tracking-wider border transition-colors {{ $kategori === $key ? 'bg-smanda-green text-white border-smanda-green' : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:border-smanda-green' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('berita.index') }}" class="flex items-center gap-2 w-full lg:w-auto">
                @if($kategori)
                    <input type="hidden" name="kategori" value="{{ $kategori }}">
                @endif
                <input type="search"
                       name="q"
                       value="{{ $cari }}"
                       placeholder="Cari judul atau isi berita..."
                       class="w-full lg:w-[280px] px-4 py-2 rounded-full border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-smanda-green">
                <button type="submit" class="px-5 py-2 rounded-full bg-smanda-green hover:bg-smanda-green-dark text-white text-xs font-bold uppercase tracking-wider transition">
                    Cari
                </button>
            </form>
        </div>

        <!-- Daftar Berita -->
        @if($berita->isNotEmpty())
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($berita as $item)
                    @include('berita._kartu', ['item' => $item])
                @endforeach
            </div>

            <div class="mt-10">
                {{ $berita->links() }}
            </div>
        @else
            <div class="bg-white dark:bg-gray-800 rounded-[20px] p-12 text-center border border-gray-100 dark:border-gray-700 shadow-sm">
                <h2 class="text-lg font-extrabold text-gray-800 dark:text-white mb-2">Belum Ada Berita yang Ditemukan</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-5">
                    @if($cari !== '' || $kategori !== null)
                        Tidak ada berita yang sesuai dengan filter saat ini.
                    @else
                        Berita sekolah akan tampil di halaman ini setelah dipublikasikan oleh Humas atau Super Admin.
                    @endif
                </p>
                @if($cari !== '' || $kategori !== null)
                    <a href="{{ route('berita.index') }}" class="inline-flex items-center px-5 py-2.5 rounded-full bg-smanda-green text-white text-xs font-bold uppercase tracking-wider hover:bg-smanda-green-dark transition">
                        Tampilkan Semua Berita
                    </a>
                @endif
            </div>
        @endif
    </section>
</div>
@endsection
