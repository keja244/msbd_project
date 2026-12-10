
@extends('survei.layout.utama')

@section('title', 'Pengelolaan Aspek Survei')

@section('isi')

<section class="mb-6">
    <div class="text-smanda-green-dark dark:text-smanda-green text-xs font-bold uppercase tracking-[0.15em] mb-2">
        Pengaturan Survei
    </div>
    <h1 class="text-[1.75rem] sm:text-[2.25rem] font-extrabold leading-[1.15] text-gray-900 dark:text-white mb-2">
        Pengelolaan <span class="text-smanda-green-dark dark:text-smanda-yellow">Aspek</span>
    </h1>
    <p class="text-sm text-gray-500 dark:text-gray-400">
        Kelola aspek yang digunakan dalam penyusunan pertanyaan survei.
    </p>
</section>

@if (session('success'))
    <div class="mb-6 p-4 rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-900/30 text-emerald-800 dark:text-emerald-200 text-sm font-semibold" role="status">
        {{ session('success') }}
    </div>
@endif

@if ($errors->any())
    <div class="mb-6 p-4 rounded-xl border border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-300 text-sm" role="alert">
        <ul class="list-disc pl-5 space-y-0.5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if ($mode === 'index')

    <div class="flex justify-end mb-5">
        <a href="{{ route('survei.dashboard.aspek.create') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-sm font-bold shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green">
            + Tambah Aspek
        </a>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200/80 dark:border-gray-700 shadow-sm overflow-hidden">
        @if ($aspek->isEmpty())
            <div class="p-10 text-center text-sm text-gray-500 dark:text-gray-400">
                Belum ada aspek survei.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50/70 dark:bg-gray-900/30 text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700">
                        <tr>
                            <th class="px-5 py-3.5 font-bold">No.</th>
                            <th class="px-5 py-3.5 font-bold">Nama Aspek</th>
                            <th class="px-5 py-3.5 font-bold">Bobot</th>
                            <th class="px-5 py-3.5 font-bold">Jenis</th>
                            <th class="px-5 py-3.5 font-bold">Deskripsi</th>
                            <th class="px-5 py-3.5 font-bold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                        @foreach ($aspek as $item)
                            <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-700/30 transition-colors">
                                <td class="px-5 py-4 text-gray-500 dark:text-gray-400 tabular-nums">{{ $loop->iteration }}</td>
                                <td class="px-5 py-4 font-semibold text-gray-900 dark:text-gray-100">{{ $item->nama_aspek }}</td>
                                <td class="px-5 py-4 tabular-nums text-gray-700 dark:text-gray-300">{{ $item->bobot }}</td>
                                <td class="px-5 py-4">
                                    <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-bold {{ $item->bersama ? 'bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300' }}">
                                        {{ $item->bersama ? 'Bersama' : 'Khusus' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-gray-600 dark:text-gray-300">{{ $item->deskripsi ?: '-' }}</td>
                                <td class="px-5 py-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('survei.dashboard.aspek.edit', $item->aspek_id) }}"
                                           class="px-3 py-1.5 rounded-lg border border-gray-200 dark:border-gray-600 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green transition-colors">
                                            Edit
                                        </a>

                                        <form method="POST"
                                              action="{{ route('survei.dashboard.aspek.destroy', $item->aspek_id) }}"
                                              data-sv-confirm
                                              data-sv-confirm-tone="danger"
                                              data-sv-confirm-title="Hapus Aspek Survei?"
                                              data-sv-confirm-message="Aspek {{ $item->nama_aspek }} akan dihapus dari daftar aspek survei."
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
        @endif
    </div>

@elseif (in_array($mode, ['create', 'edit']))

    @php
        $isEdit = $mode === 'edit';
        $formAction = $isEdit
            ? route('survei.dashboard.aspek.update', $aspekData->aspek_id)
            : route('survei.dashboard.aspek.store');
    @endphp

    <div class="max-w-2xl bg-white dark:bg-gray-800 rounded-xl border border-gray-200/80 dark:border-gray-700 shadow-sm p-6 sm:p-7">

        <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-6">
            {{ $isEdit ? 'Edit Aspek' : 'Tambah Aspek' }}
        </h2>

        <form method="POST" action="{{ $formAction }}" class="space-y-5">
            @csrf

            @if ($isEdit)
                @method('PUT')
            @endif

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Nama Aspek</label>
                <input type="text"
                       name="nama_aspek"
                       value="{{ old('nama_aspek', $aspekData->nama_aspek ?? '') }}"
                       required
                       maxlength="100"
                       class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Bobot</label>
                <input type="number"
                       name="bobot"
                       value="{{ old('bobot', $aspekData->bobot ?? '1.00') }}"
                       min="0"
                       max="999.99"
                       step="0.01"
                       class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Deskripsi</label>
                <textarea name="deskripsi"
                          rows="4"
                          class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">{{ old('deskripsi', $aspekData->deskripsi ?? '') }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Jenis Aspek</label>
                <select name="bersama" required
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
                    <option value="1" {{ (string) old('bersama', $aspekData->bersama ?? 1) === '1' ? 'selected' : '' }}>
                        Bersama
                    </option>
                    <option value="0" {{ (string) old('bersama', $aspekData->bersama ?? 1) === '0' ? 'selected' : '' }}>
                        Khusus
                    </option>
                </select>
            </div>


            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-1.5">
                    Divisi Pengelola
                </label>

                <p class="text-xs text-gray-500 dark:text-gray-400 mb-3">
                    Pilih divisi yang berhak membuat dan mengelola pertanyaan pada aspek ini.
                </p>

                <div class="space-y-2.5">
                    @foreach ($roles as $role)
                        <label class="flex items-center gap-3 text-sm text-gray-700 dark:text-gray-300 cursor-pointer">
                            <input
                                type="checkbox"
                                name="role_ids[]"
                                value="{{ $role->role_id }}"
                                {{ in_array(
                                    (int) $role->role_id,
                                    old('role_ids', $selectedRoleIds ?? []),
                                    true
                                ) ? 'checked' : '' }}
                                class="rounded border-gray-300 dark:border-gray-600 text-smanda-green-dark focus:ring-smanda-green"
                            >
                            {{ $role->nama_role }}
                        </label>
                    @endforeach
                </div>
            </div>


            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
                <a href="{{ route('survei.dashboard.aspek.index') }}"
                   class="px-5 py-2.5 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-200 text-sm font-bold text-center hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green transition-colors">
                    Batal
                </a>

                <button type="submit"
                        class="px-5 py-2.5 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-sm font-bold shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green transition-colors">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Aspek' }}
                </button>
            </div>
        </form>
    </div>

@endif

@endsection
