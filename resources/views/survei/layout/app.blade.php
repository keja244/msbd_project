<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', 'Survei Kepuasan - SMAN 2 Medan')</title>

        <!-- Favicon Utama -->
        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/logo_smandu.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/logo_smandu.png') }}">

        <!-- TEMA & STATUS SIDEBAR (dijalankan lebih awal agar tidak berkedip)
             - Tema: key 'color-theme', sama dengan website publik.
             - Collapse: key 'sv-sidebar-collapsed', khusus aplikasi survei.
             Akses localStorage dibungkus try/catch agar halaman tetap jalan
             bila penyimpanan tidak tersedia. -->
        <script>
            (function () {
                try {
                    if (localStorage.getItem('color-theme') === 'dark' || (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                        document.documentElement.classList.add('dark');
                    } else {
                        document.documentElement.classList.remove('dark');
                    }
                } catch (e) {
                    /* localStorage tidak tersedia: pakai tema terang */
                }

                try {
                    if (localStorage.getItem('sv-sidebar-collapsed') === '1') {
                        document.documentElement.classList.add('sv-diciutkan');
                    }
                } catch (e) {
                    /* localStorage tidak tersedia: sidebar tetap terbuka */
                }
            })();
        </script>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts & Styles (Vite) -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-[#f8f9fa] dark:bg-gray-900 text-gray-800 dark:text-gray-100 transition-colors duration-300">

        <div class="min-h-screen">

            <!-- SIDEBAR APLIKASI SURVEI -->
            {{-- Di mobile: fixed drawer (tersembunyi ke kiri sampai dibuka).
                 Di desktop: fixed di kiri; lebar dan margin konten diatur
                 variabel --sv-sidebar (lihat app.css), termasuk mode collapse. --}}
            <aside id="sv-sidebar"
                class="sv-sidebar fixed inset-y-0 left-0 z-[2400] max-w-[85vw] flex flex-col
                       bg-white dark:bg-gray-800 border-r border-gray-100 dark:border-gray-700
                       shadow-[0_4px_25px_rgba(0,0,0,0.12)] lg:shadow-none
                       -translate-x-full lg:translate-x-0">
                @include('survei.layout.partials.sidebar')
            </aside>

            <!-- OVERLAY MOBILE -->
            <div id="sv-sidebar-overlay"
                class="fixed inset-0 z-[2300] bg-black/50 opacity-0 pointer-events-none
                       transition-opacity duration-300 lg:hidden"></div>

            <!-- AREA KONTEN -->
            <div class="sv-konten min-h-screen flex flex-col">

                <!-- Header internal (hanya mobile): judul aplikasi + tombol buka sidebar.
                     Bukan navigasi website; tidak menduplikasi menu. -->
                <header class="lg:hidden sticky top-0 z-[2200] bg-white dark:bg-gray-800 border-b border-gray-100 dark:border-gray-700 px-[16px] h-[60px] flex items-center justify-between gap-3">
                    <div class="flex items-center gap-[10px] min-w-0">
                        <button id="sv-sidebar-open" type="button"
                            class="shrink-0 p-[8px] -ml-[8px] rounded-lg text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 focus:outline-none"
                            aria-label="Buka menu navigasi" aria-controls="sv-sidebar" aria-expanded="false">
                            <svg class="w-[26px] h-[26px]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                            </svg>
                        </button>
                        <img src="{{ asset('images/logo_smandu.png') }}" alt="Logo SMAN 2 Medan" class="w-[30px] h-[30px] object-contain shrink-0">
                        <div class="flex flex-col min-w-0">
                            <span class="text-[0.9rem] font-extrabold text-gray-900 dark:text-white leading-tight truncate">Survei Kepuasan</span>
                            <span class="text-[0.65rem] text-gray-500 dark:text-gray-400 font-medium tracking-wide">SMAN 2 Medan</span>
                        </div>
                    </div>
                    <span class="shrink-0 text-[0.65rem] font-bold uppercase tracking-wider px-2.5 py-1.5 rounded-full bg-yellow-100 dark:bg-yellow-900/40 text-smanda-yellow">
                        {{ session('survei.role') }}
                    </span>
                </header>

                <main class="flex-1 px-[16px] sm:px-[24px] lg:px-[32px] py-[24px] sm:py-[32px]">
                    @yield('sv-konten')
                </main>

            </div>

        </div>

        <!-- SCRIPT APLIKASI SURVEI: tema, collapse desktop, drawer mobile.
             Semua fungsi dan key di-namespace 'sv' agar tidak bertabrakan
             dengan script website publik. -->
        <script>
            (function () {
                'use strict';

                var KEY_TEMA = 'color-theme';
                var KEY_SIDEBAR = 'sv-sidebar-collapsed';
                var BATAS_DESKTOP = window.matchMedia('(min-width: 1024px)');

                // Akses localStorage selalu dibungkus try/catch: bila tidak
                // tersedia, tema/status tetap bisa diganti selama halaman aktif.
                function svSimpan(kunci, nilai) {
                    try {
                        window.localStorage.setItem(kunci, nilai);
                    } catch (e) {
                        /* abaikan: penyimpanan tidak tersedia */
                    }
                }

                function svAmbil(kunci) {
                    try {
                        return window.localStorage.getItem(kunci);
                    } catch (e) {
                        return null;
                    }
                }

                /* ---------- TEMA (LIGHT / DARK) ---------- */

                function svSedangGelap() {
                    return document.documentElement.classList.contains('dark');
                }

                // Ikon matahari tampil saat tema gelap (aksi: ke terang),
                // ikon bulan tampil saat tema terang (aksi: ke gelap).
                function svSinkronTombolTema() {
                    var gelap = svSedangGelap();
                    var ikonTerang = document.getElementById('sv-ikon-terang');
                    var ikonGelap = document.getElementById('sv-ikon-gelap');
                    var tombol = document.getElementById('sv-theme-toggle');

                    if (ikonTerang) ikonTerang.classList.toggle('hidden', !gelap);
                    if (ikonGelap) ikonGelap.classList.toggle('hidden', gelap);

                    if (tombol) {
                        var teksAksi = gelap ? 'Ganti ke Mode Terang' : 'Ganti ke Mode Gelap';
                        tombol.title = teksAksi;
                        tombol.setAttribute('aria-label', teksAksi);
                        tombol.setAttribute('aria-pressed', gelap ? 'true' : 'false');
                    }
                }

                function svGantiTema() {
                    var gelap = !svSedangGelap();
                    document.documentElement.classList.toggle('dark', gelap);
                    svSimpan(KEY_TEMA, gelap ? 'dark' : 'light');
                    svSinkronTombolTema();
                }

                /* ---------- COLLAPSE SIDEBAR (DESKTOP) ---------- */

                function svSedangDiciutkan() {
                    return document.documentElement.classList.contains('sv-diciutkan');
                }

                function svSinkronTombolCollapse() {
                    var tombol = document.getElementById('sv-sidebar-toggle');
                    if (!tombol) return;

                    var teks = svSedangDiciutkan() ? 'Perlebar menu' : 'Ciutkan menu';
                    tombol.title = teks;
                    tombol.setAttribute('aria-label', teks);
                    tombol.setAttribute('aria-expanded', svSedangDiciutkan() ? 'false' : 'true');
                }

                function svGantiCollapse() {
                    var diciutkan = !svSedangDiciutkan();
                    document.documentElement.classList.toggle('sv-diciutkan', diciutkan);
                    svSimpan(KEY_SIDEBAR, diciutkan ? '1' : '0');
                    svSinkronTombolCollapse();
                }

                /* ---------- DRAWER MOBILE ---------- */

                function svBukaSidebar() {
                    var sidebar = document.getElementById('sv-sidebar');
                    var overlay = document.getElementById('sv-sidebar-overlay');
                    var tombolBuka = document.getElementById('sv-sidebar-open');

                    if (sidebar) sidebar.classList.remove('-translate-x-full');
                    if (overlay) overlay.classList.remove('opacity-0', 'pointer-events-none');
                    if (tombolBuka) tombolBuka.setAttribute('aria-expanded', 'true');
                    document.body.classList.add('sv-sidebar-terbuka');
                }

                function svTutupSidebar() {
                    var sidebar = document.getElementById('sv-sidebar');
                    var overlay = document.getElementById('sv-sidebar-overlay');
                    var tombolBuka = document.getElementById('sv-sidebar-open');

                    if (sidebar) sidebar.classList.add('-translate-x-full');
                    if (overlay) overlay.classList.add('opacity-0', 'pointer-events-none');
                    if (tombolBuka) tombolBuka.setAttribute('aria-expanded', 'false');
                    document.body.classList.remove('sv-sidebar-terbuka');
                }

                // Saat ukuran layar melintasi breakpoint kembali ke mobile,
                // pastikan drawer tertutup supaya status collapse desktop dan
                // status drawer mobile tidak saling mengganggu.
                function svSinkronBreakpoint() {
                    if (!BATAS_DESKTOP.matches) {
                        svTutupSidebar();
                    }
                }

                /* ---------- INISIALISASI ---------- */

                svSinkronTombolTema();
                svSinkronTombolCollapse();

                var tombolTema = document.getElementById('sv-theme-toggle');
                if (tombolTema) tombolTema.addEventListener('click', svGantiTema);

                var tombolCollapse = document.getElementById('sv-sidebar-toggle');
                if (tombolCollapse) tombolCollapse.addEventListener('click', svGantiCollapse);

                var sidebar = document.getElementById('sv-sidebar');
                var overlay = document.getElementById('sv-sidebar-overlay');
                var openBtn = document.getElementById('sv-sidebar-open');
                var closeBtn = document.getElementById('sv-sidebar-close');

                if (openBtn) openBtn.addEventListener('click', svBukaSidebar);
                if (closeBtn) closeBtn.addEventListener('click', svTutupSidebar);
                if (overlay) overlay.addEventListener('click', svTutupSidebar);

                // Tutup drawer ketika salah satu menu dipilih (mobile)
                if (sidebar) {
                    sidebar.querySelectorAll('a').forEach(function (tautan) {
                        tautan.addEventListener('click', svTutupSidebar);
                    });
                }

                if (BATAS_DESKTOP.addEventListener) {
                    BATAS_DESKTOP.addEventListener('change', svSinkronBreakpoint);
                } else if (BATAS_DESKTOP.addListener) {
                    BATAS_DESKTOP.addListener(svSinkronBreakpoint);
                }
            })();
        </script>

        @stack('scripts')
    </body>
</html>
