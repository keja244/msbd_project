@extends('survei.layout.utama')

@section('title', 'Evaluasi Pertanyaan - SMAN 2 Medan')

@section('isi')
@include('survei.pengelola.hasil._kerangka', [
    'labelKecil' => 'Dashboard Analisis',
    'judul' => 'Evaluasi',
    'penekanan' => 'Pertanyaan',
    'keterangan' => $periode
        ? 'Skor setiap pertanyaan Skala aktif pada periode terpilih, diurutkan dari nilai terendah · Skala '
            . $skalaMin . ' sampai ' . $skalaMax
        : 'Belum ada periode survei',
    'periodes' => $periodes,
    'periode' => $periode,
])

@if($periode)
  {{-- FILTER ASPEK (hanya bila ada lebih dari satu aspek terlihat) --}}
  @if($opsiAspek->count() > 1)
    <div class="mb-6">
      <form method="GET" action="{{ url()->current() }}">
        <input type="hidden" name="periode" value="{{ $periode->survei_id }}">

        <label for="filter_aspek"
               class="block text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">
          Filter Aspek
        </label>

        <select
          name="filter_aspek"
          id="filter_aspek"
          onchange="this.form.submit()"
          class="w-full sm:w-80 px-3.5 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-sm font-semibold text-gray-900 dark:text-white focus:ring-2 focus:ring-smanda-green focus:border-smanda-green focus:outline-none"
        >
          <option value="">Semua Aspek</option>
          @foreach($opsiAspek as $item)
            <option value="{{ $item->aspek_id }}" @selected($filterAspek == $item->aspek_id)>
              {{ $item->nama_aspek }}
            </option>
          @endforeach
        </select>
      </form>
    </div>
  @endif

  <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl shadow-sm overflow-x-auto mb-6">
    @if(count($baris))
      @php
        $denganNilai = collect($baris)->filter(fn ($b) => $b->rata !== null)->values();
        $pertama = $denganNilai->first();
        $terakhir = $denganNilai->last();
      @endphp

      <table class="w-full text-sm">
        <thead>
          <tr class="text-left text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/30">
            <th class="px-5 py-3.5 font-bold">Pertanyaan</th>
            <th class="px-5 py-3.5 font-bold">Aspek</th>
            <th class="px-5 py-3.5 font-bold text-center">Rata-rata</th>
            <th class="px-5 py-3.5 font-bold text-center">Jawaban</th>
            <th class="px-5 py-3.5 font-bold text-center">Responden</th>
          </tr>
        </thead>

        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
          @foreach($baris as $b)
            <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-700/30 transition-colors">
              <td class="px-5 py-4 text-gray-900 dark:text-gray-100">
                {{ $b->teks_pertanyaan }}

                @if($b->rata !== null && $pertama && $b->pertanyaan_id === $pertama->pertanyaan_id)
                  <span class="ml-1.5 text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-300">
                    Terendah
                  </span>
                @elseif($b->rata !== null && $terakhir && $b->pertanyaan_id === $terakhir->pertanyaan_id && $denganNilai->count() > 1)
                  <span class="ml-1.5 text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark dark:text-smanda-green">
                    Tertinggi
                  </span>
                @endif
              </td>

              <td class="px-5 py-4 font-semibold text-gray-800 dark:text-gray-200 whitespace-nowrap">
                {{ $b->nama_aspek }}
              </td>

              <td class="px-5 py-4 text-center">
                @if($b->rata !== null)
                  <span class="inline-block min-w-[2.75rem] text-center px-2.5 py-1 rounded-md font-bold tabular-nums {{ \App\Support\DataHasil::warna($b->rata) }}">
                    {{ number_format($b->rata, 2) }}
                  </span>
                @else
                  <span class="text-gray-400">—</span>
                @endif
              </td>

              <td class="px-5 py-4 text-center tabular-nums text-gray-700 dark:text-gray-300">{{ $b->jumlah_jawaban }}</td>
              <td class="px-5 py-4 text-center tabular-nums text-gray-700 dark:text-gray-300">{{ $b->jumlah_responden }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @else
      <p class="text-sm text-gray-500 dark:text-gray-400 text-center py-16">
        Belum ada pertanyaan Skala aktif pada periode ini.
      </p>
    @endif
  </div>

  <div class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed space-y-1">
    <p>
      Hanya pertanyaan jenis Skala yang aktif dan belum dihapus yang dievaluasi.
      Pertanyaan tanpa jawaban ditampilkan dengan tanda — di urutan awal.
    </p>
    <p>
      Responden dihitung unik per partisipasi, bukan jumlah baris jawaban.
    </p>
  </div>
@else
  <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-10 text-center text-sm text-gray-500 dark:text-gray-400 shadow-sm">
    Belum ada periode survei.
  </div>
@endif
@endsection
