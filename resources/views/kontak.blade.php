@extends('layouts.app')

@section('title', 'Hubungi Sekolah - SMA Negeri 2 Medan')

@section('content')
@php
    $topikAwal = request()->query('topik', 'umum');
@endphp
<div class="bg-[#f8f9fa] dark:bg-gray-900 text-[#2d3748] dark:text-gray-100 font-sans pt-[100px] sm:pt-[110px] pb-[80px] transition-colors duration-300">
    <section class="max-w-[1140px] mx-auto px-[24px]">
        <div class="text-center mb-10">
            <span class="text-xs font-bold tracking-[2px] text-smanda-green uppercase block mb-2">Layanan Informasi &amp; Alumni</span>
            <h1 class="text-[2.2rem] sm:text-[3rem] font-extrabold text-[#4a5568] dark:text-white leading-tight">
                Hubungi <span class="text-smanda-green">SMAN 2 Medan</span>
            </h1>
            <p class="max-w-[660px] mx-auto mt-3 text-[0.98rem] text-[#718096] dark:text-gray-400">
                @if($topikAwal === 'alumni')
                    Kirimkan permohonan pendataan atau pembaruan data alumni agar tercatat di Direktori Alumni SMA Negeri 2 Medan.
                @else
                    Hubungi pihak sekolah untuk informasi akademik, kesiswaan, maupun pembaruan data alumni.
                @endif
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Saluran Kontak Resmi -->
            <div class="lg:col-span-5 space-y-4">
                <div class="bg-white dark:bg-gray-800 rounded-[20px] p-6 sm:p-8 border border-gray-100 dark:border-gray-700 shadow-sm space-y-5">
                    <h2 class="text-lg font-extrabold text-gray-900 dark:text-white">Saluran Resmi Sekolah</h2>

                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </div>
                        <div>
                            <div class="text-xs font-bold uppercase text-gray-400">Alamat</div>
                            <p class="text-sm text-gray-700 dark:text-gray-300 mt-0.5">Jl. Karang Sari No. 435 Medan Polonia, Sumatera Utara</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                        </div>
                        <div>
                            <div class="text-xs font-bold uppercase text-gray-400">Telepon / WhatsApp Tata Usaha</div>
                            <a href="https://wa.me/6285194613640" target="_blank" rel="noopener noreferrer" class="text-sm font-semibold text-smanda-green hover:underline mt-0.5 inline-block">
                                +62 851-9461-3640
                            </a>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        </div>
                        <div>
                            <div class="text-xs font-bold uppercase text-gray-400">Email Resmi</div>
                            <a href="mailto:info@sman2medan.sch.id" class="text-sm font-semibold text-smanda-green hover:underline mt-0.5 inline-block">
                                info@sman2medan.sch.id
                            </a>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-700 text-xs text-gray-500">
                        Jam Layanan Tata Usaha: Senin–Jumat, 07.30 – 15.00 WIB.
                    </div>
                </div>
            </div>

            <!-- Form Pesan / Pengajuan Data Alumni -->
            <div class="lg:col-span-7 bg-white dark:bg-gray-800 rounded-[20px] p-6 sm:p-8 border border-gray-100 dark:border-gray-700 shadow-sm">
                <h2 class="text-lg font-extrabold text-gray-900 dark:text-white mb-4">
                    {{ $topikAwal === 'alumni' ? 'Form Pengajuan / Pembaruan Data Alumni' : 'Kirim Pesan ke Sekolah' }}
                </h2>

                @if (session('success'))
                    <div class="mb-5 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-sm font-medium">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 p-4 rounded-xl bg-red-50 dark:bg-red-900/30 border border-red-200 text-red-700 dark:text-red-300 text-sm">
                        <ul class="list-disc pl-5 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('kontak.kirim') }}" class="space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="nama" class="block text-xs font-bold uppercase text-gray-500 mb-1">Nama Lengkap *</label>
                            <input id="nama" type="text" name="nama" required value="{{ old('nama') }}"
                                   class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-[#f8f9fa] dark:bg-gray-900/60 text-sm px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-smanda-green">
                        </div>
                        <div>
                            <label for="kontak" class="block text-xs font-bold uppercase text-gray-500 mb-1">Email / No. WhatsApp *</label>
                            <input id="kontak" type="text" name="kontak" required value="{{ old('kontak') }}"
                                   class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-[#f8f9fa] dark:bg-gray-900/60 text-sm px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-smanda-green">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="topik" class="block text-xs font-bold uppercase text-gray-500 mb-1">Keperluan *</label>
                            <select id="topik" name="topik" required
                                    class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-[#f8f9fa] dark:bg-gray-900/60 text-sm px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-smanda-green">
                                <option value="alumni" @selected(old('topik', $topikAwal) === 'alumni')>Pendataan / Koreksi Data Alumni</option>
                                <option value="umum" @selected(old('topik', $topikAwal) === 'umum')>Informasi Sekolah Umum</option>
                                <option value="ppdb" @selected(old('topik', $topikAwal) === 'ppdb')>SPMB / Penerimaan Siswa Baru</option>
                            </select>
                        </div>
                        <div>
                            <label for="angkatan" class="block text-xs font-bold uppercase text-gray-500 mb-1">Tahun Lulus / Angkatan (Jika Alumni)</label>
                            <input id="angkatan" type="text" name="angkatan" value="{{ old('angkatan') }}" placeholder="Contoh: 2024"
                                   class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-[#f8f9fa] dark:bg-gray-900/60 text-sm px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-smanda-green">
                        </div>
                    </div>

                    <div>
                        <label for="pesan" class="block text-xs font-bold uppercase text-gray-500 mb-1">Pesan / Detail Data *</label>
                        <textarea id="pesan" name="pesan" rows="4" required placeholder="Tuliskan nama lengkap, NISN/kelas terakhir (jika alumni), atau pertanyaan Anda..."
                                  class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-[#f8f9fa] dark:bg-gray-900/60 text-sm px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-smanda-green">{{ old('pesan') }}</textarea>
                    </div>

                    <div class="flex items-center justify-between gap-3 pt-2">
                        <a href="{{ route('alumni') }}" class="text-xs font-bold text-gray-500 hover:text-smanda-green">
                            &larr; Kembali ke Direktori Alumni
                        </a>
                        <button type="submit" class="px-6 py-2.5 rounded-full bg-smanda-green hover:bg-smanda-green-dark text-white text-xs font-bold uppercase tracking-wider transition shadow-sm">
                            Kirim Permohonan &rarr;
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>
</div>
@endsection
