@extends('survei.layout.utama')

@section('title', 'Kelola Direktori Siswa - SMAN 2 Medan')

@section('isi')
@if($mode === 'index')
<section class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <div class="text-smanda-green-dark dark:text-smanda-green text-xs font-bold uppercase tracking-[0.15em] mb-1">Direktori Kesiswaan</div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white">Direktori <span class="text-smanda-green-dark dark:text-smanda-yellow">Siswa</span></h1>
    </div>
    <a href="{{ route('survei.dashboard.konten.siswa.create') }}" class="px-4 py-2.5 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-sm font-bold shadow-sm">+ Tambah Siswa</a>
</section>

@if (session('success'))
    <div class="mb-5 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 text-emerald-700 dark:text-emerald-300 text-sm">{{ session('success') }}</div>
@endif

@if (session('error'))
    <div class="mb-5 p-4 rounded-xl bg-red-50 dark:bg-red-900/30 border border-red-200 text-red-700 dark:text-red-300 text-sm">{{ session('error') }}</div>
@endif

<!-- Form Mutasi Massal 1 Angkatan ke Alumni -->
<div class="mb-5 bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-4 sm:p-5 shadow-sm">
    <form method="POST" action="{{ route('survei.dashboard.konten.siswa.mutasi-alumni') }}"
          data-sv-confirm data-sv-confirm-tone="warning"
          data-sv-confirm-title="Mutasi Satu Angkatan ke Alumni?"
          data-sv-confirm-message="Seluruh siswa berstatus Aktif pada angkatan yang dimasukkan akan diubah menjadi Alumni."
          data-sv-confirm-ok="Ya, Mutasikan"
          class="flex flex-col sm:flex-row sm:items-end gap-3">
        @csrf
        <div class="flex-1">
            <label for="angkatan" class="block text-xs font-bold uppercase text-gray-500 mb-1">Mutasi 1 Angkatan ke Alumni (Tahun Masuk / Angkatan) *</label>
            <input id="angkatan" type="number" name="angkatan" required min="1990" max="2100" placeholder="Contoh: 2023"
                   class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2">
        </div>
        <div class="w-full sm:w-44">
            <label for="tahun_lulus" class="block text-xs font-bold uppercase text-gray-500 mb-1">Tahun Lulus</label>
            <input id="tahun_lulus" type="number" name="tahun_lulus" min="1990" max="2100" value="{{ date('Y') }}"
                   class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2">
        </div>
        <button type="submit" class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-bold shadow-sm whitespace-nowrap">
            Mutasi Angkatan ke Alumni
        </button>
    </form>
</div>

<!-- Filter & Pencarian Pengelola Siswa -->
<form method="GET" action="{{ route('survei.dashboard.konten.siswa.index') }}" class="mb-4 flex flex-col sm:flex-row sm:items-center gap-2.5">
    <input type="search" name="q" value="{{ $cari ?? '' }}" placeholder="Cari nama, NIS, NISN, atau kelas..."
           class="w-full sm:w-72 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2">
    <select name="angkatan" class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
        <option value="">Semua Angkatan</option>
        @foreach(($angkatanList ?? collect()) as $angk)
            <option value="{{ $angk }}" @selected((string) ($angkatan ?? '') === (string) $angk)>Angkatan {{ $angk }}</option>
        @endforeach
    </select>
    <select name="status" class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
        <option value="">Semua Status</option>
        @foreach(['Aktif', 'Lulus', 'Pindah', 'Keluar', 'Alumni'] as $st)
            <option value="{{ $st }}" @selected(($statusFilter ?? '') === $st)>{{ $st }}</option>
        @endforeach
    </select>
    <button type="submit" class="px-4 py-2 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-xs font-bold uppercase tracking-wider">Cari</button>
    @if(($cari ?? '') !== '' || ($angkatan ?? '') !== '' || ($statusFilter ?? '') !== '')
        <a href="{{ route('survei.dashboard.konten.siswa.index') }}" class="text-xs font-bold text-gray-500 hover:underline px-2">Reset</a>
    @endif
</form>

<div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-5 py-3">NIS</th>
                    <th class="px-5 py-3">NISN</th>
                    <th class="px-5 py-3">Nama Lengkap</th>
                    <th class="px-5 py-3">Kelas</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($items as $row)
                <tr>
                    <td class="px-5 py-3.5 tabular-nums text-gray-600 dark:text-gray-300">{{ $row->nis ?? '-' }}</td>
                    <td class="px-5 py-3.5 tabular-nums text-gray-600 dark:text-gray-300">{{ $row->nisn }}</td>
                    <td class="px-5 py-3.5 font-semibold text-gray-900 dark:text-white">{{ $row->nama_lengkap }}</td>
                    <td class="px-5 py-3.5">{{ $row->kelas }}</td>
                    <td class="px-5 py-3.5"><span class="px-2.5 py-0.5 rounded-md text-xs font-bold {{ $row->status === 'Aktif' ? 'bg-emerald-50 text-smanda-green-dark' : 'bg-gray-100 text-gray-600' }}">{{ $row->status }}</span></td>
                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                        <a href="{{ route('survei.dashboard.konten.siswa.edit', $row->siswa_id) }}" class="px-3 py-1.5 rounded-lg border border-gray-200 text-xs font-bold">Edit</a>
                        <form method="POST" action="{{ route('survei.dashboard.konten.siswa.destroy', $row->siswa_id) }}" class="inline"
                              data-sv-confirm data-sv-confirm-tone="danger"
                              data-sv-confirm-title="Hapus Data Siswa?"
                              data-sv-confirm-message="Data siswa &quot;{{ $row->nama_lengkap }}&quot; akan dihapus dari direktori."
                              data-sv-confirm-ok="Ya, Hapus">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-red-200 text-xs font-bold text-red-600">Hapus</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-5 py-8 text-center text-gray-400">Belum ada data siswa.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-gray-100 dark:border-gray-700">{{ $items->links() }}</div>
</div>
@else
<section class="mb-6">
    <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $mode === 'create' ? 'Tambah' : 'Edit' }} Data Siswa</h1>
</section>
<form method="POST" action="{{ $mode === 'create' ? route('survei.dashboard.konten.siswa.store') : route('survei.dashboard.konten.siswa.update', $item->siswa_id) }}" class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm max-w-2xl space-y-4">
    @csrf
    @if($mode === 'edit') @method('PUT') @endif
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">NISN *</label>
            <input type="text" name="nisn" required value="{{ old('nisn', $item->nisn ?? '') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
        </div>
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">NIS</label>
            <input type="text" name="nis" value="{{ old('nis', $item->nis ?? '') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
        </div>
    </div>
    <div>
        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Nama Lengkap *</label>
        <input type="text" name="nama_lengkap" required value="{{ old('nama_lengkap', $item->nama_lengkap ?? '') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Kelas *</label>
            <input type="text" name="kelas" required value="{{ old('kelas', $item->kelas ?? '') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
        </div>
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Jenis Kelamin *</label>
            <select name="jenis_kelamin" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
                <option value="L" @selected(old('jenis_kelamin', $item->jenis_kelamin ?? 'L') === 'L')>Laki-laki</option>
                <option value="P" @selected(old('jenis_kelamin', $item->jenis_kelamin ?? '') === 'P')>Perempuan</option>
            </select>
        </div>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Tahun Masuk *</label>
            <input type="number" name="tahun_masuk" required value="{{ old('tahun_masuk', $item->tahun_masuk ?? date('Y')) }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
        </div>
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Status *</label>
            <select name="status" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
                @foreach(['Aktif', 'Lulus', 'Pindah', 'Keluar', 'Alumni'] as $st)
                    <option value="{{ $st }}" @selected(old('status', $item->status ?? 'Aktif') === $st)>{{ $st }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="flex justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
        <a href="{{ route('survei.dashboard.konten.siswa.index') }}" class="px-5 py-2.5 rounded-lg border border-gray-200 text-sm font-bold">Batal</a>
        <button type="submit" class="px-5 py-2.5 rounded-lg bg-smanda-green-dark text-white text-sm font-bold hover:bg-smanda-green">Simpan</button>
    </div>
</form>
@endif
@endsection
