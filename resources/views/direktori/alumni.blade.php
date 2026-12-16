@extends('layouts.app')

@section('title', 'Alumni - SMAN 2 Medan')

@php
    $tahuns = array_keys($perTahun);
    rsort($tahuns);
    $semuaAlumni = collect($perTahun)->flatten(1)->values();
    $totalAlumni = $semuaAlumni->count();
@endphp

@section('content')
<div class="bg-[#f8f9fa] dark:bg-gray-900 text-[#2d3748] dark:text-gray-100 font-sans pt-[100px] sm:pt-[110px] pb-[80px] transition-colors duration-300">
    <!-- HEADER -->
    <section class="max-w-[1280px] mx-auto px-[24px] py-[40px] border-b border-gray-200/60 dark:border-gray-800">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
            <div>
                <span class="text-xs font-bold tracking-[2px] text-smanda-green uppercase block mb-[8px]">Direktori</span>
                <h1 class="text-[2.5rem] sm:text-[3.2rem] font-extrabold text-[#4a5568] dark:text-gray-100 leading-[1.2] mb-[12px]">Alumni SMAN 2 Medan</h1>
                <p class="text-[1.05rem] text-[#718096] dark:text-gray-400 font-light leading-[1.7] max-w-[740px]">
                    Direktori lulusan SMA Negeri 2 Medan. Cari nama atau NIS, lalu saring berdasarkan angkatan.
                </p>
            </div>

            <!-- STATISTIK: Total Alumni di Kiri/Sejajar Judul -->
            <div class="order-first lg:order-none shrink-0">
                <div class="bg-white dark:bg-gray-800 rounded-[16px] px-[26px] py-[20px] border border-gray-100 dark:border-gray-700 shadow-sm min-w-[200px]">
                    <p class="text-[2.2rem] font-extrabold text-smanda-green-dark dark:text-smanda-green leading-none">{{ $totalAlumni }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-[6px] font-medium uppercase tracking-wider">Total Alumni Tercatat</p>
                </div>
            </div>
        </div>
    </section>

    @if (session('success'))
        <section class="max-w-[1280px] mx-auto px-[24px] pt-6">
            <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-700 text-emerald-800 dark:text-emerald-200 text-sm font-medium">
                {{ session('success') }}
            </div>
        </section>
    @endif

    @if ($errors->any())
        <section class="max-w-[1280px] mx-auto px-[24px] pt-6">
            <div class="p-4 rounded-xl bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-700 text-red-700 dark:text-red-200 text-sm">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    <!-- TABEL ALUMNI -->
    <section class="max-w-[1280px] mx-auto px-[24px] py-[40px]">
        <!-- ALAT: Cari Nama/NIS di kiri, Filter Angkatan di kanan -->
        <div class="flex flex-col sm:flex-row sm:items-center gap-[12px] mb-[18px]">
            <input type="search" id="cari-alumni" placeholder="Cari nama atau NIS..."
                   class="w-full sm:w-[340px] px-[16px] py-[10px] rounded-full border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-smanda-green">

            <select id="filter-angkatan" aria-label="Filter angkatan"
                    class="w-full sm:w-[220px] px-[16px] py-[10px] rounded-full border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-smanda-green">
                <option value="semua">Semua Angkatan</option>
                @foreach ($tahuns as $th)
                    <option value="{{ $th }}">Angkatan {{ $th }}</option>
                @endforeach
            </select>

            <p id="info-hasil" class="text-sm text-gray-500 dark:text-gray-400 sm:ml-auto">
                Menampilkan {{ $totalAlumni }} alumni
            </p>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-[16px] border border-gray-100 dark:border-gray-700 shadow-sm overflow-hidden">
            <div class="overflow-auto max-h-[70vh]">
                <table class="w-full min-w-[600px] text-sm border-collapse">
                    <thead>
                        <tr class="text-left text-[0.72rem] uppercase tracking-wider text-gray-500 dark:text-gray-300">
                            <th class="sticky top-0 z-10 w-[64px] px-[16px] py-[12px] bg-gray-50 dark:bg-gray-700 border-b border-gray-200 dark:border-gray-600">No</th>
                            <th class="sticky top-0 z-10 w-[140px] px-[16px] py-[12px] bg-gray-50 dark:bg-gray-700 border-b border-gray-200 dark:border-gray-600">NIS</th>
                            <th class="sticky top-0 z-10 px-[16px] py-[12px] bg-gray-50 dark:bg-gray-700 border-b border-gray-200 dark:border-gray-600">Nama Alumni</th>
                            <th class="sticky top-0 z-10 w-[140px] px-[16px] py-[12px] bg-gray-50 dark:bg-gray-700 border-b border-gray-200 dark:border-gray-600">Tahun Lulus</th>
                            <th class="sticky top-0 z-10 w-[150px] px-[16px] py-[12px] bg-gray-50 dark:bg-gray-700 border-b border-gray-200 dark:border-gray-600 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($semuaAlumni as $a)
                            <tr class="baris odd:bg-white even:bg-gray-50/70 dark:odd:bg-gray-800 dark:even:bg-gray-800/60 hover:bg-smanda-green-light dark:hover:bg-gray-700 transition-colors"
                                data-tahun="{{ $a['tahun'] }}"
                                data-nama="{{ strtolower($a['nama']) }}"
                                data-nis="{{ strtolower($a['nis']) }}">
                                <td class="no px-[16px] py-[10px] text-gray-400 border-b border-gray-100 dark:border-gray-700">{{ $loop->iteration }}</td>
                                <td class="px-[16px] py-[10px] tabular-nums text-gray-600 dark:text-gray-300 border-b border-gray-100 dark:border-gray-700">{{ $a['nis'] }}</td>
                                <td class="px-[16px] py-[10px] font-semibold text-gray-800 dark:text-gray-100 border-b border-gray-100 dark:border-gray-700">{{ $a['nama'] }}</td>
                                <td class="px-[16px] py-[10px] tabular-nums text-gray-600 dark:text-gray-300 border-b border-gray-100 dark:border-gray-700">{{ $a['tahun'] }}</td>
                                <td class="px-[16px] py-[10px] text-right border-b border-gray-100 dark:border-gray-700">
                                    <button type="button"
                                            onclick="bukaModalUbahAlumni({{ $a['alumni_id'] }})"
                                            class="px-3 py-1 rounded-full border border-smanda-green text-smanda-green hover:bg-smanda-green hover:text-white text-xs font-bold transition-colors whitespace-nowrap">
                                        Ajukan Ubah
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-[28px] text-center text-gray-500 dark:text-gray-400">Belum ada data alumni yang tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <p id="kosong-alumni" class="hidden p-[28px] text-center text-gray-500 dark:text-gray-400">Tidak ada alumni yang cocok dengan pencarianmu.</p>
            </div>
        </div>
    </section>

    <!-- AJAKAN -->
    <section class="max-w-[1280px] mx-auto px-[24px]">
        <div class="rounded-[20px] bg-smanda-green-light dark:bg-gray-800 border border-smanda-green/30 dark:border-gray-700 p-[32px] sm:p-[44px] flex flex-col md:flex-row md:items-center md:justify-between gap-[20px]">
            <div>
                <h2 class="text-[1.6rem] font-extrabold text-smanda-green-dark dark:text-smanda-green mb-[8px]">Datamu keliru atau ada pembaruan kuliah/pekerjaan?</h2>
                <p class="text-[0.98rem] text-[#4a5568] dark:text-gray-300 font-light leading-[1.7] max-w-[620px]">
                    Ajukan perubahan data alumni secara langsung untuk diverifikasi oleh pihak sekolah, atau hubungi kami jika namamu belum terdaftar.
                </p>
            </div>
            <div class="flex flex-wrap gap-3 shrink-0">
                <button type="button" onclick="bukaModalUbahAlumni(null)"
                        class="inline-flex items-center justify-center gap-[8px] px-[24px] py-[12px] rounded-full bg-smanda-green hover:bg-smanda-green-dark text-white text-sm font-bold uppercase tracking-wider transition-colors whitespace-nowrap">
                    Ajukan Perubahan Data
                </button>
                <a href="{{ route('kontak', ['topik' => 'alumni']) }}"
                   class="inline-flex items-center justify-center gap-[8px] px-[24px] py-[12px] rounded-full border border-smanda-green text-smanda-green hover:bg-smanda-green hover:text-white text-sm font-bold uppercase tracking-wider transition-colors whitespace-nowrap">
                    Hubungi Sekolah &rarr;
                </a>
            </div>
        </div>
    </section>
</div>

<!-- MODAL PENGAJUAN PERUBAHAN DATA ALUMNI -->
<div id="modal-ubah-alumni" class="hidden fixed inset-0 z-[2500] bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white dark:bg-gray-800 rounded-2xl max-w-2xl w-full p-6 sm:p-8 shadow-2xl border border-gray-100 dark:border-gray-700 my-8">
        <div class="flex items-start justify-between gap-4 pb-4 border-b border-gray-100 dark:border-gray-700">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-smanda-green">Pembaruan Data</span>
                <h3 class="text-xl font-extrabold text-gray-900 dark:text-white mt-0.5">Ajukan Perubahan Data Alumni</h3>
            </div>
            <button type="button" onclick="tutupModalUbahAlumni()" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 p-1" aria-label="Tutup modal">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form method="POST" action="{{ route('alumni.ajukan-perubahan') }}" class="mt-5 space-y-4">
            @csrf
            <input type="hidden" name="jenis_pengajuan" id="modal-jenis-pengajuan" value="perubahan">

            <!-- Tab Jenis Pengajuan -->
            <div class="grid grid-cols-2 gap-2 p-1 rounded-xl bg-gray-100 dark:bg-gray-900/70">
                <button type="button" id="tab-btn-perubahan" onclick="setJenisPengajuan('perubahan')"
                        class="py-2 px-3 rounded-lg text-xs font-bold transition-colors bg-smanda-green text-white shadow-xs">
                    Perubahan Data (Sudah Terdaftar)
                </button>
                <button type="button" id="tab-btn-baru" onclick="setJenisPengajuan('baru')"
                        class="py-2 px-3 rounded-lg text-xs font-bold transition-colors text-gray-600 dark:text-gray-300 hover:text-gray-900">
                    Penambahan Data Baru
                </button>
            </div>

            <!-- Panel Pilih Alumni (Mode Perubahan) -->
            <div id="panel-alumni-perubahan">
                <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1">Cari &amp; Pilih Nama / NIS Alumni *</label>
                <input type="search" id="modal-cari-alumni" placeholder="Ketik nama atau NIS untuk menyaring daftar..."
                       class="w-full rounded-lg border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-900/60 text-sm px-3.5 py-2 mb-2 focus:outline-none focus:ring-2 focus:ring-smanda-green">
                <select name="alumni_id" id="modal-select-alumni" required
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-sm px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-smanda-green">
                    <option value="">-- Pilih Alumni --</option>
                    @foreach($semuaAlumni as $al)
                        <option value="{{ $al['alumni_id'] }}">{{ $al['nama'] }} (NIS: {{ $al['nis'] }} • Lulus {{ $al['tahun'] }})</option>
                    @endforeach
                </select>
            </div>

            <!-- Panel Input Identitas Baru (Mode Baru) -->
            <div id="panel-alumni-baru" class="hidden space-y-3">
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1">Nama Lengkap *</label>
                    <input type="text" name="nama_alumni" id="modal-nama-baru" maxlength="100" placeholder="Nama lengkap sesuai ijazah"
                           class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-sm px-3.5 py-2.5">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1">NIS</label>
                        <input type="text" name="nis" id="modal-nis-baru" maxlength="30" placeholder="Opsional"
                               class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-sm px-3.5 py-2.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1">NISN</label>
                        <input type="text" name="nisn" id="modal-nisn-baru" maxlength="20" placeholder="Opsional"
                               class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-sm px-3.5 py-2.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1">Jenis Kelamin *</label>
                        <select name="jenis_kelamin" id="modal-jk-baru"
                                class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-sm px-3.5 py-2.5">
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1">Tahun Lulus *</label>
                    <input type="number" name="tahun_lulus" id="modal-tahun-lulus" min="1980" max="2100" required
                           class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-sm px-3.5 py-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1">Perguruan Tinggi</label>
                    <input type="text" name="perguruan_tinggi" id="modal-pt" maxlength="150" placeholder="Contoh: Universitas Sumatera Utara"
                           class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-sm px-3.5 py-2.5">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1">Jenjang Lanjutan</label>
                    <input type="text" name="jenjang_lanjutan" id="modal-jenjang" maxlength="100" placeholder="S1 / D3 / S2"
                           class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-sm px-3.5 py-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1">Jurusan Lanjutan</label>
                    <input type="text" name="jurusan_lanjutan" id="modal-jurusan" maxlength="100" placeholder="Contoh: Teknik Informatika"
                           class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-sm px-3.5 py-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1">Jalur Masuk</label>
                    <input type="text" name="jalur_masuk" id="modal-jalur" maxlength="100" placeholder="SNBP / SNBT / Mandiri"
                           class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-sm px-3.5 py-2.5">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1">Pekerjaan Saat Ini</label>
                <input type="text" name="pekerjaan_saat_ini" id="modal-pekerjaan" maxlength="100" placeholder="Contoh: Mahasiswa / Software Engineer"
                       class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-sm px-3.5 py-2.5">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1">Alasan / Keterangan Perubahan *</label>
                <textarea name="alasan" rows="3" required minlength="5" maxlength="1000" placeholder="Jelaskan data apa yang perlu diperbarui..."
                          class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-sm px-3.5 py-2.5"></textarea>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="tutupModalUbahAlumni()"
                        class="px-5 py-2.5 rounded-full border border-gray-200 dark:border-gray-700 text-xs font-bold text-gray-600 dark:text-gray-300">
                    Batal
                </button>
                <button type="submit"
                        class="px-6 py-2.5 rounded-full bg-smanda-green hover:bg-smanda-green-dark text-white text-xs font-bold uppercase tracking-wider transition-colors">
                    Kirim Pengajuan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const ALUMNI_DATA = @json($semuaAlumni->keyBy('alumni_id'));

    function isiFormAlumni(alumniId) {
        const d = ALUMNI_DATA[alumniId];
        document.getElementById('modal-tahun-lulus').value = d ? (d.tahun || '') : '';
        document.getElementById('modal-pt').value = d ? (d.perguruan_tinggi || '') : '';
        document.getElementById('modal-jenjang').value = d ? (d.jenjang_lanjutan || '') : '';
        document.getElementById('modal-jurusan').value = d ? (d.jurusan_lanjutan || '') : '';
        document.getElementById('modal-jalur').value = d ? (d.jalur_masuk || '') : '';
        document.getElementById('modal-pekerjaan').value = d ? (d.pekerjaan_saat_ini || '') : '';
    }

    function setJenisPengajuan(jenis) {
        const inputJenis = document.getElementById('modal-jenis-pengajuan');
        const panelPerubahan = document.getElementById('panel-alumni-perubahan');
        const panelBaru = document.getElementById('panel-alumni-baru');
        const btnPerubahan = document.getElementById('tab-btn-perubahan');
        const btnBaru = document.getElementById('tab-btn-baru');
        const selAlumni = document.getElementById('modal-select-alumni');
        const namaBaru = document.getElementById('modal-nama-baru');

        inputJenis.value = jenis;
        const isBaru = jenis === 'baru';

        panelPerubahan.classList.toggle('hidden', isBaru);
        panelBaru.classList.toggle('hidden', !isBaru);

        selAlumni.required = !isBaru;
        namaBaru.required = isBaru;

        btnPerubahan.classList.toggle('bg-smanda-green', !isBaru);
        btnPerubahan.classList.toggle('text-white', !isBaru);
        btnPerubahan.classList.toggle('text-gray-600', isBaru);

        btnBaru.classList.toggle('bg-smanda-green', isBaru);
        btnBaru.classList.toggle('text-white', isBaru);
        btnBaru.classList.toggle('text-gray-600', !isBaru);

        if (isBaru) {
            isiFormAlumni(null);
        }
    }

    function bukaModalUbahAlumni(alumniId) {
        const modal = document.getElementById('modal-ubah-alumni');
        const sel = document.getElementById('modal-select-alumni');
        const cari = document.getElementById('modal-cari-alumni');
        setJenisPengajuan('perubahan');
        if (cari) {
            cari.value = '';
            Array.from(sel.options).forEach(opt => { opt.hidden = false; });
        }
        if (alumniId && ALUMNI_DATA[alumniId]) {
            sel.value = String(alumniId);
            isiFormAlumni(alumniId);
        } else {
            sel.value = '';
            isiFormAlumni(null);
        }
        modal.classList.remove('hidden');
    }

    function tutupModalUbahAlumni() {
        document.getElementById('modal-ubah-alumni').classList.add('hidden');
    }

    document.addEventListener('DOMContentLoaded', function () {
        const selModal = document.getElementById('modal-select-alumni');
        const cariModal = document.getElementById('modal-cari-alumni');
        if (selModal) {
            selModal.addEventListener('change', function () {
                isiFormAlumni(this.value ? parseInt(this.value, 10) : null);
            });
        }
        if (cariModal && selModal) {
            cariModal.addEventListener('input', function () {
                const q = this.value.trim().toLowerCase();
                Array.from(selModal.options).forEach(function (opt, idx) {
                    if (idx === 0) return;
                    opt.hidden = q !== '' && !opt.text.toLowerCase().includes(q);
                });
            });
        }
        var selAngkatan = document.getElementById('filter-angkatan');
        var input = document.getElementById('cari-alumni');
        var info = document.getElementById('info-hasil');
        var kosong = document.getElementById('kosong-alumni');
        var rows = Array.from(document.querySelectorAll('tr.baris'));
        if (!selAngkatan || !input || rows.length === 0) return;

        function terapkan() {
            var th = selAngkatan.value;
            var q = input.value.trim().toLowerCase();
            var n = 0;

            rows.forEach(function (r) {
                var cocok = (th === 'semua' || r.dataset.tahun === th)
                    && (q === '' || r.dataset.nama.includes(q) || r.dataset.nis.includes(q));
                r.classList.toggle('hidden', !cocok);
                if (cocok) {
                    r.querySelector('.no').textContent = ++n;
                }
            });

            if (info) info.textContent = n + ' dari ' + rows.length + ' alumni';
            if (kosong) kosong.classList.toggle('hidden', n !== 0);
        }

        selAngkatan.addEventListener('change', terapkan);
        input.addEventListener('input', terapkan);
    });
</script>
@endpush
