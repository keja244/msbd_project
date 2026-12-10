@extends('survei.layout.utama')

@section('title', 'Target Partisipasi - SMAN 2 Medan')

@section('isi')
<section class="mb-6">
    <div class="text-smanda-green-dark dark:text-smanda-green text-xs font-bold uppercase tracking-[0.15em] mb-2">
        Partisipasi
    </div>

    <h1 class="text-[1.75rem] sm:text-[2.25rem] font-extrabold leading-[1.15] mb-2 text-gray-900 dark:text-white">
        Atur <span class="text-smanda-green-dark dark:text-smanda-yellow">Target Responden</span>
    </h1>

    <p class="text-sm text-gray-500 dark:text-gray-400">
        {{ $semester ?? 'Belum ada periode survei' }} · target per kelompok responden, dibiarkan kosong bila tidak ingin diubah
    </p>
</section>

@if(session('success'))
    <div class="bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 rounded-xl px-5 py-4 mb-6 text-sm font-semibold text-emerald-800 dark:text-emerald-200" role="status">
        {{ session('success') }}
    </div>
@endif

@if(!$surveiTerpilih)

    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-8 shadow-sm text-center">
        <div class="text-gray-400 dark:text-gray-500 mb-3 flex justify-center">
            <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="12" r="9" stroke-width="1.8"/>
                <circle cx="12" cy="12" r="4" stroke-width="1.8"/>
            </svg>
        </div>
        <h2 class="font-bold text-gray-800 dark:text-gray-200 mb-1">
            Belum Ada Periode Survei
        </h2>
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Tambahkan periode survei terlebih dahulu untuk mengatur target.
        </p>
    </div>

@else

    {{-- PEMILIH PERIODE --}}
    <form method="GET" action="{{ route('survei.dashboard.target') }}"
          class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 shadow-sm mb-6 flex flex-wrap items-end gap-3">
        <div class="grow min-w-[16rem]">
            <label for="survei_id" class="block text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">
                Periode survei
            </label>
            <select id="survei_id" name="survei_id"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
                @foreach($daftarSurvei as $s)
                    <option value="{{ $s->survei_id }}"
                        @selected((int) old('survei_id', $surveiTerpilih->survei_id) === (int) $s->survei_id)>
                        {{ $s->tahun_ajaran }} Semester {{ $s->semester }}
                        ({{ $s->status }})
                    </option>
                @endforeach
            </select>
        </div>

        <button type="submit"
                class="rounded-lg bg-blue-600 hover:bg-blue-700 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
            Tampilkan
        </button>
    </form>

    {{-- RINGKASAN PENCAPAIAN --}}
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm mb-6">
        <div class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">
            Pencapaian saat ini
        </div>

        @if($total)
            <div class="text-2xl font-extrabold text-gray-900 dark:text-white tabular-nums">
                {{ number_format($total['aktual']) }}
                <span class="text-sm font-semibold text-gray-500 dark:text-gray-400">
                    / {{ number_format($total['target']) }} responden
                </span>
            </div>

            <div class="flex items-center justify-between gap-2 mt-2">
                <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">
                    {{ number_format($total['persen']) }}% · hanya kelompok ber-target
                </span>

                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md {{ $total['status'] === 'Tercapai' ? 'bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark dark:text-smanda-green' : 'bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300' }}">
                    {{ $total['status'] }}
                </span>
            </div>
        @else
            <div class="text-sm font-bold text-gray-500 dark:text-gray-400">
                Belum ditentukan
            </div>
        @endif
    </div>

    {{-- FORM TARGET --}}
    <form method="POST" action="{{ route('survei.dashboard.target.simpan') }}">
        @csrf
        <input type="hidden" name="survei_id" value="{{ old('survei_id', $surveiTerpilih->survei_id) }}">

        <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm mb-6">

            <h2 class="font-bold text-gray-900 dark:text-white mb-1">
                Target per Kelompok Responden
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-6">
                Isi angka target (boleh 0 untuk kelompok tanpa target). Input yang dibiarkan
                kosong tidak mengubah target yang sudah tersimpan.
            </p>

            @foreach($kelompok as $g)
                <div class="mb-6 last:mb-0">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <div class="font-bold text-gray-900 dark:text-gray-200">
                            {{ $g['label'] }}

                            <span class="ml-1.5 text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md {{ $g['wajib'] ? 'bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark dark:text-smanda-green' : 'bg-amber-50 dark:bg-amber-900/30 text-amber-800 dark:text-amber-300' }}">
                                {{ $g['wajib'] ? 'Wajib' : 'Opsional' }}
                            </span>
                        </div>

                        <div class="text-xs text-gray-500 dark:text-gray-400">
                            Saat ini: {{ number_format($g['aktual']) }} responden ·
                            @if($g['target'] === null)
                                target belum ditentukan
                            @elseif($g['target'] === 0)
                                tanpa target
                            @else
                                target {{ number_format($g['target']) }}
                                @if($g['persen'] !== null)
                                    ({{ number_format($g['persen']) }}%)
                                @endif
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <input type="number" min="0" step="1"
                               name="{{ $g['field'] }}"
                               value="{{ old($g['field'], $g['target']) }}"
                               placeholder="Kosongkan bila tidak diubah"
                               class="w-44 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green @error($g['field']) border-red-500 @enderror">

                        <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md {{ $g['status'] === 'Tercapai' ? 'bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark dark:text-smanda-green' : ($g['status'] === 'Berjalan' ? 'bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300') }}">
                            {{ $g['status'] }}
                        </span>

                        @error($g['field'])
                            <span class="text-xs font-semibold text-red-600 dark:text-red-400">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            @endforeach

        </div>

        <button type="submit"
                class="rounded-lg bg-smanda-green-dark hover:bg-smanda-green px-6 py-2.5 text-sm font-bold text-white shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green">
            Simpan Target
        </button>
    </form>

@endif
@endsection
