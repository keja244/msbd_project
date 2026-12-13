
@extends('survei.layout.utama')

@section('title', 'Dashboard Survei - SMAN 2 Medan')

@section('isi')

<section class="mb-8">
    <div class="text-blue-700 dark:text-blue-400 text-xs font-bold uppercase tracking-[0.15em] mb-2">
        Dashboard Survei
    </div>

    <h1 class="text-[1.75rem] sm:text-[2.25rem] font-extrabold leading-[1.15] mb-2 text-gray-900 dark:text-white">
        Ringkasan <span class="text-smanda-green-dark dark:text-smanda-yellow">Survei</span>
    </h1>

    <p class="text-sm text-gray-500 dark:text-gray-400">
        Selamat datang di dashboard pengelolaan survei.
    </p>
</section>

{{-- INFORMASI PERIODE --}}
<section class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm mb-6">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <h2 class="text-base font-bold text-gray-900 dark:text-white">Periode Survei Aktif</h2>
        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold {{ $periode ? 'bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark dark:text-smanda-green border border-emerald-200/80 dark:border-emerald-800/60' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300' }}">
            {{ $periode ? 'Aktif' : 'Belum Aktif' }}
        </span>
    </div>

    @if($periode)
        <div class="text-xl font-bold text-gray-900 dark:text-white mb-1.5">
            {{ $periode->judul_survei }}
        </div>

        <p class="text-sm text-gray-600 dark:text-gray-300">
            Tahun Ajaran {{ $periode->tahun_ajaran }}
            · Semester {{ $periode->semester }}
        </p>

        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
            {{ \Carbon\Carbon::parse($periode->tanggal_mulai)->format('d M Y') }}
            sampai
            {{ \Carbon\Carbon::parse($periode->tanggal_selesai)->format('d M Y') }}
        </p>
    @else
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Belum ada periode survei aktif.
        </p>
    @endif
</section>

{{-- RINGKASAN DATA --}}
<section class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-6">

    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm">
        <div class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">
            Pertanyaan Aktif
        </div>

        <div class="text-3xl sm:text-4xl font-extrabold text-gray-900 dark:text-white tabular-nums">
            {{ number_format($jumlahPertanyaan) }}
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm">
        <div class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">
            Total Partisipasi
        </div>

        <div class="text-3xl sm:text-4xl font-extrabold text-gray-900 dark:text-white tabular-nums">
            {{ number_format($jumlahPartisipasi) }}
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm">
        <div class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">
            Total Jawaban
        </div>

        <div class="text-3xl sm:text-4xl font-extrabold text-gray-900 dark:text-white tabular-nums">
            {{ number_format($jumlahJawaban) }}
        </div>
    </div>

</section>

@if($terScope)
    <p class="text-xs text-gray-500 dark:text-gray-400 mb-6">
        Angka di atas hanya menghitung pertanyaan, partisipasi, dan jawaban
        pada aspek yang menjadi tanggung jawab divisi Anda.
    </p>
@endif

{{-- RINGKASAN EKSEKUTIF: IKM dan nilai per aspek periode aktif --}}
@if($ringkasanEvaluasi)
<section class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm mb-6">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-2">
        <h2 class="text-lg font-extrabold text-gray-900 dark:text-white">Ringkasan Evaluasi</h2>
        <a href="{{ route('survei.dashboard.hasil') }}"
           class="text-xs font-bold uppercase tracking-wider text-smanda-green-dark dark:text-smanda-green hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green rounded">
            Analisis lengkap &rarr;
        </a>
    </div>

    <p class="text-xs text-gray-500 dark:text-gray-400 mb-5">
        Periode dianalisis: {{ $ringkasanEvaluasi['periode']->judul_survei }}
        ({{ \Carbon\Carbon::parse($ringkasanEvaluasi['periode']->tanggal_mulai)->format('d M Y') }}
        &ndash; {{ \Carbon\Carbon::parse($ringkasanEvaluasi['periode']->tanggal_selesai)->format('d M Y') }})
    </p>

    @if($ringkasanEvaluasi['ikm'] !== null)
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6 pb-6 border-b border-gray-200/80 dark:border-gray-700">
            <div class="rounded-lg bg-gray-50 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700 p-4">
                <div class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">IKM Periode Aktif</div>
                <div class="text-3xl font-extrabold text-gray-900 dark:text-white tabular-nums">
                    {{ number_format($ringkasanEvaluasi['ikm'], 2) }}
                </div>
            </div>

            <div class="rounded-lg bg-gray-50 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700 p-4">
                <div class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">Nilai Konversi</div>
                <div class="text-3xl font-extrabold text-gray-900 dark:text-white tabular-nums">
                    {{ number_format($ringkasanEvaluasi['konversi'], 2) }}
                </div>
                <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    Faktor {{ number_format($ringkasanEvaluasi['periode']->faktor_konversi, 2) }}
                </div>
            </div>

            <div class="rounded-lg bg-gray-50 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700 p-4">
                <div class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">Dibanding Periode Sebelumnya</div>
                @if($ringkasanEvaluasi['deltaIkm'] === null)
                    <div class="text-sm text-gray-500 dark:text-gray-400 font-semibold mt-2">Belum ada pembanding</div>
                @else
                    <div class="text-3xl font-extrabold tabular-nums @if($ringkasanEvaluasi['arahIkm'] === 'meningkat') text-smanda-green-dark dark:text-smanda-green @elseif($ringkasanEvaluasi['arahIkm'] === 'menurun') text-red-600 dark:text-red-400 @else text-gray-500 dark:text-gray-400 @endif">
                        @if($ringkasanEvaluasi['deltaIkm'] > 0)&#9650; +{{ number_format($ringkasanEvaluasi['deltaIkm'], 2) }}
                        @elseif($ringkasanEvaluasi['deltaIkm'] < 0)&#9660; {{ number_format($ringkasanEvaluasi['deltaIkm'], 2) }}
                        @else&#9679; 0,00
                        @endif
                    </div>
                    <div class="text-xs text-gray-500 dark:text-gray-400 mt-1 capitalize">
                        {{ $ringkasanEvaluasi['arahIkm'] }} &middot;
                        vs {{ $ringkasanEvaluasi['periodeSebelumnya']->tahun_ajaran }} S{{ $ringkasanEvaluasi['periodeSebelumnya']->semester }}
                    </div>
                @endif
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700">
                        <th class="px-4 py-3">Aspek</th>
                        <th class="px-4 py-3">Rata-rata</th>
                        <th class="px-4 py-3">Konversi</th>
                        <th class="px-4 py-3">Perubahan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                    @forelse($ringkasanEvaluasi['aspek'] as $a)
                        <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-700/30 transition-colors">
                            <td class="px-4 py-3.5 font-semibold text-gray-900 dark:text-gray-100">
                                {{ $a['nama'] }}
                                @if($a['bersama'])
                                    <span class="ml-1.5 text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300">Bersama</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-block min-w-[2.75rem] text-center px-2.5 py-1 rounded-md font-bold tabular-nums {{ \App\Support\DataHasil::warna($a['rata']) }}">
                                    {{ $a['rata'] !== null ? number_format($a['rata'], 2) : '—' }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 font-bold text-gray-800 dark:text-gray-200 tabular-nums">
                                {{ $a['konversi'] !== null ? number_format($a['konversi'], 2) : '—' }}
                            </td>
                            <td class="px-4 py-3.5 font-bold whitespace-nowrap tabular-nums">
                                @if($a['delta'] === null)
                                    <span class="text-gray-500 dark:text-gray-400 font-medium">Belum ada pembanding</span>
                                @elseif($a['delta'] > 0)
                                    <span class="text-smanda-green-dark dark:text-smanda-green">&#9650; +{{ number_format($a['delta'], 2) }}</span>
                                @elseif($a['delta'] < 0)
                                    <span class="text-red-600 dark:text-red-400">&#9660; {{ number_format($a['delta'], 2) }}</span>
                                @else
                                    <span class="text-gray-500 dark:text-gray-400">&#9679; 0,00</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                Belum ada data jawaban survei pada aspek Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @else
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Belum ada jawaban survei berskor pada periode ini, sehingga nilai evaluasi belum dapat dihitung.
        </p>
    @endif
</section>
@else
<section class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm mb-6">
    <h2 class="text-lg font-extrabold text-gray-900 dark:text-white mb-2">Ringkasan Evaluasi</h2>
    <p class="text-sm text-gray-500 dark:text-gray-400">
        Belum ada periode survei aktif untuk dianalisis. Aktifkan periode survei untuk melihat ringkasan nilai.
    </p>
</section>
@endif

{{-- INFORMASI BERDASARKAN ROLE --}}
<section class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm">

    <h2 class="text-lg font-extrabold mb-2">
        Informasi Pengelola
    </h2>

    @if($role === 'admin')
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Anda memiliki akses untuk mengelola periode survei, aspek, akun, dan seluruh konfigurasi survei.
        </p>

    @elseif($role === 'humas')
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Anda bertanggung jawab mengelola pertanyaan survei untuk divisi Humas.
        </p>

    @elseif($role === 'kurikulum')
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Anda bertanggung jawab mengelola pertanyaan survei untuk divisi Kurikulum.
        </p>

    @elseif($role === 'sarpras')
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Anda bertanggung jawab mengelola pertanyaan survei untuk divisi Sarpras.
        </p>

    @elseif($role === 'kesiswaan')
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Anda bertanggung jawab mengelola pertanyaan survei untuk divisi Kesiswaan.
        </p>

    @elseif($role === 'kepsek')
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Anda dapat memantau ringkasan hasil survei dan partisipasi responden.
        </p>
    @endif

</section>

@endsection
