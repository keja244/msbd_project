@extends('layouts.app')

@section('title', 'QR Code Survei Kepuasan - SMAN 2 Medan')

@section('content')
@php
    $targetUrl = route('survei.welcome');
@endphp
<div class="bg-[#f8f9fa] dark:bg-gray-900 min-h-screen pt-[110px] pb-[80px] text-[#2d3748] dark:text-gray-100">
    <div class="max-w-xl mx-auto px-4">
        <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-2xl shadow-sm p-6 sm:p-8 text-center">
            <span class="inline-block px-3 py-1 rounded-full bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green text-xs font-bold uppercase tracking-wider mb-3">
                Akses Cepat Survei
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white mb-2">
                Scan QR Code Survei
            </h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-6">
                Arahkan kamera ponsel Anda ke kode QR di bawah ini untuk langsung membuka halaman Survei Kepuasan SMA Negeri 2 Medan.
            </p>

            <div class="inline-flex flex-col items-center justify-center p-5 rounded-2xl bg-white border-2 border-smanda-green/30 shadow-inner mb-5">
                <div id="sv-qr-container" class="w-56 h-56 flex items-center justify-center"></div>
                <span class="mt-3 text-xs font-bold text-gray-700 tracking-wide">SMAN 2 MEDAN • SURVEI IKM</span>
            </div>

            <div class="bg-gray-50 dark:bg-gray-900/50 border border-gray-200 dark:border-gray-700 rounded-xl p-3 mb-5 flex items-center justify-between gap-2 text-left">
                <input id="sv-qr-url" type="text" readonly value="{{ $targetUrl }}"
                       class="w-full bg-transparent text-xs text-gray-600 dark:text-gray-300 font-mono focus:outline-none">
                <button type="button" onclick="navigator.clipboard?.writeText(document.getElementById('sv-qr-url').value); this.textContent='Tersalin!'; setTimeout(() => this.textContent='Salin', 1500);"
                        class="px-3 py-1.5 rounded-lg bg-smanda-green-dark text-white text-xs font-bold shrink-0 hover:bg-smanda-green">
                    Salin
                </button>
            </div>

            <div class="flex flex-wrap justify-center gap-3">
                <a href="{{ $targetUrl }}"
                   class="px-5 py-2.5 rounded-xl bg-smanda-green-dark hover:bg-smanda-green text-white text-sm font-bold shadow-sm transition-colors">
                    Buka Halaman Survei &rarr;
                </a>
                <button type="button" onclick="window.print()"
                        class="px-5 py-2.5 rounded-xl border border-gray-300 dark:border-gray-600 text-sm font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">
                    Cetak QR
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js" defer></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var el = document.getElementById('sv-qr-container');
        var url = @json($targetUrl);
        if (typeof window.qrcode === 'function' && el) {
            var qr = window.qrcode(0, 'M');
            qr.addData(url);
            qr.make();
            el.innerHTML = qr.createSvgTag({ scalable: true, margin: 2 });
            var svg = el.querySelector('svg');
            if (svg) {
                svg.setAttribute('class', 'w-full h-full');
            }
        } else if (el) {
            el.innerHTML = '<a href="' + url + '" class="text-sm font-bold text-smanda-green underline">Buka Survei: ' + url + '</a>';
        }
    });
</script>
@endsection
