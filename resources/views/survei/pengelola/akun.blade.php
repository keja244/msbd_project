
@extends('survei.layout.utama')

@section('isi')
<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700">

    <div class="p-6 border-b border-gray-100 dark:border-gray-700 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-gray-800 dark:text-white">
                Kelola Akun
            </h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                Kelola akun pengguna dan hak akses sistem survei.
            </p>
        </div>

        <a href="{{ route('survei.dashboard.akun.create') }}"
            class="px-4 py-2 rounded-lg bg-smanda-green text-white text-sm font-bold hover:opacity-90 transition">
            + Tambah Akun
        </a>
    </div>

    <div class="p-6">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Total {{ $akun->count() }} akun terdaftar
            </p>

            <input type="text"
                id="cariAkun"
                placeholder="Cari nama atau username..."
                class="w-full sm:w-72 px-4 py-2 text-sm rounded-lg border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green">
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="text-xs uppercase text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-700/50">
                        <th class="px-4 py-3 rounded-l-lg">No.</th>
                        <th class="px-4 py-3">Nama Lengkap</th>
                        <th class="px-4 py-3">Username</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 rounded-r-lg">Aksi</th>
                    </tr>
                </thead>

                <tbody id="daftarAkun" class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse ($akun as $index => $item)
                        <tr class="baris-akun hover:bg-gray-50 dark:hover:bg-gray-700/30 transition">
                            <td class="px-4 py-4 text-gray-500">{{ $index + 1 }}</td>

                            <td class="px-4 py-4 font-semibold text-gray-800 dark:text-white">
                                {{ $item->nama_lengkap ?? '-' }}
                            </td>

                            <td class="px-4 py-4 text-gray-600 dark:text-gray-300">
                                {{ $item->username }}
                            </td>

                            <td class="px-4 py-4 text-gray-600 dark:text-gray-300">
                                {{ $item->nama_role ?? '-' }}
                            </td>

                            <td class="px-4 py-4">
                                @if ($item->status === 'Aktif')
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                        Aktif
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                                        Nonaktif
                                    </span>
                                @endif
                            </td> 
                            
                            <td class="px-4 py-4">
                                <div class="flex items-center gap-3">
                                    <a href="{{ route('survei.dashboard.akun.edit', $item->user_id) }}"
                                        title="Edit akun"
                                        class="text-smanda-green hover:opacity-70">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M12 20h9"/>
                                            <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"/>
                                        </svg>
                                    </a>

                                    <form action="{{ route('survei.dashboard.akun.destroy', $item->user_id) }}"
                                        method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus akun ini?')">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                            title="Hapus akun"
                                            class="text-red-500 hover:text-red-700">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19"
                                                viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M3 6h18"/>
                                                <path d="M8 6V4h8v2"/>
                                                <path d="M19 6l-1 14H6L5 6"/>
                                                <path d="M10 11v5"/>
                                                <path d="M14 11v5"/>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-gray-500">
                                Belum ada akun terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    document.getElementById('cariAkun').addEventListener('input', function () {
        const kataKunci = this.value.toLowerCase();

        document.querySelectorAll('.baris-akun').forEach(function (baris) {
            baris.style.display = baris.textContent.toLowerCase().includes(kataKunci)
                ? ''
                : 'none';
        });
    });
</script>
@endsection
