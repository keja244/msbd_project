@extends('survei.layout.utama')

@section('title', 'Rekomendasi Tindak Lanjut - SMAN 2 Medan')

@section('isi')
@include('survei.pengelola.hasil._kerangka', [
    'labelKecil' => 'Dashboard Analisis',
    'judul' => 'Rekomendasi',
    'penekanan' => 'Tindak Lanjut',
    'keterangan' => $periode
        ? 'Dihasilkan otomatis dari aturan sederhana atas data periode terpilih · Skala '
            . $skalaMin . ' sampai ' . $skalaMax
        : 'Belum ada periode survei',
    'periodes' => $periodes,
    'periode' => $periode,
])

@if($periode)
  @forelse($items as $item)
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 border-l-4 border-l-smanda-green-dark dark:border-l-smanda-green rounded-xl p-5 shadow-sm mb-4">
      <h2 class="text-base font-extrabold text-gray-900 dark:text-white mb-3">{{ $item['judul'] }}</h2>

      <dl class="space-y-2.5 text-sm">
        <div>
          <dt class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">Temuan</dt>
          <dd class="text-gray-700 dark:text-gray-300 mt-0.5">{{ $item['temuan'] }}</dd>
        </div>

        @if(!empty($item['divisi']))
          <div>
            <dt class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">Divisi terkait</dt>
            <dd class="text-gray-700 dark:text-gray-300 mt-0.5">{{ implode(', ', $item['divisi']) }}</dd>
          </div>
        @endif

        <div>
          <dt class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">Tindakan</dt>
          <dd class="text-gray-700 dark:text-gray-300 mt-0.5">{{ $item['tindakan'] }}</dd>
        </div>

        <div>
          <dt class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">Indikator evaluasi periode berikutnya</dt>
          <dd class="text-gray-700 dark:text-gray-300 mt-0.5">{{ $item['indikator'] }}</dd>
        </div>
      </dl>
    </div>
  @empty
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-10 text-center text-sm text-gray-500 dark:text-gray-400 shadow-sm">
      Belum ada rekomendasi.
    </div>
  @endforelse

  <div class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed mt-2">
    <p>
      Rekomendasi dihasilkan otomatis dari aturan sederhana di atas data jawaban
      survei periode terpilih, bukan hasil analisis otomatis tingkat lanjut.
      Keputusan tindak lanjut tetap berada pada pengelola survei.
    </p>
  </div>
@else
  <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-10 text-center text-sm text-gray-500 dark:text-gray-400 shadow-sm">
    Belum ada periode survei.
  </div>
@endif
@endsection
