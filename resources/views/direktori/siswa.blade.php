@extends('layouts.app')

@section('title', 'Direktori Siswa - SMA Negeri 2 Medan')

@section('content')
<div class="bg-[#f8f9fa] dark:bg-gray-900 text-[#2d3748] dark:text-gray-100 font-sans pt-[100px] pb-[80px] transition-colors duration-300">
    <section class="max-w-[1280px] mx-auto px-[24px]">
        <div class="text-center mb-8">
            <span class="text-xs font-bold tracking-[2px] text-smanda-green uppercase block mb-2">Direktori Akademik</span>
            <h1 class="text-[2.2rem] sm:text-[3rem] font-extrabold text-[#4a5568] dark:text-white leading-tight">
                Direktori <span class="text-smanda-green">Siswa</span>
            </h1>
        </div>

        <!-- Pencarian Nama, NIS, atau Kelas -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
            <input type="search" id="cari-siswa" placeholder="Cari nama, NIS, atau kelas..."
                   class="w-full sm:w-[340px] px-4 py-2.5 rounded-full border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-smanda-green">
            <p id="info-siswa" class="text-sm text-gray-500 dark:text-gray-400">
                Menampilkan {{ $siswaList->count() }} siswa aktif
            </p>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-[18px] border border-gray-100 dark:border-gray-700 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50 dark:bg-gray-900/50 text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-6 py-4">No</th>
                            <th class="px-6 py-4">NIS</th>
                            <th class="px-6 py-4">Nama Lengkap</th>
                            <th class="px-6 py-4">Kelas</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-siswa" class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse($siswaList as $index => $s)
                            <tr class="baris-siswa hover:bg-gray-50/70 dark:hover:bg-gray-700/30"
                                data-nama="{{ strtolower($s->nama_lengkap) }}"
                                data-nis="{{ strtolower((string) ($s->nis ?? '')) }}"
                                data-kelas="{{ strtolower((string) $s->kelas) }}">
                                <td class="no px-6 py-3.5 text-gray-400 tabular-nums">{{ $index + 1 }}</td>
                                <td class="px-6 py-3.5 tabular-nums text-gray-600 dark:text-gray-300">{{ $s->nis ?? '-' }}</td>
                                <td class="px-6 py-3.5 font-semibold text-gray-900 dark:text-white">{{ $s->nama_lengkap }}</td>
                                <td class="px-6 py-3.5">{{ $s->kelas }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-10 text-center text-gray-400">Belum ada data siswa aktif.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <p id="kosong-siswa" class="hidden p-8 text-center text-gray-500 dark:text-gray-400">Tidak ada siswa yang cocok dengan pencarian.</p>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var input = document.getElementById('cari-siswa');
        var rows = Array.from(document.querySelectorAll('tr.baris-siswa'));
        var info = document.getElementById('info-siswa');
        var kosong = document.getElementById('kosong-siswa');
        if (!input || rows.length === 0) return;

        input.addEventListener('input', function () {
            var q = input.value.trim().toLowerCase();
            var n = 0;
            rows.forEach(function (r) {
                var cocok = q === '' || r.dataset.nama.includes(q) || r.dataset.nis.includes(q) || r.dataset.kelas.includes(q);
                r.classList.toggle('hidden', !cocok);
                if (cocok) {
                    n++;
                    r.querySelector('.no').textContent = n;
                }
            });
            if (info) info.textContent = 'Menampilkan ' + n + ' dari ' + rows.length + ' siswa aktif';
            if (kosong) kosong.classList.toggle('hidden', n !== 0);
        });
    });
</script>
@endpush
