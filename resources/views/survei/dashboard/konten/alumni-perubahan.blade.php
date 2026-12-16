@extends('survei.layout.utama')

@section('title', 'Inbox Permintaan Data Alumni - SMAN 2 Medan')

@section('isi')
<section class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <div class="text-smanda-green-dark dark:text-smanda-green text-xs font-bold uppercase tracking-[0.15em] mb-1">Direktori Alumni</div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white">
            Inbox Permintaan <span class="text-smanda-green-dark dark:text-smanda-yellow">Data Alumni</span>
        </h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
            Kotak masuk pengajuan perubahan data maupun pendaftaran alumni baru. Pengajuan yang telah disetujui otomatis terkunci untuk mencegah double-input.
        </p>
    </div>
    <a href="{{ route('survei.dashboard.konten.alumni.index') }}"
       class="px-4 py-2.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 self-start sm:self-auto">
        &larr; Kelola Data Alumni
    </a>
</section>

@if (session('success'))
    <div class="mb-5 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 text-emerald-700 dark:text-emerald-300 text-sm">
        {{ session('success') }}
    </div>
@endif

@if (session('error'))
    <div class="mb-5 p-4 rounded-xl bg-red-50 dark:bg-red-900/30 border border-red-200 text-red-700 dark:text-red-300 text-sm">
        {{ session('error') }}
    </div>
@endif

@if ($errors->any())
    <div class="mb-5 p-4 rounded-xl bg-red-50 dark:bg-red-900/30 border border-red-200 text-red-700 dark:text-red-300 text-sm">
        <ul class="list-disc pl-5 space-y-1">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<!-- Filter Status Tabs -->
<div class="mb-5 flex flex-wrap gap-2">
    @php
        $tabs = [
            'pending' => ['label' => 'Pending (Belum Diproses)', 'count' => $counts['pending'] ?? 0],
            'approved' => ['label' => 'Approved (Disetujui)', 'count' => $counts['approved'] ?? 0],
            'rejected' => ['label' => 'Rejected (Ditolak)', 'count' => $counts['rejected'] ?? 0],
            'all' => ['label' => 'Semua', 'count' => $counts['all'] ?? 0],
        ];
    @endphp
    @foreach($tabs as $key => $tab)
        <a href="{{ route('survei.dashboard.konten.alumni-perubahan.index', ['status' => $key]) }}"
           class="px-4 py-2 rounded-lg text-xs font-bold transition-colors border {{ ($statusFilter ?? 'pending') === $key ? 'bg-smanda-green-dark text-white border-smanda-green-dark' : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700' }}">
            {{ $tab['label'] }} ({{ $tab['count'] }})
        </a>
    @endforeach
</div>

<div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-5 py-3">Pemohon &amp; Jenis</th>
                    <th class="px-5 py-3">Detail Data yang Diajukan</th>
                    <th class="px-5 py-3">Alasan &amp; Catatan</th>
                    <th class="px-5 py-3">Status &amp; Pemroses</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($items as $row)
                    @php
                        $lama = $row->data_lama ?? [];
                        $baru = $row->data_baru ?? [];
                        $isBaru = ($row->jenis_pengajuan ?? 'perubahan') === 'baru';
                        $fields = [
                            'tahun_lulus' => 'Tahun Lulus',
                            'perguruan_tinggi' => 'Perguruan Tinggi',
                            'jenjang_lanjutan' => 'Jenjang',
                            'jurusan_lanjutan' => 'Jurusan',
                            'jalur_masuk' => 'Jalur Masuk',
                            'pekerjaan_saat_ini' => 'Pekerjaan',
                        ];
                        $reviewerName = $row->reviewer ? ($row->reviewer->nama_lengkap ?? $row->reviewer->username) : null;
                        $reviewerRole = $row->reviewer?->role?->nama_role ?? null;
                    @endphp
                    <tr class="align-top">
                        <td class="px-5 py-4 whitespace-nowrap">
                            <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider mb-1.5 {{ $isBaru ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300' : 'bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300' }}">
                                {{ $isBaru ? 'Data Baru' : 'Perubahan Data' }}
                            </span>
                            <div class="font-bold text-gray-900 dark:text-white">{{ $row->nama_alumni }}</div>
                            <div class="text-xs text-gray-500 dark:text-gray-400 tabular-nums">
                                NIS: {{ $row->nis ?: '-' }}
                                @if($row->nisn) &bull; NISN: {{ $row->nisn }} @endif
                            </div>
                            <div class="text-[11px] text-gray-400 mt-1">{{ $row->created_at?->format('d M Y H:i') }}</div>
                        </td>
                        <td class="px-5 py-4 min-w-[280px]">
                            <dl class="space-y-1 text-xs">
                                @if($isBaru && !empty($baru['jenis_kelamin']))
                                    <div class="flex gap-1.5">
                                        <dt class="font-semibold text-gray-500 dark:text-gray-400 min-w-[100px]">Jenis Kelamin:</dt>
                                        <dd class="text-gray-900 dark:text-white font-semibold">{{ $baru['jenis_kelamin'] === 'P' ? 'Perempuan' : 'Laki-laki' }}</dd>
                                    </div>
                                @endif
                                @foreach($fields as $fk => $flabel)
                                    @php
                                        $vLama = $lama[$fk] ?? null;
                                        $vBaru = $baru[$fk] ?? null;
                                        $berubah = ! $isBaru && ((string) ($vLama ?? '') !== (string) ($vBaru ?? ''));
                                    @endphp
                                    @if($berubah || filled($vBaru))
                                        <div class="flex flex-wrap items-baseline gap-1.5">
                                            <dt class="font-semibold text-gray-500 dark:text-gray-400 min-w-[100px]">{{ $flabel }}:</dt>
                                            <dd class="{{ ($berubah || $isBaru) ? 'text-gray-900 dark:text-white font-semibold' : 'text-gray-500 dark:text-gray-400' }}">
                                                @if($berubah)
                                                    <span class="line-through text-red-500/80 font-normal">{{ $vLama ?: '-' }}</span>
                                                    <span class="mx-1 text-gray-400">&rarr;</span>
                                                    <span class="text-emerald-700 dark:text-emerald-400">{{ $vBaru ?: '-' }}</span>
                                                @else
                                                    {{ $vBaru ?: '-' }}
                                                @endif
                                            </dd>
                                        </div>
                                    @endif
                                @endforeach
                            </dl>
                        </td>
                        <td class="px-5 py-4 max-w-[240px]">
                            <p class="text-xs text-gray-700 dark:text-gray-300 leading-relaxed">{{ $row->alasan }}</p>
                            @if($row->catatan_admin)
                                <p class="mt-2 text-[11px] text-gray-500 dark:text-gray-400 italic border-l-2 border-gray-300 dark:border-gray-600 pl-2">
                                    Catatan: {{ $row->catatan_admin }}
                                </p>
                            @endif
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            @if($row->status === 'pending')
                                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">Pending</span>
                            @elseif($row->status === 'approved')
                                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">Approved</span>
                            @else
                                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300">Rejected</span>
                            @endif

                            @if($reviewerName)
                                <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-1.5">
                                    {{ $row->status === 'approved' ? 'Disetujui' : 'Ditolak' }} oleh
                                    <span class="font-bold text-gray-700 dark:text-gray-200">{{ $reviewerName }}</span>
                                    @if($reviewerRole) ({{ $reviewerRole }}) @endif
                                </div>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-right whitespace-nowrap">
                            @if($row->status === 'pending')
                                <div class="flex flex-col items-end gap-2">
                                    <form method="POST" action="{{ route('survei.dashboard.konten.alumni-perubahan.approve', $row->id) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="catatan_admin" value="Disetujui dan disinkronkan ke direktori alumni.">
                                        <button type="submit"
                                                onclick="return confirm('Setujui pengajuan {{ $isBaru ? 'alumni baru' : 'perubahan data' }} untuk {{ addslashes($row->nama_alumni) }}? Data akan langsung masuk ke tabel alumni dan terkunci.')"
                                                class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-colors">
                                            Setujui
                                        </button>
                                    </form>
                                    <button type="button"
                                            onclick="bukaModalTolak({{ $row->id }}, @js($row->nama_alumni))"
                                            class="px-3 py-1.5 rounded-lg border border-red-300 text-red-600 hover:bg-red-50 dark:border-red-700 dark:text-red-400 dark:hover:bg-red-900/30 text-xs font-bold transition-colors">
                                        Tolak
                                    </button>
                                </div>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-gray-100 dark:bg-gray-700/60 text-gray-400 text-xs font-bold cursor-not-allowed" title="Sudah diproses dan terkunci">
                                    Terkunci
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-10 text-center text-gray-400">
                            Belum ada permintaan data alumni pada kategori ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($items->hasPages())
        <div class="p-4 border-t border-gray-100 dark:border-gray-700">
            {{ $items->links() }}
        </div>
    @endif
</div>

<!-- Modal Tolak dengan Alasan Wajib -->
<div id="modal-tolak" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-2xl max-w-md w-full p-6 shadow-xl border border-gray-100 dark:border-gray-700">
        <h3 class="text-lg font-extrabold text-gray-900 dark:text-white mb-1">Tolak Pengajuan</h3>
        <p id="tolak-nama" class="text-xs text-gray-500 dark:text-gray-400 mb-4"></p>
        <form id="form-tolak" method="POST" action="">
            @csrf
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Alasan Penolakan *</label>
            <textarea name="catatan_admin" rows="3" required minlength="3" placeholder="Tuliskan alasan penolakan yang jelas..."
                      class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2 mb-4"></textarea>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="tutupModalTolak()" class="px-4 py-2 rounded-lg border border-gray-200 dark:border-gray-700 text-xs font-bold text-gray-600 dark:text-gray-300">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-bold">Tolak Pengajuan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function bukaModalTolak(id, nama) {
        const modal = document.getElementById('modal-tolak');
        const form = document.getElementById('form-tolak');
        const label = document.getElementById('tolak-nama');
        form.action = "{{ url('/survei/dashboard/konten/alumni-perubahan') }}/" + id + "/reject";
        label.textContent = 'Pemohon: ' + nama;
        modal.classList.remove('hidden');
    }
    function tutupModalTolak() {
        document.getElementById('modal-tolak').classList.add('hidden');
    }
</script>
@endpush
@endsection
