@extends('layouts.app')

@section('title', 'Direktori Siswa - SMA Negeri 2 Medan')

@section('content')
<div class="bg-[#f8f9fa] dark:bg-gray-900 text-[#2d3748] dark:text-gray-100 font-sans pt-[100px] pb-[80px] transition-colors duration-300">
    <section class="max-w-[1280px] mx-auto px-[24px]">
        <div class="text-center mb-10">
            <span class="text-xs font-bold tracking-[2px] text-smanda-green uppercase block mb-2">Direktori Akademik</span>
            <h1 class="text-[2.2rem] sm:text-[3rem] font-extrabold text-[#4a5568] dark:text-white leading-tight">
                Direktori <span class="text-smanda-green">Siswa</span>
            </h1>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-[18px] border border-gray-100 dark:border-gray-700 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50 dark:bg-gray-900/50 text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-6 py-4">No</th>
                            <th class="px-6 py-4">NISN</th>
                            <th class="px-6 py-4">Nama Lengkap</th>
                            <th class="px-6 py-4">Kelas</th>
                            <th class="px-6 py-4">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse($siswaList as $index => $s)
                            <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-700/30">
                                <td class="px-6 py-3.5 text-gray-400 tabular-nums">{{ $index + 1 }}</td>
                                <td class="px-6 py-3.5 tabular-nums text-gray-600 dark:text-gray-300">{{ $s->nisn }}</td>
                                <td class="px-6 py-3.5 font-semibold text-gray-900 dark:text-white">{{ $s->nama_lengkap }}</td>
                                <td class="px-6 py-3.5">{{ $s->kelas }}</td>
                                <td class="px-6 py-3.5">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $s->status === 'Aktif' ? 'bg-emerald-50 text-smanda-green' : 'bg-gray-100 text-gray-600' }}">{{ $s->status }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-gray-400">Belum ada data siswa yang tersedia.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
@endsection
