@extends('layouts.app')

@section('title', 'Pengumuman Kelulusan - SMA Negeri 2 Medan')

@section('content')
<div class="bg-[#f8f9fa] dark:bg-gray-900 text-[#2d3748] dark:text-gray-100 font-sans pt-[112px] sm:pt-[124px] pb-[80px] transition-colors duration-300 min-h-screen">
    <section class="max-w-[960px] mx-auto px-4 sm:px-[24px]">
        <div class="bg-white dark:bg-gray-800 rounded-[24px] p-6 sm:p-[48px] border border-gray-100 dark:border-gray-700 shadow-sm">
            <div class="text-center mb-8">
                <span class="inline-block px-3.5 py-1 rounded-full text-xs font-bold uppercase tracking-wider {{ !$jadwalAktif ? 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' : ($sudahDibuka ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300') }} mb-3">
                    @if(!$jadwalAktif)
                        Informasi Kelulusan
                    @elseif($sudahDibuka)
                        Pengumuman Resmi Dibuka
                    @else
                        Menunggu Jadwal Pengumuman
                    @endif
                </span>
                <h1 class="text-2xl sm:text-4xl font-extrabold text-[#2d3748] dark:text-white leading-tight mb-2">
                    {{ $konten->judul ?? 'Pengumuman Kelulusan Siswa' }}
                </h1>
                @if($konten && $konten->subjudul)
                    <p class="text-sm sm:text-base text-[#718096] dark:text-gray-300">{{ $konten->subjudul }}</p>
                @endif
            </div>

            @if(!$jadwalAktif || !$waktuBuka)
                <!-- Kondisi 1: Jadwal Belum Di-set -->
                <div class="rounded-[20px] bg-gray-50 dark:bg-gray-900/50 border border-gray-200 dark:border-gray-700 p-8 sm:p-10 text-center">
                    <div class="w-14 h-14 rounded-full bg-amber-100 dark:bg-amber-900/40 text-amber-600 dark:text-amber-300 flex items-center justify-center mx-auto mb-4">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-gray-900 dark:text-white mb-2">
                        Belum Masuk ke Waktu Pendaftaran dan Pengumuman Kelulusan
                    </h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400 max-w-md mx-auto">
                        Jadwal resmi pengumuman kelulusan SMA Negeri 2 Medan belum ditetapkan oleh panitia. Silakan pantau kembali halaman ini secara berkala.
                    </p>
                </div>

            @elseif(!$sudahDibuka)
                <!-- Kondisi 2: Live Countdown Timer -->
                <div class="rounded-[20px] bg-gradient-to-br from-emerald-900 via-emerald-800 to-teal-900 text-white p-6 sm:p-10 text-center shadow-lg">
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-emerald-200 mb-2">
                        Pengumuman Akan Dibuka Pada
                    </p>
                    <p class="text-base sm:text-xl font-extrabold mb-6">
                        {{ $waktuBuka->locale('id')->translatedFormat('l, d F Y • H:i') }} WIB
                    </p>

                    <div id="snbp-countdown" data-target="{{ $waktuBuka->toIso8601String() }}" class="grid grid-cols-4 gap-2.5 sm:gap-3 max-w-[460px] mx-auto mb-6">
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
                        Formulir pengecekan kelulusan akan terbuka secara otomatis setelah hitung mundur selesai.
                    </p>
                </div>

            @else
                <!-- Kondisi 3: Pengumuman Dibuka (Form Nama & NISN) -->
                <div class="p-5 sm:p-6 rounded-2xl bg-gray-50 dark:bg-gray-900/50 border border-gray-200 dark:border-gray-700 mb-6">
                    <div class="text-xs font-bold uppercase tracking-wider text-smanda-green mb-1">
                        Dibuka Sejak {{ $waktuBuka->locale('id')->translatedFormat('d F Y H:i') }} WIB
                    </div>
                    <p class="text-sm text-gray-600 dark:text-gray-300">
                        {{ $konten->isi ?? 'Masukkan Nama Lengkap dan NISN Anda sesuai data sekolah untuk melihat hasil kelulusan.' }}
                    </p>
                </div>

                @if ($errors->any())
                    <div class="mb-5 p-4 rounded-xl bg-red-50 dark:bg-red-900/30 border border-red-200 text-red-700 dark:text-red-300 text-sm">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('kelulusan.cek') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 mb-8">
                    @csrf
                    <div class="sm:col-span-5">
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Nama Lengkap *</label>
                        <input type="text" name="nama" required value="{{ old('nama', $inputNama) }}" placeholder="Contoh: Andi Pratama"
                               class="w-full rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-sm px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div class="sm:col-span-4">
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">NISN *</label>
                        <input type="text" name="nisn" required value="{{ old('nisn', $inputNisn) }}" placeholder="Contoh: 0081234567"
                               class="w-full rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-sm px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div class="sm:col-span-3 flex items-end">
                        <button type="submit" class="w-full py-3 px-5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold transition-colors shadow-sm">
                            Cek Kelulusan
                        </button>
                    </div>
                </form>

                @if($sudahDicek)
                    @if($hasil && $hasil->status_lulus === 'Lulus')
                        <!-- Kartu Biru: Lulus -->
                        <div class="rounded-[20px] bg-gradient-to-br from-blue-600 via-blue-700 to-indigo-800 text-white p-6 sm:p-8 shadow-xl">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-5 border-b border-white/20">
                                <div>
                                    <span class="inline-block px-3 py-1 rounded-full bg-white/20 text-[11px] font-bold uppercase tracking-wider mb-2">
                                        Hasil Kelulusan Resmi
                                    </span>
                                    <h2 class="text-xl sm:text-2xl font-extrabold">
                                        Selamat! Anda Dinyatakan Lulus
                                    </h2>
                                </div>
                                <a href="{{ route('kelulusan.pdf', ['nisn' => $hasil->nisn, 'nama' => $hasil->nama]) }}"
                                   class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-white text-blue-700 hover:bg-blue-50 text-xs font-extrabold uppercase tracking-wider transition-colors shadow-sm shrink-0">
                                    &darr; Export PDF
                                </a>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-5 text-sm">
                                <div>
                                    <div class="text-xs text-blue-200 uppercase font-semibold">Nama Lengkap</div>
                                    <div class="font-bold text-base mt-0.5">{{ $hasil->nama }}</div>
                                </div>
                                <div>
                                    <div class="text-xs text-blue-200 uppercase font-semibold">NISN</div>
                                    <div class="font-bold text-base tabular-nums mt-0.5">{{ $hasil->nisn }}</div>
                                </div>
                                @if($hasil->kelas_jurusan)
                                    <div>
                                        <div class="text-xs text-blue-200 uppercase font-semibold">Kelas / Jurusan</div>
                                        <div class="font-bold mt-0.5">{{ $hasil->kelas_jurusan }}</div>
                                    </div>
                                @endif
                                @if($hasil->nomor_surat)
                                    <div>
                                        <div class="text-xs text-blue-200 uppercase font-semibold">Nomor Surat</div>
                                        <div class="font-bold mt-0.5">{{ $hasil->nomor_surat }}</div>
                                    </div>
                                @endif
                                @if($hasil->keterangan)
                                    <div class="sm:col-span-2">
                                        <div class="text-xs text-blue-200 uppercase font-semibold">Keterangan</div>
                                        <div class="mt-0.5 text-blue-50">{{ $hasil->keterangan }}</div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @else
                        <!-- Pemberitahuan Sopan: Tidak Lulus / Tidak Ditemukan -->
                        <div class="rounded-[20px] bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 p-6 sm:p-8 text-center">
                            <h2 class="text-lg sm:text-xl font-extrabold text-red-800 dark:text-red-300 mb-2">
                                Maaf, Anda belum lulus.
                            </h2>
                            <p class="text-sm text-red-700/80 dark:text-red-200/80 max-w-md mx-auto">
                                Data dengan Nama dan NISN tersebut tidak ditemukan atau belum memenuhi kriteria kelulusan. Silakan hubungi pihak sekolah / Tata Usaha jika terdapat kekeliruan data.
                            </p>
                        </div>
                    @endif
                @endif
            @endif
        </div>
    </section>
</div>
@endsection

@if($jadwalAktif && $waktuBuka && !$sudahDibuka)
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
