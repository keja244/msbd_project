<a href="{{ route('profil.kepala-sekolah') }}">Kepala Sekolah</a>

@extends('layouts.app') {{-- Sesuaikan dengan nama file layout utama kamu --}}

@section('content')
<main class="bg-slate-50 dark:bg-gray-900 min-h-screen py-10 transition-colors duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Breadcrumb & Header Title -->
        <div class="mb-8 text-center sm:text-left">
            <nav class="flex text-xs sm:text-sm text-gray-500 dark:text-gray-400 mb-2 justify-center sm:justify-start">
                <a href="{{ url('/') }}" class="hover:text-smanda-green">Beranda</a>
                <span class="mx-2">/</span>
                <span class="text-gray-400">Profil</span>
                <span class="mx-2">/</span>
                <span class="text-smanda-green dark:text-smanda-yellow font-semibold">Kepala Sekolah</span>
            </nav>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-900 dark:text-white tracking-tight">
                Profil & Sambutan Kepala Sekolah
            </h1>
            <p class="mt-2 text-sm sm:text-base text-gray-600 dark:text-gray-300">
                SMA Negeri 2 Medan
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            
            <!-- LEFT COLUMN: Card Profil & Biodata (4 Cols) -->
            <div class="lg:col-span-4 space-y-6">
                <!-- Profile Card -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-md border border-gray-100 dark:border-gray-700 overflow-hidden relative">
                    <!-- Top Accent Banner (Warna Identitas: Hijau & Kuning) -->
                    <div class="h-24 bg-gradient-to-r from-emerald-600 via-teal-600 to-amber-400 relative"></div>

                    <div class="px-6 pb-6 text-center relative -mt-16">
                        <!-- Foto Profil Ring Badge -->
                        <div class="inline-block relative">
                            <img src="{{ asset('images/kepala_sekolah.png') }}" 
                                 alt="Drs. Marsito, M.Si" 
                                 class="w-32 h-32 sm:w-36 sm:h-36 object-cover rounded-full border-4 border-white dark:border-gray-800 shadow-xl mx-auto">
                            <!-- Status Badge -->
                            <span class="absolute bottom-1 right-1 bg-emerald-500 border-2 border-white dark:border-gray-800 w-5 h-5 rounded-full" title="Aktif Menjabat"></span>
                        </div>

                        <h2 class="mt-4 text-xl font-bold text-gray-900 dark:text-white">
                            Drs. Marsito, M.Si
                        </h2>
                        <p class="text-sm font-medium text-emerald-600 dark:text-emerald-400 mt-1">
                            Kepala SMA Negeri 2 Medan
                        </p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            NIP. 19680512 199403 1 004
                        </p>

                        <!-- Indikator Warna Palette Sekolah -->
                        <div class="flex justify-center items-center gap-1.5 mt-4">
                            <span class="w-3 h-3 rounded-full bg-emerald-500" title="Hijau"></span>
                            <span class="w-3 h-3 rounded-full bg-amber-400" title="Kuning"></span>
                            <span class="w-3 h-3 rounded-full bg-blue-500" title="Biru"></span>
                            <span class="w-3 h-3 rounded-full bg-red-500" title="Merah"></span>
                        </div>
                    </div>
                </div>

                <!-- Card Biodata Singkat -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-md border border-gray-100 dark:border-gray-700 p-6">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white pb-3 border-b border-gray-100 dark:border-gray-700 flex items-center gap-2">
                        <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        Biodata Singkat
                    </h3>

                    <ul class="mt-4 space-y-3 text-xs sm:text-sm text-gray-600 dark:text-gray-300">
                        <li class="flex justify-between py-1 border-b border-gray-50 dark:border-gray-700/50">
                            <span class="font-semibold text-gray-500 dark:text-gray-400">Jabatan</span>
                            <span class="font-medium text-gray-800 dark:text-gray-200">Kepala Sekolah</span>
                        </li>
                        <li class="flex justify-between py-1 border-b border-gray-50 dark:border-gray-700/50">
                            <span class="font-semibold text-gray-500 dark:text-gray-400">Pendidikan Terakhir</span>
                            <span class="font-medium text-gray-800 dark:text-gray-200">S2 Magister Sains</span>
                        </li>
                        <li class="flex justify-between py-1 border-b border-gray-50 dark:border-gray-700/50">
                            <span class="font-semibold text-gray-500 dark:text-gray-400">Pangkat / Golongan</span>
                            <span class="font-medium text-gray-800 dark:text-gray-200">Pembina Tk. I / IV b</span>
                        </li>
                        <li class="flex justify-between py-1">
                            <span class="font-semibold text-gray-500 dark:text-gray-400">Masa Jabatan</span>
                            <span class="font-medium text-gray-800 dark:text-gray-200">2022 - Sekarang</span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- RIGHT COLUMN: Kata Sambutan (8 Cols) -->
            <div class="lg:col-span-8">
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-md border border-gray-100 dark:border-gray-700 p-6 sm:p-8">
                    
                    <!-- Title Section Sambutan -->
                    <div class="flex items-center gap-3 mb-6 pb-4 border-b border-gray-100 dark:border-gray-700">
                        <div class="w-2 h-8 bg-emerald-500 rounded-full"></div>
                        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">
                            Kata Sambutan
                        </h2>
                    </div>

                    <!-- Highlight Quote Banner -->
                    <div class="p-4 mb-6 bg-emerald-50 dark:bg-gray-700/40 border-l-4 border-amber-400 rounded-r-xl">
                        <p class="text-sm sm:text-base italic text-emerald-900 dark:text-emerald-200 font-medium">
                            "Mewujudkan Generasi Unggul, Berkarakter, Berdaya Saing Global, dan Berbudaya Lingkungan di SMA Negeri 2 Medan."
                        </p>
                    </div>

                    <!-- Isi Sambutan -->
                    <div class="space-y-4 text-sm sm:text-base leading-relaxed text-gray-700 dark:text-gray-300">
                        <p>
                            <span class="font-semibold text-gray-900 dark:text-white">Assalamu’alaikum Warahmatullahi Wabarakatuh,</span><br>
                            Selamat sejahtera bagi kita semua.
                        </p>
                        <p>
                            Syukur alhamdulillah berkat rahmat Tuhan Yang Maha Esa dan doa restu serta kerja keras segenap keluarga besar SMA Negeri 2 Medan yang tiada henti, website resmi SMA Negeri 2 Medan dapat kembali hadir secara online sebagai sarana komunikasi dan media informasi sekolah.
                        </p>
                        <p>
                            Sejak didirikan pada tahun 1957, telah banyak karya nyata yang diukir dan dilahirkan[cite: 4]. Alumni SMA Negeri 2 Medan kini telah tersebar di berbagai wilayah Nusantara dan mancanegara, memberikan kontribusi nyata bagi kemajuan dan pembangunan bangsa[cite: 4].
                        </p>
                        <p>
                            Perkembangan teknologi informasi saat ini menuntut kita untuk terus beradaptasi. Melalui platform digital ini, kami berkomitmen untuk memberikan layanan informasi yang transparan, akuntabel, dan akurat kepada seluruh siswa, orang tua, alumni, serta masyarakat luas.
                        </p>
                        <p>
                            Mari kita tingkatkan semangat kolaborasi demi terciptanya iklim belajar yang inovatif, berintegritas, dan berprestasi tinggi.
                        </p>
                        <p class="pt-4 font-semibold text-gray-900 dark:text-white">
                            Wassalamu’alaikum Warahmatullahi Wabarakatuh.
                        </p>
                    </div>

                    <!-- Tanda Tangan Digital / Penutup -->
                    <div class="mt-8 pt-6 border-t border-gray-100 dark:border-gray-700 flex justify-end">
                        <div class="text-right">
                            <p class="text-xs text-gray-500 dark:text-gray-400">Medan, Oktober 2026</p>
                            <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mt-1">Kepala SMA Negeri 2 Medan</p>
                            <p class="text-base font-bold text-emerald-600 dark:text-emerald-400 mt-6">Drs. Marsito, M.Si</p>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>
</main>
@endsection