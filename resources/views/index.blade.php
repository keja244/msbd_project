@extends('layouts.app') 

@section('content')
<main class="min-h-screen bg-slate-50 dark:bg-gray-900 py-12">
    <div class="max-w-7xl mx-auto px-4 text-center">
        <h1 class="text-4xl font-extrabold text-gray-900 dark:text-white mb-4">
            Selamat Datang di Website SMA Negeri 2 Medan
        </h1>
        <p class="text-gray-600 dark:text-gray-300 mb-8">
            Mewujudkan Generasi Unggul, Berkarakter, dan Berprestasi.
        </p>
        <a href="{{ route('profil.kepala-sekolah') }}" 
           class="inline-block px-6 py-3 bg-emerald-600 text-white font-semibold rounded-lg shadow-md hover:bg-emerald-700 transition">
            Lihat Sambutan Kepala Sekolah
        </a>
    </div>
</main>
@endsection