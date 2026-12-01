{{-- Kerangka bersama halaman analisis: judul + pemilih periode.
    Variabel: $labelKecil, $judul, $penekanan, $keterangan, $periodes, $periode --}}
<section class="mb-8">
  <div class="text-smanda-red text-xs font-bold uppercase tracking-[0.15em] mb-2">
    {{ $labelKecil }}
  </div>

  <h1 class="text-[1.75rem] sm:text-[2.5rem] font-extrabold leading-[1.15] mb-2">
    {{ $judul }} <span class="text-smanda-yellow">{{ $penekanan }}</span>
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
        class="w-full sm:w-80 px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-sm font-semibold focus:ring-2 focus:ring-smanda-green focus:outline-none"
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
