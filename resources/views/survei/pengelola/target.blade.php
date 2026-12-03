@extends('survei.layout.utama')

@section('title', 'Target Partisipasi - SMAN 2 Medan')

@section('isi')
<section class="mb-8">
    <div class="text-smanda-green text-xs font-bold uppercase tracking-[0.15em] mb-2">
        Partisipasi
    </div>

    <h1 class="text-[1.75rem] sm:text-[2.5rem] font-extrabold leading-[1.15] mb-2">
        Atur <span class="text-smanda-yellow">Target Responden</span>
    </h1>

    <p class="text-sm text-gray-500 dark:text-gray-400">
        {{ $semester ?? 'Belum ada periode survei' }} · target per kelompok responden, dibiarkan kosong bila tidak ingin diubah
    </p>
</section>

@if(session('success'))
    <div class="bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 rounded-2xl px-5 py-4 mb-6 text-sm font-semibold text-smanda-green">
        {{ session('success') }}
    </div>
@endif

@if(!$surveiTerpilih)

    <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl p-8 shadow-sm text-center">
        <div class="text-gray-400 mb-3">
            <i class="fas fa-bullseye text-3xl"></i>
        </div>
        <h2 class="font-bold text-gray-700 dark:text-gray-200 mb-1">
            Belum Ada Periode Survei
        </h2>
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Tambahkan periode survei terlebih dahulu untuk mengatur target.
        </p>
    </div>

@else

    {{-- PEMILIH PERIODE --}}
    <form method="GET" action="{{ route('survei.dashboard.target') }}"
          class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl p-5 shadow-sm mb-6 flex flex-wrap items-end gap-3">
        <div class="grow min-w-[16rem]">
            <label for="survei_id" class="block text-xs font-bold uppercase tracking-wider text-gray-400 mb-2">
                Periode survei
            </label>
            <select id="survei_id" name="survei_id"
                    class="w-full rounded-xl border border-gray-300 dark:border-gray-600 dark:bg-gray-700 p-3 text-sm">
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
                class="rounded-xl bg-smanda-blue px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:opacity-90">
            Tampilkan
        </button>
    </form>

    {{-- RINGKASAN PENCAPAIAN --}}
    <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl p-7 shadow-sm mb-6">
        <div class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-2">
            Pencapaian saat ini
        </div>

        @if($total)
            <div class="text-2xl font-extrabold text-gray-800 dark:text-white">
                {{ number_format($total['aktual']) }}
                <span class="text-sm font-semibold text-gray-500 dark:text-gray-400">
                    / {{ number_format($total['target']) }} responden
                </span>
            </div>

            <div class="flex items-center justify-between gap-2 mt-2">
                <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">
                    {{ number_format($total['persen']) }}% · hanya kelompok ber-target
                </span>

                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full {{ $total['status'] === 'Tercapai' ? 'bg-emerald-100 dark:bg-emerald-900/40 text-smanda-green' : 'bg-blue-100 dark:bg-blue-900/40 text-smanda-blue' }}">
                    {{ $total['status'] }}
                </span>
            </div>
        @else
            <div class="text-sm font-bold text-gray-400">
                Belum ditentukan
            </div>
        @endif
    </div>

    {{-- FORM TARGET --}}
    <form method="POST" action="{{ route('survei.dashboard.target.simpan') }}">
        @csrf
        <input type="hidden" name="survei_id" value="{{ old('survei_id', $surveiTerpilih->survei_id) }}">

        <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl p-7 shadow-sm mb-6">

            <h2 class="font-bold text-gray-800 dark:text-white mb-1">
                Target per Kelompok Responden
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-6">
                Isi angka target (boleh 0 untuk kelompok tanpa target). Input yang dibiarkan
                kosong tidak mengubah target yang sudah tersimpan.
            </p>

            @foreach($kelompok as $g)
                <div class="mb-6 last:mb-0">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <div class="font-bold text-gray-800 dark:text-gray-200">
                            {{ $g['label'] }}

                            <span class="ml-1.5 text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full {{ $g['wajib'] ? 'bg-emerald-100 dark:bg-emerald-900/40 text-smanda-green' : 'bg-yellow-100 dark:bg-yellow-900/40 text-smanda-yellow' }}">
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
                               class="w-40 rounded-xl border border-gray-300 dark:border-gray-600 dark:bg-gray-700 p-3 text-sm @error($g['field']) border-smanda-red @enderror">

                        <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full {{ $g['status'] === 'Tercapai' ? 'bg-emerald-100 dark:bg-emerald-900/40 text-smanda-green' : ($g['status'] === 'Berjalan' ? 'bg-blue-100 dark:bg-blue-900/40 text-smanda-blue' : 'bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400') }}">
                            {{ $g['status'] }}
                        </span>

                        @error($g['field'])
                            <span class="text-xs font-semibold text-smanda-red">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            @endforeach

        </div>

        <button type="submit"
                class="rounded-xl bg-smanda-green px-6 py-3 text-sm font-bold text-white shadow-sm transition hover:opacity-90">
            Simpan Target
        </button>
    </form>

@endif
@endsection
