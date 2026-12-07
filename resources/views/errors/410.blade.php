@extends('survei.layout.utama')

@section('title', 'Pratinjau Tidak Tersedia - SMAN 2 Medan')

@section('isi')
<section class="mx-auto max-w-2xl rounded-2xl border border-gray-100 bg-white p-8 text-center shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-10">
    <div class="mx-auto mb-5 flex h-14 w-14 items-center justify-center rounded-full bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-200">
        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M10.3 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.7 3.86a2 2 0 00-3.4 0z"/>
        </svg>
    </div>

    <p class="mb-2 text-xs font-bold uppercase tracking-[0.15em] text-smanda-red">
        Generator Laporan
    </p>
    <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white sm:text-3xl">
        Pratinjau tidak tersedia lagi
    </h1>
    <p class="mx-auto mt-4 max-w-xl text-sm leading-6 text-gray-600 dark:text-gray-300">
        Pratinjau berlaku selama 15 menit. Kembali ke Generator Laporan untuk membuat pratinjau baru.
    </p>

    <a href="{{ route('survei.dashboard.laporan.preview') }}"
       class="mt-7 inline-flex items-center justify-center rounded-xl bg-smanda-green px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:opacity-90">
        Kembali ke Generator Laporan
    </a>
</section>
@endsection
