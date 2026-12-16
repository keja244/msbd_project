@extends('survei.layout.utama')

@section('title', 'Kelola Rencana Pembelajaran (RPM) & Silabus - SMAN 2 Medan')

@section('isi')
<section class="mb-6">
    <div class="text-smanda-green-dark dark:text-smanda-green text-xs font-bold uppercase tracking-[0.15em] mb-1">Manajemen Kurikulum</div>
    <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white">
        Kelola <span class="text-smanda-green-dark dark:text-smanda-yellow">Rencana Pembelajaran (RPM) &amp; Silabus</span>
    </h1>
</section>

@if (session('success'))
    <div class="mb-5 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 text-emerald-700 dark:text-emerald-300 text-sm">{{ session('success') }}</div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Form Tambah Perangkat RPM -->
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 shadow-sm">
        <h2 class="text-base font-extrabold text-gray-900 dark:text-white mb-4">Tambah Perangkat RPM / Silabus</h2>
        <form method="POST" enctype="multipart/form-data" action="{{ route('survei.dashboard.konten.rpm.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Mata Pelajaran *</label>
                <input type="text" name="mata_pelajaran" required placeholder="Contoh: Matematika" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Tingkat *</label>
                    <select name="tingkat" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                        <option value="X">Kelas X</option>
                        <option value="XI">Kelas XI</option>
                        <option value="XII">Kelas XII</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Semester *</label>
                    <select name="semester" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                        <option value="Ganjil">Ganjil</option>
                        <option value="Genap">Genap</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Judul Pembelajaran *</label>
                <input type="text" name="judul" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Tahun Ajaran *</label>
                    <input type="text" name="tahun_ajaran" required value="2026/2027" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Status *</label>
                    <select name="status" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                        <option value="Published">Published</option>
                        <option value="Draft">Draft</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">File Silabus (Opsional)</label>
                <input type="file" name="file_silabus" class="w-full text-xs">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">File RPM (Opsional)</label>
                <input type="file" name="file_rpm" class="w-full text-xs">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Deskripsi</label>
                <textarea name="deskripsi" rows="3" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2"></textarea>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-sm font-bold">
                + Simpan Perangkat
            </button>
        </form>
    </div>

    <!-- Daftar RPM -->
    <div class="lg:col-span-2 bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl shadow-sm overflow-hidden">
        <div class="p-5 border-b border-gray-100 dark:border-gray-700 font-extrabold text-gray-900 dark:text-white">
            Daftar Silabus &amp; Rencana Pembelajaran ({{ $rpmList->count() }})
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 dark:bg-gray-900/50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Mapel / Kelas</th>
                        <th class="px-4 py-3">Judul</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($rpmList as $rpm)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $rpm->mata_pelajaran }} ({{ $rpm->tingkat }})</td>
                        <td class="px-4 py-3">{{ $rpm->judul }}</td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded text-xs font-bold bg-emerald-50 text-smanda-green-dark">{{ $rpm->status }}</span></td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="{{ route('survei.dashboard.konten.rpm.destroy', $rpm->rpm_id) }}"
                                  data-sv-confirm data-sv-confirm-tone="danger"
                                  data-sv-confirm-title="Hapus Perangkat Pembelajaran?"
                                  data-sv-confirm-message="Perangkat &quot;{{ $rpm->judul }}&quot; akan dihapus."
                                  data-sv-confirm-ok="Ya, Hapus">
                                @csrf @method('DELETE')
                                <button type="submit" class="px-3 py-1 rounded-lg border border-red-200 text-xs font-bold text-red-600">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="px-4 py-6 text-center text-gray-400">Belum ada perangkat pembelajaran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
