@extends('layouts.app')

@section('title', 'Kontak & Contact Person Sekolah')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    {{-- Header Halaman --}}
    <div class="text-center max-w-3xl mx-auto mb-10">
        <span class="inline-block px-3 py-1 text-xs font-semibold tracking-wider uppercase rounded-full bg-blue-100 text-blue-700 mb-3">
            Layanan Informasi & Komunikasi
        </span>
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-3">
            Hubungi Kami & Daftar Contact Person
        </h1>
        <p class="text-gray-600 text-base">
            Silakan hubungi narahubung (contact person) sesuai bidang keperluan Anda untuk mendapatkan pelayanan informasi yang cepat dan tepat.
        </p>
    </div>

    {{-- Informasi Kontak Utama Sekolah --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 flex items-start gap-4">
            <div class="w-11 h-11 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center shrink-0 font-bold">
                📍
            </div>
            <div>
                <h2 class="font-semibold text-gray-900 mb-1">Alamat Sekolah</h2>
                <p class="text-sm text-gray-600 leading-relaxed">{{ $infoSekolah['alamat'] }}</p>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 flex items-start gap-4">
            <div class="w-11 h-11 rounded-lg bg-green-100 text-green-600 flex items-center justify-center shrink-0 font-bold">
                ☎️
            </div>
            <div>
                <h2 class="font-semibold text-gray-900 mb-1">Telepon & Email Resmi</h2>
                <p class="text-sm text-gray-600">Telp: {{ $infoSekolah['telepon'] }}</p>
                <p class="text-sm text-gray-600">Email: {{ $infoSekolah['email'] }}</p>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 flex items-start gap-4">
            <div class="w-11 h-11 rounded-lg bg-yellow-100 text-yellow-600 flex items-center justify-center shrink-0 font-bold">
                🕒
            </div>
            <div>
                <h2 class="font-semibold text-gray-900 mb-1">Jam Operasional</h2>
                <p class="text-sm text-gray-600 leading-relaxed">{{ $infoSekolah['jam_operasional'] }}</p>
            </div>
        </div>
    </div>

    {{-- Daftar Semua Contact Person --}}
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Daftar Contact Person per Bidang</h2>
            <p class="text-sm text-gray-600">Pilih bidang layanan di bawah ini untuk menghubungi penanggung jawab secara langsung.</p>
        </div>
        <span class="text-sm font-medium text-gray-500">
            Total {{ count($contactPersons) }} Narahubung Aktif
        </span>
    </div>

    @php
        $badgeStyles = [
            'blue' => 'bg-blue-100 text-blue-800 border-blue-200',
            'green' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'yellow' => 'bg-amber-100 text-amber-800 border-amber-200',
            'red' => 'bg-rose-100 text-rose-800 border-rose-200',
        ];
        $borderTopStyles = [
            'blue' => 'border-t-4 border-t-blue-500',
            'green' => 'border-t-4 border-t-emerald-500',
            'yellow' => 'border-t-4 border-t-amber-500',
            'red' => 'border-t-4 border-t-rose-500',
        ];
    @endphp

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach ($contactPersons as $cp)
            @php
                $badge = $badgeStyles[$cp['warna']] ?? $badgeStyles['blue'];
                $topBorder = $borderTopStyles[$cp['warna']] ?? $borderTopStyles['blue'];
                $pesanWa = urlencode("Halo {$cp['nama']}, saya ingin bertanya terkait layanan {$cp['bagian']}.");
            @endphp

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 {{ $topBorder }} p-6 flex flex-col justify-between hover:shadow-md transition">
                <div>
                    <span class="inline-block px-3 py-1 text-xs font-semibold rounded-full border {{ $badge }} mb-4">
                        {{ $cp['bagian'] }}
                    </span>

                    <h3 class="text-lg font-bold text-gray-900">{{ $cp['nama'] }}</h3>
                    <p class="text-sm text-gray-500 mb-4">{{ $cp['jabatan'] }}</p>

                    <div class="space-y-2 text-sm text-gray-700 border-t border-gray-100 pt-4">
                        <div class="flex items-center justify-between">
                            <span class="text-gray-500">Telepon / WA:</span>
                            <span class="font-medium text-gray-900">{{ $cp['telepon'] }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-500">Email:</span>
                            <a href="mailto:{{ $cp['email'] }}" class="font-medium text-blue-600 hover:underline">
                                {{ $cp['email'] }}
                            </a>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-500">Jam Layanan:</span>
                            <span class="font-medium text-gray-800">{{ $cp['jam_layanan'] }}</span>
                        </div>
                    </div>
                </div>

                <div class="mt-6 pt-4 border-t border-gray-100 flex items-center gap-2">
                    <a href="https://wa.me/{{ $cp['whatsapp'] }}?text={{ $pesanWa }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="flex-1 inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition">
                        Chat WhatsApp
                    </a>
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $cp['telepon']) }}"
                       class="inline-flex items-center justify-center px-3.5 py-2.5 rounded-lg border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm font-medium transition">
                        Telepon
                    </a>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection