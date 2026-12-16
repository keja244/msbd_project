@extends('survei.dashboard.layout')

@section('title', 'Data Prestasi Kesiswaan - SMAN 2 Medan')

@section('isi')
<section class="mb-8 flex flex-wrap items-end justify-between gap-4">
  <div>
    <div class="text-smanda-red text-xs font-bold uppercase tracking-[0.15em] mb-2">
      Manajemen Kesiswaan
    </div>
    <h1 class="text-[1.75rem] sm:text-[2.25rem] font-extrabold leading-[1.15] mb-2">
      Data <span class="text-smanda-yellow">Prestasi Sekolah</span>
    </h1>
    <p class="text-sm text-gray-500 dark:text-gray-400">
      Daftar pencapaian kejuaraan akademik maupun non-akademik SMAN 2 Medan.
    </p>
  </div>

  <a href="{{ route('survei.dashboard.kesiswaan.create') }}"
     class="px-5 py-2.5 rounded-xl bg-smanda-green text-white text-xs font-bold uppercase tracking-wider hover:opacity-90 transition">
    + Tambah Prestasi
  </a>
</section>

<div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl shadow-sm overflow-x-auto">
  <table class="w-full text-sm">
    <thead>
      <tr class="text-left text-xs uppercase tracking-wider text-gray-400 border-b border-gray-100 dark:border-gray-700">
        <th class="px-5 py-4 font-bold">Kejuaraan / Kegiatan</th>
        <th class="px-5 py-4 font-bold">Juara</th>
        <th class="px-5 py-4 font-bold">Tingkat</th>
        <th class="px-5 py-4 font-bold">Tahun</th>
        <th class="px-5 py-4 font-bold">Penyelenggara</th>
        <th class="px-5 py-4 font-bold text-right">Aksi</th>
      </tr>
    </thead>
    <tbody>
      @forelse($prestasi as $item)
        <tr class="border-b border-gray-50 dark:border-gray-700/60 last:border-0 hover:bg-gray-50/50 dark:hover:bg-gray-750">
          <td class="px-5 py-4">
            <div class="font-bold text-gray-800 dark:text-gray-100">{{ $item->nama_kejuaraan }}</div>
            @if($item->nama_kegiatan)
              <div class="text-xs text-gray-400 mt-0.5">{{ $item->nama_kegiatan }}</div>
            @endif
          </td>
          <td class="px-5 py-4 font-semibold text-smanda-green">{{ $item->juara }}</td>
          <td class="px-5 py-4">
            <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-blue-100 text-smanda-blue dark:bg-blue-900/40">
              {{ $item->tingkat }}
            </span>
          </td>
          <td class="px-5 py-4 font-semibold text-gray-600 dark:text-gray-300">{{ $item->tahun }}</td>
          <td class="px-5 py-4 text-gray-500 dark:text-gray-400">{{ $item->penyelenggara ?? '—' }}</td>
          <td class="px-5 py-4 text-right whitespace-nowrap">
            <a href="{{ route('survei.dashboard.kesiswaan.edit', $item->prestasi_id) }}"
               class="text-xs font-bold text-smanda-blue hover:underline mr-3">Edit</a>
            <form action="{{ route('survei.dashboard.kesiswaan.destroy', $item->prestasi_id) }}" method="POST" class="inline"
                  data-sv-confirm data-sv-confirm-tone="danger"
                  data-sv-confirm-title="Hapus Data Prestasi?"
                  data-sv-confirm-message="Prestasi &quot;{{ $item->nama_kejuaraan }}&quot; akan dihapus dari daftar."
                  data-sv-confirm-ok="Ya, Hapus">
              @csrf
              @method('DELETE')
              <button type="submit" class="text-xs font-bold text-red-600 hover:underline">Hapus</button>
            </form>
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="6" class="px-5 py-8 text-center text-gray-400">
            Belum ada data prestasi yang tersimpan.
          </td>
        </tr>
      @endforelse
    </tbody>
  </table>
</div>
@endsection