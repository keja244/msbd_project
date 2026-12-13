@extends('layouts.auth')

@section('title', 'Login Pengelola - SMA Negeri 2 Medan')

@section('content')
<div class="bg-[#f8f9fa] dark:bg-gray-900 text-gray-800 dark:text-gray-100 font-sans py-[60px] min-h-screen flex flex-col justify-center transition-colors duration-300">
    <div class="max-w-[460px] w-full mx-auto px-[24px]">
        <div class="text-center mb-[28px]">
            <a href="{{ url('/') }}" class="inline-block mb-[12px]">
                <img src="{{ asset('images/logo_smandu.png') }}" alt="Logo SMAN 2 Medan" class="w-[56px] h-[56px] object-contain mx-auto">
            </a>
            <span class="inline-block text-[11px] font-bold uppercase tracking-[0.16em] px-3 py-1 rounded-full bg-emerald-100 dark:bg-emerald-900/40 text-smanda-green-dark dark:text-smanda-green mb-2">
                Portal Pengelola Sekolah
            </span>
            <h1 class="text-[1.6rem] font-extrabold text-[#2d3748] dark:text-white tracking-tight">Login Pengelola</h1>
            <p class="text-[0.88rem] text-[#718096] dark:text-gray-400 mt-[4px]">
                Khusus Kepala Sekolah, Humas, Super Admin, Sarpras, Kepala Ekskul, Kurikulum, dan Kesiswaan
            </p>
        </div>

        <div class="bg-white dark:bg-gray-800/90 p-[32px] sm:p-[36px] rounded-[20px] shadow-[0_4px_25px_rgba(0,0,0,0.05)] dark:shadow-[0_4px_25px_rgba(0,0,0,0.4)] border border-gray-100 dark:border-gray-700/80 transition-colors duration-300">
            @if (session('success'))
                <div class="mb-4 p-3 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-sm text-emerald-700 dark:text-emerald-300">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 p-3.5 rounded-xl bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-sm text-red-700 dark:text-red-300" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('pengelola.login.proses') }}" class="space-y-[18px]">
                @csrf

                <div>
                    <label for="username" class="block text-xs font-bold uppercase tracking-wider text-[#4a5568] dark:text-gray-300 mb-[6px]">
                        Username atau Email Pengelola
                    </label>
                    <input id="username"
                        class="w-full bg-[#f8f9fa] dark:bg-gray-900/80 border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-100 rounded-[10px] px-[14px] py-[11px] text-[0.95rem] focus:outline-none focus:border-smanda-green focus:ring-1 focus:ring-smanda-green transition-all"
                        type="text"
                        name="username"
                        value="{{ old('username') }}"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="Contoh: humas / superadmin" />
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold uppercase tracking-wider text-[#4a5568] dark:text-gray-300 mb-[6px]">
                        Kata Sandi
                    </label>
                    <input id="password"
                        class="w-full bg-[#f8f9fa] dark:bg-gray-900/80 border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-100 rounded-[10px] px-[14px] py-[11px] text-[0.95rem] focus:outline-none focus:border-smanda-green focus:ring-1 focus:ring-smanda-green transition-all"
                        type="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        placeholder="••••••••" />
                </div>

                <div class="pt-[8px]">
                    <button type="submit" class="w-full bg-smanda-green hover:bg-smanda-green-dark text-white py-[12px] px-[20px] rounded-[10px] font-bold text-[0.95rem] transition-all duration-300 shadow-sm flex items-center justify-center gap-[8px]">
                        <span>Masuk ke Dashboard Pengelola</span>
                        <svg class="w-[16px] h-[16px]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </button>
                </div>
            </form>

            <p class="mt-4 text-[11px] text-center text-gray-400 dark:text-gray-500">
                Responden survei (Siswa, Guru/Tendik, Orang Tua/Masyarakat) silakan masuk melalui <a href="{{ route('survei.welcome') }}" class="text-smanda-green hover:underline font-semibold">halaman Survei IKM</a>.
            </p>
        </div>

        <div class="text-center mt-[24px]">
            <a href="{{ url('/') }}" class="text-xs text-[#718096] dark:text-gray-400 hover:text-smanda-green dark:hover:text-smanda-yellow transition-colors inline-flex items-center gap-1 font-medium">
                &larr; Kembali ke Beranda Website Utama
            </a>
        </div>
    </div>
</div>
@endsection
