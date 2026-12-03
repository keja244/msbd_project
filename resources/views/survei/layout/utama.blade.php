
@extends('layouts.app')

@section('content')
<div class="bg-[#f8f9fa] dark:bg-gray-900 min-h-screen text-[#2d3748] dark:text-gray-100 font-sans pt-[120px] sm:pt-[140px] pb-[80px] transition-colors duration-300">

    <main class="max-w-[1200px] mx-auto px-[16px] sm:px-[24px]">

        @php
            $role = session('survei.role');

            $menu = [
                [
                    'label' => 'Ringkasan',
                    'route' => 'survei.dashboard.index',
                    'active' => 'survei.dashboard.index',
                ],
                [
                    'group' => 'hasil',
                ],
            ];

            // Menu khusus Sarpras
            if (in_array($role, ['sarpras', 'admin'], true)) {
                $menu[] = [
                    'label' => 'Fasilitas Sarpras',
                    'route' => 'survei.dashboard.sarpras.index',
                    'active' => 'survei.dashboard.sarpras.index',
                ];

                $menu[] = [
                    'label' => 'Pertanyaan Sarpras',
                    'route' => 'survei.dashboard.sarpras.pertanyaan',
                    'active' => 'survei.dashboard.sarpras.pertanyaan*',
                ];
            }

            // Submenu grup Hasil: Evaluasi Pertanyaan & Rekomendasi untuk
            // semua role dashboard (ter-scope divisi di backend); analisis
            // seluruh sekolah hanya untuk Super Admin/Kepsek/Humas.
            $submenuHasil = [
                [
                    'label' => 'Hasil Aspek',
                    'route' => 'survei.dashboard.hasil',
                    'active' => 'survei.dashboard.hasil',
                ],
                [
                    'label' => 'Evaluasi Pertanyaan',
                    'route' => 'survei.dashboard.hasil.pertanyaan',
                    'active' => 'survei.dashboard.hasil.pertanyaan',
                ],
                [
                    'label' => 'Rekomendasi',
                    'route' => 'survei.dashboard.hasil.rekomendasi',
                    'active' => 'survei.dashboard.hasil.rekomendasi',
                ],
            ];

            // Analisis seluruh sekolah: Super Admin, Kepsek, Humas
            if (in_array($role, ['admin', 'kepsek', 'humas'], true)) {
                $submenuHasil[] = [
                    'label' => 'Perbandingan',
                    'route' => 'survei.dashboard.hasil.perbandingan',
                    'active' => 'survei.dashboard.hasil.perbandingan',
                ];

                $submenuHasil[] = [
                    'label' => 'Kategori Responden',
                    'route' => 'survei.dashboard.hasil.kategori',
                    'active' => 'survei.dashboard.hasil.kategori',
                ];

                $submenuHasil[] = [
                    'label' => 'Ranking Aspek',
                    'route' => 'survei.dashboard.hasil.ranking',
                    'active' => 'survei.dashboard.hasil.ranking',
                ];

                $submenuHasil[] = [
                    'label' => 'Partisipasi',
                    'route' => 'survei.dashboard.partisipasi',
                    'active' => 'survei.dashboard.partisipasi',
                ];
            }

            // Menu khusus Super Admin
            if ($role === 'admin') {
                $menu[] = [
                    'label' => 'Periode',
                    'route' => 'survei.dashboard.periode.index',
                    'active' => 'survei.dashboard.periode.*',
                ];

                $menu[] = [
                    'label' => 'Aspek',
                    'route' => 'survei.dashboard.aspek.index',
                    'active' => 'survei.dashboard.aspek.*',
                
                ];

                $menu[] = [
                    'label' => 'Akun',
                    'route' => 'survei.dashboard.akun.index',
                    'active' => 'survei.dashboard.akun.*',
                ];

                $menu[] = [
                    'label' => 'Target Partisipasi',
                    'route' => 'survei.dashboard.target',
                    'active' => 'survei.dashboard.target*',
                ];
            }

            // Menu pertanyaan untuk pengelola divisi
            if (in_array($role, ['admin', 'humas', 'kurikulum', 'kesiswaan'], true)) {
                $menu[] = [
                    'label' => 'Pertanyaan',
                    'route' => 'survei.dashboard.pertanyaan.index',
                    'active' => 'survei.dashboard.pertanyaan.*',
                ];
            }
        @endphp

        
        <div class="flex flex-wrap items-center justify-between gap-3 mb-8">

            <nav class="flex flex-wrap gap-1.5 bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 p-1.5 rounded-xl shadow-sm">
                @foreach ($menu as $item)
                    @if(isset($item['group']) && $item['group'] === 'hasil')
                        {{-- GRUP HASIL DENGAN SUBMENU --}}
                        {{-- flex: agar tautan Hasil menjadi flex item yang stretch,
                             teksnya sejajar vertikal dengan tautan menu langsung --}}
                        <div class="relative group flex">
                            <a href="{{ route('survei.dashboard.hasil') }}"
                            class="px-4 py-2 rounded-lg text-sm font-bold transition-all
                            {{ (request()->routeIs('survei.dashboard.hasil*') || request()->routeIs('survei.dashboard.partisipasi')) ? 'bg-smanda-green text-white' : 'text-gray-500 dark:text-gray-400 hover:text-smanda-green' }}">
                                Hasil
                            </a>

                            <div class="absolute left-0 top-full pt-1 hidden group-hover:block z-20">
                                <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-xl shadow-lg p-1.5 flex flex-col min-w-[190px]">
                                    @foreach ($submenuHasil as $sub)
                                        <a href="{{ route($sub['route']) }}"
                                        class="px-3 py-2 rounded-lg text-sm whitespace-nowrap transition-all
                                        {{ request()->routeIs($sub['active']) ? 'bg-smanda-green/10 text-smanda-green font-bold' : 'text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700/60' }}">
                                            {{ $sub['label'] }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @else
                        @php
                            $aktif = request()->routeIs($item['active']);

                            if ($item['route'] === 'survei.dashboard.sarpras.index') {
                                $aktif = request()->routeIs('survei.dashboard.sarpras.*')
                                    && !request()->routeIs('survei.dashboard.sarpras.pertanyaan*');
                            }
                        @endphp
                        <a href="{{ route($item['route']) }}"
                        class="px-4 py-2 rounded-lg text-sm font-bold transition-all
                        {{ $aktif ? 'bg-smanda-green text-white' : 'text-gray-500 dark:text-gray-400 hover:text-smanda-green' }}">
                            {{ $item['label'] }}
                        </a>
                    @endif
                @endforeach
            </nav>

            <div class="flex items-center gap-3">
                <span class="text-xs font-bold uppercase tracking-wider px-3 py-2 rounded-full bg-yellow-100 dark:bg-yellow-900/40 text-smanda-yellow">
                    {{ $role }}
                </span>

                <form method="POST" action="{{ route('survei.keluar') }}">
                    @csrf
                    <button type="submit"
                        class="shrink-0 px-4 py-2 rounded-lg text-sm font-bold text-white bg-red-600 hover:bg-red-700 transition-colors shadow-sm">
                        Keluar
                    </button>
                </form>
            </div>

        </div>


        @yield('isi')

    </main>
</div>
@endsection
