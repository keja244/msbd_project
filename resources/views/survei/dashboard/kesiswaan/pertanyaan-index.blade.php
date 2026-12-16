@extends('survei.dashboard.layout')

@section('title', 'Pertanyaan Survei Kesiswaan - SMAN 2 Medan')

@section('isi')
<section class="mb-8 flex flex-wrap items-end justify-between gap-4">
  <div>
    <div class="text-smanda-red text-xs font-bold uppercase tracking-[0.15em] mb-2">
      Manajemen Survei Kesiswaan
    </div>
    <h1 class="text-[1.75rem] sm:text-[2.25rem] font-extrabold leading-[1.15] mb-2">
      Pertanyaan <span class="text-smanda-yellow">Aspek Kesiswaan</span>
    </h1>
    <p class="text-sm text-gray-500 dark:text-gray-400">
      {{ $periode ? $periode->tahun_ajaran.' · Semester '.$periode->semester : 'Periode Aktif' }} · Skala Penilaian 1–4
    </p>
  </div>

  <a href="{{ route('survei.dashboard.kesiswaan.pertanyaan.create') }}"
     class="px-5 py-2.5 rounded-xl bg-smanda-blue text-white text-xs font-bold uppercase tracking-wider hover:opacity-90 transition">
    + Tambah Pertanyaan
  </a>
</section>

<div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl shadow-sm overflow-x-auto">
  <table class="w-full text-sm">
    <thead>
      <tr class="text-left text-xs uppercase tracking-wider text-gray-400 border-b border-gray-100 dark:border-gray-700">
        <th class="px-5 py-4 font-bold w-16">No</th>
        <th class="px-5 py-4 font-bold">Teks Pertanyaan</th>
        <th class="px-5 py-4 font-bold">Jenis</th>
        <th class="px-5 py-4 font-bold">Status</th>
        <th class="px-5 py-4 font-bold text-right">Aksi</th>
      </tr>
    </thead>
    <tbody>
      @forelse($pertanyaan as $p)
        <tr class="border-b border-gray-50 dark:border-gray-700/60 last:border-0 hover:bg-gray-50/50 dark:hover:bg-gray-750">
          <td class="px-5 py-4 font-bold text-smanda-blue">{{ $p->urutan }}</td>
          <td class="px-5 py-4 font-medium text-gray-800 dark:text-gray-100">{{ $p->teks_pertanyaan }}</td>
          <td class="px-5 py-4 text-xs font-semibold text-gray-500">{{ $p->jenis }}</td>
          <td class="px-5 py-4">
            <span class="text-xs font-bold px-2.5 py-0.5 rounded-full {{ $p->aktif ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-gray-100 text-gray-500' }}">
              {{ $p->aktif ? 'Aktif' : 'Nonaktif' }}
            </span>
          </td>
          <td class="px-5 py-4 text-right whitespace-nowrap">
            <a href="{{ route('survei.dashboard.kesiswaan.pertanyaan.edit', $p->pertanyaan_id) }}"
               class="text-xs font-bold text-smanda-blue hover:underline mr-3">Edit</a>
            <form action="{{ route('survei.dashboard.kesiswaan.pertanyaan.destroy', $p->pertanyaan_id) }}" method="POST" class="inline"
                  data-sv-confirm data-sv-confirm-tone="danger"
                  data-sv-confirm-title="Hapus Pertanyaan Survei?"
                  data-sv-confirm-message="Pertanyaan ini akan dihapus dari daftar pertanyaan survei Kesiswaan."
                  data-sv-confirm-ok="Ya, Hapus">
              @csrf
              @method('DELETE')
              <button type="submit" class="text-xs font-bold text-red-600 hover:underline">Hapus</button>
            </form>
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="5" class="px-5 py-8 text-center text-gray-400">
            Belum ada pertanyaan survei untuk aspek Kesiswaan pada periode aktif.
          </td>
        </tr>
      @endforelse
    </tbody>
  </table>
</div>
@endsection