@extends('survei.layout.utama')

@section('title', 'Perbandingan Antarperiode - SMAN 2 Medan')

@section('isi')
@include('survei.pengelola.hasil._kerangka', [
    'labelKecil' => 'Dashboard Analisis',
    'judul' => 'Perbandingan',
    'penekanan' => 'Antarperiode',
    'keterangan' => $periode
        ? 'Nilai setiap aspek dan IKM sekolah pada tiap periode · Skala '
            . $skalaMin . ' sampai ' . $skalaMax
        : 'Belum ada periode survei',
    'periodes' => $periodes,
    'periode' => $periode,
])

@if($periode)

  {{-- PENANDA PERUBAHAN TERBESAR --}}
  @if($naikTerbesar || $turunTerbesar)
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
      <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 shadow-sm">
        <div class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">
          Peningkatan terbesar
        </div>

        @if($naikTerbesar)
          <div class="text-lg font-extrabold text-smanda-green-dark dark:text-smanda-green">
            ▲ {{ $naikTerbesar['nama'] }}
            <span class="text-sm tabular-nums">+{{ number_format($naikTerbesar['delta'], 2) }}</span>
          </div>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
            Dibanding periode sebelumnya
          </p>
        @else
          <div class="text-sm font-bold text-gray-500 dark:text-gray-400">Tidak ada peningkatan</div>
        @endif
      </div>

      <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 shadow-sm">
        <div class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">
          Penurunan terbesar
        </div>

        @if($turunTerbesar)
          <div class="text-lg font-extrabold text-red-600 dark:text-red-400">
            ▼ {{ $turunTerbesar['nama'] }}
            <span class="text-sm tabular-nums">{{ number_format($turunTerbesar['delta'], 2) }}</span>
          </div>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
            Dibanding periode sebelumnya
          </p>
        @else
          <div class="text-sm font-bold text-gray-500 dark:text-gray-400">Tidak ada penurunan</div>
        @endif
      </div>
    </div>
  @endif

  <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl shadow-sm overflow-x-auto mb-6">
    <table class="w-full text-sm">
      <thead>
        <tr class="text-left text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/30">
          <th class="px-5 py-3.5 font-bold">Aspek</th>
          @foreach($kolom as $k)
            <th class="px-5 py-3.5 font-bold">{{ $k['label'] }}</th>
          @endforeach
        </tr>
      </thead>

      <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
        <tr class="bg-gray-50/80 dark:bg-gray-700/40">
          <td class="px-5 py-4 font-extrabold text-gray-900 dark:text-white">IKM Sekolah</td>
          @foreach($kolom as $k)
            @php
              $ikm = $ikmPerPeriode[$k['id']] ?? null;
            @endphp
            <td class="px-5 py-4 whitespace-nowrap tabular-nums">
              @if($ikm)
                <div class="font-extrabold text-gray-900 dark:text-white">
                  {{ number_format($ikm['ikm'], 2) }}
                  <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">
                    ({{ number_format($ikm['konversi'], 2) }})
                  </span>
                </div>
              @else
                <span class="text-gray-400">—</span>
              @endif
            </td>
          @endforeach
        </tr>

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

            @foreach($kolom as $k)
              @php
                $sel = $b['nilai'][$k['id']] ?? null;
              @endphp
              <td class="px-5 py-4 whitespace-nowrap tabular-nums">
                @if($sel && $sel['nilai'] !== null)
                  <span class="inline-block min-w-[2.75rem] text-center px-2.5 py-1 rounded-md font-bold {{ \App\Support\DataHasil::warna($sel['nilai']) }}">
                    {{ number_format($sel['nilai'], 2) }}
                  </span>

                  @if($sel['delta'] !== null)
                    @if($sel['delta'] > 0)
                      <div class="text-[11px] font-bold text-smanda-green-dark dark:text-smanda-green mt-0.5">
                        ▲ +{{ number_format($sel['delta'], 2) }}
                      </div>
                    @elseif($sel['delta'] < 0)
                      <div class="text-[11px] font-bold text-red-600 dark:text-red-400 mt-0.5">
                        ▼ {{ number_format($sel['delta'], 2) }}
                      </div>
                    @else
                      <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">0,00</div>
                    @endif
                  @endif
                @else
                  <span class="text-gray-400">—</span>
                @endif
              </td>
            @endforeach
          </tr>
        @empty
          <tr>
            <td class="px-5 py-10 text-center text-gray-500 dark:text-gray-400" colspan="{{ count($kolom) + 1 }}">
              Belum ada data jawaban survei.
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  {{-- INTERPRETASI PERUBAHAN --}}
  @if($interpretasiIkm || $baris->contains(fn ($b) => $b['interpretasi'] !== null) || $baris->contains(fn ($b) => $b['konsisten'] !== null))
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 shadow-sm mb-6">
      <h2 class="text-base font-bold text-gray-900 dark:text-white mb-3">Interpretasi Perubahan</h2>

      @if($interpretasiIkm)
        @php
          $arahIkm = $interpretasiIkm['arah'];
          $warnaIkm = $arahIkm === 'meningkat'
            ? 'text-smanda-green-dark dark:text-smanda-green'
            : ($arahIkm === 'menurun' ? 'text-red-600 dark:text-red-400' : 'text-gray-500 dark:text-gray-400');
        @endphp
        <p class="text-sm mb-3 font-semibold {{ $warnaIkm }}">
          @if($arahIkm === 'meningkat')
            ▲ IKM meningkat
          @elseif($arahIkm === 'menurun')
            ▼ IKM menurun
          @else
            ● IKM relatif stabil
          @endif
          <span class="font-normal text-gray-600 dark:text-gray-300">
            {{ number_format($interpretasiIkm['dari'], 2) }} →
            {{ number_format($interpretasiIkm['ke'], 2) }}
            (konversi {{ number_format($interpretasiIkm['konversiDari'], 2) }} →
            {{ number_format($interpretasiIkm['konversiKe'], 2) }})
            pada {{ $interpretasiIkm['labelDari'] }} → {{ $interpretasiIkm['labelKe'] }}.
          </span>
        </p>
      @endif

      <ul class="text-sm space-y-2">
        @foreach($baris as $b)
          @if($b['interpretasi'] !== null)
            <li class="flex flex-wrap items-center gap-2">
              <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $b['nama'] }}</span>

              @if($b['interpretasi'] === 'meningkat')
                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark dark:text-smanda-green">
                  Meningkat
                </span>
              @elseif($b['interpretasi'] === 'menurun')
                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-300">
                  Menurun
                </span>
              @else
                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300">
                  Stabil
                </span>
              @endif

              @if($b['konsisten'] === 'meningkat')
                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark dark:text-smanda-green">
                  Konsisten meningkat antarperiode
                </span>
              @elseif($b['konsisten'] === 'menurun')
                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-300">
                  Konsisten menurun antarperiode
                </span>
              @endif
            </li>
          @endif
        @endforeach
      </ul>

      <p class="text-xs text-gray-500 dark:text-gray-400 mt-3">
        Perubahan dihitung dari pasangan periode berurutan terakhir yang
        keduanya memiliki nilai; perubahan dianggap stabil bila berada di
        antara -0,05 sampai +0,05. Penanda "konsisten" hanya diberikan bila
        minimal 3 periode berurutan seluruhnya memiliki nilai dan arah
        perubahannya sama.
      </p>
    </div>
  @endif

  <div class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed space-y-1">
    <p>
      Nilai dihitung dari rata-rata antar pertanyaan setiap aspek.
      Angka dalam tanda kurung pada baris IKM adalah nilai konversi
      (rata-rata dikali faktor konversi periode).
    </p>
    <p>
      Selisih (▲/▼) dihitung dibanding periode sebelumnya; periode pertama
      tidak memiliki pembanding.
    </p>
  </div>
@else
  <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-10 text-center text-sm text-gray-500 dark:text-gray-400 shadow-sm">
    Belum ada periode survei.
  </div>
@endif
@endsection
