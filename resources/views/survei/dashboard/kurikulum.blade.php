@extends('survei.dashboard.layout')

@section('title', 'Dashboard Kurikulum - SMAN 2 Medan')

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
      Panel Pengelola Kurikulum
    </div>
    <h1 class="text-[1.75rem] sm:text-[2.5rem] font-extrabold leading-[1.15] mb-2">
      Dashboard <span class="text-smanda-yellow">Kurikulum</span>
    </h1>
    <p class="text-sm text-gray-500 dark:text-gray-400">
      {{ $periode ? $periode->tahun_ajaran.' · Semester '.$periode->semester : 'Tidak ada periode survei aktif' }} · Evaluasi Pembelajaran Skala 1–4
    </p>
  </div>

  <div class="flex flex-wrap gap-2.5">
    <a href="{{ route('survei.dashboard.hasil') }}"
       class="px-4 py-2.5 rounded-xl bg-smanda-green text-white text-xs font-bold uppercase tracking-wider hover:opacity-90 transition">
      Lihat Hasil Survei
    </a>
    <a href="{{ route('survei.dashboard.kurikulum.pertanyaan.create') }}"
       class="px-4 py-2.5 rounded-xl bg-smanda-blue text-white text-xs font-bold uppercase tracking-wider hover:opacity-90 transition">
      + Tambah Pertanyaan
    </a>
  </div>
</section>

<!-- KARTU STATISTIK SURVEI KURIKULUM -->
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
    <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Nilai IKM Kurikulum</span>
    <div class="mt-2 flex items-baseline gap-2">
      <span class="text-3xl font-extrabold text-smanda-blue">
        {{ $ikmKurikulum > 0 ? number_format($ikmKurikulum, 2) : '—' }}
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
    <a href="{{ route('survei.dashboard.kurikulum.pertanyaan') }}" class="inline-block mt-2 text-xs font-bold text-smanda-blue hover:underline">
      Kelola Pertanyaan →
    </a>
  </div>

  <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl p-5 shadow-sm">
    <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Partisipan Menilai</span>
    <div class="mt-2 text-3xl font-extrabold text-gray-800 dark:text-gray-100">
      {{ $jumlahResponden }}
    </div>
    <p class="mt-2 text-xs text-gray-400">Responden menilai aspek kurikulum</p>
  </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
  <!-- DAFTAR PERTANYAAN SURVEI KURIKULUM -->
  <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl p-6 shadow-sm">
    <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100 dark:border-gray-700">
      <h2 class="text-base font-extrabold text-gray-800 dark:text-gray-100">Butir Pertanyaan Survei Kurikulum</h2>
      <a href="{{ route('survei.dashboard.kurikulum.pertanyaan') }}" class="text-xs font-bold text-smanda-blue hover:underline">Semua →</a>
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
      <p class="text-xs text-gray-400 text-center py-6">Belum ada pertanyaan survei untuk aspek Kurikulum.</p>
    @endforelse
  </div>

  <!-- SKOR RATA-RATA PER KATEGORI RESPONDEN (SKALA 1 - 4) -->
  <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl p-6 shadow-sm">
    <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100 dark:border-gray-700">
      <h2 class="text-base font-extrabold text-gray-800 dark:text-gray-100">Skor per Kategori Responden</h2>
      <span class="text-xs font-semibold text-gray-400">Skala 1–4</span>
    </div>

    @forelse($skorPerKategori as $kat)
      @php
        $persen = $kat->rata ? min(100, round(($kat->rata / 4) * 100)) : 0;
        $barColor = match (true) {
          $kat->rata >= 3.53 => 'bg-emerald-500',
          $kat->rata >= 3.06 => 'bg-blue-500',
          $kat->rata >= 2.60 => 'bg-yellow-500',
          $kat->rata > 0     => 'bg-red-500',
          default            => 'bg-gray-300',
        };
      @endphp
      <div class="mb-4 last:mb-0">
        <div class="flex items-center justify-between text-sm mb-1.5">
          <span class="font-bold text-gray-700 dark:text-gray-200">
            {{ $kat->nama }}
            <span class="text-xs font-normal text-gray-400">({{ $kat->total_responden }} responden)</span>
          </span>
          <span class="font-extrabold text-gray-800 dark:text-gray-100">
            {{ $kat->rata > 0 ? number_format($kat->rata, 2).' / 4.00' : '—' }}
          </span>
        </div>
        <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2 overflow-hidden">
          <div class="{{ $barColor }} h-2 rounded-full transition-all duration-500" style="width: {{ $persen }}%"></div>
        </div>
      </div>
    @empty
      <p class="text-xs text-gray-400 text-center py-6">Belum ada data kategori responden.</p>
    @endforelse
  </div>
</div>
@endsection