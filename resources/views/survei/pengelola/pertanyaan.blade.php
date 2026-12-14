@extends('survei.layout.utama')

@section('title', 'Pertanyaan Survei - SMAN 2 Medan')

@section('isi')

@if($mode === 'index')

<section class="mb-6">
    <div class="text-smanda-green-dark dark:text-smanda-green text-xs font-bold uppercase tracking-[0.15em] mb-2">
        Pengelolaan Survei
    </div>

    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h1 class="text-[1.75rem] sm:text-[2.25rem] font-extrabold leading-[1.15] mb-2 text-gray-900 dark:text-white">
                Pertanyaan <span class="text-smanda-green-dark dark:text-smanda-yellow">Survei</span>
            </h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Kelola pertanyaan untuk setiap periode survei.
            </p>
        </div>

        <a href="{{ route('survei.dashboard.pertanyaan.create') }}"
           class="px-4 py-2.5 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-sm font-bold text-center shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green">
            + Tambah Pertanyaan
        </a>
    </div>
</section>

@if(session('success'))
    <div class="mb-6 p-4 rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-900/30 text-emerald-800 dark:text-emerald-200 text-sm font-semibold" role="status">
        {{ session('success') }}
    </div>
@endif

<div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl shadow-sm overflow-hidden">
    <div class="p-5 border-b border-gray-200/80 dark:border-gray-700 flex items-center justify-between gap-3">
        <div>
            <h2 class="font-bold text-gray-900 dark:text-white">Daftar Pertanyaan</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                {{ $pertanyaan->total() }} pertanyaan terdaftar
            </p>
        </div>
    </div>

    @if($pertanyaan->isEmpty())
        <div class="text-center py-14 px-6">
            <div class="text-3xl font-bold text-gray-300 dark:text-gray-600 mb-3">?</div>
            <h3 class="font-bold text-gray-800 dark:text-gray-200 mb-1">
                Belum Ada Pertanyaan
            </h3>
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-5">
                Tambahkan pertanyaan untuk mulai menyusun survei.
            </p>
            <a href="{{ route('survei.dashboard.pertanyaan.create') }}"
               class="inline-block px-4 py-2.5 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-sm font-bold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green">
                Tambah Pertanyaan
            </a>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50/70 dark:bg-gray-900/30 text-gray-500 dark:text-gray-400 text-xs uppercase tracking-wider border-b border-gray-200 dark:border-gray-700">
                    <tr>
                        <th class="px-5 py-3.5 font-bold">No.</th>
                        <th class="px-5 py-3.5 font-bold">Pertanyaan</th>
                        <th class="px-5 py-3.5 font-bold">Periode</th>
                        <th class="px-5 py-3.5 font-bold">Aspek</th>
                        <th class="px-5 py-3.5 font-bold">Jenis</th>
                        <th class="px-5 py-3.5 font-bold text-center">Urutan</th>
                        <th class="px-5 py-3.5 font-bold">Status</th>
                        <th class="px-5 py-3.5 font-bold text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                    @foreach($pertanyaan as $index => $p)
                    <tr class="text-gray-700 dark:text-gray-200 hover:bg-gray-50/80 dark:hover:bg-gray-700/30 transition-colors">
                        <td class="px-5 py-4 text-gray-500 dark:text-gray-400 tabular-nums">
                            {{ $pertanyaan->firstItem() + $index }}
                        </td>
                        <td class="px-5 py-4 min-w-[240px]">
                            <div class="font-semibold text-gray-900 dark:text-gray-100">{{ $p->teks_pertanyaan }}</div>
                            @if($p->inti)
                                <span class="inline-block mt-1 text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark dark:text-smanda-green">
                                    Pertanyaan Inti
                                </span>
                            @endif
                        </td>
                        <td class="px-5 py-4 min-w-[160px] text-gray-600 dark:text-gray-300">{{ $p->judul_survei }}</td>
                        <td class="px-5 py-4 text-gray-800 dark:text-gray-200">{{ $p->nama_aspek }}</td>
                        <td class="px-5 py-4 text-gray-700 dark:text-gray-300">{{ $p->jenis }}</td>
                        <td class="px-5 py-4 text-center tabular-nums">{{ $p->urutan }}</td>
                        <td class="px-5 py-4">
                            <span class="px-2.5 py-0.5 rounded-md text-xs font-bold {{ $p->aktif ? 'bg-emerald-50 text-smanda-green-dark dark:bg-emerald-900/30 dark:text-smanda-green' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' }}">
                                {{ $p->aktif ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('survei.dashboard.pertanyaan.edit', $p->pertanyaan_id) }}"
                                   class="px-3 py-1.5 rounded-lg border border-gray-200 dark:border-gray-600 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green transition-colors">
                                    Edit
                                </a>

                                <form method="POST"
                                      action="{{ route('survei.dashboard.pertanyaan.destroy', $p->pertanyaan_id) }}"
                                      data-sv-confirm
                                      data-sv-confirm-tone="danger"
                                      data-sv-confirm-title="Hapus Pertanyaan?"
                                      data-sv-confirm-message="Pertanyaan ini akan dihapus dari daftar pertanyaan survei."
                                      data-sv-confirm-ok="Ya, Hapus"
                                      class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="px-3 py-1.5 rounded-lg border border-red-200 dark:border-red-800 text-xs font-bold text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/30 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500 transition-colors">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="p-5 border-t border-gray-100 dark:border-gray-700">
            {{ $pertanyaan->links() }}
        </div>
    @endif
</div>

@else

<section class="mb-6">
    <div class="text-smanda-green-dark dark:text-smanda-green text-xs font-bold uppercase tracking-[0.15em] mb-2">
        Pengelolaan Survei
    </div>

    <h1 class="text-[1.75rem] sm:text-[2.25rem] font-extrabold leading-[1.15] mb-2 text-gray-900 dark:text-white">
        {{ $mode === 'create' ? 'Tambah' : 'Edit' }}
        <span class="text-smanda-green-dark dark:text-smanda-yellow">Pertanyaan</span>
    </h1>

    <p class="text-sm text-gray-500 dark:text-gray-400">
        {{ $mode === 'create' ? 'Tambahkan pertanyaan ke periode survei.' : 'Perbarui informasi pertanyaan survei.' }}
    </p>
</section>

<form method="POST"
      action="{{ $mode === 'create' ? route('survei.dashboard.pertanyaan.store') : route('survei.dashboard.pertanyaan.update', $pertanyaanData->pertanyaan_id) }}"
      class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 sm:p-7 shadow-sm max-w-3xl">

    @csrf
    @if($mode === 'edit')
        @method('PUT')
    @endif

    <div class="space-y-5">

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">
                Periode Survei
            </label>
            <select name="survei_id" required
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
                <option value="">Pilih periode survei</option>
                @foreach($survei as $s)
                    <option value="{{ $s->survei_id }}"
                        @selected(old('survei_id', $mode === 'edit' ? $pertanyaanData->survei_id : '') == $s->survei_id)>
                        {{ $s->judul_survei }}
                    </option>
                @endforeach
            </select>
            @error('survei_id')
                <p class="text-red-600 dark:text-red-400 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">
                Aspek Pertanyaan
            </label>
            <select name="aspek_id" required
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
                <option value="">Pilih aspek</option>
                @foreach($aspek as $a)
                    <option value="{{ $a->aspek_id }}"
                        @selected(old('aspek_id', $mode === 'edit' ? $pertanyaanData->aspek_id : '') == $a->aspek_id)>
                        {{ $a->nama_aspek }}
                    </option>
                @endforeach
            </select>
            @error('aspek_id')
                <p class="text-red-600 dark:text-red-400 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        @if($bolehAturTargetResponden)
            @php
                $targetRespondenTerpilihForm = (array) old(
                    'target_responden',
                    $targetRespondenTerpilih ?? ['siswa', 'guru_tendik', 'orang_tua_masyarakat']
                );
            @endphp
            <fieldset>
                <legend class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-1.5">
                    Target Responden <span class="text-red-500">*</span>
                </legend>
                <p class="text-xs text-gray-500 dark:text-gray-400 mb-3">
                    Pilih minimal satu target responden. Pertanyaan hanya akan muncul kepada responden yang dipilih.
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    @foreach(($opsiTargetResponden ?? []) as $kodeTarget => $labelTarget)
                        <label class="flex items-center gap-2.5 p-2.5 rounded-lg border border-gray-200 dark:border-gray-700 text-sm text-gray-700 dark:text-gray-300 cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-900/40">
                            <input type="checkbox"
                                   name="target_responden[]"
                                   value="{{ $kodeTarget }}"
                                   @checked(in_array($kodeTarget, $targetRespondenTerpilihForm, true))
                                   class="rounded border-gray-300 dark:border-gray-600 text-smanda-green-dark focus:ring-smanda-green">
                            <span>{{ $labelTarget }}</span>
                        </label>
                    @endforeach
                </div>
                @error('target_responden')
                    <p class="text-red-600 dark:text-red-400 text-xs mt-2">{{ $message }}</p>
                @enderror
                @error('target_responden.*')
                    <p class="text-red-600 dark:text-red-400 text-xs mt-2">{{ $message }}</p>
                @enderror
            </fieldset>
        @endif

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">
                Teks Pertanyaan
            </label>
            <textarea name="teks_pertanyaan" rows="4" required
                      class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green"
                      placeholder="Masukkan teks pertanyaan">{{ old('teks_pertanyaan', $mode === 'edit' ? $pertanyaanData->teks_pertanyaan : '') }}</textarea>
            @error('teks_pertanyaan')
                <p class="text-red-600 dark:text-red-400 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">
                    Jenis Pertanyaan
                </label>
                <select name="jenis" required
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
                    @foreach(['Skala', 'Pilihan', 'Esai'] as $jenis)
                        <option value="{{ $jenis }}"
                            @selected(old('jenis', $mode === 'edit' ? $pertanyaanData->jenis : 'Skala') === $jenis)>
                            {{ $jenis }}
                        </option>
                    @endforeach
                </select>
                @error('jenis')
                    <p class="text-red-600 dark:text-red-400 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">
                    Urutan Pertanyaan
                </label>
                <input type="number" name="urutan" min="1" required
                       value="{{ old('urutan', $mode === 'edit' ? $pertanyaanData->urutan : 1) }}"
                       class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
                @error('urutan')
                    <p class="text-red-600 dark:text-red-400 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-4 pt-1">
            <label class="flex items-center gap-2.5 text-sm text-gray-700 dark:text-gray-300 cursor-pointer">
                <input type="checkbox" name="inti" value="1"
                    @checked(old('inti', $mode === 'edit' ? $pertanyaanData->inti : false))
                    class="rounded border-gray-300 dark:border-gray-600 text-smanda-green-dark focus:ring-smanda-green">
                Pertanyaan inti
            </label>

            <label class="flex items-center gap-2.5 text-sm text-gray-700 dark:text-gray-300 cursor-pointer">
                <input type="checkbox" name="aktif" value="1"
                    @checked(old('aktif', $mode === 'edit' ? $pertanyaanData->aktif : true))
                    class="rounded border-gray-300 dark:border-gray-600 text-smanda-green-dark focus:ring-smanda-green">
                Pertanyaan aktif
            </label>
        </div>

    </div>

    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 mt-6 pt-5 border-t border-gray-100 dark:border-gray-700">
        <a href="{{ route('survei.dashboard.pertanyaan.index') }}"
           class="px-5 py-2.5 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-200 text-sm font-bold text-center hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green transition-colors">
            Batal
        </a>

        <button type="submit"
                class="px-5 py-2.5 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-sm font-bold shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green transition-colors">
            {{ $mode === 'create' ? 'Simpan Pertanyaan' : 'Simpan Perubahan' }}
        </button>
    </div>
</form>

@endif
@endsection