
@extends('survei.layout.utama')

@section('isi')
@if(session('success'))
    <div class="mb-6 p-4 rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-900/30 text-emerald-800 dark:text-emerald-200 text-sm font-semibold" role="status">
        {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div class="mb-6 p-4 rounded-xl border border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-300 text-sm font-semibold" role="alert">
        {{ session('error') }}
    </div>
@endif

<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200/80 dark:border-gray-700 overflow-hidden">

    <div class="p-6 border-b border-gray-200/80 dark:border-gray-700 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">
                Kelola Akun
            </h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                Kelola akun pengguna dan hak akses sistem survei.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <form method="POST" action="{{ route('survei.dashboard.akun.massal') }}" class="inline"
                  data-sv-confirm data-sv-confirm-tone="primary"
                  data-sv-confirm-title="Buat Akun Massal Siswa?"
                  data-sv-confirm-message="Sistem akan membuatkan akun login untuk seluruh siswa aktif yang belum memiliki akun."
                  data-sv-confirm-ok="Ya, Buat Akun">
                @csrf
                <input type="hidden" name="target" value="siswa">
                <button type="submit"
                    class="px-3.5 py-2.5 rounded-lg border border-smanda-green-dark text-smanda-green-dark dark:text-smanda-green dark:border-smanda-green hover:bg-smanda-green-light dark:hover:bg-gray-700 text-xs font-bold transition-colors">
                    + Akun Massal Siswa
                </button>
            </form>

            <form method="POST" action="{{ route('survei.dashboard.akun.massal') }}" class="inline"
                  data-sv-confirm data-sv-confirm-tone="primary"
                  data-sv-confirm-title="Buat Akun Massal Guru/Tendik?"
                  data-sv-confirm-message="Sistem akan membuatkan akun login untuk seluruh guru & tendik yang belum memiliki akun."
                  data-sv-confirm-ok="Ya, Buat Akun">
                @csrf
                <input type="hidden" name="target" value="guru_tendik">
                <button type="submit"
                    class="px-3.5 py-2.5 rounded-lg border border-blue-600 text-blue-600 dark:text-blue-400 dark:border-blue-400 hover:bg-blue-50 dark:hover:bg-gray-700 text-xs font-bold transition-colors">
                    + Akun Massal Guru/Tendik
                </button>
            </form>

            <a href="{{ route('survei.dashboard.akun.create') }}"
                class="px-4 py-2.5 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-sm font-bold shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green">
                + Tambah Akun
            </a>
        </div>
    </div>

    <div class="p-6">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Total <span id="jumlahAkunTampil">{{ $akun->count() }}</span> akun terdaftar
            </p>

            <input type="text"
                id="cariAkun"
                aria-label="Cari nama atau username akun"
                placeholder="Cari nama atau username..."
                class="w-full sm:w-72 px-3.5 py-2 text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400 bg-gray-50/70 dark:bg-gray-900/30 border-b border-gray-200 dark:border-gray-700">
                        <th class="px-4 py-3.5 font-bold">No.</th>
                        <th class="px-4 py-3.5 font-bold">Nama Lengkap</th>
                        <th class="px-4 py-3.5 font-bold">Username</th>
                        <th class="px-4 py-3.5 font-bold">Role</th>
                        <th class="px-4 py-3.5 font-bold">Status</th>
                        <th class="px-4 py-3.5 font-bold text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody id="daftarAkun" class="divide-y divide-gray-100 dark:divide-gray-700/60">
                    @forelse ($akun as $index => $item)
                        <tr class="baris-akun hover:bg-gray-50/80 dark:hover:bg-gray-700/30 transition-colors">
                            <td class="px-4 py-4 text-gray-500 dark:text-gray-400 tabular-nums">{{ $index + 1 }}</td>

                            <td class="px-4 py-4 font-semibold text-gray-900 dark:text-white">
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
                                    <span class="px-2.5 py-0.5 rounded-md text-xs font-bold bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark dark:text-smanda-green">
                                        Aktif
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-md text-xs font-bold bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-300">
                                        Nonaktif
                                    </span>
                                @endif
                            </td> 
                            
                            <td class="px-4 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('survei.dashboard.akun.edit', $item->user_id) }}"
                                        title="Edit akun"
                                        aria-label="Edit akun {{ $item->username }}"
                                        class="p-2 rounded-lg text-smanda-green-dark dark:text-smanda-green hover:bg-smanda-green-light dark:hover:bg-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green transition-colors">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M12 20h9"/>
                                            <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"/>
                                        </svg>
                                    </a>

                                    <form action="{{ route('survei.dashboard.akun.destroy', $item->user_id) }}"
                                        method="POST"
                                        data-sv-confirm
                                        data-sv-confirm-tone="danger"
                                        data-sv-confirm-title="Hapus Akun?"
                                        data-sv-confirm-message="Akun {{ $item->username }} akan dihapus dari daftar akun sistem survei."
                                        data-sv-confirm-ok="Ya, Hapus"
                                        class="inline">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                            title="Hapus akun"
                                            aria-label="Hapus akun {{ $item->username }}"
                                            class="p-2 rounded-lg text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/30 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500 transition-colors">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                                viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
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
                            <td colspan="6" class="px-4 py-10 text-center text-gray-500 dark:text-gray-400">
                                Belum ada akun terdaftar.
                            </td>
                        </tr>
                    @endforelse
                    <tr id="kosongCariAkun" class="hidden">
                        <td colspan="6" class="px-4 py-10 text-center text-gray-500 dark:text-gray-400">
                            Tidak ada akun yang sesuai dengan pencarian.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    document.getElementById('cariAkun').addEventListener('input', function () {
        const kataKunci = this.value.toLowerCase();
        const barisList = document.querySelectorAll('.baris-akun');
        let tampil = 0;

        barisList.forEach(function (baris) {
            const cocok = baris.textContent.toLowerCase().includes(kataKunci);
            baris.style.display = cocok ? '' : 'none';
            if (cocok) tampil++;
        });

        const counter = document.getElementById('jumlahAkunTampil');
        const kosong = document.getElementById('kosongCariAkun');
        if (counter) counter.textContent = tampil;
        if (kosong && barisList.length > 0) {
            kosong.classList.toggle('hidden', tampil > 0);
        }
    });
</script>
@endsection
