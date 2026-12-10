@extends('survei.layout.utama')

@section('title', 'Perbandingan Kategori Responden - SMAN 2 Medan')

@section('isi')
@include('survei.pengelola.hasil._kerangka', [
    'labelKecil' => 'Dashboard Analisis',
    'judul' => 'Perbandingan',
    'penekanan' => 'Kategori Responden',
    'keterangan' => $periode
        ? 'Perbedaan penilaian antarkelompok responden · Skala '
            . $skalaMin . ' sampai ' . $skalaMax
            . ' · Kelompok dengan kurang dari ' . $minKelompok
            . ' responden disembunyikan untuk menjaga anonimitas'
        : 'Belum ada periode survei',
    'periodes' => $periodes,
    'periode' => $periode,
])

@if($periode)
  {{-- RATA-RATA PER KELOMPOK (SELURUH SEKOLAH) --}}
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    @foreach($perKelompok as $k)
      <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 shadow-sm">
        <p class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">
          {{ $k['label'] }}
        </p>

        @if($k['tampil'])
          <div class="text-2xl font-extrabold">
            <span class="inline-block min-w-[2.75rem] text-center px-2.5 py-1 rounded-md tabular-nums {{ \App\Support\DataHasil::warna($k['rata']) }}">
              {{ number_format($k['rata'], 2) }}
            </span>
          </div>
        @else
          <div class="text-sm font-bold text-gray-500 dark:text-gray-400">n &lt; {{ $minKelompok }}</div>
        @endif

        <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">{{ $k['responden'] }} responden</p>
      </div>
    @endforeach
  </div>

  {{-- MATRIKS ASPEK x KELOMPOK --}}
  <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl shadow-sm overflow-x-auto mb-6">
    <table class="w-full text-sm">
      <thead>
        <tr class="text-left text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/30">
          <th class="px-5 py-3.5 font-bold">Aspek</th>
          @foreach($kelompok as $k)
            <th class="px-3 py-3.5 font-bold text-center">{{ $k['label'] }}</th>
          @endforeach
          <th class="px-5 py-3.5 font-bold text-center">Kesenjangan</th>
        </tr>
      </thead>

      <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
        @forelse($baris as $b)
          <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-700/30 transition-colors">
            <td class="px-5 py-4 font-semibold text-gray-900 dark:text-gray-100">
              {{ $b['nama'] }}
              @if($b['bersama'])
                <span class="ml-1.5 text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300">
                  Bersama
                </span>
              @endif
            </td>

            @foreach($kelompok as $k)
              @php
                $sel = $b['sel'][$k['label']] ?? null;
              @endphp
              <td class="px-3 py-4 text-center">
                @if($sel && $sel['tampil'])
                  <span class="inline-block min-w-[2.5rem] px-2 py-1 rounded-md text-xs font-bold tabular-nums {{ \App\Support\DataHasil::warna($sel['skor']) }}">
                    {{ number_format($sel['skor'], 2) }}
                  </span>
                @elseif($sel && $sel['responden'] > 0)
                  <span class="text-[11px] text-gray-500 dark:text-gray-400">
                    n&lt;{{ $minKelompok }}
                  </span>
                @else
                  <span class="text-gray-300 dark:text-gray-600">–</span>
                @endif
              </td>
            @endforeach

            <td class="px-5 py-4 text-center font-bold text-gray-900 dark:text-gray-100 tabular-nums">
              @if($b['gap'] !== null)
                {{ number_format($b['gap'], 2) }}
              @else
                <span class="text-gray-400 font-normal">—</span>
              @endif
            </td>
          </tr>
        @empty
          <tr>
            <td class="px-5 py-10 text-center text-gray-500 dark:text-gray-400" colspan="{{ $kelompok->count() + 2 }}">
              Belum ada data jawaban survei.
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  {{-- KESIMPULAN KESENJANGAN --}}
  <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 shadow-sm mb-6">
    <h2 class="text-base font-bold text-gray-900 dark:text-white mb-2">Kesenjangan Penilaian</h2>

    @if($adaKesenjangan && $gapTerbesar)
      <p class="text-sm text-gray-600 dark:text-gray-300">
        Aspek dengan perbedaan penilaian antarkelompok terbesar:
        <span class="font-bold text-gray-900 dark:text-white">{{ $gapTerbesar['nama'] }}</span>
        dengan selisih {{ number_format($gapTerbesar['gap'], 2) }} poin
        (dihitung hanya dari kelompok dengan minimal {{ $minKelompok }} responden).
      </p>
    @else
      <p class="text-sm text-gray-500 dark:text-gray-400">
        Jumlah respons per kelompok responden belum memadai (kurang dari
        {{ $minKelompok }} responden), sehingga perbandingan dan kesimpulan
        kesenjangan belum dapat ditampilkan.
      </p>
    @endif
  </div>

  <div class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed space-y-1">
    <p>
      Kelompok responden ditentukan dari kategori responden partisipasi;
      Orang Tua/Wali dan Masyarakat dipisahkan berdasarkan jenis responden
      eksternal pada partisipasi.
    </p>
    <p>
      Jumlah responden dihitung unik per partisipasi, bukan jumlah baris jawaban.
    </p>
  </div>
@else
  <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-10 text-center text-sm text-gray-500 dark:text-gray-400 shadow-sm">
    Belum ada periode survei.
  </div>
@endif
@endsection
