@extends('survei.layout.app')

@section('title', 'Isi Survei - SMAN 2 Medan')

@section('sv-konten')

@php
    $warna = [
        'bg-smanda-green-dark text-white',
        'bg-smanda-yellow text-gray-950',
        'bg-red-600 text-white',
        'bg-blue-600 text-white',
    ];

    $label = [
        1 => 'Sangat Tidak Puas',
        2 => 'Tidak Puas',
        3 => 'Cukup',
        4 => 'Puas',
    ];

    $skalaMin = (int) ($skalaMin ?? 1);
    $skalaMax = (int) ($skalaMax ?? 4);
    $labelSkor = fn ($skor) => $label[$skor] ?? ('Skor ' . $skor);
    $bagianKeys = array_keys($bagianNavigasi);
    $indeksBagian = array_search($bagianAktif, $bagianKeys, true);
    $totalBagian = count($bagianKeys);
    $jumlahBagianLengkap = count(array_filter($statusBagian ?? []));
    $tujuanSebelumnya = $indeksBagian > 0 ? ($bagianKeys[$indeksBagian - 1] ?? null) : null;
    $tujuanBerikutnya = $bagianKeys[$indeksBagian + 1] ?? 'review';
    $teksTombol = $tujuanBerikutnya === 'review'
        ? 'Simpan & periksa jawaban'
        : 'Simpan & lanjutkan';
    $adaDraftSesi = !empty($draf['jawaban']) || !empty($draf['opsi']) || !empty($draf['esai']) || ($draf['isian'] ?? '') !== '';
    $no = 0;
@endphp

<div class="max-w-3xl mx-auto pb-10">
    <section class="mb-6">
        <div class="flex flex-wrap items-start justify-between gap-4 mb-3">
            <div>
                <div class="text-blue-700 dark:text-blue-400 text-xs font-bold uppercase tracking-[0.15em] mb-2">
                    Survei Kepuasan · Bagian {{ $indeksBagian + 1 }} dari {{ $totalBagian }}
                </div>
                <h1 class="text-[1.75rem] sm:text-[2.25rem] font-extrabold leading-[1.15] text-gray-900 dark:text-white">
                    {{ $bagianData['nama'] }}
                </h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1.5">
                    Penilaian dari {{ $namaKategori }}
                </p>
            </div>

            <form method="POST" action="{{ route('survei.keluar') }}"
                  data-sv-confirm
                  data-sv-confirm-tone="danger"
                  data-sv-confirm-title="Keluar dari Sesi Survei?"
                  data-sv-confirm-message="Keluar dari sesi survei akan menghapus draft jawaban yang tersimpan di sesi ini. Lanjutkan keluar?"
                  data-sv-confirm-ok="Ya, Keluar">
                @csrf
                <button type="submit"
                    class="shrink-0 px-4 py-2 rounded-lg text-sm font-bold text-white bg-red-600 hover:bg-red-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500 transition-colors shadow-sm">
                    Keluar
                </button>
            </form>
        </div>

        <p class="text-gray-600 dark:text-gray-300 text-sm sm:text-base leading-relaxed">
            Beri skor {{ $skalaMin }} ({{ strtolower($labelSkor($skalaMin)) }}) sampai {{ $skalaMax }} ({{ strtolower($labelSkor($skalaMax)) }}).
            Penilaian ditujukan ke aspek layanan, bukan ke individu.
        </p>

        @if($surveiId)
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-200/80 dark:border-gray-700 bg-white dark:bg-gray-800 px-4 py-3 text-xs">
                <div class="flex items-center gap-2 text-gray-600 dark:text-gray-300 font-semibold">
                    <span>Progres pengisian:</span>
                    <span class="font-bold text-gray-900 dark:text-white tabular-nums">{{ $jumlahBagianLengkap }} / {{ $totalBagian }} bagian lengkap</span>
                </div>
                <span id="sv-draft-status"
                      class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md font-bold {{ $adaDraftSesi ? 'bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark dark:text-smanda-green' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300' }}">
                    <span class="w-1.5 h-1.5 rounded-full {{ $adaDraftSesi ? 'bg-smanda-green-dark dark:bg-smanda-green' : 'bg-gray-400' }}" aria-hidden="true"></span>
                    <span id="sv-draft-status-text">{{ $adaDraftSesi ? 'Draft sesi tersimpan' : 'Belum ada draft tersimpan' }}</span>
                </span>
            </div>
        @endif
    </section>

    @if($errors->any())
        <div class="bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 rounded-xl px-4 py-3 text-sm mb-6" role="alert">
            <p class="font-bold">Periksa kembali bagian ini.</p>
            <ul class="mt-1.5 list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($surveiId)
        <form id="survey-section-form" method="POST" action="{{ route('survei.isi.draft') }}">
            @csrf
            <input type="hidden" name="survei_id" value="{{ $surveiId }}">
            <input type="hidden" name="bagian" value="{{ $bagianAktif }}">

            <section class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 sm:p-6 shadow-sm mb-6">
                <div class="flex items-center gap-3 mb-5 pb-4 border-b border-gray-100 dark:border-gray-700">
                    <div class="w-8 h-8 rounded-lg {{ $warna[$indeksBagian % 4] }} flex items-center justify-center font-extrabold text-sm shrink-0">
                        {{ $indeksBagian + 1 }}
                    </div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-gray-900 dark:text-white">{{ $bagianData['nama'] }}</h2>
                </div>

                @forelse($pertanyaan as $q)
                    @php
                        $no++;
                        $fieldSesuaiJenis = $q['jenis'] === 'Skala'
                            ? 'jawaban.'.$q['id']
                            : ($q['jenis'] === 'Pilihan' ? 'opsi.'.$q['id'] : 'esai.'.$q['id']);
                        $fieldDraft = $q['jenis'] === 'Skala'
                            ? 'jawaban'
                            : ($q['jenis'] === 'Pilihan' ? 'opsi' : 'esai');
                        $nilaiDraf = $draf[$fieldDraft][$q['id']] ?? '';
                        $nilai = old($fieldSesuaiJenis, $nilaiDraf);
                    @endphp

                    <div class="mb-6 last:mb-0">
                        <p class="text-sm sm:text-base font-semibold mb-3 text-gray-900 dark:text-gray-100 {{ $errors->has($fieldSesuaiJenis) ? 'text-red-600 dark:text-red-400' : '' }}">
                            {{ $no }}. {{ $q['teks'] }}
                        </p>

                        @if($q['jenis'] === 'Pilihan')
                            <div class="grid gap-2">
                                @foreach($q['opsi'] as $o)
                                    <label class="cursor-pointer">
                                        <input
                                            type="radio"
                                            name="opsi[{{ $q['id'] }}]"
                                            value="{{ $o['opsi_id'] }}"
                                            class="peer sr-only"
                                            @checked((string) $nilai === (string) $o['opsi_id'])
                                        >
                                        <span class="block px-4 py-3 rounded-lg border border-gray-200 dark:border-gray-600 font-semibold text-sm text-gray-800 dark:text-gray-200 transition-colors hover:border-smanda-green peer-checked:bg-smanda-green-dark peer-checked:text-white peer-checked:border-transparent peer-focus-visible:ring-2 peer-focus-visible:ring-smanda-green peer-focus-visible:ring-offset-2 dark:peer-focus-visible:ring-offset-gray-800">
                                            {{ $o['teks'] }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        @elseif($q['jenis'] === 'Esai')
                            <textarea
                                name="esai[{{ $q['id'] }}]"
                                rows="3"
                                maxlength="1000"
                                placeholder="Jawaban Anda (opsional)"
                                class="w-full px-3.5 py-2.5 rounded-lg border {{ $errors->has($fieldSesuaiJenis) ? 'border-red-400 dark:border-red-500' : 'border-gray-300 dark:border-gray-600' }} bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green"
                            >{{ $nilai }}</textarea>
                        @else
                            <div class="flex gap-2 sm:gap-3">
                                @foreach(range($skalaMin, $skalaMax) as $skor)
                                    <label class="flex-1 cursor-pointer text-center">
                                        <input
                                            type="radio"
                                            name="jawaban[{{ $q['id'] }}]"
                                            value="{{ $skor }}"
                                            class="peer sr-only"
                                            @checked((string) $nilai === (string) $skor)
                                        >
                                        <span class="block py-3 rounded-lg border border-gray-200 dark:border-gray-600 font-bold text-gray-800 dark:text-gray-200 transition-colors hover:border-smanda-green peer-checked:bg-smanda-green-dark peer-checked:text-white peer-checked:border-transparent peer-focus-visible:ring-2 peer-focus-visible:ring-smanda-green peer-focus-visible:ring-offset-2 dark:peer-focus-visible:ring-offset-gray-800"
                                              title="{{ $labelSkor($skor) }}">
                                            {{ $skor }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            <div class="flex justify-between text-[11px] text-gray-500 dark:text-gray-400 mt-1.5">
                                <span>{{ $labelSkor($skalaMin) }}</span>
                                <span>{{ $labelSkor($skalaMax) }}</span>
                            </div>
                        @endif

                        @error($fieldSesuaiJenis)
                            <p class="text-xs font-semibold text-red-600 dark:text-red-400 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>
                @empty
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Tidak ada pertanyaan yang ditujukan kepada Anda pada bagian ini.
                    </p>
                @endforelse
            </section>

            @if($bagianAktif === 'kesiswaan')
                <section class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 sm:p-6 shadow-sm mb-6">
                    <label for="isian" class="block text-base font-extrabold text-gray-900 dark:text-white mb-1">
                        Saran atau masukan
                        <span class="text-sm font-semibold text-gray-500 dark:text-gray-400">(opsional)</span>
                    </label>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-3">
                        Tulis singkat dan jangan menyebut nama orang tertentu.
                    </p>
                    <textarea
                        id="isian"
                        name="isian"
                        rows="4"
                        maxlength="1000"
                        class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green"
                    >{{ old('isian', $draf['isian']) }}</textarea>
                </section>
            @endif

            <div class="flex flex-col-reverse sm:flex-row sm:items-center gap-3">
                @if($tujuanSebelumnya)
                    <button type="submit" name="bagian_tujuan" value="{{ $tujuanSebelumnya }}"
                        class="w-full sm:w-auto px-5 py-3 rounded-lg font-bold text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green transition-colors">
                        ← Sebelumnya
                    </button>
                @endif

                <button type="submit" name="bagian_tujuan" value="{{ $tujuanBerikutnya }}"
                    class="w-full sm:w-auto px-6 py-3 rounded-lg font-bold text-white bg-smanda-green-dark hover:bg-smanda-green focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900 shadow-sm transition-colors">
                    {{ $teksTombol }} →
                </button>
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-3">
                Jawaban pada bagian ini tersimpan ke draft sesi saat Anda menekan tombol simpan atau berpindah bagian. Survei hanya bisa dikirim satu kali per semester.
            </p>
        </form>

        <script>
            (function () {
                var form = document.getElementById('survey-section-form');
                if (!form) return;

                var adaPerubahanBelumDisimpan = false;
                var sedangSubmit = false;
                var badge = document.getElementById('sv-draft-status');
                var badgeText = document.getElementById('sv-draft-status-text');

                var timerSimpan = null;

                function setStatus(tipe, teks) {
                    if (badge) {
                        badge.className = tipe === 'ok'
                            ? 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md font-bold bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark dark:text-smanda-green'
                            : 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md font-bold bg-amber-50 dark:bg-amber-900/30 text-amber-800 dark:text-amber-300';
                        var dot = badge.querySelector('span');
                        if (dot) {
                            dot.className = tipe === 'ok'
                                ? 'w-1.5 h-1.5 rounded-full bg-smanda-green-dark dark:bg-smanda-green'
                                : 'w-1.5 h-1.5 rounded-full bg-amber-600 dark:bg-amber-300';
                        }
                    }
                    if (badgeText) {
                        badgeText.textContent = teks;
                    }
                }

                function kirimAutosave() {
                    var body = new FormData(form);
                    body.delete('bagian_tujuan');

                    fetch('{{ route('survei.isi.autosave') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                            'Accept': 'application/json'
                        },
                        body: body
                    })
                    .then(function (res) { return res.ok ? res.json() : null; })
                    .then(function (data) {
                        if (data && data.saved) {
                            adaPerubahanBelumDisimpan = false;
                            setStatus('ok', 'Tersimpan otomatis pukul ' + data.updated_at);
                        }
                    })
                    .catch(function () { /* jaringan terputus: biarkan status belum tersimpan */ });
                }

                function tandaiBelumDisimpan() {
                    adaPerubahanBelumDisimpan = true;
                    setStatus('warn', 'Menyimpan otomatis...');
                    clearTimeout(timerSimpan);
                    timerSimpan = setTimeout(kirimAutosave, 600);
                }

                form.addEventListener('change', tandaiBelumDisimpan);
                form.addEventListener('input', function (e) {
                    if (e.target && e.target.tagName === 'TEXTAREA') {
                        tandaiBelumDisimpan();
                    }
                });

                form.addEventListener('submit', function () {
                    sedangSubmit = true;
                });

                window.addEventListener('beforeunload', function (e) {
                    if (adaPerubahanBelumDisimpan && !sedangSubmit && !window.__svBypassUnload) {
                        e.preventDefault();
                        e.returnValue = '';
                    }
                });
            })();
        </script>
    @else
        <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 text-sm text-gray-500 dark:text-gray-400">
            Saat ini belum ada survei yang dapat diisi.
        </div>
    @endif
</div>

@endsection
