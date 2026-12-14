@extends('layouts.app')

@section('title', $berita->judul . ' - Berita SMAN 2 Medan')

@section('content')
<div class="bg-[#f8f9fa] dark:bg-gray-900 text-[#2d3748] dark:text-gray-100 font-sans pt-[100px] sm:pt-[110px] pb-[80px] transition-colors duration-300">
    <article class="max-w-[960px] mx-auto px-[24px]">
        <!-- Breadcrumb / Kembali -->
        <div class="mb-6">
            <a href="{{ route('berita.index') }}" class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-smanda-green hover:underline">
                &larr; Kembali ke Daftar Berita
            </a>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-[20px] overflow-hidden border border-gray-100 dark:border-gray-700 shadow-sm">
            <div class="aspect-[16/9] bg-gray-100 dark:bg-gray-900 overflow-hidden">
                <img src="{{ $berita->gambar_url }}" alt="{{ $berita->judul }}" class="w-full h-full object-cover">
            </div>

            <div class="p-6 sm:p-10">
                <div class="flex flex-wrap items-center gap-3 mb-4 text-xs">
                    <span class="px-3 py-1 rounded-full font-bold uppercase tracking-wider bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark dark:text-smanda-green">
                        {{ $berita->kategori_label ?: 'Umum' }}
                    </span>
                    @if($berita->tanggal_terbit)
                        <span class="text-gray-400">•</span>
                        <time datetime="{{ $berita->tanggal_terbit->toDateString() }}" class="text-gray-500 dark:text-gray-400 font-medium">
                            {{ $berita->tanggal_terbit->translatedFormat('d F Y') }}
                        </time>
                    @endif
                </div>

                <h1 class="text-[1.75rem] sm:text-[2.4rem] font-extrabold text-gray-900 dark:text-white leading-tight mb-6">
                    {{ $berita->judul }}
                </h1>

                <!-- Konten aman dari XSS (di-escape dan dipisah per paragraf) -->
                <div class="space-y-4 text-[1rem] text-[#4a5568] dark:text-gray-300 leading-[1.85]">
                    @foreach(preg_split('/\r\n|\r|\n/', strip_tags((string) $berita->konten)) as $paragraf)
                        @if(trim($paragraf) !== '')
                            <p>{{ trim($paragraf) }}</p>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </article>

    @if($terkait->isNotEmpty())
        <section class="max-w-[1280px] mx-auto px-[24px] mt-14">
            <h2 class="text-xl font-extrabold text-gray-900 dark:text-white mb-6">Berita Terkait</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach($terkait as $item)
                    @include('berita._kartu', ['item' => $item])
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
