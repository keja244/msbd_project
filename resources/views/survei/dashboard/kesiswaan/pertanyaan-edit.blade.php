@extends('survei.dashboard.layout')

@section('title', 'Edit Pertanyaan Survei Kesiswaan - SMAN 2 Medan')

@section('isi')
<section class="mb-8">
  <div class="text-smanda-red text-xs font-bold uppercase tracking-[0.15em] mb-2">
    Manajemen Survei Kesiswaan
  </div>
  <h1 class="text-[1.75rem] sm:text-[2.25rem] font-extrabold leading-[1.15] mb-2">
    Edit <span class="text-smanda-yellow">Pertanyaan Survei</span>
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
  <form action="{{ route('survei.dashboard.kesiswaan.pertanyaan.update', $pertanyaan->pertanyaan_id) }}" method="POST" class="space-y-5">
    @csrf
    @method('PUT')

    <div>
      <label for="teks_pertanyaan" class="block text-sm font-bold text-gray-700 dark:text-gray-200 mb-1.5">Teks Pertanyaan</label>
      <textarea name="teks_pertanyaan" id="teks_pertanyaan" rows="3" required
        class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 text-sm">{{ old('teks_pertanyaan', $pertanyaan->teks_pertanyaan) }}</textarea>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <div>
        <label for="jenis" class="block text-sm font-bold text-gray-700 dark:text-gray-200 mb-1.5">Jenis Jawaban</label>
        <select name="jenis" id="jenis" required
          class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 text-sm">
          <option value="Skala" {{ old('jenis', $pertanyaan->jenis) === 'Skala' ? 'selected' : '' }}>Skala Nilai 1 s/d 4</option>
          <option value="Isian" {{ old('jenis', $pertanyaan->jenis) === 'Isian' ? 'selected' : '' }}>Isian Terbuka / Saran</option>
        </select>
      </div>

      <div>
        <label for="urutan" class="block text-sm font-bold text-gray-700 dark:text-gray-200 mb-1.5">Nomor Urut</label>
        <input type="number" name="urutan" id="urutan" min="1" value="{{ old('urutan', $pertanyaan->urutan) }}" required
          class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 text-sm">
      </div>

      <div>
        <label for="aktif" class="block text-sm font-bold text-gray-700 dark:text-gray-200 mb-1.5">Status Tampil</label>
        <select name="aktif" id="aktif"
          class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 text-sm">
          <option value="1" {{ (int) old('aktif', $pertanyaan->aktif) === 1 ? 'selected' : '' }}>Aktif</option>
          <option value="0" {{ (int) old('aktif', $pertanyaan->aktif) === 0 ? 'selected' : '' }}>Nonaktif</option>
        </select>
      </div>
    </div>

    <div>
      <span class="block text-sm font-bold text-gray-700 dark:text-gray-200 mb-2">Target Kategori Responden</span>
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        @foreach($kategoriList as $kat)
          <label class="flex items-center gap-2.5 p-3 border border-gray-200 dark:border-gray-700 rounded-xl cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-900/50">
            <input type="checkbox" name="kategori_id[]" value="{{ $kat->kategori_id }}"
              {{ in_array($kat->kategori_id, old('kategori_id', $selectedKategori)) ? 'checked' : '' }}
              class="rounded text-smanda-blue focus:ring-smanda-blue">
            <span class="text-sm font-medium text-gray-700 dark:text-gray-200">{{ $kat->nama }}</span>
          </label>
        @endforeach
      </div>
    </div>

    <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
      <a href="{{ route('survei.dashboard.kesiswaan.pertanyaan') }}" class="px-4 py-2 text-sm font-semibold text-gray-500 hover:text-gray-800">Batal</a>
      <button type="submit" class="px-5 py-2.5 bg-smanda-blue hover:opacity-90 text-white text-sm font-bold rounded-xl transition">
        Simpan Perubahan
      </button>
    </div>
  </form>
</div>
@endsection