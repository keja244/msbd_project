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
<<<<<<< HEAD
    <div class="p-5 border-b border-gray-200/80 dark:border-gray-700 flex items-center justify-between gap-3">
=======
    <div class="p-5 border-b border-gray-200/80 dark:border-gray-700 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
>>>>>>> main
        <div>
            <h2 class="font-bold text-gray-900 dark:text-white">Daftar Pertanyaan</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                {{ $pertanyaan->total() }} pertanyaan terdaftar
<<<<<<< HEAD
            </p>
        </div>
=======
                @if($periodeTerpilih)
                    · {{ $periodeTerpilih->judul_survei }}
                @else
                    · Semua Periode
                @endif

                @if($aspekTerpilih)
                    · {{ $aspekTerpilih->nama_aspek }}
                @else
                    · Semua Aspek
                @endif
            </p>
        </div>

        <form method="GET"
            action="{{ route('survei.dashboard.pertanyaan.index') }}"
            class="flex flex-col sm:flex-row sm:items-center gap-3 w-full md:w-auto">

            <div class="flex items-center gap-2">
                <label for="filter-survei-id"
                    class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 whitespace-nowrap">
                    Periode
                </label>

                <select id="filter-survei-id"
                        name="survei_id"
                        onchange="this.form.submit()"
                        class="w-full md:w-72 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-xs sm:text-sm text-gray-900 dark:text-white px-3 py-2 focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">

                    <option value="semua" @selected($filterSurveiId === 'semua')>
                        Semua Periode
                    </option>

                    @foreach($daftarPeriode as $itemPeriode)
                        <option value="{{ $itemPeriode->survei_id }}"
                            @selected($filterSurveiId === (string) $itemPeriode->survei_id)>
                            {{ $itemPeriode->judul_survei }} - TA {{ $itemPeriode->tahun_ajaran }}
                            ({{ (int) $itemPeriode->semester === 1 ? 'Ganjil' : 'Genap' }})
                            [{{ $itemPeriode->status }}]
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2">
                <label for="filter-aspek-id"
                    class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 whitespace-nowrap">
                    Aspek
                </label>

                <select id="filter-aspek-id"
                        name="aspek_id"
                        onchange="this.form.submit()"
                        class="w-full md:w-52 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-xs sm:text-sm text-gray-900 dark:text-white px-3 py-2 focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">

                    <option value="semua" @selected($filterAspekId === 'semua')>
                        Semua Aspek
                    </option>

                    @foreach($daftarAspek as $itemAspek)
                        <option value="{{ $itemAspek->aspek_id }}"
                            @selected($filterAspekId === (string) $itemAspek->aspek_id)>
                            {{ $itemAspek->nama_aspek }}
                        </option>
                    @endforeach
                </select>
            </div>
        </form>
>>>>>>> main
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
<<<<<<< HEAD
                        <td class="px-5 py-4 min-w-[160px] text-gray-600 dark:text-gray-300">{{ $p->judul_survei }}</td>
=======
                        <td class="px-5 py-4 min-w-[190px] text-gray-600 dark:text-gray-300">
                            <div class="font-medium text-gray-800 dark:text-gray-200">{{ $p->judul_survei }}</div>
                            <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px] text-gray-500 dark:text-gray-400">
                                <span>TA {{ $p->tahun_ajaran }} · {{ (int) $p->semester === 1 ? 'Ganjil' : 'Genap' }}</span>
                                <span class="px-1.5 py-0.5 rounded font-bold {{ ($p->status_survei ?? '') === 'Aktif' ? 'bg-emerald-50 text-smanda-green-dark dark:bg-emerald-900/30 dark:text-smanda-green' : (($p->status_survei ?? '') === 'Selesai' ? 'bg-sky-50 text-sky-700 dark:bg-sky-900/30 dark:text-sky-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300') }}">
                                    {{ $p->status_survei }}
                                </span>
                            </div>
                        </td>
>>>>>>> main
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
<<<<<<< HEAD
                                      action="{{ route('survei.dashboard.pertanyaan.destroy', $p->pertanyaan_id) }}"
                                      data-sv-confirm
                                      data-sv-confirm-tone="danger"
                                      data-sv-confirm-title="Hapus Pertanyaan?"
                                      data-sv-confirm-message="Pertanyaan ini akan dihapus dari daftar pertanyaan survei."
                                      data-sv-confirm-ok="Ya, Hapus"
                                      class="inline">
=======
                                    action="{{ route('survei.dashboard.pertanyaan.destroy', $p->pertanyaan_id) }}"
                                    data-sv-confirm
                                    data-sv-confirm-tone="danger"
                                    data-sv-confirm-title="Hapus Pertanyaan?"
                                    data-sv-confirm-message="Pertanyaan ini akan dihapus dari daftar pertanyaan survei."
                                    data-sv-confirm-ok="Ya, Hapus"
                                    class="inline">
>>>>>>> main
                                    @csrf

                                    <input type="hidden" name="survei_id" value="{{ $filterSurveiId }}">
                                    <input type="hidden" name="aspek_id" value="{{ $filterAspekId }}">

                                    @method('DELETE')
<<<<<<< HEAD
=======

>>>>>>> main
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
<<<<<<< HEAD
                    $targetRespondenTerpilih ?? ['siswa', 'guru_tendik', 'orang_tua_masyarakat']
=======
                    $targetRespondenTerpilih ?? []
>>>>>>> main
                );
            @endphp
            <fieldset>
                <legend class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-1.5">
<<<<<<< HEAD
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
=======
                    Target Responden
                </legend>
                <p class="text-xs text-gray-500 dark:text-gray-400 mb-3">
                    Pilih minimal satu kategori. Pertanyaan lama tanpa target tersimpan menampilkan target berdasarkan kategori aspek.
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    @foreach($targetResponden as $target)
                        <label class="flex items-center gap-2.5 text-sm text-gray-700 dark:text-gray-300 cursor-pointer">
                            <input type="checkbox"
                                   name="target_responden[]"
                                   value="{{ $target->target_responden_id }}"
                                   @checked(in_array($target->target_responden_id, $targetRespondenTerpilihForm))
                                   class="rounded border-gray-300 dark:border-gray-600 text-smanda-green-dark focus:ring-smanda-green">
                            {{ $target->nama }}
>>>>>>> main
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
<<<<<<< HEAD
                <select name="jenis" required
=======
                <select id="jenis-pertanyaan" name="jenis" required
>>>>>>> main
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

<<<<<<< HEAD
=======
        @php
            $jenisSaatIni = old('jenis', $mode === 'edit' ? $pertanyaanData->jenis : 'Skala');
            $opsiForm = old('opsi', $opsiPertanyaan ?? []);
            if (!is_array($opsiForm)) {
                $opsiForm = [];
            }
            $opsiForm = array_values($opsiForm);
            if ($opsiForm === [] && $jenisSaatIni === 'Pilihan') {
                $opsiForm = [
                    ['opsi_id' => '', 'teks_opsi' => '', 'urutan' => 1],
                    ['opsi_id' => '', 'teks_opsi' => '', 'urutan' => 2],
                ];
            }
            $opsiTerpakaiDaftar = array_map('intval', $opsiTerpakaiIds ?? []);
        @endphp

        <div id="blok-opsi-pertanyaan"
             class="rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/40 p-4 sm:p-5 space-y-3 {{ $jenisSaatIni === 'Pilihan' ? '' : 'hidden' }}">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-200">
                        Opsi Jawaban
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Wajib minimal 2 opsi untuk pertanyaan jenis Pilihan. Teks dan urutan tidak boleh duplikat.
                    </p>
                </div>

                <button type="button"
                        id="btn-tambah-opsi"
                        class="px-3 py-1.5 rounded-lg border border-smanda-green-dark/30 dark:border-smanda-green/40 bg-white dark:bg-gray-800 text-xs font-bold text-smanda-green-dark dark:text-smanda-green hover:bg-emerald-50 dark:hover:bg-emerald-900/20 transition-colors">
                    + Tambah Opsi
                </button>
            </div>

            @error('opsi')
                <p class="text-red-600 dark:text-red-400 text-xs font-medium">{{ $message }}</p>
            @enderror

            <div id="daftar-opsi-pertanyaan" class="space-y-3">
                @foreach($opsiForm as $idx => $opsiItem)
                    @php
                        $opsiIdItem = isset($opsiItem['opsi_id']) && $opsiItem['opsi_id'] !== '' ? (int) $opsiItem['opsi_id'] : null;
                        $sudahDipakai = $opsiIdItem !== null && in_array($opsiIdItem, $opsiTerpakaiDaftar, true);
                    @endphp
                    <div class="baris-opsi rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-3 space-y-2">
                        <input type="hidden" name="opsi[{{ $idx }}][opsi_id]" value="{{ $opsiIdItem ?? '' }}">

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-start">
                            <div class="sm:col-span-7">
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">
                                    Teks Opsi
                                </label>
                                <input type="text"
                                       name="opsi[{{ $idx }}][teks_opsi]"
                                       maxlength="255"
                                       value="{{ $opsiItem['teks_opsi'] ?? '' }}"
                                       placeholder="Masukkan teks opsi jawaban"
                                       class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white px-3 py-2 focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
                                @error("opsi.{$idx}.teks_opsi")
                                    <p class="text-red-600 dark:text-red-400 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">
                                    Urutan
                                </label>
                                <input type="number"
                                       name="opsi[{{ $idx }}][urutan]"
                                       min="1"
                                       value="{{ $opsiItem['urutan'] ?? ($idx + 1) }}"
                                       class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white px-3 py-2 focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
                                @error("opsi.{$idx}.urutan")
                                    <p class="text-red-600 dark:text-red-400 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="sm:col-span-3 flex flex-col sm:items-end justify-end pt-1 sm:pt-5 gap-1.5">
                                @if($sudahDipakai)
                                    <span class="inline-block text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-amber-50 dark:bg-amber-900/30 text-amber-700 dark:text-amber-300">
                                        Sudah dipakai jawaban
                                    </span>
                                    <button type="button"
                                            disabled
                                            class="px-3 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 text-xs font-bold text-gray-400 dark:text-gray-500 cursor-not-allowed">
                                        Hapus
                                    </button>
                                @else
                                    <button type="button"
                                            data-hapus-opsi
                                            class="px-3 py-1.5 rounded-lg border border-red-200 dark:border-red-800 text-xs font-bold text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/30 transition-colors">
                                        Hapus
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

>>>>>>> main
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

<script>
    (function () {
        var selectJenis = document.getElementById('jenis-pertanyaan');
        var blokOpsi = document.getElementById('blok-opsi-pertanyaan');
        var daftarOpsi = document.getElementById('daftar-opsi-pertanyaan');
        var btnTambah = document.getElementById('btn-tambah-opsi');

        if (!selectJenis || !blokOpsi || !daftarOpsi || !btnTambah) {
            return;
        }

        function buatBarisOpsi(urutanDefault) {
            var idx = daftarOpsi.querySelectorAll('.baris-opsi').length;
            var wrapper = document.createElement('div');
            wrapper.className = 'baris-opsi rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-3 space-y-2';
            wrapper.innerHTML = ''
                + '<input type="hidden" name="opsi[' + idx + '][opsi_id]" value="">'
                + '<div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-start">'
                + '  <div class="sm:col-span-7">'
                + '    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">Teks Opsi</label>'
                + '    <input type="text" name="opsi[' + idx + '][teks_opsi]" maxlength="255" placeholder="Masukkan teks opsi jawaban" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white px-3 py-2 focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">'
                + '  </div>'
                + '  <div class="sm:col-span-2">'
                + '    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">Urutan</label>'
                + '    <input type="number" name="opsi[' + idx + '][urutan]" min="1" value="' + urutanDefault + '" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white px-3 py-2 focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">'
                + '  </div>'
                + '  <div class="sm:col-span-3 flex flex-col sm:items-end justify-end pt-1 sm:pt-5 gap-1.5">'
                + '    <button type="button" data-hapus-opsi class="px-3 py-1.5 rounded-lg border border-red-200 dark:border-red-800 text-xs font-bold text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/30 transition-colors">Hapus</button>'
                + '  </div>'
                + '</div>';
            return wrapper;
        }

        function indeksUlangNama() {
            daftarOpsi.querySelectorAll('.baris-opsi').forEach(function (baris, idx) {
                var idInput = baris.querySelector('input[type="hidden"]');
                var teksInput = baris.querySelector('input[type="text"]');
                var urutanInput = baris.querySelector('input[type="number"]');
                if (idInput) idInput.name = 'opsi[' + idx + '][opsi_id]';
                if (teksInput) teksInput.name = 'opsi[' + idx + '][teks_opsi]';
                if (urutanInput) urutanInput.name = 'opsi[' + idx + '][urutan]';
            });
        }

        function sinkronkanTampilanOpsi() {
            var isPilihan = selectJenis.value === 'Pilihan';
            blokOpsi.classList.toggle('hidden', !isPilihan);

            if (isPilihan && daftarOpsi.querySelectorAll('.baris-opsi').length === 0) {
                daftarOpsi.appendChild(buatBarisOpsi(1));
                daftarOpsi.appendChild(buatBarisOpsi(2));
            }

            blokOpsi.querySelectorAll('input').forEach(function (input) {
                input.disabled = !isPilihan;
            });
        }

        btnTambah.addEventListener('click', function () {
            var maxUrutan = 0;
            daftarOpsi.querySelectorAll('input[type="number"]').forEach(function (input) {
                var val = parseInt(input.value, 10);
                if (!isNaN(val) && val > maxUrutan) {
                    maxUrutan = val;
                }
            });
            daftarOpsi.appendChild(buatBarisOpsi(maxUrutan + 1));
            indeksUlangNama();
            sinkronkanTampilanOpsi();
        });

        daftarOpsi.addEventListener('click', function (e) {
            var tombol = e.target.closest('[data-hapus-opsi]');
            if (!tombol || tombol.disabled) {
                return;
            }
            var baris = tombol.closest('.baris-opsi');
            if (baris) {
                baris.remove();
                indeksUlangNama();
            }
        });

        selectJenis.addEventListener('change', sinkronkanTampilanOpsi);
        sinkronkanTampilanOpsi();
    })();
</script>

@endif
@endsection