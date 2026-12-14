@extends('layouts.app')

@section('title', 'Alumni - SMAN 2 Medan')

@php
    $tahuns = array_keys($perTahun);
    rsort($tahuns);
    $semuaAlumni = collect($perTahun)->flatten(1)->values();
    $totalAlumni = $semuaAlumni->count();
@endphp

@section('content')
<div class="bg-[#f8f9fa] dark:bg-gray-900 text-[#2d3748] dark:text-gray-100 font-sans pt-[100px] sm:pt-[110px] pb-[80px] transition-colors duration-300">
    <!-- HEADER -->
    <section class="max-w-[1280px] mx-auto px-[24px] py-[40px] border-b border-gray-200/60 dark:border-gray-800">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
            <div>
                <span class="text-xs font-bold tracking-[2px] text-smanda-green uppercase block mb-[8px]">Direktori</span>
                <h1 class="text-[2.5rem] sm:text-[3.2rem] font-extrabold text-[#4a5568] dark:text-gray-100 leading-[1.2] mb-[12px]">Alumni SMAN 2 Medan</h1>
                <p class="text-[1.05rem] text-[#718096] dark:text-gray-400 font-light leading-[1.7] max-w-[740px]">
                    Direktori lulusan SMA Negeri 2 Medan. Cari nama, NIS, atau kelas terakhir, lalu saring berdasarkan angkatan.
                </p>
            </div>

            <!-- STATISTIK: Total Alumni di Kiri/Sejajar Judul -->
            <div class="order-first lg:order-none shrink-0">
                <div class="bg-white dark:bg-gray-800 rounded-[16px] px-[26px] py-[20px] border border-gray-100 dark:border-gray-700 shadow-sm min-w-[200px]">
                    <p class="text-[2.2rem] font-extrabold text-smanda-green-dark dark:text-smanda-green leading-none">{{ $totalAlumni }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-[6px] font-medium uppercase tracking-wider">Total Alumni Tercatat</p>
                </div>
            </div>
        </div>
    </section>

    <!-- TABEL ALUMNI -->
    <section class="max-w-[1280px] mx-auto px-[24px] py-[40px]">
        <!-- ALAT: Cari Nama/NIS/Kelas di kiri, Filter Angkatan di kanan -->
        <div class="flex flex-col sm:flex-row sm:items-center gap-[12px] mb-[18px]">
            <input type="search" id="cari-alumni" placeholder="Cari nama, NIS, atau kelas..."
                   class="w-full sm:w-[340px] px-[16px] py-[10px] rounded-full border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-smanda-green">

            <select id="filter-angkatan" aria-label="Filter angkatan"
                    class="w-full sm:w-[220px] px-[16px] py-[10px] rounded-full border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-smanda-green">
                <option value="semua">Semua Angkatan</option>
                @foreach ($tahuns as $th)
                    <option value="{{ $th }}">Angkatan {{ $th }}</option>
                @endforeach
            </select>

            <p id="info-hasil" class="text-sm text-gray-500 dark:text-gray-400 sm:ml-auto">
                Menampilkan {{ $totalAlumni }} alumni
            </p>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-[16px] border border-gray-100 dark:border-gray-700 shadow-sm overflow-hidden">
            <div class="overflow-auto max-h-[70vh]">
                <table class="w-full min-w-[600px] text-sm border-collapse">
                    <thead>
                        <tr class="text-left text-[0.72rem] uppercase tracking-wider text-gray-500 dark:text-gray-300">
                            <th class="sticky top-0 z-10 w-[64px] px-[16px] py-[12px] bg-gray-50 dark:bg-gray-700 border-b border-gray-200 dark:border-gray-600">No</th>
                            <th class="sticky top-0 z-10 w-[140px] px-[16px] py-[12px] bg-gray-50 dark:bg-gray-700 border-b border-gray-200 dark:border-gray-600">NIS</th>
                            <th class="sticky top-0 z-10 px-[16px] py-[12px] bg-gray-50 dark:bg-gray-700 border-b border-gray-200 dark:border-gray-600">Nama Alumni</th>
                            <th class="sticky top-0 z-10 w-[140px] px-[16px] py-[12px] bg-gray-50 dark:bg-gray-700 border-b border-gray-200 dark:border-gray-600">Tahun Lulus</th>
                            <th class="sticky top-0 z-10 w-[160px] px-[16px] py-[12px] bg-gray-50 dark:bg-gray-700 border-b border-gray-200 dark:border-gray-600">Kelas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($semuaAlumni as $a)
                            <tr class="baris odd:bg-white even:bg-gray-50/70 dark:odd:bg-gray-800 dark:even:bg-gray-800/60 hover:bg-smanda-green-light dark:hover:bg-gray-700 transition-colors"
                                data-tahun="{{ $a['tahun'] }}"
                                data-nama="{{ strtolower($a['nama']) }}"
                                data-nis="{{ strtolower($a['nis']) }}"
                                data-kelas="{{ strtolower($a['kelas']) }}">
                                <td class="no px-[16px] py-[10px] text-gray-400 border-b border-gray-100 dark:border-gray-700">{{ $loop->iteration }}</td>
                                <td class="px-[16px] py-[10px] tabular-nums text-gray-600 dark:text-gray-300 border-b border-gray-100 dark:border-gray-700">{{ $a['nis'] }}</td>
                                <td class="px-[16px] py-[10px] font-semibold text-gray-800 dark:text-gray-100 border-b border-gray-100 dark:border-gray-700">{{ $a['nama'] }}</td>
                                <td class="px-[16px] py-[10px] tabular-nums text-gray-600 dark:text-gray-300 border-b border-gray-100 dark:border-gray-700">{{ $a['tahun'] }}</td>
                                <td class="px-[16px] py-[10px] border-b border-gray-100 dark:border-gray-700">{{ $a['kelas'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-[28px] text-center text-gray-500 dark:text-gray-400">Belum ada data alumni yang tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <p id="kosong-alumni" class="hidden p-[28px] text-center text-gray-500 dark:text-gray-400">Tidak ada alumni yang cocok dengan pencarianmu.</p>
            </div>
        </div>
    </section>

    <!-- AJAKAN -->
    <section class="max-w-[1280px] mx-auto px-[24px]">
        <div class="rounded-[20px] bg-smanda-green-light dark:bg-gray-800 border border-smanda-green/30 dark:border-gray-700 p-[32px] sm:p-[44px] flex flex-col md:flex-row md:items-center md:justify-between gap-[20px]">
            <div>
                <h2 class="text-[1.6rem] font-extrabold text-smanda-green-dark dark:text-smanda-green mb-[8px]">Namamu belum ada atau datanya keliru?</h2>
                <p class="text-[0.98rem] text-[#4a5568] dark:text-gray-300 font-light leading-[1.7] max-w-[620px]">
                    Hubungi sekolah untuk memperbarui data alumni agar tetap lengkap dan benar.
                </p>
            </div>
            <a href="{{ route('kontak', ['topik' => 'alumni']) }}"
               class="inline-flex items-center justify-center gap-[8px] px-[28px] py-[12px] rounded-full bg-smanda-green hover:bg-smanda-green-dark text-white text-sm font-bold uppercase tracking-wider transition-colors whitespace-nowrap">
                Hubungi Sekolah &rarr;
            </a>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var selAngkatan = document.getElementById('filter-angkatan');
        var input = document.getElementById('cari-alumni');
        var info = document.getElementById('info-hasil');
        var kosong = document.getElementById('kosong-alumni');
        var rows = Array.from(document.querySelectorAll('tr.baris'));
        if (!selAngkatan || !input || rows.length === 0) return;

        function terapkan() {
            var th = selAngkatan.value;
            var q = input.value.trim().toLowerCase();
            var n = 0;

            rows.forEach(function (r) {
                var cocok = (th === 'semua' || r.dataset.tahun === th)
                    && (q === '' || r.dataset.nama.includes(q) || r.dataset.nis.includes(q) || r.dataset.kelas.includes(q));
                r.classList.toggle('hidden', !cocok);
                if (cocok) {
                    r.querySelector('.no').textContent = ++n;
                }
            });

            if (info) info.textContent = n + ' dari ' + rows.length + ' alumni';
            if (kosong) kosong.classList.toggle('hidden', n !== 0);
        }

        selAngkatan.addEventListener('change', terapkan);
        input.addEventListener('input', terapkan);
    });
</script>
@endpush
