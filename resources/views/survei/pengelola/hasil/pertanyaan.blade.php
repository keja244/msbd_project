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
          class="w-full sm:w-80 px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-sm font-semibold focus:ring-2 focus:ring-smanda-green focus:outline-none"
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

  <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl shadow-sm overflow-x-auto mb-6">
    @if(count($baris))
      @php
        $denganNilai = collect($baris)->filter(fn ($b) => $b->rata !== null)->values();
        $pertama = $denganNilai->first();
        $terakhir = $denganNilai->last();
      @endphp

      <table class="w-full text-sm">
        <thead>
          <tr class="text-left text-xs uppercase tracking-wider text-gray-400 border-b border-gray-100 dark:border-gray-700">
            <th class="px-5 py-4 font-bold">Pertanyaan</th>
            <th class="px-5 py-4 font-bold">Aspek</th>
            <th class="px-5 py-4 font-bold text-center">Rata-rata</th>
            <th class="px-5 py-4 font-bold text-center">Jawaban</th>
            <th class="px-5 py-4 font-bold text-center">Responden</th>
          </tr>
        </thead>

        <tbody>
          @foreach($baris as $b)
            <tr class="border-b border-gray-50 dark:border-gray-700/60 last:border-0">
              <td class="px-5 py-4">
                {{ $b->teks_pertanyaan }}

                @if($b->rata !== null && $pertama && $b->pertanyaan_id === $pertama->pertanyaan_id)
                  <span class="ml-1.5 text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-red-100 dark:bg-red-900/40 text-smanda-red">
                    Terendah
                  </span>
                @elseif($b->rata !== null && $terakhir && $b->pertanyaan_id === $terakhir->pertanyaan_id && $denganNilai->count() > 1)
                  <span class="ml-1.5 text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-green-100 dark:bg-green-900/40 text-smanda-green">
                    Tertinggi
                  </span>
                @endif
              </td>

              <td class="px-5 py-4 font-semibold whitespace-nowrap">
                {{ $b->nama_aspek }}
              </td>

              <td class="px-5 py-4 text-center">
                @if($b->rata !== null)
                  <span class="inline-block min-w-[2.75rem] text-center px-2.5 py-1 rounded-lg font-bold {{ \App\Support\DataHasil::warna($b->rata) }}">
                    {{ number_format($b->rata, 2) }}
                  </span>
                @else
                  <span class="text-gray-400">—</span>
                @endif
              </td>

              <td class="px-5 py-4 text-center">{{ $b->jumlah_jawaban }}</td>
              <td class="px-5 py-4 text-center">{{ $b->jumlah_responden }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @else
      <p class="text-sm text-gray-400 text-center py-16">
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
  <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl p-10 text-center text-sm text-gray-400 shadow-sm">
    Belum ada periode survei.
  </div>
@endif
@endsection
