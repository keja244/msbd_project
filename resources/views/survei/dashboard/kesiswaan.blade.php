@extends('survei.dashboard.layout')

@section('title', 'Dashboard Kesiswaan - SMAN 2 Medan')

@section('isi')
@php
  $predikat = match (true) {
    $rataSkor >= 3.53 => ['label' => 'Sangat Baik (A)', 'badge' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300'],
    $rataSkor >= 3.06 => ['label' => 'Baik (B)', 'badge' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300'],
    $rataSkor >= 2.60 => ['label' => 'Kurang Baik (C)', 'badge' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300'],
    $rataSkor > 0     => ['label' => 'Tidak Baik (D)', 'badge' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300'],
    default           => ['label' => 'Belum Ada Skor', 'badge' => 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400'],
  };
@endphp

<section class="mb-8 flex flex-wrap items-end justify-between gap-4">
  <div>
    <div class="text-smanda-red text-xs font-bold uppercase tracking-[0.15em] mb-2">
      Panel Pengelola Kesiswaan
    </div>
    <h1 class="text-[1.75rem] sm:text-[2.5rem] font-extrabold leading-[1.15] mb-2">
      Dashboard <span class="text-smanda-yellow">Kesiswaan</span>
    </h1>
    <p class="text-sm text-gray-500 dark:text-gray-400">
      {{ $periode ? $periode->tahun_ajaran.' · Semester '.$periode->semester : 'Tidak ada periode survei aktif' }} · Penilaian Skala 1–4
    </p>
  </div>

  <div class="flex flex-wrap gap-2.5">
    <a href="{{ route('survei.dashboard.kesiswaan.create') }}"
       class="px-4 py-2.5 rounded-xl bg-smanda-green text-white text-xs font-bold uppercase tracking-wider hover:opacity-90 transition">
      + Tambah Prestasi
    </a>
    <a href="{{ route('survei.dashboard.kesiswaan.pertanyaan.create') }}"
       class="px-4 py-2.5 rounded-xl bg-smanda-blue text-white text-xs font-bold uppercase tracking-wider hover:opacity-90 transition">
      + Tambah Pertanyaan
    </a>
  </div>
</section>

<!-- KARTU STATISTIK -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
  <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl p-5 shadow-sm">
    <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Rata-rata Skor (1–4)</span>
    <div class="mt-2 flex items-baseline gap-2">
      <span class="text-3xl font-extrabold text-gray-800 dark:text-gray-100">
        {{ $rataSkor > 0 ? number_format($rataSkor, 2) : '—' }}
      </span>
      <span class="text-xs text-gray-400">/ 4.00</span>
    </div>
    <span class="inline-block mt-2 text-[11px] font-bold px-2.5 py-0.5 rounded-full {{ $predikat['badge'] }}">
      {{ $predikat['label'] }}
    </span>
  </div>

  <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl p-5 shadow-sm">
    <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Nilai IKM Kesiswaan</span>
    <div class="mt-2 flex items-baseline gap-2">
      <span class="text-3xl font-extrabold text-smanda-blue">
        {{ $ikmKesiswaan > 0 ? number_format($ikmKesiswaan, 2) : '—' }}
      </span>
      <span class="text-xs text-gray-400">/ 100</span>
    </div>
    <p class="mt-2 text-xs text-gray-400">{{ $jumlahJawaban }} total jawaban masuk</p>
  </div>

  <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl p-5 shadow-sm">
    <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Pertanyaan Aktif</span>
    <div class="mt-2 text-3xl font-extrabold text-gray-800 dark:text-gray-100">
      {{ $jumlahPertanyaan }}
    </div>
    <a href="{{ route('survei.dashboard.kesiswaan.pertanyaan') }}" class="inline-block mt-2 text-xs font-bold text-smanda-blue hover:underline">
      Kelola Pertanyaan →
    </a>
  </div>

  <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl p-5 shadow-sm">
    <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Data Prestasi</span>
    <div class="mt-2 text-3xl font-extrabold text-gray-800 dark:text-gray-100">
      {{ $jumlahPrestasi }}
    </div>
    <a href="{{ route('survei.dashboard.kesiswaan.index') }}" class="inline-block mt-2 text-xs font-bold text-smanda-green hover:underline">
      Kelola Data Prestasi →
    </a>
  </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
  <!-- DAFTAR PERTANYAAN SURVEI KESISWAAN -->
  <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl p-6 shadow-sm">
    <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100 dark:border-gray-700">
      <h2 class="text-base font-extrabold text-gray-800 dark:text-gray-100">Butir Pertanyaan Survei Kesiswaan</h2>
      <a href="{{ route('survei.dashboard.kesiswaan.pertanyaan') }}" class="text-xs font-bold text-smanda-blue hover:underline">Semua →</a>
    </div>

    @forelse($pertanyaanList as $p)
      <div class="py-3 border-b border-gray-50 dark:border-gray-700/60 last:border-0 flex items-start justify-between gap-3">
        <div class="flex items-start gap-2.5">
          <span class="w-6 h-6 rounded-full bg-blue-100 dark:bg-blue-900/40 text-smanda-blue font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">
            {{ $p->urutan }}
          </span>
          <p class="text-sm text-gray-700 dark:text-gray-200 leading-snug">{{ $p->teks_pertanyaan }}</p>
        </div>
        <span class="text-[11px] font-bold px-2 py-0.5 rounded-full shrink-0 {{ $p->aktif ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-gray-100 text-gray-500' }}">
          {{ $p->aktif ? 'Aktif' : 'Nonaktif' }}
        </span>
      </div>
    @empty
      <p class="text-xs text-gray-400 text-center py-6">Belum ada pertanyaan survei untuk aspek Kesiswaan.</p>
    @endforelse
  </div>

  <!-- DATA PRESTASI TERBARU -->
  <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl p-6 shadow-sm">
    <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100 dark:border-gray-700">
      <h2 class="text-base font-extrabold text-gray-800 dark:text-gray-100">Data Prestasi Terbaru</h2>
      <a href="{{ route('survei.dashboard.kesiswaan.index') }}" class="text-xs font-bold text-smanda-green hover:underline">Semua →</a>
    </div>

    @forelse($prestasiTerbaru as $item)
      <div class="py-3 border-b border-gray-50 dark:border-gray-700/60 last:border-0 flex items-center justify-between gap-3">
        <div>
          <h3 class="text-sm font-bold text-gray-800 dark:text-gray-100">{{ $item->nama_kejuaraan }}</h3>
          <p class="text-xs text-gray-400">
            {{ $item->juara }}
            @if($item->nama_kegiatan) · {{ $item->nama_kegiatan }} @endif
            ({{ $item->tahun }})
          </p>
        </div>
        <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300 shrink-0">
          {{ $item->tingkat }}
        </span>
      </div>
    @empty
      <p class="text-xs text-gray-400 text-center py-6">Belum ada data prestasi yang tercatat.</p>
    @endforelse
  </div>
</div>
@endsection