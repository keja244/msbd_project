@extends('layouts.app')

@section('title', 'Direktori Siswa - SMA Negeri 2 Medan')

@section('content')
<div class="bg-[#f8f9fa] dark:bg-gray-900 text-[#2d3748] dark:text-gray-100 font-sans pt-[105px] pb-[80px] transition-colors duration-300">
    <section class="max-w-[1280px] mx-auto px-[24px]">
        <div class="text-center mb-8">
            <span class="text-xs font-bold tracking-[2px] text-smanda-green uppercase block mb-2">Direktori Akademik</span>
            <h1 class="text-[2.2rem] sm:text-[3rem] font-extrabold text-[#4a5568] dark:text-white leading-tight">
                Direktori <span class="text-smanda-green">Siswa</span>
            </h1>
        </div>

        <!-- Pencarian & Filter Angkatan -->
        <form method="GET" action="{{ route('direktori.siswa') }}" class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                <input type="search" name="q" value="{{ $cari ?? '' }}" placeholder="Cari nama, NIS, atau kelas..."
                       class="w-full sm:w-[300px] px-4 py-2.5 rounded-full border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-smanda-green">

                <select name="angkatan" aria-label="Filter angkatan"
                        class="w-full sm:w-[190px] px-4 py-2.5 rounded-full border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-smanda-green">
                    <option value="">Semua Angkatan</option>
                    @foreach(($angkatanList ?? collect()) as $angk)
                        <option value="{{ $angk }}" @selected((string) ($angkatan ?? '') === (string) $angk)>Angkatan {{ $angk }}</option>
                    @endforeach
                </select>

                <button type="submit" class="px-5 py-2.5 rounded-full bg-smanda-green hover:bg-smanda-green-dark text-white text-xs font-bold uppercase tracking-wider transition">
                    Filter
                </button>
            </div>

            <p class="text-sm text-gray-500 dark:text-gray-400">
                Total {{ $siswaList->total() }} siswa aktif
            </p>
        </form>

        <div class="bg-white dark:bg-gray-800 rounded-[18px] border border-gray-100 dark:border-gray-700 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50 dark:bg-gray-900/50 text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-6 py-4">No</th>
                            <th class="px-6 py-4">NIS</th>
                            <th class="px-6 py-4">Nama Lengkap</th>
                            <th class="px-6 py-4">Kelas</th>
                            <th class="px-6 py-4">Angkatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse($siswaList as $index => $s)
                            <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-700/30">
                                <td class="px-6 py-3.5 text-gray-400 tabular-nums">{{ ($siswaList->firstItem() ?? 1) + $index }}</td>
                                <td class="px-6 py-3.5 tabular-nums text-gray-600 dark:text-gray-300">{{ $s->nis ?? '-' }}</td>
                                <td class="px-6 py-3.5 font-semibold text-gray-900 dark:text-white">{{ $s->nama_lengkap }}</td>
                                <td class="px-6 py-3.5">{{ $s->kelas }}</td>
                                <td class="px-6 py-3.5 tabular-nums text-gray-600 dark:text-gray-300">{{ $s->angkatan ?? $s->tahun_masuk ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-gray-400">Tidak ada data siswa aktif yang sesuai.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($siswaList->hasPages())
                <div class="p-4 border-t border-gray-100 dark:border-gray-700">
                    {{ $siswaList->links() }}
                </div>
            @endif
        </div>
    </section>
</div>
@endsection
