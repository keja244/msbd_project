@extends('survei.dashboard.layout')

@section('title', 'Tambah Pertanyaan Survei Kurikulum - SMAN 2 Medan')

@section('isi')
<section class="mb-8">
  <div class="text-smanda-red text-xs font-bold uppercase tracking-[0.15em] mb-2">
    Manajemen Survei Kurikulum
  </div>
  <h1 class="text-[1.75rem] sm:text-[2.25rem] font-extrabold leading-[1.15] mb-2">
    Tambah <span class="text-smanda-yellow">Pertanyaan Survei</span>
  </h1>
  <p class="text-sm text-gray-500 dark:text-gray-400">
    Aspek: <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $aspek->nama_aspek ?? 'Kurikulum' }}</span> · Standar Penilaian Skala 1 sampai 4
  </p>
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
  <form action="{{ route('survei.dashboard.kurikulum.pertanyaan.store') }}" method="POST" class="space-y-5">
    @csrf

    <div>
      <label for="teks_pertanyaan" class="block text-sm font-bold text-gray-700 dark:text-gray-200 mb-1.5">
        Teks Pertanyaan
      </label>
      <textarea name="teks_pertanyaan" id="teks_pertanyaan" rows="3" required
        class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 text-sm focus:border-smanda-blue focus:ring-smanda-blue"
        placeholder="Contoh: Bagaimana kejelasan penyampaian materi pembelajaran dan evaluasi akademik oleh guru di SMAN 2 Medan?">{{ old('teks_pertanyaan') }}</textarea>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div>
        <label for="jenis" class="block text-sm font-bold text-gray-700 dark:text-gray-200 mb-1.5">
          Jenis Jawaban
        </label>
        <select name="jenis" id="jenis" required
          class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 text-sm focus:border-smanda-blue focus:ring-smanda-blue">
          <option value="Skala" {{ old('jenis') === 'Skala' ? 'selected' : '' }}>
            Skala Nilai 1 s/d 4 (1 = Sangat Tidak Puas, 4 = Puas)
          </option>
          <option value="Isian" {{ old('jenis') === 'Isian' ? 'selected' : '' }}>
            Isian Terbuka / Saran (Teks)
          </option>
        </select>
      </div>

      <div>
        <label for="urutan" class="block text-sm font-bold text-gray-700 dark:text-gray-200 mb-1.5">
          Nomor Urut Tampil
        </label>
        <input type="number" name="urutan" id="urutan" min="1" value="{{ old('urutan', $nextUrutan ?? 1) }}" required
          class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 text-sm focus:border-smanda-blue focus:ring-smanda-blue">
      </div>
    </div>

    <div>
      <span class="block text-sm font-bold text-gray-700 dark:text-gray-200 mb-2">
        Target Kategori Responden
      </span>
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        @foreach($kategoriList as $kat)
          <label class="flex items-center gap-2.5 p-3 border border-gray-200 dark:border-gray-700 rounded-xl cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-900/50">
            <input type="checkbox" name="kategori_id[]" value="{{ $kat->kategori_id }}"
              {{ in_array($kat->kategori_id, old('kategori_id', [1, 2])) ? 'checked' : '' }}
              class="rounded text-smanda-blue focus:ring-smanda-blue">
            <span class="text-sm font-medium text-gray-700 dark:text-gray-200">{{ $kat->nama }}</span>
          </label>
        @endforeach
      </div>
    </div>

    <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
      <a href="{{ route('survei.dashboard.kurikulum.pertanyaan') }}" class="px-4 py-2 text-sm font-semibold text-gray-500 hover:text-gray-800 dark:hover:text-gray-200">
        Batal
      </a>
      <button type="submit" class="px-5 py-2.5 bg-smanda-blue hover:opacity-90 text-white text-sm font-bold rounded-xl transition">
        Simpan Pertanyaan
      </button>
    </div>
  </form>
</div>
@endsection