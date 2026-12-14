@extends('survei.layout.app')

@section('title', 'Terima Kasih - SMAN 2 Medan')

@section('sv-konten')

<div class="max-w-xl mx-auto pb-10">
  <div class="text-center">
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-8 sm:p-9 shadow-sm">
      <div class="w-12 h-12 rounded-xl bg-smanda-green-dark text-white flex items-center justify-center text-xl font-extrabold mx-auto mb-5 shadow-sm">✓</div>
      <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white mb-3">Terima kasih!</h1>
      <p class="text-gray-600 dark:text-gray-300 leading-relaxed mb-7">
        Survei sudah terkirim. Penilaianmu membantu SMA Negeri 2 Medan menjadi lebih baik.
      </p>
      <form method="POST" action="{{ route('survei.keluar') }}" class="inline">
        @csrf
        <button type="submit" class="px-6 py-3 rounded-lg font-bold text-white bg-smanda-green-dark hover:bg-smanda-green focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-800 shadow-sm transition-colors">
          Selesai
        </button>
      </form>
    </div>
  </div>
</div>

@endsection