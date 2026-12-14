
@extends('survei.layout.utama')

@section('title', 'Periode Survei - SMAN 2 Medan')

@section('isi')

<section class="mb-6">
    <div class="text-blue-700 dark:text-blue-400 text-xs font-bold uppercase tracking-[0.15em] mb-2">
        Pengelolaan Survei
    </div>

    <h1 class="text-[1.75rem] sm:text-[2.25rem] font-extrabold leading-[1.15] text-gray-900 dark:text-white">
        Periode <span class="text-smanda-green-dark dark:text-smanda-yellow">Survei</span>
    </h1>

    <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">
        Kelola periode pelaksanaan survei sekolah.
    </p>
</section>

@if(session('success'))
    <div class="mb-6 rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-900/30 text-emerald-800 dark:text-emerald-200 p-4 text-sm font-semibold" role="status">
        {{ session('success') }}
    </div>
@endif

@if($errors->any())
    <div class="mb-6 rounded-xl border border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-300 p-4 text-sm" role="alert">
        <p class="font-bold mb-1.5">Periksa kembali data berikut:</p>
        <ul class="list-disc pl-5 space-y-0.5">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if($mode === 'index')

    <div class="flex justify-end mb-5">
        <a href="{{ route('survei.dashboard.periode.create') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-sm font-bold shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green">
            + Tambah Periode
        </a>
    </div>

    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl shadow-sm overflow-hidden">
        @if($periode->count())
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50/70 dark:bg-gray-900/30 text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700">
                        <tr>
                            <th class="px-5 py-3.5 font-bold">Judul Survei</th>
                            <th class="px-5 py-3.5 font-bold">Tahun Ajaran</th>
                            <th class="px-5 py-3.5 font-bold">Semester</th>
                            <th class="px-5 py-3.5 font-bold">Tanggal</th>
                            <th class="px-5 py-3.5 font-bold">Status</th>
                            <th class="px-5 py-3.5 font-bold text-right">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                        @foreach($periode as $p)
                            @php
                                $badgeStatus = match ($p->status) {
                                    'Aktif' => 'bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark dark:text-smanda-green border-emerald-200/70 dark:border-emerald-800/60',
                                    'Selesai' => 'bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 border-blue-200/70 dark:border-blue-800/60',
                                    default => 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-600',
                                };
                            @endphp
                            <tr class="text-gray-700 dark:text-gray-200 hover:bg-gray-50/80 dark:hover:bg-gray-700/30 transition-colors">
                                <td class="px-5 py-4 font-semibold text-gray-900 dark:text-white">
                                    {{ $p->judul_survei }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap tabular-nums">{{ $p->tahun_ajaran }}</td>
                                <td class="px-5 py-4 whitespace-nowrap">{{ $p->semester }}</td>
                                <td class="px-5 py-4 whitespace-nowrap text-gray-600 dark:text-gray-300 tabular-nums">
                                    {{ $p->tanggal_mulai }} s.d. {{ $p->tanggal_selesai }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-bold border {{ $badgeStatus }}">
                                        {{ $p->status }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('survei.dashboard.periode.edit', $p->survei_id) }}"
                                           class="px-3 py-1.5 rounded-lg border border-gray-200 dark:border-gray-600 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green transition-colors">
                                            Edit
                                        </a>

                                        <form action="{{ route('survei.dashboard.periode.destroy', $p->survei_id) }}"
                                              method="POST"
                                              data-sv-confirm
                                              data-sv-confirm-tone="danger"
                                              data-sv-confirm-title="Hapus Periode Survei?"
                                              data-sv-confirm-message="Periode survei {{ $p->judul_survei }} akan dihapus dari daftar periode."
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

            <div class="p-4 border-t border-gray-100 dark:border-gray-700">
                {{ $periode->links() }}
            </div>
        @else
            <div class="p-12 text-center">
                <h2 class="font-bold text-gray-800 dark:text-white">
                    Belum Ada Periode Survei
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1.5">
                    Tambahkan periode survei untuk mulai mengelola pertanyaan.
                </p>
            </div>
        @endif
    </div>

@else

    @php
        $edit = $mode === 'edit';
        $action = $edit
            ? route('survei.dashboard.periode.update', $periodeData->survei_id)
            : route('survei.dashboard.periode.store');
    @endphp

    @php
        $roleSaya = session('survei.role');
        // Periode Aktif: non-admin (Humas) hanya boleh mengubah judul,
        // tahun ajaran, semester, dan menurunkan status.
        $kunciAktif = $edit
            && $roleSaya !== 'admin'
            && ($periodeData->status ?? '') === 'Aktif';

        $statusTersedia = ['Aktif', 'Selesai', 'Arsip'];
        if ($roleSaya !== 'admin') {
            if ($edit && ($periodeData->status ?? '') === 'Aktif') {
                // Memelihara status Aktif atau menurunkannya; aktivasi baru tetap terlarang (server-side).
                $statusTersedia = ['Aktif', 'Selesai', 'Arsip'];
            } elseif ($edit) {
                $statusTersedia = ['Selesai', 'Arsip'];
            } else {
                $statusTersedia = ['Arsip'];
            }
        }
    @endphp

    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl shadow-sm p-6 sm:p-7">
        <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-6">
            {{ $edit ? 'Edit Periode Survei' : 'Tambah Periode Survei' }}
        </h2>

        @if($kunciAktif)
            <div class="mb-6 rounded-xl border border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-900/30 text-amber-800 dark:text-amber-200 p-4 text-sm">
                Periode ini sedang <strong>Aktif</strong>. Tanggal mulai/selesai, skala, dan faktor
                konversi hanya dapat diubah oleh Super Admin. Humas dapat mengubah judul, tahun
                ajaran, semester, dan menurunkan status (Selesai/Arsip).
            </div>
        @endif

        <form action="{{ $action }}" method="POST" class="space-y-5">
            @csrf

            @if($edit)
                @method('PUT')
            @endif

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Judul Survei</label>
                <input type="text" name="judul_survei"
                    value="{{ old('judul_survei', $edit ? $periodeData->judul_survei : '') }}"
                    maxlength="150" required
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Deskripsi</label>
                <textarea name="deskripsi" rows="3"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">{{ old('deskripsi', $edit ? $periodeData->deskripsi : '') }}</textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Tahun Ajaran</label>
                    <input type="text" name="tahun_ajaran"
                        placeholder="Contoh: 2026/2027"
                        value="{{ old('tahun_ajaran', $edit ? $periodeData->tahun_ajaran : '') }}"
                        required
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Semester</label>
                    <select name="semester" required
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
                        <option value="">Pilih Semester</option>
                        <option value="1" @selected(old('semester', $edit ? $periodeData->semester : '') == 1)>Semester 1</option>
                        <option value="2" @selected(old('semester', $edit ? $periodeData->semester : '') == 2)>Semester 2</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Tanggal Mulai</label>
                    <input type="date" name="tanggal_mulai"
                        value="{{ old('tanggal_mulai', $edit ? $periodeData->tanggal_mulai : '') }}"
                        required @readonly($kunciAktif)
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green {{ $kunciAktif ? 'bg-gray-100 dark:bg-gray-700 cursor-not-allowed' : 'bg-white dark:bg-gray-900/60' }}">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Tanggal Selesai</label>
                    <input type="date" name="tanggal_selesai"
                        value="{{ old('tanggal_selesai', $edit ? $periodeData->tanggal_selesai : '') }}"
                        required @readonly($kunciAktif)
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green {{ $kunciAktif ? 'bg-gray-100 dark:bg-gray-700 cursor-not-allowed' : 'bg-white dark:bg-gray-900/60' }}">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Status</label>
                <select name="status" required
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
                    @foreach($statusTersedia as $status)
                        <option value="{{ $status }}"
                            @selected(old('status', $edit
                                ? $periodeData->status
                                : ($roleSaya === 'admin' ? 'Aktif' : 'Arsip')) === $status)>
                            {{ $status }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Metode IKM</label>
                <select name="metode_ikm" required
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
                    @foreach(['INTERNAL', 'KONVERSI', 'BOTH'] as $metode)
                        <option value="{{ $metode }}"
                            @selected(old('metode_ikm', $edit ? $periodeData->metode_ikm : 'BOTH') === $metode)>
                            {{ $metode }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Skala Minimum</label>
                    <input type="number" name="skala_min" min="1" max="10"
                        value="{{ old('skala_min', $edit ? $periodeData->skala_min : 1) }}"
                        required @readonly($kunciAktif)
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green {{ $kunciAktif ? 'bg-gray-100 dark:bg-gray-700 cursor-not-allowed' : 'bg-white dark:bg-gray-900/60' }}">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Skala Maksimum</label>
                    <input type="number" name="skala_max" min="2" max="10"
                        value="{{ old('skala_max', $edit ? $periodeData->skala_max : 4) }}"
                        required @readonly($kunciAktif)
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green {{ $kunciAktif ? 'bg-gray-100 dark:bg-gray-700 cursor-not-allowed' : 'bg-white dark:bg-gray-900/60' }}">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Faktor Konversi</label>
                    <input type="number" name="faktor_konversi" min="0.01" step="0.01"
                        value="{{ old('faktor_konversi', $edit ? $periodeData->faktor_konversi : 25) }}"
                        required @readonly($kunciAktif)
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green {{ $kunciAktif ? 'bg-gray-100 dark:bg-gray-700 cursor-not-allowed' : 'bg-white dark:bg-gray-900/60' }}">
                </div>
            </div>


            {{-- Pengaturan Aspek dan Kategori --}}
            <div class="border-t border-gray-200 dark:border-gray-700 pt-6">
                <h3 class="text-base font-bold text-gray-900 dark:text-white mb-1">
                    Aspek Survei
                </h3>

                <p class="text-sm text-gray-500 dark:text-gray-400 mb-5">
                    Pilih aspek yang digunakan dalam periode ini dan tentukan kategori respondennya.
                </p>

                @php
                    $pilihanAspek = old(
                        'aspek_ids',
                        $edit ? ($aspekTerpilih ?? []) : []
                    );

                    $pilihanSemua = old(
                        'semua_kategori',
                        $edit ? ($semuaKategori ?? []) : []
                    );

                    $pilihanKategori = old(
                        'kategori_ids',
                        $edit ? ($kategoriTerpilih ?? []) : []
                    );
                @endphp

                <div class="space-y-4">
                    @forelse($aspek as $item)
                        <div class="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                            <label class="flex items-center gap-3 font-semibold text-gray-800 dark:text-white cursor-pointer">
                                <input
                                    type="checkbox"
                                    name="aspek_ids[]"
                                    value="{{ $item->aspek_id }}"
                                    @checked(in_array($item->aspek_id, $pilihanAspek))
                                    class="rounded border-gray-300 dark:border-gray-600 text-smanda-green-dark focus:ring-smanda-green"
                                >

                                {{ $item->nama_aspek }}
                            </label>

<<<<<<< HEAD
                            <div class="mt-3 ml-7 space-y-2.5">
=======
                            <div class="mt-3 ml-7 space-y-2.5" data-aspek-kategori="{{ $item->aspek_id }}">
>>>>>>> main
                                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        name="semua_kategori[{{ $item->aspek_id }}]"
                                        value="1"
                                        data-semua-kategori="{{ $item->aspek_id }}"
                                        @checked(
                                            in_array($item->aspek_id, $pilihanSemua) ||
                                            isset($pilihanSemua[$item->aspek_id])
                                        )
                                        class="rounded border-gray-300 dark:border-gray-600 text-smanda-green-dark focus:ring-smanda-green"
                                    >
                                    Berlaku untuk semua kategori
                                </label>

                                <div class="text-xs font-semibold text-gray-500 dark:text-gray-400">
<<<<<<< HEAD
                                    Atau pilih kategori tertentu:
=======
                                    Atau pilih satu kategori tertentu:
>>>>>>> main
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    @foreach($kategori as $k)
                                        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300 cursor-pointer">
                                            <input
                                                type="radio"
                                                name="kategori_ids[{{ $item->aspek_id }}][]"
                                                value="{{ $k->kategori_id }}"
                                                data-kategori-tertentu="{{ $item->aspek_id }}"
                                                @checked(in_array(
                                                    $k->kategori_id,
                                                    (array) ($pilihanKategori[$item->aspek_id] ?? [])
                                                ))
<<<<<<< HEAD
                                                class="rounded border-gray-300 dark:border-gray-600 text-smanda-green-dark focus:ring-smanda-green"
=======
                                                class="border-gray-300 dark:border-gray-600 text-smanda-green-dark focus:ring-smanda-green"
>>>>>>> main
                                            >
                                            {{ $k->nama }}
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Belum ada aspek yang tersedia. Tambahkan aspek terlebih dahulu.
                        </p>
                    @endforelse
                </div>
            </div>


            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
                <a href="{{ route('survei.dashboard.periode.index') }}"
                    class="px-5 py-2.5 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-200 text-sm font-bold text-center hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green transition-colors">
                    Batal
                </a>

                <button type="submit"
                    class="px-5 py-2.5 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-sm font-bold shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green transition-colors">
                    {{ $edit ? 'Simpan Perubahan' : 'Simpan Periode' }}
                </button>
            </div>
        </form>
    </div>

    <script>
        (function () {
            document.querySelectorAll('[data-semua-kategori]').forEach(function (checkbox) {
                checkbox.addEventListener('change', function () {
                    if (!checkbox.checked) {
                        return;
                    }
                    var aspekId = checkbox.getAttribute('data-semua-kategori');
                    document.querySelectorAll('[data-kategori-tertentu="' + aspekId + '"]').forEach(function (radio) {
                        radio.checked = false;
                    });
                });
            });

            document.querySelectorAll('[data-kategori-tertentu]').forEach(function (radio) {
                radio.addEventListener('change', function () {
                    if (!radio.checked) {
                        return;
                    }
                    var aspekId = radio.getAttribute('data-kategori-tertentu');
                    var semua = document.querySelector('[data-semua-kategori="' + aspekId + '"]');
                    if (semua) {
                        semua.checked = false;
                    }
                });
            });
        })();
    </script>

@endif

@endsection
