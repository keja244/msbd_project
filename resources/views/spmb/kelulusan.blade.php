@extends('layouts.app')

@section('title', 'Pengumuman Penerimaan & Kelulusan - SMA Negeri 2 Medan')

@section('content')
<div class="bg-[#f8f9fa] dark:bg-gray-900 text-[#2d3748] dark:text-gray-100 font-sans pt-[105px] pb-[80px] transition-colors duration-300">
    <section class="max-w-[960px] mx-auto px-[24px]">
        <div class="bg-white dark:bg-gray-800 rounded-[24px] p-[28px] sm:p-[48px] border border-gray-100 dark:border-gray-700 shadow-sm">
            <div class="text-center mb-8">
                <span class="inline-block px-3.5 py-1 rounded-full text-xs font-bold uppercase tracking-wider {{ $sudahDibuka ? 'bg-emerald-100 text-smanda-green-dark dark:bg-emerald-900/40 dark:text-smanda-green' : 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' }} mb-3">
                    {{ $sudahDibuka ? 'Pengumuman Resmi Dibuka' : 'Menunggu Jadwal Pengumuman' }}
                </span>
                <h1 class="text-[2rem] sm:text-[2.6rem] font-extrabold text-[#2d3748] dark:text-white leading-tight mb-2">
                    {{ $konten->judul ?? 'Pengumuman Penerimaan & Kelulusan' }}
                </h1>
                @if($konten && $konten->subjudul)
                    <p class="text-[1rem] text-[#718096] dark:text-gray-300">{{ $konten->subjudul }}</p>
                @endif
            </div>

            @if(!$sudahDibuka)
                <!-- Hitung Mundur Ala SNBP -->
                <div class="rounded-[20px] bg-gradient-to-br from-emerald-900 via-emerald-800 to-teal-900 text-white p-6 sm:p-10 text-center shadow-lg">
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-emerald-200 mb-2">
                        Pengumuman Akan Dibuka Pada
                    </p>
                    <p class="text-lg sm:text-xl font-extrabold mb-6">
                        {{ $waktuBuka->locale('id')->translatedFormat('l, d F Y • H:i') }} WIB
                    </p>

                    <div id="snbp-countdown" data-target="{{ $waktuBuka->toIso8601String() }}" class="grid grid-cols-4 gap-3 max-w-[460px] mx-auto mb-6">
                        <div class="bg-white/10 backdrop-blur rounded-xl p-3">
                            <div id="cd-hari" class="text-2xl sm:text-3xl font-extrabold tabular-nums">00</div>
                            <div class="text-[11px] uppercase tracking-wider text-emerald-200 mt-1">Hari</div>
                        </div>
                        <div class="bg-white/10 backdrop-blur rounded-xl p-3">
                            <div id="cd-jam" class="text-2xl sm:text-3xl font-extrabold tabular-nums">00</div>
                            <div class="text-[11px] uppercase tracking-wider text-emerald-200 mt-1">Jam</div>
                        </div>
                        <div class="bg-white/10 backdrop-blur rounded-xl p-3">
                            <div id="cd-menit" class="text-2xl sm:text-3xl font-extrabold tabular-nums">00</div>
                            <div class="text-[11px] uppercase tracking-wider text-emerald-200 mt-1">Menit</div>
                        </div>
                        <div class="bg-white/10 backdrop-blur rounded-xl p-3">
                            <div id="cd-detik" class="text-2xl sm:text-3xl font-extrabold tabular-nums">00</div>
                            <div class="text-[11px] uppercase tracking-wider text-emerald-200 mt-1">Detik</div>
                        </div>
                    </div>

                    <p class="text-xs text-emerald-100/80 max-w-md mx-auto">
                        Detail hasil pengumuman hanya dapat diakses setelah waktu resmi pengumuman tiba. Halaman akan memuat ulang otomatis saat waktu tercapai.
                    </p>
                </div>
            @else
                <!-- Detail Pengumuman Resmi (Terbuka Setelah Waktu Pengumuman) -->
                <div class="p-6 rounded-2xl bg-emerald-50/70 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 mb-6">
                    <div class="text-xs font-bold uppercase tracking-wider text-smanda-green mb-2">
                        Dibuka Sejak {{ $waktuBuka->locale('id')->translatedFormat('d F Y H:i') }} WIB
                    </div>
                    <div class="prose dark:prose-invert max-w-none text-[#4a5568] dark:text-gray-200 leading-relaxed">
                        {!! $konten->isi ?? '<p>Pengumuman resmi penerimaan dan kelulusan SMA Negeri 2 Medan telah dibuka.</p>' !!}
                    </div>
                </div>
            @endif
        </div>
    </section>
</div>
@endsection

@if(!$sudahDibuka)
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var wrap = document.getElementById('snbp-countdown');
        if (!wrap) return;
        var target = new Date(wrap.dataset.target).getTime();

        function pad(n) { return String(Math.max(0, n)).padStart(2, '0'); }

        function tick() {
            var diff = target - Date.now();
            if (diff <= 0) {
                window.location.reload();
                return;
            }
            var d = Math.floor(diff / 86400000);
            var h = Math.floor((diff % 86400000) / 3600000);
            var m = Math.floor((diff % 3600000) / 60000);
            var s = Math.floor((diff % 60000) / 1000);

            document.getElementById('cd-hari').textContent = pad(d);
            document.getElementById('cd-jam').textContent = pad(h);
            document.getElementById('cd-menit').textContent = pad(m);
            document.getElementById('cd-detik').textContent = pad(s);
        }

        tick();
        setInterval(tick, 1000);
    });
</script>
@endpush
@endif
