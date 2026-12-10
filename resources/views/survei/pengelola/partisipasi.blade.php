@extends('survei.layout.utama')

@section('title', 'Partisipasi Survei - SMAN 2 Medan')

@section('isi')
<section class="mb-6">
    <div class="text-smanda-green-dark dark:text-smanda-green text-xs font-bold uppercase tracking-[0.15em] mb-2">
        Partisipasi
    </div>

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-[1.75rem] sm:text-[2.25rem] font-extrabold leading-[1.15] mb-2 text-gray-900 dark:text-white">
                Siapa yang <span class="text-smanda-green-dark dark:text-smanda-yellow">Sudah Mengisi</span>
            </h1>

            <p class="text-sm text-gray-500 dark:text-gray-400">
                {{ $semester ?? 'Belum ada survei aktif' }} · hanya jumlah, tanpa nama dan tanpa jawaban
            </p>
        </div>

        @if(session('survei.role') === 'admin' && $periode)
            <a href="{{ route('survei.dashboard.target', ['survei_id' => $periode->survei_id]) }}"
               class="inline-flex items-center gap-2 rounded-lg bg-smanda-green-dark hover:bg-smanda-green px-4 py-2.5 text-sm font-bold text-white shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" stroke-width="2"/>
                    <circle cx="12" cy="12" r="4" stroke-width="2"/>
                </svg>
                Atur Target
            </a>
        @endif
    </div>
</section>

@if(!$periode)

    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-8 shadow-sm text-center">
        <div class="text-gray-400 dark:text-gray-500 mb-3 flex justify-center">
            <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
            </svg>
        </div>
        <h2 class="font-bold text-gray-800 dark:text-gray-200 mb-1">
            Belum Ada Survei Aktif
        </h2>
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Data partisipasi akan ditampilkan setelah periode survei diaktifkan.
        </p>
    </div>

@else

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
        <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm">
            <div class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">
                Total partisipasi
            </div>

            <div class="text-3xl sm:text-4xl font-extrabold text-gray-900 dark:text-white tabular-nums">
                {{ number_format($total['terisi']) }}
                <span class="text-sm font-semibold text-gray-500 dark:text-gray-400">
                    responden
                </span>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm">
            <div class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">
                Pencapaian target
            </div>

            @if($total['target'] !== null)
                <div class="text-2xl font-extrabold text-gray-900 dark:text-white tabular-nums">
                    {{ number_format($total['aktual']) }}
                    <span class="text-sm font-semibold text-gray-500 dark:text-gray-400">
                        / {{ number_format($total['target']) }} responden
                    </span>
                </div>

                <div class="flex items-center justify-between gap-2 mt-2">
                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">
                        {{ number_format($total['persen']) }}%
                    </span>

                    @php
                        $warnaTotal = $total['status'] === 'Tercapai'
                            ? 'bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark dark:text-smanda-green'
                            : 'bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300';
                    @endphp

                    <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md {{ $warnaTotal }}">
                        {{ $total['status'] }}
                    </span>
                </div>

                <div class="h-2 w-full bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden mt-2">
                    <div class="h-full rounded-full {{ $total['status'] === 'Tercapai' ? 'bg-smanda-green-dark dark:bg-smanda-green' : 'bg-smanda-yellow' }}"
                         style="width: {{ min($total['persen'], 100) }}%">
                    </div>
                </div>
            @else
                <div class="text-sm font-bold text-gray-500 dark:text-gray-400">
                    Belum ditentukan
                </div>
            @endif
        </div>
    </div>

    {{-- TREN PARTISIPASI HARIAN --}}
    @if($trenHarian ?? null)
      @php
        // Geometri SVG (unit viewBox; responsif via width 100%)
        $w = 820; $h = 240;
        $x0 = 40; $y0 = 12; $plotH = 170;
        $plotW = $w - $x0 - 10;
        $n = count($trenHarian['labels']);
        $step = $n > 0 ? $plotW / $n : $plotW;
        $barW = min($step * 0.65, 40);

        $maksSkala = max(1, max($trenHarian['kumulatif']));
        $langkah = max(1, (int) ceil($maksSkala / 4));

        $yOf = fn ($nilai) => $y0 + $plotH - ($nilai / $maksSkala) * $plotH;

        $warnaKelompok = ['#3b82f6', '#eab308', '#22c55e', '#9ca3af'];
      @endphp

      <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm mb-6">
        <h2 class="font-bold text-gray-900 dark:text-white mb-1">
            Tren Partisipasi Harian
        </h2>

        <p class="text-xs text-gray-500 dark:text-gray-400 mb-3">
            Batang: responden baru per hari (bertumpuk per kelompok) ·
            Garis: akumulasi responden ·
            {{ $trenHarian['labels'][0] }} s.d. {{ end($trenHarian['labels']) }}
        </p>

        <div class="flex flex-wrap gap-x-4 gap-y-1.5 mb-4 text-xs text-gray-600 dark:text-gray-300">
            @foreach($trenHarian['kelompok'] as $i => $k)
                <span class="inline-flex items-center gap-1.5">
                    <span class="inline-block w-3 h-3 rounded-sm" style="background: {{ $warnaKelompok[$i] ?? '#9ca3af' }}"></span>
                    {{ $k['label'] }}
                </span>
            @endforeach
            <span class="inline-flex items-center gap-1.5">
                <span class="inline-block w-4 h-0.5 bg-gray-800 dark:bg-gray-200"></span>
                Akumulasi
            </span>
        </div>

        <div class="w-full overflow-x-auto">
          <svg viewBox="0 0 {{ $w }} {{ $h }}" class="w-full min-w-[540px] h-auto text-gray-800 dark:text-gray-200" role="img" aria-label="Tren partisipasi harian">
              {{-- Grid dan sumbu vertikal --}}
              @for($v = 0; $v <= $maksSkala; $v += $langkah)
                  <line x1="{{ $x0 }}" y1="{{ $yOf($v) }}" x2="{{ $w - 10 }}" y2="{{ $yOf($v) }}"
                        stroke="currentColor" opacity="0.14" stroke-width="1"></line>
                  <text x="{{ $x0 - 6 }}" y="{{ $yOf($v) + 3 }}" font-size="10" fill="currentColor" opacity="0.6" text-anchor="end">{{ $v }}</text>
              @endfor

              {{-- Batang bertumpuk per kelompok (yBawah berlanjut antar kelompok pada hari yang sama) --}}
              @for($d = 0; $d < $n; $d++)
                  @php $yBawah = $yOf(0); @endphp
                  @foreach($trenHarian['kelompok'] as $i => $k)
                      @php $v = $k['data'][$d]; @endphp
                      @if($v > 0)
                          @php
                              $tinggi = ($v / $maksSkala) * $plotH;
                              $yBawah -= $tinggi;
                          @endphp
                          <rect x="{{ $x0 + $d * $step + ($step - $barW) / 2 }}"
                                y="{{ $yBawah }}" width="{{ $barW }}" height="{{ $tinggi }}"
                                fill="{{ $warnaKelompok[$i] ?? '#9ca3af' }}" rx="2">
                              <title>{{ $trenHarian['labels'][$d] }} · {{ $k['label'] }}: {{ $v }} responden baru (akumulasi {{ $trenHarian['kumulatif'][$d] }})</title>
                          </rect>
                      @endif
                  @endforeach
              @endfor

              {{-- Garis kumulatif --}}
              <polyline fill="none" stroke="currentColor" stroke-width="2"
                        points="@foreach($trenHarian['kumulatif'] as $d => $v){{ $d > 0 ? ' ' : '' }}{{ $x0 + $d * $step + $step / 2 }},{{ $yOf($v) }}@endforeach"></polyline>

              @foreach($trenHarian['kumulatif'] as $d => $v)
                  <circle cx="{{ $x0 + $d * $step + $step / 2 }}" cy="{{ $yOf($v) }}" r="3" fill="currentColor">
                      <title>{{ $trenHarian['labels'][$d] }} — Akumulasi responden: {{ $v }}</title>
                  </circle>
              @endforeach

              {{-- Label sumbu horizontal (dipagasi agar tidak bertumpuk) --}}
              @php $interval = max(1, (int) ceil($n / 10)); @endphp
              @foreach($trenHarian['labels'] as $d => $label)
                  @if($d % $interval === 0 || $d === $n - 1)
                      <text x="{{ $x0 + $d * $step + $step / 2 }}" y="{{ $y0 + $plotH + 16 }}"
                            font-size="10" fill="currentColor" opacity="0.6" text-anchor="middle">{{ $label }}</text>
                  @endif
              @endforeach

              {{-- Garis dasar --}}
              <line x1="{{ $x0 }}" y1="{{ $yOf(0) }}" x2="{{ $w - 10 }}" y2="{{ $yOf(0) }}"
                    stroke="currentColor" opacity="0.35" stroke-width="1"></line>
          </svg>
        </div>
      </div>
    @endif

    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm">

        <h2 class="font-bold text-gray-900 dark:text-white mb-6">
            Partisipasi Berdasarkan Kelompok Responden
        </h2>

        @forelse($partisipasi as $p)

            @php
                $warnaStatus = match ($p['status']) {
                    'Tercapai' => 'bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark dark:text-smanda-green',
                    'Berjalan' => 'bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300',
                    default => 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300',
                };

                $warnaBar = $p['status'] === 'Tercapai' ? 'bg-smanda-green-dark dark:bg-smanda-green' : 'bg-smanda-yellow';
            @endphp

            <div class="mb-6 last:mb-0">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                    <div class="font-bold text-gray-900 dark:text-gray-100">
                        {{ $p['label'] }}

                        <span class="ml-1.5 text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md {{ $p['wajib'] ? 'bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark dark:text-smanda-green' : 'bg-amber-50 dark:bg-amber-900/30 text-amber-800 dark:text-amber-300' }}">
                            {{ $p['wajib'] ? 'Wajib' : 'Opsional' }}
                        </span>
                    </div>

                    <div class="text-sm font-semibold text-gray-700 dark:text-gray-300 tabular-nums">
                        {{ number_format($p['aktual']) }} responden
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                    <div class="text-xs text-gray-500 dark:text-gray-400">
                        @if($p['target'] === null)
                            Target belum ditentukan
                        @elseif($p['target'] === 0)
                            Tanpa target
                        @else
                            Target: {{ number_format($p['target']) }} responden
                            @if($p['persen'] !== null)
                                · {{ number_format($p['persen']) }}% tercapai
                            @endif
                        @endif
                    </div>

                    <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md {{ $warnaStatus }}">
                        {{ $p['status'] }}
                    </span>
                </div>

                @if($p['persen'] !== null)
                    <div class="h-2 w-full bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                        <div class="h-full rounded-full {{ $warnaBar }}"
                             style="width: {{ min($p['persen'], 100) }}%">
                        </div>
                    </div>
                @endif
            </div>

        @empty

            <div class="text-center py-8">
                <p class="font-semibold text-gray-600 dark:text-gray-300 mb-1">
                    Belum Ada Kategori Responden
                </p>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Kategori partisipasi belum tersedia untuk ditampilkan.
                </p>
            </div>

        @endforelse

    </div>

@endif
@endsection
