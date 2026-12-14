@extends('survei.layout.utama')

@section('title', 'Kelola SNPMB & Pengumuman - SMAN 2 Medan')

@section('isi')
<section class="mb-6">
    <div class="text-smanda-green-dark dark:text-smanda-green text-xs font-bold uppercase tracking-[0.15em] mb-1">Manajemen Kurikulum</div>
    <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white">
        Kelola <span class="text-smanda-green-dark dark:text-smanda-yellow">SNPMB / SPMB</span>
    </h1>
    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
        Kelola informasi SPMB, Penerimaan Siswa Baru, dan Pengumuman Siswa &amp; Kelulusan (termasuk jadwal buka ala SNBP).
    </p>
</section>

@if (session('success'))
    <div class="mb-5 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 text-emerald-700 dark:text-emerald-300 text-sm">{{ session('success') }}</div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    @foreach($halamanKunci as $kunci => $label)
        @php
            $konten = $halamanMap[$kunci] ?? null;
            $meta = ($konten && $konten->metadata) ? json_decode($konten->metadata, true) : [];
        @endphp
        <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 shadow-sm">
            <h2 class="text-base font-extrabold text-gray-900 dark:text-white mb-3">{{ $label }}</h2>
            <form method="POST" action="{{ route('survei.dashboard.konten.snpmb.update', $kunci) }}" class="space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Judul *</label>
                    <input type="text" name="judul" required value="{{ $konten->judul ?? $label }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Subjudul</label>
                    <input type="text" name="subjudul" value="{{ $konten->subjudul ?? '' }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                </div>
                @if($kunci === 'pengumuman_siswa')
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Waktu Buka Pengumuman (WIB)</label>
                        <input type="datetime-local" name="waktu_pengumuman"
                               value="{{ isset($meta['waktu_pengumuman']) ? str_replace(' ', 'T', substr($meta['waktu_pengumuman'], 0, 16)) : '2026-06-25T15:00' }}"
                               class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                    </div>
                @endif
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Isi Halaman *</label>
                    <textarea name="isi" rows="4" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">{{ $konten->isi ?? '' }}</textarea>
                </div>
                <button type="submit" class="px-4 py-2 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-xs font-bold">
                    Simpan {{ $label }}
                </button>
            </form>
        </div>
    @endforeach
</div>
@endsection
