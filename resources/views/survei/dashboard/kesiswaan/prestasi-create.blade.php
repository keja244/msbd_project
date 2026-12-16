@extends('survei.dashboard.layout')

@section('title', 'Tambah Prestasi - SMAN 2 Medan')

@section('isi')
<section class="mb-8">
  <div class="text-smanda-red text-xs font-bold uppercase tracking-[0.15em] mb-2">
    Manajemen Kesiswaan
  </div>
  <h1 class="text-[1.75rem] sm:text-[2.25rem] font-extrabold leading-[1.15] mb-2">
    Tambah <span class="text-smanda-yellow">Data Prestasi</span>
  </h1>
</section>

@if ($errors->any())
  <div class="mb-6 p-4 rounded-2xl bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 text-sm">
    <ul class="list-disc pl-5 space-y-1">
      @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
      @endforeach
    </ul>
  </div>
@endif

<div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl shadow-sm p-6 sm:p-7 max-w-3xl">
  <form action="{{ route('survei.dashboard.kesiswaan.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
    @csrf

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div>
        <label for="nama_kejuaraan" class="block text-sm font-bold text-gray-700 dark:text-gray-200 mb-1.5">Nama Kejuaraan</label>
        <input type="text" name="nama_kejuaraan" id="nama_kejuaraan" value="{{ old('nama_kejuaraan') }}" required maxlength="150"
          class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 text-sm"
          placeholder="Contoh: Olimpiade Sains Nasional (OSN)">
      </div>

      <div>
        <label for="nama_kegiatan" class="block text-sm font-bold text-gray-700 dark:text-gray-200 mb-1.5">Nama Kegiatan / Bidang (Opsional)</label>
        <input type="text" name="nama_kegiatan" id="nama_kegiatan" value="{{ old('nama_kegiatan') }}" maxlength="150"
          class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 text-sm"
          placeholder="Contoh: Bidang Informatika / Tim Basket Putra">
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <div>
        <label for="juara" class="block text-sm font-bold text-gray-700 dark:text-gray-200 mb-1.5">Peringkat / Juara</label>
        <input type="text" name="juara" id="juara" value="{{ old('juara') }}" required maxlength="50"
          class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 text-sm"
          placeholder="Contoh: Juara 1 / Medali Emas">
      </div>

      <div>
        <label for="tingkat" class="block text-sm font-bold text-gray-700 dark:text-gray-200 mb-1.5">Tingkat</label>
        <select name="tingkat" id="tingkat" required
          class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 text-sm">
          @foreach(['Kabupaten', 'Provinsi', 'Nasional', 'Internasional'] as $t)
            <option value="{{ $t }}" {{ old('tingkat') === $t ? 'selected' : '' }}>{{ $t }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label for="tahun" class="block text-sm font-bold text-gray-700 dark:text-gray-200 mb-1.5">Tahun</label>
        <input type="number" name="tahun" id="tahun" value="{{ old('tahun', date('Y')) }}" required min="2000" max="2100"
          class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 text-sm">
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div>
        <label for="penyelenggara" class="block text-sm font-bold text-gray-700 dark:text-gray-200 mb-1.5">Penyelenggara (Opsional)</label>
        <input type="text" name="penyelenggara" id="penyelenggara" value="{{ old('penyelenggara') }}" maxlength="100"
          class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 text-sm"
          placeholder="Contoh: Kemendikdasmen / Dinas Pendidikan">
      </div>

      @if($ekskulList->isNotEmpty())
        <div>
          <label for="ekskul_id" class="block text-sm font-bold text-gray-700 dark:text-gray-200 mb-1.5">Terkait Ekskul (Opsional)</label>
          <select name="ekskul_id" id="ekskul_id"
            class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 text-sm">
            <option value="">— Umum / Non-Ekskul —</option>
            @foreach($ekskulList as $e)
              <option value="{{ $e->ekskul_id }}" {{ (string) old('ekskul_id') === (string) $e->ekskul_id ? 'selected' : '' }}>
                {{ $e->nama_ekskul ?? $e->nama_kegiatan ?? $e->nama ?? 'Ekskul #'.$e->ekskul_id }}
              </option>
            @endforeach
          </select>
        </div>
      @endif
    </div>

    @include('survei.components.gambar-field', [
      'id' => 'kesiswaan_prestasi_foto',
      'label' => 'Foto Dokumentasi / Sertifikat (Opsional)',
      'fileName' => 'foto',
      'urlName' => 'foto_url',
      'currentValue' => null,
      'placeholder' => 'uploads/prestasi/foto.jpg atau https://...',
    ])

    <div>
      <label for="keterangan" class="block text-sm font-bold text-gray-700 dark:text-gray-200 mb-1.5">Keterangan / Nama Siswa Peraih (Opsional)</label>
      <textarea name="keterangan" id="keterangan" rows="3"
        class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 text-sm"
        placeholder="Catatan tambahan atau daftar nama siswa/tim peraih prestasi...">{{ old('keterangan') }}</textarea>
    </div>

    <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
      <a href="{{ route('survei.dashboard.kesiswaan.index') }}" class="px-4 py-2 text-sm font-semibold text-gray-500 hover:text-gray-800">Batal</a>
      <button type="submit" class="px-5 py-2.5 bg-smanda-green hover:opacity-90 text-white text-sm font-bold rounded-xl transition">
        Simpan Prestasi
      </button>
    </div>
  </form>
</div>
@endsection