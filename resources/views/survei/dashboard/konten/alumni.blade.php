@extends('survei.layout.utama')

@section('title', 'Kelola Direktori Alumni - SMAN 2 Medan')

@section('isi')
@if($mode === 'index')
<section class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <div class="text-smanda-green-dark dark:text-smanda-green text-xs font-bold uppercase tracking-[0.15em] mb-1">Direktori Kesiswaan</div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white">Direktori <span class="text-smanda-green-dark dark:text-smanda-yellow">Alumni</span></h1>
    </div>
    <a href="{{ route('survei.dashboard.konten.alumni.create') }}" class="px-4 py-2.5 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-sm font-bold shadow-sm">+ Tambah Alumni</a>
</section>

@if (session('success'))
    <div class="mb-5 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 text-emerald-700 dark:text-emerald-300 text-sm">{{ session('success') }}</div>
@endif

<form method="GET" action="{{ route('survei.dashboard.konten.alumni.index') }}" class="mb-4 flex flex-col sm:flex-row sm:items-center gap-2.5">
    <input type="search" name="q" value="{{ $cari ?? '' }}" placeholder="Cari nama, NIS/NISN, PTN, atau pekerjaan..."
           class="w-full sm:w-80 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2">
    <select name="tahun_lulus" class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
        <option value="">Semua Tahun Lulus</option>
        @foreach(($tahunList ?? collect()) as $th)
            <option value="{{ $th }}" @selected((string) ($tahunLulus ?? '') === (string) $th)>Lulus {{ $th }}</option>
        @endforeach
    </select>
    <button type="submit" class="px-4 py-2 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-xs font-bold uppercase tracking-wider">Cari</button>
    @if(($cari ?? '') !== '' || ($tahunLulus ?? '') !== '')
        <a href="{{ route('survei.dashboard.konten.alumni.index') }}" class="text-xs font-bold text-gray-500 hover:underline px-2">Reset</a>
    @endif
</form>

<div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-5 py-3">Nama Alumni</th>
                    <th class="px-5 py-3">Tahun Lulus</th>
                    <th class="px-5 py-3">Perguruan Tinggi / Jurusan</th>
                    <th class="px-5 py-3">Pekerjaan</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($items as $row)
                <tr>
                    <td class="px-5 py-3.5">
                        <div class="font-semibold text-gray-900 dark:text-white">{{ $row->nama_lengkap }}</div>
                        <div class="text-xs text-gray-500">NISN: {{ $row->nisn }}</div>
                    </td>
                    <td class="px-5 py-3.5 tabular-nums">{{ $row->tahun_lulus }}</td>
                    <td class="px-5 py-3.5 text-gray-600 dark:text-gray-300">
                        <div>{{ $row->perguruan_tinggi ?? '-' }}</div>
                        <div class="text-xs text-gray-400">{{ $row->jurusan_lanjutan ?? '' }}</div>
                    </td>
                    <td class="px-5 py-3.5 text-gray-600 dark:text-gray-300">{{ $row->pekerjaan_saat_ini ?? '-' }}</td>
                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                        <a href="{{ route('survei.dashboard.konten.alumni.edit', $row->alumni_id) }}" class="px-3 py-1.5 rounded-lg border border-gray-200 text-xs font-bold">Edit</a>
                        <form method="POST" action="{{ route('survei.dashboard.konten.alumni.destroy', $row->alumni_id) }}" class="inline"
                              data-sv-confirm data-sv-confirm-tone="danger"
                              data-sv-confirm-title="Hapus Data Alumni?"
                              data-sv-confirm-message="Data alumni &quot;{{ $row->nama_lengkap }}&quot; akan dihapus dari direktori."
                              data-sv-confirm-ok="Ya, Hapus">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-red-200 text-xs font-bold text-red-600">Hapus</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-5 py-8 text-center text-gray-400">Belum ada data alumni.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-gray-100 dark:border-gray-700">{{ $items->links() }}</div>
</div>
@else
<section class="mb-6">
    <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $mode === 'create' ? 'Tambah' : 'Edit' }} Data Alumni</h1>
</section>
<form method="POST" action="{{ $mode === 'create' ? route('survei.dashboard.konten.alumni.store') : route('survei.dashboard.konten.alumni.update', $item->alumni_id) }}" class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm max-w-2xl space-y-4">
    @csrf
    @if($mode === 'edit') @method('PUT') @endif

    @if($mode === 'create')
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Pilih Siswa *</label>
            <select name="siswa_id" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
                <option value="">-- Pilih Siswa --</option>
                @foreach($siswaList as $s)
                    <option value="{{ $s->siswa_id }}" @selected(old('siswa_id') == $s->siswa_id)>{{ $s->nama_lengkap }} ({{ $s->nisn }} - {{ $s->kelas }})</option>
                @endforeach
            </select>
        </div>
    @else
        <div class="p-3 rounded-lg bg-gray-50 dark:bg-gray-900/50 text-sm font-bold">
            {{ $item->nama_lengkap }} (NISN: {{ $item->nisn }})
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Tahun Lulus *</label>
            <input type="number" name="tahun_lulus" required min="1990" max="2100" value="{{ old('tahun_lulus', $item->tahun_lulus ?? date('Y')) }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
        </div>
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Jalur Masuk PTN/PTS</label>
            <input type="text" name="jalur_masuk" value="{{ old('jalur_masuk', $item->jalur_masuk ?? '') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
        </div>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Perguruan Tinggi</label>
            <input type="text" name="perguruan_tinggi" value="{{ old('perguruan_tinggi', $item->perguruan_tinggi ?? '') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
        </div>
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Jurusan Lanjutan</label>
            <input type="text" name="jurusan_lanjutan" value="{{ old('jurusan_lanjutan', $item->jurusan_lanjutan ?? '') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
        </div>
    </div>
    <div>
        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Pekerjaan Saat Ini (Jika Bekerja)</label>
        <input type="text" name="pekerjaan_saat_ini" value="{{ old('pekerjaan_saat_ini', $item->pekerjaan_saat_ini ?? '') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
    </div>
    <div class="flex justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
        <a href="{{ route('survei.dashboard.konten.alumni.index') }}" class="px-5 py-2.5 rounded-lg border border-gray-200 text-sm font-bold">Batal</a>
        <button type="submit" class="px-5 py-2.5 rounded-lg bg-smanda-green-dark text-white text-sm font-bold hover:bg-smanda-green">Simpan</button>
    </div>
</form>
@endif
@endsection
