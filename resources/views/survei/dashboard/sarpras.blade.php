@extends('survei.layout.utama')

@section('title', 'Dashboard Sarpras - SMAN 2 Medan')

@section('isi')
<section class="mb-8">
    <div class="text-smanda-green-dark dark:text-smanda-green text-xs font-bold uppercase tracking-[0.15em] mb-2">
        Sistem Survei &amp; Manajemen Fasilitas
    </div>
    <h1 class="text-2xl sm:text-3xl font-extrabold mb-2 text-gray-900 dark:text-gray-100">
        Dashboard Sarana &amp; Prasarana
    </h1>

    <p class="text-sm text-gray-500 dark:text-gray-400">
        Kelola informasi sarpras, upload foto fasilitas, buat instrumen pertanyaan survei, dan pantau hasil evaluasi khusus aspek sarana prasarana.
    </p>
</section>

<!-- 4 KARTU STATISTIK SARPRAS -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">

    <div class="bg-white dark:bg-gray-800 rounded-xl p-5 shadow-sm border border-gray-200/80 dark:border-gray-700 flex flex-col justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">Fasilitas Sarpras</p>
            <p class="text-3xl font-extrabold text-gray-900 dark:text-gray-100 tabular-nums">{{ $jumlahFasilitas }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1.5">Tersambung ke profil sekolah</p>
        </div>
        <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-700">
            <a href="{{ route('survei.dashboard.sarpras.index') }}" class="text-xs font-bold text-smanda-green-dark dark:text-smanda-green hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green rounded inline-flex items-center gap-1">
                <span>Kelola Fasilitas</span> &rarr;
            </a>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl p-5 shadow-sm border border-gray-200/80 dark:border-gray-700 flex flex-col justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">Pertanyaan Survei</p>
            <p class="text-3xl font-extrabold text-gray-900 dark:text-gray-100 tabular-nums">{{ $jumlahPertanyaan }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1.5">Khusus aspek sarana prasarana</p>
        </div>
        <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-700">
            <a href="{{ route('survei.dashboard.sarpras.pertanyaan') }}" class="text-xs font-bold text-blue-700 dark:text-blue-400 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-blue rounded inline-flex items-center gap-1">
                <span>Kelola Pertanyaan</span> &rarr;
            </a>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl p-5 shadow-sm border border-gray-200/80 dark:border-gray-700 flex flex-col justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">Rata-rata Skor Sarpras</p>
            <div class="flex items-baseline gap-2">
                <p class="text-3xl font-extrabold tabular-nums {{ $rataSkor >= 4.0 ? 'text-emerald-700 dark:text-emerald-400' : ($rataSkor >= 3.0 ? 'text-amber-700 dark:text-amber-300' : 'text-gray-900 dark:text-gray-100') }}">
                    {{ $rataSkor > 0 ? number_format($rataSkor, 2) : '—' }}
                </p>
                <span class="text-xs text-gray-500 dark:text-gray-400">/ 4.00</span>
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1.5">Berdasarkan penilaian responden</p>
        </div>
        <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-700">
            <a href="{{ route('survei.dashboard.hasil') }}" class="text-xs font-bold text-amber-700 dark:text-amber-300 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 rounded inline-flex items-center gap-1">
                <span>Lihat Hasil Survei</span> &rarr;
            </a>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl p-5 shadow-sm border border-gray-200/80 dark:border-gray-700 flex flex-col justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">Total Respon Sarpras</p>
            <p class="text-3xl font-extrabold text-gray-900 dark:text-gray-100 tabular-nums">{{ $jumlahJawaban }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1.5">Jawaban butir sarpras masuk</p>
        </div>
        <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-700">
            <span class="text-xs text-gray-500 dark:text-gray-400">
                {{ $periode ? 'Periode: ' . $periode->tahun_ajaran : 'Tidak ada periode' }}
            </span>
        </div>
    </div>

</div>

<!-- TOMBOL AKSI CEPAT -->
<div class="bg-white dark:bg-gray-800 rounded-xl p-5 shadow-sm border border-gray-200/80 dark:border-gray-700 mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h2 class="font-bold text-gray-900 dark:text-gray-100 text-base">Aksi Cepat Pengelola Sarpras</h2>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Pilih tindakan yang ingin Anda lakukan terkait sarana prasarana sekolah.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2.5">
        <a href="{{ route('survei.dashboard.sarpras.create') }}"
           class="inline-flex items-center gap-2 bg-smanda-green-dark hover:bg-smanda-green text-white text-xs font-bold px-4 py-2.5 rounded-lg transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green shadow-sm">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            <span>Tambah Fasilitas</span>
        </a>

        <a href="{{ route('survei.dashboard.sarpras.pertanyaan.create') }}"
           class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-4 py-2.5 rounded-lg transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 shadow-sm">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            <span>Buat Pertanyaan Sarpras</span>
        </a>

        <a href="{{ route('survei.dashboard.hasil') }}"
           class="inline-flex items-center gap-2 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 text-xs font-bold px-4 py-2.5 rounded-lg transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green">
            <span>Hasil Khusus Sarpras</span>
        </a>
    </div>
</div>

<!-- 2 KOLOM KONTEN TERBARU -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    <!-- Kolom 1: Fasilitas Sarpras Terbaru -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200/80 dark:border-gray-700 overflow-hidden">
        <div class="p-5 border-b border-gray-200/80 dark:border-gray-700 flex items-center justify-between gap-3">
            <h2 class="font-bold text-gray-900 dark:text-gray-100 text-base">Fasilitas Sarpras Terbaru</h2>
            <a href="{{ route('survei.dashboard.sarpras.index') }}" class="text-xs text-smanda-green-dark dark:text-smanda-green font-bold hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green rounded shrink-0">
                Lihat Semua ({{ $jumlahFasilitas }}) →
            </a>
        </div>
        <div class="divide-y divide-gray-100 dark:divide-gray-700/60">
            @forelse($fasilitasTerbaru as $f)
                @php
                    $fotoUrl = $f->foto ? asset($f->foto) : asset('images/slide1.jpeg');
                @endphp
                <div class="p-4 flex items-center gap-4 hover:bg-gray-50/80 dark:hover:bg-gray-700/40 transition-colors">
                    <img src="{{ $fotoUrl }}" alt="{{ $f->nama_fasilitas }}"
                         class="w-14 h-11 rounded-lg object-cover border border-gray-200 dark:border-gray-700 shrink-0"
                         onerror="this.src='{{ asset('images/slide1.jpeg') }}'">
                    <div class="grow min-w-0">
                        <h3 class="font-bold text-gray-900 dark:text-gray-100 text-sm truncate">{{ $f->nama_fasilitas }}</h3>
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            <span class="text-blue-700 dark:text-blue-400 font-semibold">{{ $f->kategori }}</span>
                            <span>&bull;</span>
                            <span>{{ $f->jumlah }} Unit</span>
                            <span>&bull;</span>
                            <span class="{{ $f->kondisi === 'Baik' ? 'text-emerald-700 dark:text-emerald-400 font-semibold' : 'text-amber-700 dark:text-amber-300 font-semibold' }}">{{ $f->kondisi }}</span>
                        </div>
                    </div>
                    <a href="{{ route('survei.dashboard.sarpras.edit', $f->sarpras_id) }}"
                       class="shrink-0 px-3 py-1.5 rounded-lg border border-gray-200 dark:border-gray-600 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green transition-colors">
                        Edit
                    </a>
                </div>
            @empty
                <div class="p-8 text-center text-sm text-gray-500 dark:text-gray-400">
                    Belum ada fasilitas sarpras yang terdaftar.
                </div>
            @endforelse
        </div>
    </div>

    <!-- Kolom 2: Pertanyaan Survei Sarpras Terbaru -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200/80 dark:border-gray-700 overflow-hidden">
        <div class="p-5 border-b border-gray-200/80 dark:border-gray-700 flex items-center justify-between gap-3">
            <h2 class="font-bold text-gray-900 dark:text-gray-100 text-base">Instrumen Pertanyaan Sarpras</h2>
            <a href="{{ route('survei.dashboard.sarpras.pertanyaan') }}" class="text-xs text-blue-700 dark:text-blue-400 font-bold hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 rounded shrink-0">
                Lihat Semua ({{ $jumlahPertanyaan }}) →
            </a>
        </div>
        <div class="divide-y divide-gray-100 dark:divide-gray-700/60">
            @forelse($pertanyaanList as $p)
                <div class="p-4 flex items-start gap-3 hover:bg-gray-50/80 dark:hover:bg-gray-700/40 transition-colors">
                    <span class="w-6 h-6 rounded-md bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">
                        {{ $p->urutan }}
                    </span>
                    <div class="grow min-w-0">
                        <p class="text-xs sm:text-sm font-semibold text-gray-900 dark:text-gray-100 leading-snug">
                            {{ $p->teks_pertanyaan }}
                        </p>
                        <div class="flex flex-wrap items-center gap-2 text-[11px] text-gray-500 dark:text-gray-400 mt-1">
                            <span class="font-semibold text-smanda-green-dark dark:text-smanda-green">{{ $p->jenis }}</span>
                            @if($p->inti)
                                <span>&bull;</span>
                                <span class="text-amber-700 dark:text-amber-300 font-semibold">Indikator Inti</span>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-sm text-gray-500 dark:text-gray-400">
                    Belum ada pertanyaan sarpras untuk periode aktif.
                </div>
            @endforelse
        </div>
    </div>

</div>
@endsection
