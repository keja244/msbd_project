@extends('survei.layout.utama')

@section('title', 'Ranking Aspek - SMAN 2 Medan')

@section('isi')
@include('survei.pengelola.hasil._kerangka', [
    'labelKecil' => 'Dashboard Analisis',
    'judul' => 'Ranking',
    'penekanan' => 'Aspek',
    'keterangan' => $periode
        ? 'Peringkat aspek periode terpilih, dari nilai tertinggi · Skala '
            . $skalaMin . ' sampai ' . $skalaMax
        : 'Belum ada periode survei',
    'periodes' => $periodes,
    'periode' => $periode,
])

@if($periode)

  {{-- RINGKASAN PRIORITAS --}}
  @if(count($prioritas))
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 shadow-sm mb-6">
      <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <h2 class="text-base font-bold text-gray-900 dark:text-white">Aspek yang Perlu Diprioritaskan</h2>

        <a href="{{ route('survei.dashboard.hasil.rekomendasi', ['periode' => $periode->survei_id]) }}"
           class="text-xs font-bold uppercase tracking-wider text-smanda-green-dark dark:text-smanda-green hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green rounded whitespace-nowrap">
          Lihat Rekomendasi Tindak Lanjut →
        </a>
      </div>

      <ul class="space-y-2.5">
        @foreach($prioritas as $b)
          <li class="flex flex-wrap items-start gap-2 text-sm">
            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-300 shrink-0 mt-0.5">
              {{ $b['kategori'] }}
            </span>

            <span class="font-semibold text-gray-900 dark:text-gray-100">{{ $b['nama'] }}</span>

            <span class="text-gray-500 dark:text-gray-400">— {{ $b['alasan'] }}</span>
          </li>
        @endforeach
      </ul>
    </div>
  @endif

  <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl shadow-sm overflow-x-auto mb-6">
    @if(count($baris))
      <table class="w-full text-sm">
        <thead>
          <tr class="text-left text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/30">
            <th class="px-5 py-3.5 font-bold w-14">No.</th>
            <th class="px-5 py-3.5 font-bold">Aspek</th>
            <th class="px-5 py-3.5 font-bold w-56">Nilai</th>
            <th class="px-5 py-3.5 font-bold text-center">Perubahan</th>
            <th class="px-5 py-3.5 font-bold text-center">Kategori</th>
            <th class="px-5 py-3.5 font-bold">Divisi</th>
            <th class="px-5 py-3.5 font-bold text-center">Pertanyaan</th>
            <th class="px-5 py-3.5 font-bold text-center">Responden</th>
            <th class="px-5 py-3.5 font-bold text-center">Konversi</th>
          </tr>
        </thead>

        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
          @foreach($baris as $b)
            <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-700/30 transition-colors align-middle">
              <td class="px-5 py-4 font-extrabold tabular-nums {{ $loop->first ? 'text-smanda-green-dark dark:text-smanda-green' : 'text-gray-500 dark:text-gray-400' }}">
                {{ $b['peringkat'] }}
              </td>

              <td class="px-5 py-4 font-semibold text-gray-900 dark:text-gray-100">
                {{ $b['nama'] }}
                @if($b['bersama'])
                  <span class="ml-1.5 text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300">
                    Bersama
                  </span>
                @endif
              </td>

              <td class="px-5 py-4">
                <div class="flex items-center gap-2">
                  <div class="h-2 rounded-full bg-gray-100 dark:bg-gray-700 w-24 overflow-hidden shrink-0">
                    <div class="h-2 rounded-full bg-smanda-green-dark dark:bg-smanda-green"
                         style="width: {{ min(100, max(0, $b['persenBar'])) }}%;"></div>
                  </div>

                  <span class="inline-block min-w-[2.75rem] text-center px-2.5 py-1 rounded-md font-bold tabular-nums {{ \App\Support\DataHasil::warna($b['rata']) }}">
                    {{ number_format($b['rata'], 2) }}
                  </span>
                </div>
              </td>

              <td class="px-5 py-4 text-center whitespace-nowrap tabular-nums">
                @if($b['delta'] === null)
                  <span class="text-gray-400" title="Belum ada pembanding periode sebelumnya">—</span>
                @elseif($b['delta'] > 0.05)
                  <span class="font-bold text-smanda-green-dark dark:text-smanda-green">▲ +{{ number_format($b['delta'], 2) }}</span>
                @elseif($b['delta'] < -0.05)
                  <span class="font-bold text-red-600 dark:text-red-400">▼ {{ number_format($b['delta'], 2) }}</span>
                @else
                  <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">Stabil</span>
                @endif
              </td>

              <td class="px-5 py-4 text-center">
                @if($b['kategori'] === 'Prioritas Utama')
                  <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-md bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-300 whitespace-nowrap">
                    {{ $b['kategori'] }}
                  </span>
                @elseif($b['kategori'] === 'Perlu Perhatian')
                  <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-md bg-amber-50 dark:bg-amber-900/30 text-amber-800 dark:text-amber-300 whitespace-nowrap">
                    {{ $b['kategori'] }}
                  </span>
                @else
                  <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-md bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark dark:text-smanda-green whitespace-nowrap">
                    {{ $b['kategori'] }}
                  </span>
                @endif
              </td>

              <td class="px-5 py-4 text-xs font-semibold {{ $b['divisi'] === 'Belum ditetapkan' ? 'text-gray-500 dark:text-gray-400' : 'text-gray-700 dark:text-gray-300' }}">
                {{ $b['divisi'] }}
              </td>

              <td class="px-5 py-4 text-center tabular-nums text-gray-700 dark:text-gray-300">{{ $b['jmlPertanyaan'] }}</td>
              <td class="px-5 py-4 text-center tabular-nums text-gray-700 dark:text-gray-300">{{ $b['responden'] }}</td>
              <td class="px-5 py-4 text-center font-semibold tabular-nums text-gray-900 dark:text-gray-100">{{ number_format($b['konversi'], 2) }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @else
      <p class="text-sm text-gray-500 dark:text-gray-400 text-center py-16">
        Belum ada data jawaban survei pada periode ini.
      </p>
    @endif
  </div>

  <div class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed space-y-1">
    <p>
      Peringkat dihitung dari rata-rata antar pertanyaan setiap aspek pada periode
      terpilih; kolom konversi adalah nilai dikali faktor konversi periode.
    </p>
    <p>
      Responden dihitung unik per partisipasi yang memberikan jawaban berskor
      pada aspek terkait.
    </p>
    <p>
      Perubahan dibanding periode sebelumnya; tanda — berarti belum ada
      pembanding (periode pertama atau aspek belum bernilai sebelumnya) dan
      tidak dihitung sebagai perubahan. Kategori: Prioritas Utama bila nilai
      di bawah 3.40 atau nilai menengah dengan penurunan melebihi 0.05;
      Perlu Perhatian bila nilai menengah stabil atau baik namun menurun
      signifikan; Baik bila nilai 4.00 ke atas tanpa penurunan signifikan.
    </p>
  </div>
@else
  <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-10 text-center text-sm text-gray-500 dark:text-gray-400 shadow-sm">
    Belum ada periode survei.
  </div>
@endif
@endsection
