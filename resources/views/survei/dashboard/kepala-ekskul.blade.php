@extends('survei.layout.utama')

@section('title', 'Dashboard Kepala Ekskul & OSIS - SMAN 2 Medan')

@section('isi')
<section class="mb-6">
    <div class="text-smanda-green-dark dark:text-smanda-green text-xs font-bold uppercase tracking-[0.15em] mb-2">
        Manajemen Ekstrakurikuler &amp; OSIS
    </div>
    <h1 class="text-[1.75rem] sm:text-[2.25rem] font-extrabold leading-[1.15] mb-2 text-gray-900 dark:text-white">
        Dashboard <span class="text-smanda-green-dark dark:text-smanda-yellow">Kepala Ekskul</span>
    </h1>
    <p class="text-sm text-gray-500 dark:text-gray-400">
        Kelola seluruh ekstrakurikuler, jadwal kegiatan, serta halaman informasi OSIS SMAN 2 Medan.
    </p>
</section>

@if (session('success'))
    <div class="mb-6 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-sm font-medium">
        {{ session('success') }}
    </div>
@endif

@if ($errors->any())
    <div class="mb-6 p-4 rounded-xl bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 text-sm">
        <ul class="list-disc pl-5 space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<!-- Kartu Statistik -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 shadow-sm">
        <div class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Ekskul</div>
        <div class="text-2xl font-extrabold text-gray-900 dark:text-white mt-1">{{ $totalEkskul }}</div>
    </div>
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 shadow-sm">
        <div class="text-xs font-bold uppercase tracking-wider text-gray-400">Ekskul Aktif</div>
        <div class="text-2xl font-extrabold text-smanda-green-dark dark:text-smanda-green mt-1">{{ $totalAktif }}</div>
    </div>
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 shadow-sm">
        <div class="text-xs font-bold uppercase tracking-wider text-gray-400">Agenda Aktivitas</div>
        <div class="text-2xl font-extrabold text-gray-900 dark:text-white mt-1">{{ $totalAktivitas }}</div>
    </div>
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 shadow-sm">
        <div class="text-xs font-bold uppercase tracking-wider text-gray-400">Prestasi Ekskul</div>
        <div class="text-2xl font-extrabold text-amber-600 dark:text-amber-400 mt-1">{{ $totalPrestasiEkskul }}</div>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-8">
    <!-- Daftar Ekstrakurikuler -->
    <div class="xl:col-span-2 bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
            <h2 class="text-base font-extrabold text-gray-900 dark:text-white">Daftar Ekstrakurikuler</h2>
            <span class="text-xs text-gray-400">{{ $totalEkskul }} unit</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 dark:bg-gray-900/50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-5 py-3">Ekskul</th>
                        <th class="px-5 py-3">Kategori</th>
                        <th class="px-5 py-3">Pembina &amp; Jadwal</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($ekskulList as $ek)
                        <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-700/30">
                            <td class="px-5 py-3.5 font-bold text-gray-900 dark:text-white">
                                {{ $ek->nama_ekskul }}
                                @if($ek->lokasi_latihan)
                                    <div class="text-xs font-normal text-gray-500">{{ $ek->lokasi_latihan }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-gray-600 dark:text-gray-300">{{ $ek->kategori_ekskul ?? '-' }}</td>
                            <td class="px-5 py-3.5 text-xs text-gray-600 dark:text-gray-300">
                                <div>{{ $ek->nama_pembina ?? 'Belum ditentukan' }}</div>
                                <div class="text-gray-400">{{ $ek->jadwal_latihan ?? '-' }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-bold {{ $ek->status === 'Aktif' ? 'bg-emerald-50 text-smanda-green-dark dark:bg-emerald-900/30 dark:text-smanda-green' : 'bg-gray-100 text-gray-600' }}">
                                    {{ $ek->status }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <a href="{{ route('survei.dashboard.ekskul.edit', $ek->ekskul_master_id) }}"
                                   class="px-3 py-1.5 rounded-lg border border-gray-200 dark:border-gray-600 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">
                                    Edit
                                </a>
                                <form method="POST" action="{{ route('survei.dashboard.ekskul.destroy', $ek->ekskul_master_id) }}" class="inline"
                                      data-sv-confirm data-sv-confirm-tone="danger"
                                      data-sv-confirm-title="Hapus Ekstrakurikuler?"
                                      data-sv-confirm-message="Ekstrakurikuler &quot;{{ $ek->nama_ekskul }}&quot; akan dihapus dari daftar."
                                      data-sv-confirm-ok="Ya, Hapus">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-red-200 dark:border-red-800 text-xs font-bold text-red-600 dark:text-red-400 hover:bg-red-50">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-gray-400">Belum ada data ekstrakurikuler.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Form Tambah Ekskul Baru -->
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm">
        <h2 class="text-base font-extrabold text-gray-900 dark:text-white mb-4">Tambah Ekstrakurikuler</h2>
        <form method="POST" action="{{ route('survei.dashboard.ekskul.store') }}" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Nama Ekskul *</label>
                <input type="text" name="nama_ekskul" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Kategori *</label>
                <select name="kategori_ekskul" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                    @foreach($kategoriList as $kat)
                        <option value="{{ $kat }}">{{ $kat }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Pembina</label>
                <select name="pembina_id" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                    <option value="">-- Pilih Pembina --</option>
                    @foreach($pembinaList as $pem)
                        <option value="{{ $pem->tendik_id }}">{{ $pem->nama_lengkap }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Jadwal</label>
                    <input type="text" name="jadwal_latihan" placeholder="Sabtu, 15.00" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Lokasi</label>
                    <input type="text" name="lokasi_latihan" placeholder="Aula / Lapangan" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Deskripsi</label>
                <textarea name="deskripsi" rows="2" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2"></textarea>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Status *</label>
                <select name="status" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                    <option value="Aktif">Aktif</option>
                    <option value="Nonaktif">Nonaktif</option>
                </select>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-sm font-bold transition">
                Simpan Ekskul
            </button>
        </form>
    </div>
</div>

<!-- Aktivitas Ekskul & Manajemen Halaman OSIS -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Aktivitas -->
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm">
        <h2 class="text-base font-extrabold text-gray-900 dark:text-white mb-4">Agenda &amp; Aktivitas Ekskul</h2>
        <form method="POST" action="{{ route('survei.dashboard.ekskul.aktivitas.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-5 pb-5 border-b border-gray-100 dark:border-gray-700">
            @csrf
            <select name="ekskul_master_id" required class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                <option value="">Pilih Ekskul...</option>
                @foreach($ekskulList as $ek)
                    <option value="{{ $ek->ekskul_master_id }}">{{ $ek->nama_ekskul }}</option>
                @endforeach
            </select>
            <input type="date" name="tanggal_kegiatan" required class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
            <input type="text" name="judul_aktivitas" required placeholder="Judul kegiatan" class="sm:col-span-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
            <button type="submit" class="sm:col-span-2 py-2 rounded-lg bg-smanda-green-dark text-white text-sm font-bold hover:bg-smanda-green transition">
                Tambah Aktivitas
            </button>
        </form>

        <div class="space-y-2.5 max-h-72 overflow-y-auto">
            @forelse($aktivitasList as $akt)
                <div class="flex items-center justify-between gap-3 p-3 rounded-lg bg-gray-50 dark:bg-gray-900/40">
                    <div>
                        <div class="text-sm font-bold text-gray-900 dark:text-white">{{ $akt->judul_aktivitas ?? $akt->nama_ekskul }}</div>
                        <div class="text-xs text-gray-500">{{ $akt->nama_master ?? $akt->nama_ekskul }} · {{ $akt->tanggal_kegiatan }}</div>
                    </div>
                    <form method="POST" action="{{ route('survei.dashboard.ekskul.aktivitas.destroy', $akt->ekskul_id) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs font-bold text-red-600 hover:underline">Hapus</button>
                    </form>
                </div>
            @empty
                <p class="text-sm text-gray-400 text-center py-4">Belum ada agenda aktivitas.</p>
            @endforelse
        </div>
    </div>

    <!-- Halaman OSIS -->
    @php
        $osisMeta = $osis && $osis->metadata ? json_decode($osis->metadata, true) : [];
    @endphp
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm">
        <h2 class="text-base font-extrabold text-gray-900 dark:text-white mb-4">Kelola Halaman OSIS</h2>
        <form method="POST" action="{{ route('survei.dashboard.ekskul.osis.update') }}" class="space-y-3.5">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Judul Halaman *</label>
                <input type="text" name="judul" required value="{{ old('judul', $osis->judul ?? 'OSIS SMA Negeri 2 Medan') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Subjudul</label>
                <input type="text" name="subjudul" value="{{ old('subjudul', $osis->subjudul ?? '') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Periode</label>
                    <input type="text" name="periode" value="{{ old('periode', $osisMeta['periode'] ?? '2026/2027') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Ketua OSIS</label>
                    <input type="text" name="ketua" value="{{ old('ketua', $osisMeta['ketua'] ?? '') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Visi OSIS</label>
                <input type="text" name="visi" value="{{ old('visi', $osisMeta['visi'] ?? '') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Deskripsi &amp; Program Kerja *</label>
                <textarea name="isi" rows="4" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">{{ old('isi', $osis->isi ?? '') }}</textarea>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-sm font-bold transition">
                Simpan Konten OSIS
            </button>
        </form>
    </div>
</div>
@endsection
