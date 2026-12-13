@extends('survei.layout.utama')

@section('title', 'Tambah Pertanyaan Survei Sarpras - SMAN 2 Medan')

@section('isi')
<section class="mb-6">
  <div class="flex items-center gap-2 mb-2">
    <a href="{{ route('survei.dashboard.sarpras.pertanyaan') }}" class="text-xs font-bold uppercase tracking-wider text-smanda-green-dark dark:text-smanda-green hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green rounded">
      ← Kembali ke Daftar Pertanyaan
    </a>
  </div>
  <div class="text-red-600 dark:text-red-400 text-xs font-bold uppercase tracking-[0.15em] mb-1">
    Manajemen Survei Sarpras
  </div>
  <h1 class="text-2xl sm:text-3xl font-extrabold leading-[1.15] mb-2 text-gray-900 dark:text-white">
    Tambah <span class="text-smanda-green-dark dark:text-smanda-yellow">Pertanyaan Survei</span>
  </h1>
  <p class="text-sm text-gray-500 dark:text-gray-400">
    Aspek: <span class="font-semibold text-gray-700 dark:text-gray-200">Sarana &amp; Prasarana</span> · Standar Penilaian Skala 1 sampai 4
  </p>
</section>

@if ($errors->any())
  <div class="mb-6 p-4 rounded-xl bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 text-sm" role="alert">
    <ul class="list-disc pl-5 space-y-1">
      @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
      @endforeach
    </ul>
  </div>
@endif

<div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl shadow-sm p-6 sm:p-7 max-w-3xl">
  <form action="{{ route('survei.dashboard.sarpras.pertanyaan.store') }}" method="POST" class="space-y-5">
    @csrf

    <div>
      <label for="teks_pertanyaan" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">
        Teks Pertanyaan <span class="text-red-500">*</span>
      </label>
      <textarea name="teks_pertanyaan" id="teks_pertanyaan" rows="3" required
        class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-gray-900 dark:text-gray-100 text-sm focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green"
        placeholder="Contoh: Bagaimana kondisi kebersihan dan kenyamanan ruang kelas di SMAN 2 Medan?">{{ old('teks_pertanyaan') }}</textarea>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div>
        <label for="jenis" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">
          Jenis Jawaban <span class="text-red-500">*</span>
        </label>
        <select name="jenis" id="jenis" required
          class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-gray-900 dark:text-gray-100 text-sm focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
          <option value="Skala" {{ old('jenis') === 'Skala' ? 'selected' : '' }}>
            Skala Nilai 1 s/d 4 (1 = Tidak Baik, 4 = Sangat Baik)
          </option>
          <option value="Esai" {{ old('jenis') === 'Esai' ? 'selected' : '' }}>
            Esai / Isian Terbuka (Teks)
          </option>
        </select>
      </div>

      <div>
        <label for="urutan" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">
          Nomor Urut Tampil <span class="text-red-500">*</span>
        </label>
        <input type="number" name="urutan" id="urutan" min="1" value="{{ old('urutan', $nextUrutan ?? 1) }}" required
          class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-gray-900 dark:text-gray-100 text-sm focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
      </div>
    </div>

    @php
      $targetTerpilihForm = (array) old('target_responden', $targetRespondenTerpilih ?? ['siswa', 'guru_tendik', 'orang_tua_masyarakat']);
    @endphp
    <fieldset>
      <legend class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">
        Target Responden <span class="text-red-500">*</span>
      </legend>
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
        @foreach(($opsiTargetResponden ?? []) as $kodeTarget => $labelTarget)
          <label class="flex items-center gap-2.5 p-2.5 rounded-lg border border-gray-200 dark:border-gray-700 text-sm text-gray-700 dark:text-gray-300 cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-900/40">
            <input type="checkbox" name="target_responden[]" value="{{ $kodeTarget }}"
              @checked(in_array($kodeTarget, $targetTerpilihForm, true))
              class="rounded border-gray-300 dark:border-gray-600 text-smanda-green-dark focus:ring-smanda-green">
            <span>{{ $labelTarget }}</span>
          </label>
        @endforeach
      </div>
    </fieldset>

    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
      <a href="{{ route('survei.dashboard.sarpras.pertanyaan') }}" class="px-5 py-2.5 rounded-lg border border-gray-200 dark:border-gray-600 text-sm font-bold text-center text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green transition-colors">
        Batal
      </a>
      <button type="submit" class="px-5 py-2.5 bg-smanda-green-dark hover:bg-smanda-green text-white text-sm font-bold rounded-lg shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green transition-colors">
        Simpan Pertanyaan
      </button>
    </div>
  </form>
</div>
@endsection