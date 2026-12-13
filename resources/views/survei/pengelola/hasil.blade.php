
@extends('survei.layout.utama')

@section('title', 'Hasil Survei - SMAN 2 Medan')

@section('isi')
<section class="mb-6">
  <div class="text-red-600 dark:text-red-400 text-xs font-bold uppercase tracking-[0.15em] mb-2">
    Hasil Survei
  </div>

  <h1 class="text-[1.75rem] sm:text-[2.25rem] font-extrabold leading-[1.15] mb-2 text-gray-900 dark:text-white">
    Rata-rata <span class="text-smanda-green-dark dark:text-smanda-yellow">per Aspek</span>
  </h1>

  <p class="text-sm text-gray-500 dark:text-gray-400">
    {{ $semester }}
    @if($periode)
      · Skala {{ $periode->skala_min }} sampai {{ $periode->skala_max }}
    @endif
    · Perbandingan dengan periode sebelumnya
    @unless($rinci)
      · Tampilan humas: hanya rata-rata per aspek
    @endunless
  </p>
</section>

@if($periodes->isNotEmpty())
  <div class="mb-6">
    <form method="GET" action="{{ url()->current() }}">
      <label for="periode"
             class="block text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">
        Pilih Periode Survei
      </label>

      <select
        name="periode"
        id="periode"
        onchange="this.form.submit()"
        class="w-full sm:w-80 px-3.5 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-sm font-semibold text-gray-900 dark:text-white focus:ring-2 focus:ring-smanda-green focus:border-smanda-green focus:outline-none"
      >
        @foreach($periodes as $item)
          <option value="{{ $item->survei_id }}"
            @selected($periode && $periode->survei_id == $item->survei_id)>
            {{ $item->judul_survei }}
            ({{ $item->tahun_ajaran }} - Semester {{ $item->semester }})
            · {{ $item->status }}
          </option>
        @endforeach
      </select>
    </form>
  </div>
@endif

<div class="mb-6 text-sm text-gray-500 dark:text-gray-400">
  Total responden:
  <span class="font-bold text-gray-900 dark:text-white tabular-nums">
    {{ $totalResponden }} orang
  </span>
</div>

@if($periode && $ikm !== null)
  <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">

    @if(in_array($periode->metode_ikm, ['INTERNAL', 'BOTH']))
      <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 shadow-sm">
        <p class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">
          Indeks Kepuasan Masyarakat
        </p>

        <div class="text-3xl font-extrabold text-smanda-green-dark dark:text-smanda-green tabular-nums">
          {{ number_format($ikm, 2) }}
        </div>

        <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">
          Nilai rata-rata tertimbang dari skala
          {{ $periode->skala_min }} sampai {{ $periode->skala_max }}
        </p>
      </div>
    @endif

    @if(in_array($periode->metode_ikm, ['KONVERSI', 'BOTH']))
      <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 shadow-sm">
        <p class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">
          Nilai Konversi IKM
        </p>

        <div class="text-3xl font-extrabold text-smanda-green-dark dark:text-smanda-green tabular-nums">
          {{ number_format($nilaiKonversi, 2) }}
        </div>

        <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">
          Faktor konversi {{ $periode->faktor_konversi }}
        </p>
      </div>
    @endif

  </div>
@endif

{{-- RINGKASAN EKSEKUTIF --}}
@if($periode && !$rinci)
  <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">

    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 shadow-sm">
      <p class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">
        Perubahan IKM
      </p>

      @if(($deltaIkm ?? null) !== null && $ikm !== null)
        @if($deltaIkm > 0)
          <div class="text-2xl font-extrabold text-smanda-green-dark dark:text-smanda-green tabular-nums">
            ▲ +{{ number_format($deltaIkm, 2) }}
          </div>
        @elseif($deltaIkm < 0)
          <div class="text-2xl font-extrabold text-red-600 dark:text-red-400 tabular-nums">
            ▼ {{ number_format($deltaIkm, 2) }}
          </div>
        @else
          <div class="text-2xl font-extrabold text-gray-500 dark:text-gray-400 tabular-nums">
            ● 0,00
          </div>
        @endif

        <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">
          Dibanding periode sebelumnya
        </p>
      @else
        <div class="text-sm font-bold text-gray-500 dark:text-gray-400">
          Belum ada pembanding
        </div>
      @endif
    </div>

    @if($ringkasanTarget ?? null)
      <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 shadow-sm">
        <p class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">
          Partisipasi vs Target
        </p>

        <div class="text-2xl font-extrabold text-gray-900 dark:text-white tabular-nums">
          {{ number_format($ringkasanTarget['aktual']) }}
          <span class="text-sm font-semibold text-gray-500 dark:text-gray-400">
            / {{ number_format($ringkasanTarget['target']) }} responden
          </span>
        </div>

        <div class="flex items-center justify-between gap-2 mt-2">
          <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">
            {{ number_format($ringkasanTarget['persen']) }}% · hanya kelompok ber-target
          </span>

          <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md {{ $ringkasanTarget['status'] === 'Tercapai' ? 'bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark dark:text-smanda-green' : 'bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300' }}">
            {{ $ringkasanTarget['status'] }}
          </span>
        </div>

        <div class="h-2 w-full bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden mt-2">
          <div class="h-full rounded-full {{ $ringkasanTarget['status'] === 'Tercapai' ? 'bg-smanda-green-dark dark:bg-smanda-green' : 'bg-smanda-yellow' }}"
               style="width: {{ min($ringkasanTarget['persen'], 100) }}%">
          </div>
        </div>
      </div>
    @endif

  </div>

  @php
    $temuanList = $temuan ?? [];
  @endphp

  @if(count($temuanList))
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 shadow-sm mb-6">
      <h2 class="text-base font-bold text-gray-900 dark:text-white mb-3">Temuan Utama</h2>

      <ul class="text-sm space-y-1.5 list-disc list-inside text-gray-600 dark:text-gray-300">
        @foreach($temuanList as $t)
          <li>{{ $t }}</li>
        @endforeach
      </ul>

      @if(!($ringkasanTarget ?? null))
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-3">
          Angka partisipasi di atas mengikuti cakupan aspek Anda; target
          partisipasi hanya ditampilkan untuk akses seluruh sekolah.
        </p>
      @endif
    </div>
  @endif
@endif




@if($periode && !$rinci)
  @php
    $warnaGrafik = [
      '#22c55e',
      '#eab308',
      '#3b82f6',
      '#ef4444',
    ];

    $warnaSkor = [
      1 => '#ef4444',
      2 => '#eab308',
      3 => '#3b82f6',
      4 => '#22c55e',
    ];

    // Fallback warna stabil untuk skor di luar 1-4: siklus tetap
    // berdasarkan skor, bukan abu-abu seragam.
    $warnaEkstra = ['#8b5cf6', '#14b8a6', '#f97316', '#06b6d4'];
    $warnaSkorUntuk = function ($skor) use ($warnaSkor, $warnaEkstra) {
      return $warnaSkor[$skor]
        ?? $warnaEkstra[($skor - 1) % count($warnaEkstra)];
    };

    $totalPie = collect($chartPie)->sum('jumlah');
    $pieGradient = [];
    $posisiPie = 0;

    foreach ($chartPie as $item) {
      if ($totalPie > 0 && $item['jumlah'] > 0) {
        $akhir = $posisiPie + ($item['jumlah'] / $totalPie * 100);
        $warna = $warnaSkorUntuk($item['skor']);

        $pieGradient[] = "{$warna} {$posisiPie}% {$akhir}%";
        $posisiPie = $akhir;
      }
    }

    $jumlahLabel = count($chartTren['labels']);
  @endphp

  {{-- PENGATURAN GRAFIK --}}
  <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 sm:p-6 shadow-sm mb-6">
    <h2 class="text-base font-bold text-gray-900 dark:text-white mb-1">Pengaturan Grafik</h2>
    <p class="text-xs text-gray-500 dark:text-gray-400 mb-5">
      Pilih aspek yang ingin dibandingkan, lalu tekan Terapkan.
    </p>

    <form method="GET" action="{{ route('survei.dashboard.hasil') }}">
      <input type="hidden" name="periode" value="{{ $periode->survei_id }}">

      <div class="grid grid-cols-1 md:grid-cols-3 gap-5">

        {{-- PILIHAN GRAFIK BATANG --}}
        <div>
          <label for="grafik_aspek" class="block text-sm font-bold text-gray-800 dark:text-gray-100 mb-1">
            Column Chart
          </label>
          <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">
            Bandingkan rata-rata antar aspek.
          </p>

          <select
            id="grafik_aspek"
            name="grafik_aspek[]"
            multiple
            size="4"
            class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-gray-100 p-2.5 focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green"
          >
            @foreach($opsiAspek as $item)
              <option
                value="{{ $item->aspek_id }}"
                @selected(in_array((int) $item->aspek_id, $grafikAspek))
              >
                {{ $item->nama_aspek }}
              </option>
            @endforeach
          </select>
          <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1.5">
            Gunakan Ctrl / Cmd untuk memilih beberapa aspek.
          </p>
        </div>

        {{-- PILIHAN GRAFIK GARIS --}}
        <div>
          <label for="tren_aspek" class="block text-sm font-bold text-gray-800 dark:text-gray-100 mb-1">
            Line Chart
          </label>
          <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">
            Bandingkan perkembangan aspek antarperiode.
          </p>

          <select
            id="tren_aspek"
            name="tren_aspek[]"
            multiple
            size="4"
            class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-gray-100 p-2.5 focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green"
          >
            @foreach($opsiAspek as $item)
              <option
                value="{{ $item->aspek_id }}"
                @selected(in_array((int) $item->aspek_id, $trenAspek))
              >
                {{ $item->nama_aspek }}
              </option>
            @endforeach
          </select>
          <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1.5">
            Gunakan Ctrl / Cmd untuk memilih beberapa aspek.
          </p>
        </div>

        {{-- PILIHAN GRAFIK PIE --}}
        <div>
          <label for="pie_aspek" class="block text-sm font-bold text-gray-800 dark:text-gray-100 mb-1">
            Pie Chart
          </label>
          <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">
            Lihat distribusi jawaban berdasarkan skor.
          </p>

          <select
            id="pie_aspek"
            name="pie_aspek"
            class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-gray-100 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green"
          >
            <option value="">Semua Aspek</option>

            @foreach($opsiAspek as $item)
              <option
                value="{{ $item->aspek_id }}"
                @selected($pieAspek == $item->aspek_id)
              >
                {{ $item->nama_aspek }}
              </option>
            @endforeach
          </select>
        </div>

      </div>

      <button
        type="submit"
        class="mt-5 px-5 py-2.5 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-sm font-bold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-800 transition-colors"
      >
        Terapkan Grafik
      </button>
    </form>
  </div>

  {{-- GRAFIK BATANG DAN PIE --}}
  <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-6">

    {{-- COLUMN CHART --}}
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 shadow-sm">
      <h2 class="text-base font-bold text-gray-900 dark:text-white mb-1">Perbandingan Rata-rata Aspek</h2>
      <p class="text-xs text-gray-500 dark:text-gray-400 mb-6">
        {{ $semester }}
      </p>

      @if(count($chartBatang))
        <div class="overflow-x-auto">
          <div class="flex items-end justify-around gap-3 h-64 min-w-[320px] border-b border-gray-200 dark:border-gray-700 pb-2">
            @foreach($chartBatang as $item)
              <div class="flex-1 min-w-[56px] h-full flex flex-col items-center justify-end" title="{{ $item['nama'] }}: {{ $item['rata'] !== null ? number_format($item['rata'], 2) : 'Belum ada nilai' }}">
                @if($item['rata'] !== null)
                  <span class="text-xs font-bold mb-2 text-gray-800 dark:text-gray-200 tabular-nums">
                    {{ number_format($item['rata'], 2) }}
                  </span>

                  <div
                    class="w-full max-w-14 rounded-t-md transition-all duration-300"
                    style="height: {{ min(100, max(0, ($item['rata'] / $periode->skala_max) * 100)) }}%; background-color: {{ $warnaGrafik[$loop->index % 4] }};">
                  </div>
                @else
                  <span class="text-xs text-gray-400 mb-2">–</span>
                  <div class="w-full max-w-14 h-1 bg-gray-200 dark:bg-gray-700"></div>
                @endif

                <span class="text-[11px] text-center font-medium text-gray-600 dark:text-gray-300 mt-2.5 leading-tight line-clamp-2">
                  {{ $item['nama'] }}
                </span>
              </div>
            @endforeach
          </div>
        </div>

        <p class="text-[11px] text-gray-500 dark:text-gray-400 text-center mt-3">
          Skala 0 sampai {{ $periode->skala_max }}
        </p>
      @else
        <p class="text-sm text-gray-500 dark:text-gray-400 text-center py-16">
          Pilih minimal satu aspek.
        </p>
      @endif
    </div>

    {{-- PIE CHART --}}
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 shadow-sm">
      <h2 class="text-base font-bold text-gray-900 dark:text-white mb-1">Distribusi Jawaban</h2>
      <p class="text-xs text-gray-500 dark:text-gray-400 mb-6">
        Berdasarkan skor jawaban responden.
      </p>

      @if($totalPie > 0)
        <div class="flex flex-col items-center">
          <div
            class="w-44 h-44 rounded-full flex items-center justify-center"
            style="background: conic-gradient({{ implode(', ', $pieGradient) }});"
            role="img"
            aria-label="Grafik distribusi skor jawaban"
          >
            <div class="w-26 h-26 rounded-full bg-white dark:bg-gray-800 flex flex-col items-center justify-center">
              <span class="text-2xl font-extrabold text-gray-900 dark:text-white tabular-nums">
                {{ $totalPie }}
              </span>
              <span class="text-xs text-gray-500 dark:text-gray-400">
                Jawaban
              </span>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3 mt-6 w-full">
            @foreach($chartPie as $item)
              <div class="flex items-center gap-2">
                <span
                  class="w-3 h-3 rounded-sm shrink-0"
                  style="background-color: {{ $warnaSkorUntuk($item['skor']) }}">
                </span>
                <div class="min-w-0">
                  <p class="text-xs font-semibold text-gray-800 dark:text-gray-200 truncate">
                    {{ $item['label'] }}
                  </p>
                  <p class="text-[11px] text-gray-500 dark:text-gray-400 tabular-nums">
                    {{ $item['jumlah'] }} jawaban
                    ({{ number_format($item['jumlah'] / $totalPie * 100, 1) }}%)
                  </p>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      @else
        <p class="text-sm text-gray-500 dark:text-gray-400 text-center py-16">
          Belum ada data jawaban.
        </p>
      @endif
    </div>

  </div>

  {{-- LINE CHART --}}
  <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 shadow-sm mb-6">
    <h2 class="text-base font-bold text-gray-900 dark:text-white mb-1">Tren Hasil Survei</h2>
    <p class="text-xs text-gray-500 dark:text-gray-400 mb-6">
      Perkembangan rata-rata aspek dari setiap periode.
    </p>

    @if(count($chartTren['datasets']) && $jumlahLabel)
      <div class="w-full overflow-x-auto">
        <svg
          viewBox="0 0 600 270"
          class="w-full min-w-[500px] text-gray-500 dark:text-gray-400"
          xmlns="http://www.w3.org/2000/svg"
          role="img"
          aria-label="Grafik tren hasil survei"
        >
          {{-- GARIS GRID --}}
          @foreach(range(0, $periode->skala_max) as $angka)
            @php
              $yGrid = 220 - ($angka / $periode->skala_max * 180);
            @endphp

            <line
              x1="40"
              y1="{{ $yGrid }}"
              x2="560"
              y2="{{ $yGrid }}"
              stroke="currentColor"
              opacity="0.18"
              stroke-dasharray="4 4"
            />

            <text
              x="28"
              y="{{ $yGrid + 4 }}"
              font-size="11"
              fill="currentColor"
              text-anchor="end"
            >
              {{ $angka }}
            </text>
          @endforeach

          {{-- GARIS SETIAP ASPEK --}}
          @foreach($chartTren['datasets'] as $dataset)
            @php
              $warna = $warnaGrafik[$loop->index % 4];
              $titik = [];

              foreach ($dataset['data'] as $index => $nilai) {
                if ($nilai !== null) {
                  $x = $jumlahLabel > 1
                    ? 40 + ($index * 520 / ($jumlahLabel - 1))
                    : 300;

                  $y = 220 - ($nilai / $periode->skala_max * 180);

                  $titik[] = round($x, 2) . ',' . round($y, 2);
                }
              }
            @endphp

            @if(count($titik) > 1)
              <polyline
                points="{{ implode(' ', $titik) }}"
                fill="none"
                stroke="{{ $warna }}"
                stroke-width="3"
                stroke-linecap="round"
                stroke-linejoin="round"
              />
            @endif

            @foreach($dataset['data'] as $index => $nilai)
              @if($nilai !== null)
                @php
                  $x = $jumlahLabel > 1
                    ? 40 + ($index * 520 / ($jumlahLabel - 1))
                    : 300;

                  $y = 220 - ($nilai / $periode->skala_max * 180);
                @endphp

                <circle
                  cx="{{ $x }}"
                  cy="{{ $y }}"
                  r="5"
                  fill="{{ $warna }}"
                >
                  <title>{{ $dataset['nama'] }} ({{ $chartTren['labels'][$index] ?? '' }}): {{ number_format($nilai, 2) }}</title>
                </circle>
              @endif
            @endforeach
          @endforeach

          {{-- LABEL PERIODE --}}
          @foreach($chartTren['labels'] as $index => $label)
            @php
              $x = $jumlahLabel > 1
                ? 40 + ($index * 520 / ($jumlahLabel - 1))
                : 300;
            @endphp

            <text
              x="{{ $x }}"
              y="245"
              font-size="10"
              fill="currentColor"
              text-anchor="middle"
            >
              {{ $label }}
            </text>
          @endforeach
        </svg>
      </div>

      {{-- LEGENDA --}}
      <div class="flex flex-wrap gap-4 mt-4">
        @foreach($chartTren['datasets'] as $dataset)
          <div class="flex items-center gap-2">
            <span
              class="w-3 h-3 rounded-full"
              style="background-color: {{ $warnaGrafik[$loop->index % 4] }}">
            </span>
            <span class="text-xs text-gray-600 dark:text-gray-300">
              {{ $dataset['nama'] }}
            </span>
          </div>
        @endforeach
      </div>
    @else
      <p class="text-sm text-gray-500 dark:text-gray-400 text-center py-12">
        Pilih minimal satu aspek untuk menampilkan tren.
      </p>
    @endif
  </div>
@endif




<div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl shadow-sm overflow-x-auto">
  <table class="w-full text-sm">
    <thead>
      <tr class="text-left text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/30">
        <th class="px-5 py-3.5 font-bold">Aspek</th>
        <th class="px-5 py-3.5 font-bold">Rata-rata</th>
        <th class="px-5 py-3.5 font-bold">Perubahan</th>

        @if($rinci)
          @foreach($kategori as $nama)
            <th class="px-3 py-3.5 font-bold text-center">{{ $nama }}</th>
          @endforeach

          <th class="px-5 py-3.5"></th>
        @endif
      </tr>
    </thead>

    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
      @forelse($aspek as $a)
        <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-700/30 transition-colors">
          <td class="px-5 py-4 font-semibold text-gray-900 dark:text-gray-100">
            {{ $a['nama'] }}

            @if($a['bersama'])
              <span class="ml-1.5 text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300">
                Bersama
              </span>
            @endif
          </td>

          <td class="px-5 py-4">
            @if($a['rata'] !== null)
              <span class="inline-block min-w-[2.75rem] text-center px-2.5 py-1 rounded-md font-bold tabular-nums {{ \App\Support\DataHasil::warna($a['rata']) }}">
                {{ number_format($a['rata'], 2) }}
              </span>
            @else
              <span class="text-gray-400">—</span>
            @endif
          </td>

          <td class="px-5 py-4 font-bold whitespace-nowrap tabular-nums">
            @if($a['delta'] === null)
              <span class="text-gray-500 dark:text-gray-400 font-medium">Belum ada pembanding</span>
            @elseif($a['delta'] > 0)
              <span class="text-smanda-green-dark dark:text-smanda-green">
                ▲ +{{ number_format($a['delta'], 2) }}
              </span>
            @elseif($a['delta'] < 0)
              <span class="text-red-600 dark:text-red-400">
                ▼ {{ number_format($a['delta'], 2) }}
              </span>
            @else
              <span class="text-gray-500 dark:text-gray-400">
                ● 0,00
              </span>
            @endif
          </td>

          @if($rinci)
            @foreach($kategori as $key => $nama)
              <td class="px-3 py-4 text-center">
                @if(! isset($a['kategori'][$key]))
                  <span class="text-gray-300 dark:text-gray-600">–</span>
                @elseif(! $a['kategori'][$key]['tampil'])
                  <span class="text-[11px] text-gray-500 dark:text-gray-400">
                    n&lt;{{ \App\Support\DataHasil::MIN_KELOMPOK }}
                  </span>
                @else
                  <span class="inline-block min-w-[2.5rem] px-2 py-1 rounded-md text-xs font-bold tabular-nums {{ \App\Support\DataHasil::warna($a['kategori'][$key]['skor']) }}">
                    {{ number_format($a['kategori'][$key]['skor'], 1) }}
                  </span>
                @endif
              </td>
            @endforeach

            <td class="px-5 py-4 text-right">
              <a href="{{ route('survei.dashboard.hasil.aspek', $a['slug']) }}"
                 class="text-xs font-bold uppercase tracking-wider text-smanda-green-dark dark:text-smanda-green hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green rounded whitespace-nowrap">
                Detail →
              </a>
            </td>
          @endif
        </tr>
      @empty
        <tr>
          <td colspan="{{ $rinci ? 4 + count($kategori) : 3 }}"
              class="px-5 py-10 text-center text-gray-500 dark:text-gray-400">
            Belum ada data jawaban survei.
          </td>
        </tr>
      @endforelse
    </tbody>
  </table>
</div>

@php
  $peranDivisi = $role ?? session('survei.role');

  $divisiConfig = match ($peranDivisi) {
    'sarpras' => [
      'label' => 'Sarpras',
      'aspek' => 'Aspek Sarana & Prasarana',
      'desc'  => 'aspek sarana dan prasarana',
      'route' => \Illuminate\Support\Facades\Route::has('survei.dashboard.sarpras.pertanyaan')
          ? route('survei.dashboard.sarpras.pertanyaan')
          : null,
    ],
    'kesiswaan' => [
      'label' => 'Kesiswaan',
      'aspek' => 'Aspek Kesiswaan',
      'desc'  => 'aspek kesiswaan, ekstrakurikuler, dan pembinaan siswa',
      'route' => null,
    ],
    'kurikulum' => [
      'label' => 'Kurikulum',
      'aspek' => 'Aspek Kurikulum & Pembelajaran',
      'desc'  => 'aspek kurikulum dan proses pembelajaran',
      'route' => null,
    ],
    default => null,
  };

  $daftarPertanyaanDivisi = $pertanyaanDivisi ?? collect();
@endphp

@if($divisiConfig && !($rinci ?? false))
  <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl shadow-sm p-6 sm:p-7 mt-8">
    <div class="flex items-center justify-between mb-6 pb-4 border-b border-gray-100 dark:border-gray-700">
      <div>
        <h2 class="text-lg font-extrabold text-gray-800 dark:text-gray-100">
          Rincian Skor per Butir Pertanyaan {{ $divisiConfig['label'] }}
        </h2>
        <p class="text-xs text-gray-400 mt-0.5">
          Data diambil langsung dari jawaban responden (skala 1–4) untuk {{ $divisiConfig['desc'] }}.
        </p>
      </div>
      @if($divisiConfig['route'])
        <a href="{{ $divisiConfig['route'] }}" class="text-xs font-bold text-smanda-blue hover:underline">
          Kelola Pertanyaan {{ $divisiConfig['label'] }} &rarr;
        </a>
      @endif
    </div>

    @if($daftarPertanyaanDivisi->isNotEmpty())
      <div class="space-y-6">
        @foreach($daftarPertanyaanDivisi as $p)
          @php
            $persen = $p->rata ? min(100, round(($p->rata / 4) * 100)) : 0;
            $barColor = match(true) {
              $p->rata >= 3.53 => 'bg-emerald-500',
              $p->rata >= 3.06 => 'bg-blue-500',
              $p->rata >= 2.60 => 'bg-yellow-500',
              $p->rata > 0 => 'bg-red-500',
              default => 'bg-gray-300',
            };
          @endphp
          <div class="p-4 rounded-xl border border-gray-100 dark:border-gray-700/70 bg-gray-50/50 dark:bg-gray-900/30">
            <div class="flex items-start justify-between gap-4 mb-2">
              <div class="flex items-start gap-3">
                <span class="w-6 h-6 rounded-full bg-blue-100 dark:bg-blue-900/40 text-smanda-blue font-bold text-xs flex items-center justify-center flex-shrink-0 mt-0.5">
                  {{ $p->urutan }}
                </span>
                <div>
                  <h3 class="text-sm font-bold text-gray-800 dark:text-gray-100 leading-snug">
                    {{ $p->teks_pertanyaan }}
                  </h3>
                  <span class="text-[11px] text-gray-400 mt-0.5 block">
                    {{ $p->total_respon }} Respon Masuk
                  </span>
                </div>
              </div>
              <div class="text-right flex-shrink-0">
                <span class="text-lg font-extrabold text-gray-800 dark:text-gray-100">
                  {{ $p->rata > 0 ? number_format($p->rata, 2) : '—' }}
                </span>
                <span class="text-xs text-gray-400 block">/ 4.00</span>
              </div>
            </div>

            <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2 mt-3 overflow-hidden">
              <div class="{{ $barColor }} h-2 rounded-full transition-all duration-500" style="width: {{ $persen }}%"></div>
            </div>
          </div>
        @endforeach
      </div>
    @else
      <p class="text-xs text-gray-400 text-center py-6">
        Belum ada butir pertanyaan atau respon survei {{ strtolower($divisiConfig['label']) }} yang tercatat.
      </p>
    @endif
  </div>
@endif

<div class="text-xs text-gray-500 dark:text-gray-400 mt-4 leading-relaxed space-y-1">
  <p>
    Perubahan dihitung dari selisih rata-rata aspek pada periode terpilih
    dengan periode survei sebelumnya.
  </p>
  <p>
    <span class="text-smanda-green-dark dark:text-smanda-green font-bold">▲ Positif:</span> nilai meningkat.
    <span class="text-red-600 dark:text-red-400 font-bold">▼ Negatif:</span> nilai menurun.
    <span class="font-bold">0,00:</span> tidak berubah.
  </p>
  <p>
    Warna nilai rata-rata: hijau 4,0 ke atas, kuning 3,4 sampai 3,9,
    merah di bawah 3,4.
  </p>
  <p>
    Kelompok dengan kurang dari
    {{ \App\Support\DataHasil::MIN_KELOMPOK }}
    responden disembunyikan untuk menjaga anonimitas.
  </p>
</div>
@endsection
