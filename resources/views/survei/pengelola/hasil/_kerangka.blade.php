{{-- Kerangka bersama halaman analisis: judul + pemilih periode.
    Variabel: $labelKecil, $judul, $penekanan, $keterangan, $periodes, $periode --}}
<section class="mb-6">
  <div class="text-red-600 dark:text-red-400 text-xs font-bold uppercase tracking-[0.15em] mb-2">
    {{ $labelKecil }}
  </div>

  <h1 class="text-[1.75rem] sm:text-[2.25rem] font-extrabold leading-[1.15] mb-2 text-gray-900 dark:text-white">
    {{ $judul }} <span class="text-smanda-green-dark dark:text-smanda-yellow">{{ $penekanan }}</span>
  </h1>

  <p class="text-sm text-gray-500 dark:text-gray-400">
    {{ $keterangan }}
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
