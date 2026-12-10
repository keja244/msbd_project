@extends('survei.layout.app')

@section('title', 'Periksa Jawaban - SMAN 2 Medan')

@section('sv-konten')
<div class="max-w-3xl mx-auto pb-10">
    @php
        $jumlahBagian = count($bagianNavigasi);
        $jumlahLengkap = count(array_filter($statusBagian ?? []));
        $semuaBagianLengkap = $jumlahBagian > 0 && $jumlahLengkap === $jumlahBagian;
    @endphp

    <section class="mb-6">
        <div class="text-blue-700 dark:text-blue-400 text-xs font-bold uppercase tracking-[0.15em] mb-2">
            Survei Kepuasan
        </div>
        <h1 class="text-[1.75rem] sm:text-[2.25rem] font-extrabold leading-[1.15] text-gray-900 dark:text-white">
            Periksa jawaban
        </h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1.5">
            Responden: {{ $namaKategori }}
        </p>
    </section>

    @if($errors->any())
        <div class="bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 rounded-xl px-4 py-3 text-sm mb-6" role="alert">
            <p class="font-bold">Periksa kembali jawaban sebelum mengirim survei.</p>
            <ul class="mt-1.5 list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($surveiId && !$semuaBagianLengkap)
        <div class="mb-6 rounded-xl border border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-900/30 px-4 py-3 text-sm text-amber-800 dark:text-amber-200" role="status">
            Masih ada pertanyaan wajib yang belum dijawab ({{ $jumlahLengkap }} dari {{ $jumlahBagian }} bagian lengkap). Lengkapi bagian yang bertanda belum dijawab sebelum mengirim survei.
        </div>
    @endif

    @foreach($bagianNavigasi as $bagianKey => $bagian)
        @php $bagianLengkap = $statusBagian[$bagianKey] ?? false; @endphp
        <section class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 sm:p-6 shadow-sm mb-5">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4 pb-3 border-b border-gray-100 dark:border-gray-700">
                <div class="flex items-center gap-2.5">
                    <h2 class="text-lg font-extrabold text-gray-900 dark:text-white">{{ $bagian['nama'] }}</h2>
                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-md {{ $bagianLengkap ? 'bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark dark:text-smanda-green' : 'bg-amber-50 dark:bg-amber-900/30 text-amber-800 dark:text-amber-300' }}">
                        {{ $bagianLengkap ? 'Lengkap' : 'Belum lengkap' }}
                    </span>
                </div>
                <a href="{{ route('survei.isi', ['bagian' => $bagianKey]) }}"
                   class="text-xs font-bold text-blue-700 dark:text-blue-400 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green rounded">
                    Ubah bagian →
                </a>
            </div>

            @forelse($bagian['pertanyaan'] as $pertanyaan)
                @php
                    $field = $pertanyaan['jenis'] === 'Skala'
                        ? 'jawaban'
                        : ($pertanyaan['jenis'] === 'Pilihan' ? 'opsi' : 'esai');
                    $nilai = $draf[$field][$pertanyaan['id']] ?? null;
                    $wajib = $pertanyaan['jenis'] !== 'Esai';
                    $jawabanTerisi = $nilai !== null && $nilai !== '';
                    $opsiTerpilih = $pertanyaan['jenis'] === 'Pilihan'
                        ? collect($pertanyaan['opsi'])->firstWhere('opsi_id', (int) $nilai)
                        : null;
                @endphp

                <div class="border-t border-gray-100 dark:border-gray-700 py-4 first:border-t-0 first:pt-0 last:pb-0">
                    <p class="font-semibold text-sm sm:text-base text-gray-900 dark:text-gray-100">{{ $pertanyaan['teks'] }}</p>
                    <div class="mt-2 text-sm text-gray-700 dark:text-gray-300">
                        @if($pertanyaan['jenis'] === 'Esai')
                            @if($jawabanTerisi)
                                <p class="whitespace-pre-line">{{ $nilai }}</p>
                            @else
                                <span class="text-xs text-gray-400 dark:text-gray-500">Tidak diisi (opsional)</span>
                            @endif
                        @elseif($pertanyaan['jenis'] === 'Pilihan' && $opsiTerpilih)
                            <span class="inline-block px-2.5 py-1 rounded-md bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark dark:text-smanda-green font-semibold text-xs">
                                {{ $opsiTerpilih['teks'] }}
                            </span>
                        @elseif($pertanyaan['jenis'] === 'Skala' && $jawabanTerisi)
                            <span class="inline-block px-2.5 py-1 rounded-md bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark dark:text-smanda-green font-bold text-xs">
                                Skor {{ $nilai }}
                            </span>
                        @else
                            @if($wajib)
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-800 dark:text-amber-300">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <circle cx="12" cy="12" r="8" stroke-width="2"/>
                                    </svg>
                                    Belum dijawab
                                </span>
                            @endif
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Tidak ada pertanyaan yang ditujukan kepada Anda pada bagian ini.
                </p>
            @endforelse
        </section>
    @endforeach

    @if($draf['isian'] !== '')
        <section class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 sm:p-6 shadow-sm mb-6">
            <h2 class="text-lg font-extrabold text-gray-900 dark:text-white mb-2">Saran atau masukan</h2>
            <p class="text-sm text-gray-600 dark:text-gray-300 whitespace-pre-line">{{ $draf['isian'] }}</p>
        </section>
    @endif

    @if($surveiId)
        <div class="flex flex-col-reverse sm:flex-row gap-3">
            <a href="{{ route('survei.isi', ['bagian' => 'layanan']) }}"
                class="w-full sm:w-auto px-6 py-3 rounded-lg font-bold text-center text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green transition-colors">
                Kembali mengisi
            </a>

            <form method="POST" action="{{ route('survei.isi.simpan') }}"
                  data-sv-confirm
                  data-sv-confirm-tone="primary"
                  data-sv-confirm-title="Kirim Survei Sekarang?"
                  data-sv-confirm-message="Setelah dikirim, jawaban tidak dapat diubah lagi. Survei hanya dapat diisi satu kali per semester."
                  data-sv-confirm-ok="Ya, Kirim Survei">
                @csrf
                <input type="hidden" name="survei_id" value="{{ $surveiId }}">
                <button type="submit"
                    class="w-full sm:w-auto px-6 py-3 rounded-lg font-bold text-white bg-smanda-green-dark hover:bg-smanda-green focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900 shadow-sm transition-colors">
                    Kirim Survei
                </button>
            </form>
        </div>
    @endif
</div>
@endsection
