{{-- ============================================================
     SIDEBAR APLIKASI SURVEI
     Sumber role: session('survei.role') — BUKAN Auth::user().
     Menu disinkronkan dengan middleware SurveiRole di routes/web.php:
- humas mendapat Periode + Target (diizinkan middleware, web.php:187-192)
- role divisi (sarpras/kesiswaan/kurikulum) hanya menu yang
       middleware izinkan; scope aspek tetap di backend.

     Kelas perilaku (lihat app.css):
- .sv-menu-item : item menu (ikon + teks); saat collapse ikon
       dipusatkan dan teks disembunyikan.
- .sv-teks      : teks yang disembunyikan saat collapse desktop.
- .sv-grup      : label grup; disembunyikan saat collapse.
- .sv-garis     : pemisah grup; tampil menggantikan label saat collapse.
- .sv-identitas : blok identitas pengguna; disembunyikan saat collapse.
- .sv-logo      : logo sidebar; disembunyikan saat collapse.
- .sv-menu      : area menu yang bisa di-scroll tanpa scrollbar visual.
     ============================================================ --}}

@php
    $role = session('survei.role');
    $nama = session('survei.nama');

    $pengelola = ['admin', 'kepsek', 'humas', 'sarpras', 'kepala_ekskul', 'kesiswaan', 'kurikulum', 'tata_usaha'];
    $responden = ['siswa', 'guru', 'tendik', 'tamu'];

    // Label tampilan role untuk identitas pengguna.
    $labelRole = [
        'admin' => 'Super Admin',
        'kepsek' => 'Kepala Sekolah',
        'humas' => 'Humas',
        'sarpras' => 'Sarpras',
        'kepala_ekskul' => 'Kepala Ekskul',
        'kesiswaan' => 'Kesiswaan',
        'kurikulum' => 'Kurikulum',
        'tata_usaha' => 'Tata Usaha',
        'guru' => 'Guru',
        'tendik' => 'Tendik',
        'siswa' => 'Siswa',
        'tamu' => 'Tamu',
    ];

    $grupMenu = [];

    if (in_array($role, $pengelola, true)) {
        $grupMenu = [
            'Dashboard' => [
                [
                    'label' => 'Ringkasan',
                    'route' => 'survei.dashboard.index',
                    'aktif' => ['survei.dashboard.index'],
                    'roles' => ['admin', 'kepsek', 'humas', 'sarpras', 'kesiswaan', 'kurikulum'],
                    'ikon' => 'M4 5h6v6H4V5zm10 0h6v6h-6V5zM4 15h6v6H4v-6zm10 0h6v6h-6v-6z',
                ],
                [
                    'label' => 'Kelola Ekstrakurikuler',
                    'route' => 'survei.dashboard.ekskul.index',
                    'aktif' => ['survei.dashboard.ekskul*'],
                    'roles' => ['kepala_ekskul'],
                    'ikon' => 'M12 6l-8 4 8 4 8-4-8-4zm-8 8l8 4 8-4',
                ],
                [
                    'label' => 'Kelola OSIS',
                    'route' => 'survei.dashboard.osis.index',
                    'aktif' => ['survei.dashboard.osis*'],
                    'roles' => ['kepala_ekskul'],
                    'ikon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
                ],
            ],
            'Pertanyaan' => [
                [
                    'label' => 'Pertanyaan',
                    'route' => 'survei.dashboard.pertanyaan.index',
                    'aktif' => ['survei.dashboard.pertanyaan*'],
                    'roles' => ['admin', 'humas', 'kesiswaan', 'kurikulum'],
                    'ikon' => 'M4 6h16M4 12h16M4 18h10',
                ],
                [
                    'label' => 'Pertanyaan Sarpras',
                    'route' => 'survei.dashboard.sarpras.pertanyaan',
                    // Halaman create/edit milik grup route pertanyaan sarpras.
                    'aktif' => ['survei.dashboard.sarpras.pertanyaan*'],
                    'roles' => ['sarpras'],
                    'ikon' => 'M4 8h16v11a1 1 0 01-1 1H5a1 1 0 01-1-1V8zm3 0V6a2 2 0 012-2h6a2 2 0 012 2v2M4 13h16',
                ],
            ],
            'Monitoring' => [
                [
                    'label' => 'Partisipasi',
                    'route' => 'survei.dashboard.partisipasi',
                    'aktif' => ['survei.dashboard.partisipasi'],
                    'roles' => ['admin', 'humas', 'kepsek'],
                    'ikon' => 'M3 20h18M6 16v-5m6 5V8m6 8v-3',
                ],
            ],
            'Analisis' => [
                [
                    // Halaman detail per aspek (survei.dashboard.hasil.aspek)
                    // tetap menyorot menu Hasil; scope aspek diatur backend.
                    'label' => 'Hasil',
                    'route' => 'survei.dashboard.hasil',
                    'aktif' => ['survei.dashboard.hasil', 'survei.dashboard.hasil.aspek*'],
                    'roles' => ['admin', 'kepsek', 'humas', 'sarpras', 'kesiswaan', 'kurikulum'],
                    'ikon' => 'M12 3a9 9 0 109 9h-9V3zm3 .5A9 9 0 0120.5 9H15V3.5z',
                ],
                [
                    'label' => 'Generator Laporan',
                    'route' => 'survei.dashboard.laporan.preview',
                    'aktif' => ['survei.dashboard.laporan.preview*'],
                    'roles' => ['admin', 'kepsek', 'humas', 'sarpras', 'kesiswaan', 'kurikulum'],
                    'ikon' => 'M7 3h7l5 5v13H7a2 2 0 01-2-2V5a2 2 0 012-2zm7 0v5h5M9 13h6m-6 4h6',
                ],
                [
                    'label' => 'Evaluasi Pertanyaan',
                    'route' => 'survei.dashboard.hasil.pertanyaan',
                    'aktif' => ['survei.dashboard.hasil.pertanyaan'],
                    'roles' => ['admin', 'kepsek', 'humas', 'sarpras', 'kesiswaan', 'kurikulum'],
                    'ikon' => 'M9 12l2 2 4-4M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                ],
                [
                    'label' => 'Rekomendasi',
                    'route' => 'survei.dashboard.hasil.rekomendasi',
                    'aktif' => ['survei.dashboard.hasil.rekomendasi'],
                    'roles' => ['admin', 'kepsek', 'humas', 'sarpras', 'kesiswaan', 'kurikulum'],
                    'ikon' => 'M9 18h6m-5 3h4M12 3a6 6 0 00-3.5 10.9c.6.5 1 1.2 1 2V16h5v-.1c0-.8.4-1.5 1-2A6 6 0 0012 3z',
                ],
                [
                    'label' => 'Perbandingan',
                    'route' => 'survei.dashboard.hasil.perbandingan',
                    'aktif' => ['survei.dashboard.hasil.perbandingan'],
                    'roles' => ['admin', 'humas', 'kepsek'],
                    'ikon' => 'M7 20V6M7 6L3 10m4-4l4 4M17 4v14m0 0l4-4m-4 4l-4-4',
                ],
                [
                    'label' => 'Kategori Responden',
                    'route' => 'survei.dashboard.hasil.kategori',
                    'aktif' => ['survei.dashboard.hasil.kategori'],
                    'roles' => ['admin', 'humas', 'kepsek'],
                    'ikon' => 'M17 20v-1a4 4 0 00-4-4H7a4 4 0 00-4 4v1M10 11a4 4 0 100-8 4 4 0 000 8zm13 9v-1a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75',
                ],
                [
                    'label' => 'Ranking Aspek',
                    'route' => 'survei.dashboard.hasil.ranking',
                    'aktif' => ['survei.dashboard.hasil.ranking'],
                    'roles' => ['admin', 'humas', 'kepsek'],
                    'ikon' => 'M8 21h8m-4-4v4M7 4h10v5a5 5 0 01-10 0V4zM7 6H4v1a3 3 0 003 3M17 6h3v1a3 3 0 01-3 3',
                ],
            ],
            'Manajemen' => [
                [
                    'label' => 'Periode',
                    'route' => 'survei.dashboard.periode.index',
                    'aktif' => ['survei.dashboard.periode*'],
                    'roles' => ['admin', 'humas'],
                    'ikon' => 'M8 7V3m8 4V3M3 9h18M5 5h14a2 2 0 012 2v12a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z',
                ],
                [
                    'label' => 'Target Partisipasi',
                    'route' => 'survei.dashboard.target',
                    'aktif' => ['survei.dashboard.target*'],
                    'roles' => ['admin', 'humas'],
                    'ikon' => 'M5 21V4m0 1h12l-2.5 4L17 13H5',
                ],
                [
                    'label' => 'Aspek',
                    'route' => 'survei.dashboard.aspek.index',
                    'aktif' => ['survei.dashboard.aspek*'],
                    'roles' => ['admin'],
                    'ikon' => 'M12 3l9 5-9 5-9-5 9-5zM3 13l9 5 9-5',
                ],
                [
                    'label' => 'Akun',
                    'route' => 'survei.dashboard.akun.index',
                    'aktif' => ['survei.dashboard.akun*'],
                    'roles' => ['admin'],
                    'ikon' => 'M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2M12 11a4 4 0 100-8 4 4 0 000 8z',
                ],
                [
                    'label' => 'Fasilitas Sarpras',
                    'route' => 'survei.dashboard.sarpras.index',
                    'aktif' => ['survei.dashboard.sarpras*'],
                    // Halaman pertanyaan sarpras disorot ke menu sendiri,
                    // bukan ke Fasilitas (dicek khusus di perulangan bawah).
                    'roles' => ['admin', 'sarpras'],
                    'ikon' => 'M3 21h18M5 21V5a2 2 0 012-2h10a2 2 0 012 2v16M9 7h.01M13 7h.01M9 11h.01M13 11h.01M9 15h.01M13 15h.01M9 19h6',
                ],
            ],
            'Portal Sekolah' => [
                [
                    'label' => 'Berita',
                    'route' => 'survei.dashboard.konten.berita.index',
                    'aktif' => ['survei.dashboard.konten.berita*'],
                    'roles' => ['admin', 'humas'],
                    'ikon' => 'M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2',
                ],
                [
                    'label' => 'Artikel',
                    'route' => 'survei.dashboard.konten.artikel.index',
                    'aktif' => ['survei.dashboard.konten.artikel*'],
                    'roles' => ['admin', 'humas'],
                    'ikon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
                ],
                [
                    'label' => 'Galeri Foto & Video',
                    'route' => 'survei.dashboard.konten.galeri.index',
                    'aktif' => ['survei.dashboard.konten.galeri*'],
                    'roles' => ['admin', 'humas'],
                    'ikon' => 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z',
                ],
                [
                    'label' => 'Guru & Pegawai',
                    'route' => 'survei.dashboard.konten.guru.index',
                    'aktif' => ['survei.dashboard.konten.guru*'],
                    'roles' => ['admin', 'humas', 'tata_usaha'],
                    'ikon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
                ],
                [
                    'label' => 'Prestasi Siswa',
                    'route' => 'survei.dashboard.konten.prestasi.index',
                    'aktif' => ['survei.dashboard.konten.prestasi*'],
                    'roles' => ['kesiswaan', 'admin', 'humas'],
                    'ikon' => 'M8 21h8m-4-4v4M7 4h10v5a5 5 0 01-10 0V4z',
                ],
                [
                    'label' => 'Direktori Siswa',
                    'route' => 'survei.dashboard.konten.siswa.index',
                    'aktif' => ['survei.dashboard.konten.siswa*'],
                    'roles' => ['kesiswaan', 'admin', 'humas'],
                    'ikon' => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z',
                ],
                [
                    'label' => 'Direktori Alumni',
                    'route' => 'survei.dashboard.konten.alumni.index',
                    'aktif' => ['survei.dashboard.konten.alumni.*'],
                    'roles' => ['kesiswaan', 'admin', 'humas'],
                    'ikon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
                ],
                [
                    'label' => 'Inbox Data Alumni',
                    'route' => 'survei.dashboard.konten.alumni-perubahan.index',
                    'aktif' => ['survei.dashboard.konten.alumni-perubahan*'],
                    'roles' => ['kesiswaan', 'admin', 'humas'],
                    'ikon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
                ],
                [
                    'label' => 'Kelola SNPMB',
                    'route' => 'survei.dashboard.konten.snpmb.index',
                    'aktif' => ['survei.dashboard.konten.snpmb*'],
                    'roles' => ['kurikulum', 'admin', 'humas'],
                    'ikon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                ],
                [
                    'label' => 'Pengumuman Kelulusan',
                    'route' => 'survei.dashboard.konten.kelulusan.index',
                    'aktif' => ['survei.dashboard.konten.kelulusan*'],
                    'roles' => ['kurikulum', 'admin', 'humas', 'kesiswaan'],
                    'ikon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
                ],
                [
                    'label' => 'Rencana Pembelajaran (RPM)',
                    'route' => 'survei.dashboard.konten.rpm.index',
                    'aktif' => ['survei.dashboard.konten.rpm*'],
                    'roles' => ['kurikulum', 'admin', 'humas'],
                    'ikon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13',
                ],
                [
                    'label' => 'Kalender Akademik',
                    'route' => 'survei.dashboard.konten.kalender.index',
                    'aktif' => ['survei.dashboard.konten.kalender*'],
                    'roles' => ['kurikulum', 'admin', 'humas'],
                    'ikon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
                ],
                [
                    'label' => 'Kelola Ekstrakurikuler',
                    'route' => 'survei.dashboard.ekskul.index',
                    'aktif' => ['survei.dashboard.ekskul*'],
                    'roles' => ['admin', 'humas'],
                    'ikon' => 'M12 6l-8 4 8 4 8-4-8-4zm-8 8l8 4 8-4',
                ],
                [
                    'label' => 'Kelola OSIS',
                    'route' => 'survei.dashboard.osis.index',
                    'aktif' => ['survei.dashboard.osis*'],
                    'roles' => ['admin', 'humas'],
                    'ikon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
                ],
            ],
        ];
    } elseif (in_array($role, $responden, true)) {
        $ikonBagian = [
            'layanan' => 'M4 6h16M4 12h16M4 18h10',
            'sarpras' => 'M3 21h18M5 21V5a2 2 0 012-2h10a2 2 0 012 2v16M9 7h.01M13 7h.01M9 11h.01M13 11h.01',
            'kurikulum' => 'M4 5h16v14H4zM8 9h8M8 13h8M8 17h4',
            'kesiswaan' => 'M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8m13 10v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75',
        ];
        $itemsSurvei = [];
        $adaSurveiAktif = ! empty($surveiId);

        if ($adaSurveiAktif) {
            foreach (($bagianNavigasi ?? []) as $bagianKey => $bagian) {
                $itemsSurvei[] = [
                    'label' => $bagian['nama'],
                    'route' => 'survei.isi',
                    'aktif' => ['survei.isi'],
                    'bagian' => $bagianKey,
                    'ikon' => $ikonBagian[$bagianKey],
                ];
            }
        }

        if ($itemsSurvei === []) {
            $itemsSurvei[] = [
                'label' => 'Isi Survei',
                'route' => 'survei.isi',
                'aktif' => ['survei.isi', 'survei.selesai'],
                'ikon' => 'M12 20h9M16.5 3.5a2.121 2.121 0 013 3L7 19l-4 1 1-4L16.5 3.5z',
            ];
        }

        $grupMenu = ['Survei' => $itemsSurvei];
    }
@endphp

<!-- Header sidebar -->
<div class="flex items-center justify-between gap-2 p-3 border-b border-gray-200/80 dark:border-gray-700 shrink-0">
    <div class="flex items-center gap-2.5 min-w-0">
        <img src="{{ asset('images/logo_smandu.png') }}" alt="Logo SMAN 2 Medan"
            class="sv-logo w-[34px] h-[34px] object-contain shrink-0">
        <div class="sv-teks flex flex-col min-w-0">
            <span class="text-[0.9rem] font-extrabold text-gray-900 dark:text-white leading-tight truncate">Survei Kepuasan</span>
            <span class="text-[0.65rem] text-gray-500 dark:text-gray-400 font-medium tracking-wide">SMAN 2 Medan</span>
        </div>
    </div>
    <div class="flex items-center">
        <!-- Toggle collapse (desktop saja); ikon hamburger sama saat
             terbuka maupun collapse -->
        <button id="sv-sidebar-toggle" type="button"
            class="hidden lg:inline-flex p-1.5 rounded-lg text-gray-500 dark:text-gray-400 hover:text-smanda-green-dark dark:hover:text-smanda-green hover:bg-smanda-green-light dark:hover:bg-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green transition-colors"
            aria-controls="sv-sidebar" aria-expanded="true" title="Ciutkan menu" aria-label="Ciutkan menu">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>
        <!-- Tutup drawer (mobile saja) -->
        <button id="sv-sidebar-close" type="button"
            class="lg:hidden shrink-0 p-1.5 rounded-lg text-gray-500 dark:text-gray-400 hover:text-red-600 dark:hover:text-red-400 hover:bg-gray-100 dark:hover:bg-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green"
            aria-label="Tutup menu navigasi" title="Tutup menu">
            <svg class="w-[22px] h-[22px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>
</div>

<!-- Identitas pengguna (dari session survei, bukan Auth) -->
<div class="sv-identitas px-4 py-3.5 border-b border-gray-200/80 dark:border-gray-700 shrink-0">
    <div class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-lg bg-smanda-green/15 dark:bg-smanda-green/20 text-smanda-green-dark dark:text-smanda-green font-extrabold flex items-center justify-center text-sm shrink-0">
            {{ mb_strtoupper(mb_substr($nama ?? 'U', 0, 1)) }}
        </div>
        <div class="min-w-0">
            <p class="text-[0.85rem] font-bold text-gray-900 dark:text-gray-100 truncate">{{ $nama ?? 'Pengguna' }}</p>
            <p class="text-[0.68rem] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-300">{{ $labelRole[$role] ?? $role }}</p>
        </div>
    </div>
</div>

<!-- Menu navigasi (satu-satunya area sidebar yang bisa di-scroll;
     scrollbar visual disembunyikan via .sv-menu di app.css) -->
<nav class="sv-menu flex-1 overflow-y-auto px-[10px] py-[12px] space-y-[2px]" aria-label="Menu aplikasi survei">

    @foreach ($grupMenu as $grup => $items)
        @php
            $itemsTampil = array_values(array_filter(
                $items,
                fn ($item) => ! isset($item['roles']) || in_array($role, $item['roles'], true)
            ));
        @endphp

        @if (count($itemsTampil) > 0)
            <p class="sv-grup px-[10px] pt-[14px] pb-[6px] text-[0.62rem] font-bold uppercase tracking-[0.12em] text-gray-400 dark:text-gray-500 select-none">
                {{ $grup }}
            </p>
            <div class="sv-garis hidden mx-[10px] my-[8px] border-t border-gray-200 dark:border-gray-700"></div>

            @foreach ($itemsTampil as $item)
                @php
                    $aktif = isset($item['bagian'])
                        ? request()->routeIs('survei.isi')
                            && request()->query('bagian', 'layanan') === $item['bagian']
                        : request()->routeIs(...$item['aktif']);

                    // Fasilitas Sarpras tidak aktif saat berada di halaman
                    // pertanyaan sarpras (menu terpisah menangani itu).
                    if ($item['route'] === 'survei.dashboard.sarpras.index'
                        && request()->routeIs('survei.dashboard.sarpras.pertanyaan*')) {
                        $aktif = false;
                    }

                    $kelasMenu = 'sv-menu-item flex items-center gap-[10px] px-[10px] py-[9px] rounded-lg text-left text-[0.85rem] font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green '
                        . ($aktif
                            ? 'bg-smanda-green-dark text-white shadow-sm'
                            : 'text-gray-600 dark:text-gray-300 hover:bg-smanda-green-light dark:hover:bg-gray-700 hover:text-smanda-green-dark dark:hover:text-smanda-green');
                @endphp

                @if(isset($item['bagian']) && ($formBagianAktif ?? false) && ! empty($surveiId))
                    <button type="submit" form="survey-section-form" name="bagian_tujuan" value="{{ $item['bagian'] }}"
                        title="{{ $item['label'] }}" aria-current="{{ $aktif ? 'page' : 'false' }}"
                        class="{{ $kelasMenu }} w-full">
                @else
                    <a href="{{ isset($item['bagian']) ? route('survei.isi', ['bagian' => $item['bagian']]) : route($item['route']) }}"
                       title="{{ $item['label'] }}" aria-current="{{ $aktif ? 'page' : 'false' }}"
                       class="{{ $kelasMenu }}">
                @endif
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $item['ikon'] }}"/>
                    </svg>
                    <span class="sv-teks truncate">{{ $item['label'] }}</span>
                    @if(isset($item['bagian']))
                        @php $bagianLengkap = $statusBagian[$item['bagian']] ?? false; @endphp
                        <span class="sv-status ml-auto shrink-0" aria-label="{{ $bagianLengkap ? 'Bagian lengkap' : 'Bagian belum lengkap' }}" title="{{ $bagianLengkap ? 'Bagian lengkap' : 'Bagian belum lengkap' }}">
                            @if($bagianLengkap)
                                <svg class="w-[15px] h-[15px]" data-section-status="complete" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 12l4 4L19 6"/>
                                </svg>
                            @else
                                <svg class="w-[15px] h-[15px]" data-section-status="incomplete" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle cx="12" cy="12" r="8" stroke-width="2"/>
                                </svg>
                            @endif
                        </span>
                    @endif
                @if(isset($item['bagian']) && ($formBagianAktif ?? false) && ! empty($surveiId))
                    </button>
                @else
                    </a>
                @endif
            @endforeach
        @endif
    @endforeach

</nav>

<!-- Footer sidebar: tema dan keluar -->
<div class="p-3 border-t border-gray-200/80 dark:border-gray-700 shrink-0 space-y-1.5">

    <!-- Tombol tema: key 'color-theme' sama dengan website publik -->
    <button type="button" id="sv-theme-toggle"
        class="sv-menu-item w-full flex items-center gap-[10px] px-[10px] py-[9px] rounded-lg text-gray-600 dark:text-gray-300 hover:bg-smanda-green-light dark:hover:bg-gray-700 hover:text-smanda-green-dark dark:hover:text-smanda-green focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green transition-colors"
        title="Ganti ke Mode Gelap" aria-label="Ganti ke Mode Gelap" aria-pressed="false">
        <svg id="sv-ikon-terang" class="hidden w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4V2m0 20v-2m8-8h2M2 12h2m13.66-5.66l1.41-1.41M4.93 19.07l1.41-1.41m11.32 0l1.41 1.41M4.93 4.93l1.41 1.41M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
        </svg>
        <svg id="sv-ikon-gelap" class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
        </svg>
        <span id="sv-theme-label" class="sv-teks truncate text-[0.85rem] font-semibold">Mode Gelap</span>
    </button>

    @php
        $sedangIsiSurvei = request()->routeIs('survei.isi', 'survei.isi.review');
    @endphp
    <form method="POST" action="{{ route('survei.keluar') }}"
        data-sv-confirm
        data-sv-confirm-tone="danger"
        data-sv-confirm-title="{{ $sedangIsiSurvei ? 'Keluar dari Sesi Survei?' : 'Keluar dari Aplikasi Survei?' }}"
        data-sv-confirm-message="{{ $sedangIsiSurvei ? 'Keluar dari sesi survei akan menghapus draft jawaban yang tersimpan di sesi ini. Lanjutkan keluar?' : 'Anda akan keluar dari sesi aplikasi survei saat ini. Lanjutkan keluar?' }}"
        data-sv-confirm-ok="Ya, Keluar">
        @csrf
        <button type="submit" title="Keluar dari aplikasi survei"
            class="sv-menu-item w-full flex items-center gap-[10px] px-[10px] py-[9px] rounded-lg text-sm font-bold text-white bg-red-600 hover:bg-red-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500 transition-colors shadow-sm">
            <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 16l4-4m0 0l-4-4m4 4H7m6 8h-5a2 2 0 01-2-2V6a2 2 0 012-2h5"/>
            </svg>
            <span class="sv-teks truncate">Keluar</span>
        </button>
    </form>

</div>