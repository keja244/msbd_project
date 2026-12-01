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
      <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl p-5 shadow-sm">
        <div class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-2">
          Peningkatan terbesar
        </div>

        @if($naikTerbesar)
          <div class="text-lg font-extrabold text-smanda-green">
            ▲ {{ $naikTerbesar['nama'] }}
            <span class="text-sm">+{{ number_format($naikTerbesar['delta'], 2) }}</span>
          </div>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
            Dibanding periode sebelumnya
          </p>
        @else
          <div class="text-sm font-bold text-gray-400">Tidak ada peningkatan</div>
        @endif
      </div>

      <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl p-5 shadow-sm">
        <div class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-2">
          Penurunan terbesar
        </div>

        @if($turunTerbesar)
          <div class="text-lg font-extrabold text-smanda-red">
            ▼ {{ $turunTerbesar['nama'] }}
            <span class="text-sm">{{ number_format($turunTerbesar['delta'], 2) }}</span>
          </div>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
            Dibanding periode sebelumnya
          </p>
        @else
          <div class="text-sm font-bold text-gray-400">Tidak ada penurunan</div>
        @endif
      </div>
    </div>
  @endif

  <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl shadow-sm overflow-x-auto mb-6">
    <table class="w-full text-sm">
      <thead>
        <tr class="text-left text-xs uppercase tracking-wider text-gray-400 border-b border-gray-100 dark:border-gray-700">
          <th class="px-5 py-4 font-bold">Aspek</th>
          @foreach($kolom as $k)
            <th class="px-5 py-4 font-bold">{{ $k['label'] }}</th>
          @endforeach
        </tr>
      </thead>

      <tbody>
        <tr class="border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-700/40">
          <td class="px-5 py-4 font-extrabold">IKM Sekolah</td>
          @foreach($kolom as $k)
            @php
              $ikm = $ikmPerPeriode[$k['id']] ?? null;
            @endphp
            <td class="px-5 py-4 whitespace-nowrap">
              @if($ikm)
                <div class="font-extrabold">
                  {{ number_format($ikm['ikm'], 2) }}
                  <span class="text-xs font-semibold text-gray-400">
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
          <tr class="border-b border-gray-50 dark:border-gray-700/60 last:border-0">
            <td class="px-5 py-4 font-semibold">
              {{ $b['nama'] }}
              @if($b['bersama'])
                <span class="ml-1.5 text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-blue-100 dark:bg-blue-900/40 text-smanda-blue">
                  Bersama
                </span>
              @endif
            </td>

            @foreach($kolom as $k)
              @php
                $sel = $b['nilai'][$k['id']] ?? null;
              @endphp
              <td class="px-5 py-4 whitespace-nowrap">
                @if($sel && $sel['nilai'] !== null)
                  <span class="inline-block min-w-[2.75rem] text-center px-2.5 py-1 rounded-lg font-bold {{ \App\Support\DataHasil::warna($sel['nilai']) }}">
                    {{ number_format($sel['nilai'], 2) }}
                  </span>

                  @if($sel['delta'] !== null)
                    @if($sel['delta'] > 0)
                      <div class="text-[11px] font-bold text-smanda-green">
                        ▲ +{{ number_format($sel['delta'], 2) }}
                      </div>
                    @elseif($sel['delta'] < 0)
                      <div class="text-[11px] font-bold text-smanda-red">
                        ▼ {{ number_format($sel['delta'], 2) }}
                      </div>
                    @else
                      <div class="text-[11px] text-gray-400">0,00</div>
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
            <td class="px-5 py-10 text-center text-gray-400" colspan="{{ count($kolom) + 1 }}">
              Belum ada data jawaban survei.
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  {{-- INTERPRETASI PERUBAHAN --}}
  @if($interpretasiIkm || $baris->contains(fn ($b) => $b['interpretasi'] !== null) || $baris->contains(fn ($b) => $b['konsisten'] !== null))
    <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl p-5 shadow-sm mb-6">
      <h2 class="text-lg font-bold mb-3">Interpretasi Perubahan</h2>

      @if($interpretasiIkm)
        @php
          $arahIkm = $interpretasiIkm['arah'];
          $warnaIkm = $arahIkm === 'meningkat'
            ? 'text-smanda-green'
            : ($arahIkm === 'menurun' ? 'text-smanda-red' : 'text-gray-500 dark:text-gray-400');
        @endphp
        <p class="text-sm mb-3 {{ $warnaIkm }}">
          @if($arahIkm === 'meningkat')
            ▲ IKM meningkat
          @elseif($arahIkm === 'menurun')
            ▼ IKM menurun
          @else
            ● IKM relatif stabil
          @endif
          <span class="text-gray-500 dark:text-gray-400">
            {{ number_format($interpretasiIkm['dari'], 2) }} →
            {{ number_format($interpretasiIkm['ke'], 2) }}
            (konversi {{ number_format($interpretasiIkm['konversiDari'], 2) }} →
            {{ number_format($interpretasiIkm['konversiKe'], 2) }})
            pada {{ $interpretasiIkm['labelDari'] }} → {{ $interpretasiIkm['labelKe'] }}.
          </span>
        </p>
      @endif

      <ul class="text-sm space-y-1.5">
        @foreach($baris as $b)
          @if($b['interpretasi'] !== null)
            <li class="flex flex-wrap items-center gap-2">
              <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $b['nama'] }}</span>

              @if($b['interpretasi'] === 'meningkat')
                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-900/40 text-smanda-green">
                  Meningkat
                </span>
              @elseif($b['interpretasi'] === 'menurun')
                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-red-100 dark:bg-red-900/40 text-smanda-red">
                  Menurun
                </span>
              @else
                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400">
                  Stabil
                </span>
              @endif

              @if($b['konsisten'] === 'meningkat')
                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-900/40 text-smanda-green">
                  Konsisten meningkat antarperiode
                </span>
              @elseif($b['konsisten'] === 'menurun')
                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-red-100 dark:bg-red-900/40 text-smanda-red">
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
  <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl p-10 text-center text-sm text-gray-400 shadow-sm">
    Belum ada periode survei.
  </div>
@endif
@endsection
