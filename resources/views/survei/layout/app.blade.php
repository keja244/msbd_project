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

            // Anti-bfcache: jika browser memulihkan halaman privat dari cache saat Back/Forward,
            // paksa validasi ulang ke server (sesi aktif tetap masuk, sesi logout langsung ditolak).
            window.addEventListener('pageshow', function (event) {
                var navEntries = window.performance && window.performance.getEntriesByType
                    ? window.performance.getEntriesByType('navigation')
                    : [];
                var isBackForward = navEntries.length > 0 && navEntries[0].type === 'back_forward';
                if (event.persisted || isBackForward) {
                    window.location.reload();
                }
            });

            // Pertahankan posisi gulir menu sidebar pengelola saat berpindah halaman
            document.addEventListener('DOMContentLoaded', function () {
                var svMenu = document.querySelector('#sv-sidebar .sv-menu');
                if (!svMenu) return;

                try {
                    var savedScroll = sessionStorage.getItem('sv-sidebar-scroll');
                    if (savedScroll !== null) {
                        svMenu.scrollTop = parseInt(savedScroll, 10) || 0;
                    }
                    svMenu.addEventListener('scroll', function () {
                        sessionStorage.setItem('sv-sidebar-scroll', String(svMenu.scrollTop));
                    }, { passive: true });
                    svMenu.querySelectorAll('a, button').forEach(function (el) {
                        el.addEventListener('click', function () {
                            sessionStorage.setItem('sv-sidebar-scroll', String(svMenu.scrollTop));
                        });
                    });
                } catch (e) {
                    /* sessionStorage tidak tersedia */
                }
            });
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
                       bg-white dark:bg-gray-800 border-r border-gray-200/80 dark:border-gray-700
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
                @php
                    $svMobileRole = session('survei.role');
                    $svMobileLabels = [
                        'admin' => 'Super Admin',
                        'kepsek' => 'Kepala Sekolah',
                        'humas' => 'Humas',
                        'sarpras' => 'Sarpras',
                        'kepala_ekskul' => 'Kepala Ekskul',
                        'kesiswaan' => 'Kesiswaan',
                        'kurikulum' => 'Kurikulum',
                        'guru' => 'Guru',
                        'tendik' => 'Tendik',
                        'siswa' => 'Siswa',
                        'tamu' => 'Tamu',
                    ];
                @endphp
                <header class="lg:hidden sticky top-0 z-[2200] bg-white dark:bg-gray-800 border-b border-gray-200/80 dark:border-gray-700 px-4 h-[60px] flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <button id="sv-sidebar-open" type="button"
                            class="shrink-0 p-2 -ml-2 rounded-lg text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green"
                            aria-label="Buka menu navigasi" aria-controls="sv-sidebar" aria-expanded="false">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                            </svg>
                        </button>
                        <img src="{{ asset('images/logo_smandu.png') }}" alt="Logo SMAN 2 Medan" class="w-[30px] h-[30px] object-contain shrink-0">
                        <div class="flex flex-col min-w-0">
                            <span class="text-[0.9rem] font-extrabold text-gray-900 dark:text-white leading-tight truncate">Survei Kepuasan</span>
                            <span class="text-[0.65rem] text-gray-500 dark:text-gray-400 font-medium tracking-wide">SMAN 2 Medan</span>
                        </div>
                    </div>
                    <span class="shrink-0 text-[0.68rem] font-bold uppercase tracking-wider px-2.5 py-1 rounded-md bg-amber-50 dark:bg-amber-900/30 text-amber-800 dark:text-amber-300 border border-amber-200/80 dark:border-amber-700/50">
                        {{ $svMobileLabels[$svMobileRole] ?? $svMobileRole }}
                    </span>
                </header>

                <main class="flex-1 px-[16px] sm:px-[24px] lg:px-[32px] py-[24px] sm:py-[32px]">
                    @yield('sv-konten')
                </main>

            </div>

        </div>

        <!-- MODAL KONFIRMASI APLIKASI SURVEI -->
        <div id="sv-confirm-modal"
            class="hidden fixed inset-0 z-[2600] items-center justify-center p-4 bg-black/50 transition-opacity duration-150 opacity-0"
            role="dialog" aria-modal="true" aria-labelledby="sv-confirm-title" aria-describedby="sv-confirm-message">
            <div id="sv-confirm-panel"
                class="w-full max-w-md max-h-[90vh] overflow-y-auto rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-xl p-5 sm:p-6 transition-transform duration-150 scale-95">
                <div class="flex items-start gap-3.5">
                    <div id="sv-confirm-icon" class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0 bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400" aria-hidden="true">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86l-7.1 12.28A2 2 0 004.92 19h14.16a2 2 0 001.73-2.86l-7.1-12.28a2 2 0 00-3.42 0z"/>
                        </svg>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h2 id="sv-confirm-title" class="text-base font-extrabold text-gray-900 dark:text-white leading-snug">
                            Konfirmasi Tindakan
                        </h2>
                        <p id="sv-confirm-message" class="text-sm text-gray-600 dark:text-gray-300 mt-1.5 leading-relaxed">
                            Apakah Anda yakin ingin melanjutkan tindakan ini?
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                    <button id="sv-confirm-cancel" type="button"
                        class="w-full sm:w-auto px-4 py-2.5 rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-800 text-sm font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green transition-colors">
                        Batal
                    </button>
                    <button id="sv-confirm-ok" type="button"
                        class="w-full sm:w-auto px-4 py-2.5 rounded-lg text-sm font-bold text-white bg-red-600 hover:bg-red-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500 transition-colors shadow-sm">
                        Konfirmasi
                    </button>
                </div>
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
                    var labelTema = document.getElementById('sv-theme-label');
                    var tombol = document.getElementById('sv-theme-toggle');

                    if (ikonTerang) ikonTerang.classList.toggle('hidden', !gelap);
                    if (ikonGelap) ikonGelap.classList.toggle('hidden', gelap);
                    if (labelTema) labelTema.textContent = gelap ? 'Mode Terang' : 'Mode Gelap';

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

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape' && !BATAS_DESKTOP.matches) {
                        svTutupSidebar();
                    }
                });

                /* ---------- MODAL KONFIRMASI ---------- */

                var modal = document.getElementById('sv-confirm-modal');
                var panel = document.getElementById('sv-confirm-panel');
                var modalTitle = document.getElementById('sv-confirm-title');
                var modalMessage = document.getElementById('sv-confirm-message');
                var modalIcon = document.getElementById('sv-confirm-icon');
                var btnCancel = document.getElementById('sv-confirm-cancel');
                var btnOk = document.getElementById('sv-confirm-ok');
                var formTertunda = null;
                var pemicuSebelumnya = null;

                var GAYA_TONE = {
                    danger: {
                        icon: 'w-10 h-10 rounded-lg flex items-center justify-center shrink-0 bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400',
                        ok: 'w-full sm:w-auto px-4 py-2.5 rounded-lg text-sm font-bold text-white bg-red-600 hover:bg-red-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500 transition-colors shadow-sm'
                    },
                    warning: {
                        icon: 'w-10 h-10 rounded-lg flex items-center justify-center shrink-0 bg-amber-50 dark:bg-amber-900/30 text-amber-700 dark:text-amber-300',
                        ok: 'w-full sm:w-auto px-4 py-2.5 rounded-lg text-sm font-bold text-gray-950 bg-smanda-yellow hover:bg-smanda-yellow-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 transition-colors shadow-sm'
                    },
                    primary: {
                        icon: 'w-10 h-10 rounded-lg flex items-center justify-center shrink-0 bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark dark:text-smanda-green',
                        ok: 'w-full sm:w-auto px-4 py-2.5 rounded-lg text-sm font-bold text-white bg-smanda-green-dark hover:bg-smanda-green focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green transition-colors shadow-sm'
                    }
                };

                function svBukaKonfirmasi(form) {
                    if (!modal) return;

                    formTertunda = form;
                    pemicuSebelumnya = document.activeElement;

                    var tone = form.getAttribute('data-sv-confirm-tone') || 'danger';
                    var gaya = GAYA_TONE[tone] || GAYA_TONE.danger;

                    if (modalTitle) modalTitle.textContent = form.getAttribute('data-sv-confirm-title') || 'Konfirmasi Tindakan';
                    if (modalMessage) modalMessage.textContent = form.getAttribute('data-sv-confirm-message') || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
                    if (btnOk) {
                        btnOk.textContent = form.getAttribute('data-sv-confirm-ok') || 'Konfirmasi';
                        btnOk.className = gaya.ok;
                    }
                    if (modalIcon) modalIcon.className = gaya.icon;

                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                    requestAnimationFrame(function () {
                        modal.classList.remove('opacity-0');
                        if (panel) panel.classList.remove('scale-95');
                    });

                    if (tone === 'primary' && btnOk) {
                        btnOk.focus();
                    } else if (btnCancel) {
                        btnCancel.focus();
                    }
                }

                function svTutupKonfirmasi() {
                    if (!modal || modal.classList.contains('hidden')) return;

                    modal.classList.add('opacity-0');
                    if (panel) panel.classList.add('scale-95');
                    setTimeout(function () {
                        modal.classList.add('hidden');
                        modal.classList.remove('flex');
                    }, 150);

                    formTertunda = null;
                    if (pemicuSebelumnya && typeof pemicuSebelumnya.focus === 'function') {
                        pemicuSebelumnya.focus();
                    }
                    pemicuSebelumnya = null;
                }

                document.addEventListener('submit', function (event) {
                    var form = event.target;
                    if (!form || !form.hasAttribute('data-sv-confirm')) return;

                    event.preventDefault();
                    svBukaKonfirmasi(form);
                });

                if (btnCancel) btnCancel.addEventListener('click', svTutupKonfirmasi);

                if (btnOk) {
                    btnOk.addEventListener('click', function () {
                        if (!formTertunda) return;
                        var targetForm = formTertunda;
                        window.__svBypassUnload = true;
                        svTutupKonfirmasi();
                        HTMLFormElement.prototype.submit.call(targetForm);
                    });
                }

                if (modal) {
                    modal.addEventListener('click', function (event) {
                        if (event.target === modal) svTutupKonfirmasi();
                    });
                }

                document.addEventListener('keydown', function (event) {
                    if (!modal || modal.classList.contains('hidden')) return;

                    if (event.key === 'Escape') {
                        event.preventDefault();
                        svTutupKonfirmasi();
                    } else if (event.key === 'Tab' && btnCancel && btnOk) {
                        if (event.shiftKey && document.activeElement === btnCancel) {
                            event.preventDefault();
                            btnOk.focus();
                        } else if (!event.shiftKey && document.activeElement === btnOk) {
                            event.preventDefault();
                            btnCancel.focus();
                        }
                    }
                });

                // Tutup drawer ketika salah satu menu dipilih (mobile)
                if (sidebar) {
                    sidebar.querySelectorAll('a, button[form="survey-section-form"]').forEach(function (tautan) {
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
