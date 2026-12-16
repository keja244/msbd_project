@extends('survei.layout.utama')

@section('title', 'Edit Perangkat RPM - SMAN 2 Medan')

@section('isi')
<section class="mb-6 flex items-center justify-between gap-4">
    <div>
        <div class="text-smanda-green-dark dark:text-smanda-green text-xs font-bold uppercase tracking-[0.15em] mb-1">Manajemen Kurikulum</div>
        <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white">Edit Perangkat RPM / Silabus</h1>
    </div>
    <a href="{{ route('survei.dashboard.konten.rpm.index') }}" class="px-4 py-2 rounded-lg border border-gray-200 dark:border-gray-700 text-xs font-bold text-gray-600 dark:text-gray-300">
        &larr; Kembali
    </a>
</section>

@if ($errors->any())
    <div class="mb-5 p-4 rounded-xl bg-red-50 dark:bg-red-900/30 border border-red-200 text-red-700 dark:text-red-300 text-sm">
        <ul class="list-disc pl-5 space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" enctype="multipart/form-data" action="{{ route('survei.dashboard.konten.rpm.update', $rpm->rpm_id) }}"
      class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm max-w-2xl space-y-4">
    @csrf
    @method('PUT')

    <div>
        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Mata Pelajaran *</label>
        <input type="text" name="mata_pelajaran" required value="{{ old('mata_pelajaran', $rpm->mata_pelajaran) }}"
               class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Tingkat *</label>
            <select name="tingkat" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
                @foreach(['X', 'XI', 'XII'] as $t)
                    <option value="{{ $t }}" @selected(old('tingkat', $rpm->tingkat) === $t)>Kelas {{ $t }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Semester *</label>
            <select name="semester" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
                <option value="Ganjil" @selected(old('semester', $rpm->semester) === 'Ganjil')>Ganjil</option>
                <option value="Genap" @selected(old('semester', $rpm->semester) === 'Genap')>Genap</option>
            </select>
        </div>
    </div>

    <div>
        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Judul Pembelajaran *</label>
        <input type="text" name="judul" required value="{{ old('judul', $rpm->judul) }}"
               class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Tahun Ajaran *</label>
            <input type="text" name="tahun_ajaran" required value="{{ old('tahun_ajaran', $rpm->tahun_ajaran) }}"
                   class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
        </div>
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Status *</label>
            <select name="status" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
                <option value="Published" @selected(old('status', $rpm->status) === 'Published')>Published</option>
                <option value="Draft" @selected(old('status', $rpm->status) === 'Draft')>Draft</option>
            </select>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">File Silabus (Opsional)</label>
            @if($rpm->file_silabus)
                <p class="text-[11px] text-emerald-700 dark:text-emerald-400 mb-1 truncate">Saat ini: {{ basename($rpm->file_silabus) }}</p>
            @endif
            <input type="file" name="file_silabus" accept=".pdf,.doc,.docx,.txt"
                   class="w-full text-xs text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700 rounded-lg p-1.5 bg-gray-50/70 dark:bg-gray-900/40 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-smanda-green-dark hover:file:bg-emerald-100 cursor-pointer">
        </div>
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">File RPM (Opsional)</label>
            @if($rpm->file_rpm)
                <p class="text-[11px] text-emerald-700 dark:text-emerald-400 mb-1 truncate">Saat ini: {{ basename($rpm->file_rpm) }}</p>
            @endif
            <input type="file" name="file_rpm" accept=".pdf,.doc,.docx,.txt"
                   class="w-full text-xs text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700 rounded-lg p-1.5 bg-gray-50/70 dark:bg-gray-900/40 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-smanda-green-dark hover:file:bg-emerald-100 cursor-pointer">
        </div>
    </div>

    @include('survei.components.rpm-dropzone', [
        'id' => 'rpm_edit_gambar',
        'name' => 'gambar',
        'urlName' => 'gambar_url',
        'label' => 'Gambar / Sampul Perangkat (Opsional)',
        'currentValue' => $rpm->gambar,
    ])

    <div>
        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Deskripsi</label>
        <textarea name="deskripsi" rows="3" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">{{ old('deskripsi', $rpm->deskripsi) }}</textarea>
    </div>

    <div class="flex justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
        <a href="{{ route('survei.dashboard.konten.rpm.index') }}" class="px-5 py-2.5 rounded-lg border border-gray-200 text-sm font-bold">Batal</a>
        <button type="submit" class="px-5 py-2.5 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-sm font-bold">Simpan Perubahan</button>
    </div>
</form>
@endsection
