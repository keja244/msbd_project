@extends('layouts.app')

@section('title', 'Profil OSIS - SMAN 2 Medan')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-28 sm:pt-32 pb-14">
    {{-- Header Halaman --}}
    <div class="text-center max-w-3xl mx-auto mb-10">
        <span class="inline-block px-3.5 py-1 text-xs font-semibold tracking-wider uppercase rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300 mb-3">
            Organisasi Siswa Intra Sekolah
        </span>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-900 dark:text-white mb-3">
            {{ $periodeOsis['nama_organisasi'] }}
        </h1>
        <p class="text-sm sm:text-base text-gray-600 dark:text-gray-300">
            {{ $periodeOsis['periode'] }} &bull; {{ $periodeOsis['tagline'] }}
        </p>
    </div>

    {{-- Ringkasan Info Utama --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-12">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-1">Guru Pembina OSIS</p>
            <p class="text-lg font-bold text-gray-900 dark:text-white">{{ $periodeOsis['pembina'] }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-1">Ketua OSIS</p>
            <p class="text-lg font-bold text-gray-900 dark:text-white">{{ $periodeOsis['ketua_umum'] }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-1">Wakil Ketua OSIS</p>
            <p class="text-lg font-bold text-gray-900 dark:text-white">{{ $periodeOsis['wakil_ketua'] }}</p>
        </div>
    </div>

    {{-- Struktur Pengurus Inti --}}
    <div class="mb-12">
        <div class="mb-5">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Pengurus Inti</h2>
            <p class="text-sm text-gray-600 dark:text-gray-400">Susunan pimpinan harian yang mengoordinasikan seluruh program kerja OSIS.</p>
        </div>

        @php
            $intBadgeStyles = [
                'blue' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300',
                'green' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
                'yellow' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
                'red' => 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300',
            ];
        @endphp

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @foreach ($pengurusInti as $inti)
                @php
                    $badgeClass = $intBadgeStyles[$inti['badge']] ?? $intBadgeStyles['blue'];
                @endphp
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                    <span class="inline-block px-3 py-1 text-xs font-semibold rounded-full {{ $badgeClass }} mb-3">
                        {{ $inti['jabatan'] }}
                    </span>
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white">{{ $inti['nama'] }}</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Kelas {{ $inti['kelas'] }}</p>
                </div>
            @endforeach
        </div>
    </div>

    {{-- SATU DROPDOWN OSIS UNTUK PILIH DIVISI / SEKBID --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 sm:p-8">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-6 border-b border-gray-100 dark:border-gray-700">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Divisi / Seksi Bidang OSIS</h2>
                <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                    Pilih salah satu bidang pada dropdown di bawah untuk melihat koordinator, fokus tugas, dan program kerja.
                </p>
            </div>

            <div class="w-full lg:w-96">
                <label for="osis-divisi-dropdown" class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">
                    Pilih Divisi / Sekbid OSIS
                </label>
                <select id="osis-divisi-dropdown"
                        class="w-full rounded-xl border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white px-4 py-3 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    @foreach ($divisiOsis as $index => $divisi)
                        <option value="{{ $divisi['id'] }}" {{ $index === 0 ? 'selected' : '' }}>
                            {{ $divisi['kode'] }} — {{ $divisi['nama'] }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Konten Detail Divisi Terpilih --}}
        <div class="pt-6">
            @foreach ($divisiOsis as $index => $divisi)
                <div id="panel-{{ $divisi['id'] }}"
                     class="osis-divisi-panel {{ $index === 0 ? '' : 'hidden' }}">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">
                                {{ $divisi['kode'] }}
                            </span>
                            <h3 class="text-xl font-bold text-gray-900 dark:text-white">
                                {{ $divisi['nama'] }}
                            </h3>
                        </div>
                        <span class="inline-flex items-center px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200">
                            Koordinator: {{ $divisi['koordinator'] }}
                        </span>
                    </div>

                    <p class="text-sm sm:text-base text-gray-600 dark:text-gray-300 leading-relaxed mb-6">
                        {{ $divisi['deskripsi'] }}
                    </p>

                    <div>
                        <h4 class="text-sm font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-3">
                            Program Kerja Unggulan
                        </h4>
                        <ul class="space-y-2.5">
                            @foreach ($divisi['program_kerja'] as $proker)
                                <li class="flex items-start gap-2.5 text-sm text-gray-700 dark:text-gray-200 bg-gray-50 dark:bg-gray-700/60 rounded-xl px-4 py-3">
                                    <span class="text-emerald-600 dark:text-emerald-400 font-bold">&#10003;</span>
                                    <span>{{ $proker }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const dropdown = document.getElementById('osis-divisi-dropdown');
        const panels = document.querySelectorAll('.osis-divisi-panel');

        if (!dropdown || panels.length === 0) return;

        function tampilkanDivisi(targetId) {
            panels.forEach(function (panel) {
                if (panel.id === 'panel-' + targetId) {
                    panel.classList.remove('hidden');
                } else {
                    panel.classList.add('hidden');
                }
            });
        }

        dropdown.addEventListener('change', function () {
            tampilkanDivisi(this.value);
        });
    });
</script>
@endpush