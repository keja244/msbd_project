@extends('survei.layout.utama')

@section('title', 'Pratinjau Laporan - SMAN 2 Medan')

@section('isi')
@php
    $formatNilai = static fn ($value) => $value === null
        ? '—'
        : number_format((float) $value, 2);
@endphp

<section class="mb-6">
    <div class="text-red-600 dark:text-red-400 text-xs font-bold uppercase tracking-[0.15em] mb-2">
        Generator Laporan
    </div>
    <h1 class="text-[1.75rem] sm:text-[2.25rem] font-extrabold leading-[1.15] mb-2 text-gray-900 dark:text-white">
        Pratinjau <span class="text-smanda-green-dark dark:text-smanda-yellow">Laporan</span>
    </h1>
    <p class="text-sm text-gray-500 dark:text-gray-400">
        Pilih survei dan aspek. Pratinjau dan PDF akan menggunakan snapshot data yang sama.
    </p>
</section>

@if($errors->any())
    <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200" role="alert">
        <p class="font-bold">Periksa pilihan laporan:</p>
        <ul class="mt-2 list-inside list-disc">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<section class="mb-6 rounded-xl border border-gray-200/80 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-6">
    <h2 class="mb-4 text-base font-bold text-gray-900 dark:text-white">Filter laporan</h2>
    @if($periods->isEmpty())
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Belum ada survei Aktif atau Selesai yang tersedia untuk laporan.
        </p>
    @else
        <form method="POST" action="{{ route('survei.dashboard.laporan.preview.store') }}" class="space-y-5">
            @csrf

            <div>
                <label for="survei_id" class="mb-2 block text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    Periode survei
                </label>
                <select
                    id="survei_id"
                    name="survei_id"
                    required
                    class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-gray-900 focus:border-smanda-green focus:outline-none focus:ring-2 focus:ring-smanda-green dark:border-gray-600 dark:bg-gray-900/60 dark:text-white"
                >
                    @foreach($periods as $period)
                        <option value="{{ $period->survei_id }}" @selected($selectedSurveyId === (int) $period->survei_id)>
                            {{ $period->judul_survei }} ({{ $period->tahun_ajaran }} · Semester {{ $period->semester }}) · {{ $period->status }}
                        </option>
                    @endforeach
                </select>
            </div>

            <fieldset>
                <legend class="mb-2 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    Aspek laporan
                </legend>
                <p class="mb-3 text-xs text-gray-500 dark:text-gray-400">
                    Hanya aspek yang menjadi cakupan akses Anda yang tersedia.
                </p>
                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($aspects as $aspect)
                        <label class="flex items-center gap-3 rounded-lg border border-gray-200 dark:border-gray-700 px-3 py-2.5 text-sm cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700/40 transition-colors">
                            <input
                                type="checkbox"
                                name="aspek_ids[]"
                                value="{{ $aspect->aspek_id }}"
                                @checked(in_array((int) $aspect->aspek_id, $selectedAspectIds, true))
                                class="rounded border-gray-300 dark:border-gray-600 text-smanda-green-dark focus:ring-smanda-green"
                            >
                            <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $aspect->nama_aspek }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div class="flex flex-wrap gap-3">
                <button type="submit" class="rounded-lg bg-smanda-green-dark hover:bg-smanda-green px-5 py-2.5 text-sm font-bold text-white shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green">
                    Buat pratinjau
                </button>
                <a href="{{ route('survei.dashboard.hasil') }}" class="rounded-lg border border-gray-200 dark:border-gray-600 px-5 py-2.5 text-sm font-bold text-gray-700 transition-colors hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green">
                    Kembali ke hasil survei
                </a>
            </div>
        </form>
    @endif
</section>

@if($payload)
    @php
        $report = $payload['report'];
        $summary = $payload['summary'];
        $trends = $payload['trends'];
        $categories = $payload['categories'];
        $ranking = $payload['ranking'];
    @endphp

    <div class="mb-6 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-100" role="status">
        Pratinjau ini berlaku selama 15 menit. Jika sudah tidak tersedia, kembali ke Generator Laporan untuk membuat pratinjau baru.
    </div>

    <section class="mb-6 rounded-xl border border-gray-200/80 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <span class="inline-flex rounded-md px-2.5 py-1 text-xs font-extrabold tracking-wider {{ $report['type'] === 'temporary' ? 'bg-amber-50 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200' : 'bg-emerald-50 text-smanda-green-dark dark:bg-emerald-900/40 dark:text-emerald-200' }}">
                    {{ $report['label'] }}
                </span>
                <h2 class="mt-3 text-xl font-extrabold text-gray-900 dark:text-white">{{ $report['title'] }}</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ $payload['filters']['period']['academic_year'] }} · Semester {{ $payload['filters']['period']['semester'] }}
                    · {{ $payload['filters']['period']['start_date'] }}—{{ $payload['filters']['period']['end_date'] }}
                </p>
                @if($report['data_may_change'])
                    <p class="mt-3 text-sm font-semibold text-amber-800 dark:text-amber-200">
                        Data survei Aktif masih dapat berubah. Data diambil pada {{ $report['data_as_of'] }}.
                    </p>
                @else
                    <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">
                        Data final diambil pada {{ $report['data_as_of'] }}.
                    </p>
                @endif
            </div>
            <a href="{{ route('survei.dashboard.laporan.preview') }}" class="rounded-lg border border-gray-200 dark:border-gray-600 px-4 py-2 text-sm font-bold text-gray-700 transition-colors hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green">
                Kembali ke filter
            </a>
        </div>
    </section>

    <section class="mb-6">
        <h2 class="mb-4 text-base font-bold text-gray-900 dark:text-white">Ringkasan utama</h2>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach([
                ['label' => 'Jumlah partisipasi', 'metric' => $summary['participations']],
                ['label' => 'Responden berskor', 'metric' => $summary['scored_respondents']],
                ['label' => 'Jawaban berskor', 'metric' => $summary['scored_answers']],
                ['label' => 'Pertanyaan aktif', 'metric' => $summary['active_questions']],
            ] as $card)
                <article class="rounded-xl border border-gray-200/80 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <p class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ $card['label'] }}</p>
                    @if(array_key_exists('available', $card['metric']) && ! $card['metric']['available'])
                        <p class="mt-2 text-sm font-bold text-gray-500 dark:text-gray-400">Tidak tersedia untuk role divisi</p>
                    @elseif($card['metric']['suppressed'])
                        <p class="mt-2 text-sm font-bold text-gray-500 dark:text-gray-400">Data disembunyikan</p>
                    @else
                        <p class="mt-2 text-2xl font-extrabold text-gray-900 dark:text-white tabular-nums">{{ $card['metric']['value'] ?? '—' }}</p>
                    @endif
                </article>
            @endforeach
        </div>
    </section>

    <section class="mb-6 grid gap-4 sm:grid-cols-2">
        @foreach([
            ['label' => 'IKM', 'metric' => $summary['ikm']],
            ['label' => 'Nilai konversi', 'metric' => $summary['conversion']],
        ] as $card)
            <article class="rounded-xl border border-gray-200/80 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ $card['label'] }}</p>
                <p class="mt-2 {{ $card['metric']['suppressed'] ? 'text-base font-bold text-gray-500 dark:text-gray-400' : 'text-3xl font-extrabold text-smanda-green-dark dark:text-smanda-green tabular-nums' }}">
                    {{ $card['metric']['suppressed'] ? 'Data disembunyikan' : $formatNilai($card['metric']['value']) }}
                </p>
                @if($card['label'] === 'IKM')
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                        Cakupan: {{ $card['metric']['scope'] }}.
                    </p>
                @elseif(! $card['metric']['suppressed'])
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                        Faktor konversi {{ $formatNilai($card['metric']['factor']) }}.
                    </p>
                @endif
            </article>
        @endforeach
    </section>

    <section class="mb-8 rounded-2xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-6">
        <h2 class="mb-4 text-lg font-bold">Perbandingan periode</h2>
        @if($summary['comparison']['suppressed'])
            <p class="text-sm text-gray-500 dark:text-gray-400">Data perbandingan disembunyikan untuk menjaga anonimitas.</p>
        @elseif($summary['comparison']['period'])
            <p class="text-sm">
                Periode sebelumnya: <strong>{{ $summary['comparison']['period']['academic_year'] }} · Semester {{ $summary['comparison']['period']['semester'] }}</strong>
                · IKM {{ $formatNilai($summary['comparison']['ikm']) }}
                · perubahan {{ $formatNilai($summary['comparison']['ikm_delta']) }}
            </p>
        @else
            <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada periode pembanding yang berstatus Selesai.</p>
        @endif
    </section>

    <section class="mb-8 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="p-5 sm:p-6">
            <h2 class="text-lg font-bold">Hasil per aspek</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="border-y border-gray-100 text-xs uppercase tracking-wider text-gray-400 dark:border-gray-700">
                    <tr>
                        <th class="px-5 py-3">Aspek</th>
                        <th class="px-5 py-3">Rata-rata</th>
                        <th class="px-5 py-3">Bobot</th>
                        <th class="px-5 py-3">Kontribusi IKM</th>
                        <th class="px-5 py-3">Konversi</th>
                        <th class="px-5 py-3">Pertanyaan</th>
                        <th class="px-5 py-3">Responden</th>
                        <th class="px-5 py-3">Jawaban</th>
                        <th class="px-5 py-3">Perubahan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payload['aspects'] as $aspect)
                        <tr class="border-b border-gray-50 last:border-0 dark:border-gray-700/60">
                            <th class="px-5 py-4 font-semibold">{{ $aspect['name'] }}</th>
                            @if($aspect['suppressed'])
                                <td colspan="4" class="px-5 py-4 text-gray-500 dark:text-gray-400">Data disembunyikan (ambang anonimitas)</td>
                                <td class="px-5 py-4">{{ $aspect['question_count'] }}</td>
                                <td colspan="3" class="px-5 py-4 text-gray-500 dark:text-gray-400">Data disembunyikan</td>
                            @else
                                <td class="px-5 py-4">{{ $formatNilai($aspect['average']) }}</td>
                                <td class="px-5 py-4">{{ $formatNilai($aspect['weight']) }}</td>
                                <td class="px-5 py-4">{{ $formatNilai($aspect['ikm_contribution']) }}</td>
                                <td class="px-5 py-4">{{ $formatNilai($aspect['conversion']) }}</td>
                                <td class="px-5 py-4">{{ $aspect['question_count'] }}</td>
                                <td class="px-5 py-4">{{ $aspect['respondents'] }}</td>
                                <td class="px-5 py-4">{{ $aspect['answers'] }}</td>
                                <td class="px-5 py-4">{{ $formatNilai($aspect['delta']) }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-5 py-6 text-center text-gray-500">Tidak ada aspek pada cakupan laporan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="mb-8 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="p-5 sm:p-6">
            <h2 class="text-lg font-bold">Hasil per pertanyaan</h2>
        </div>
        @if($payload['questions'] === [])
            <p class="px-5 pb-6 text-sm text-gray-500 dark:text-gray-400">
                Tidak ada rincian pertanyaan yang dapat ditampilkan pada cakupan ini.
            </p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[700px] text-left text-sm">
                    <thead class="border-y border-gray-100 text-xs uppercase tracking-wider text-gray-400 dark:border-gray-700">
                        <tr>
                            <th class="px-5 py-3">Urutan</th>
                            <th class="px-5 py-3">Pertanyaan</th>
                            <th class="px-5 py-3">Aspek</th>
                            <th class="px-5 py-3">Rata-rata</th>
                            <th class="px-5 py-3">Responden</th>
                            <th class="px-5 py-3">Jawaban</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($payload['questions'] as $question)
                            <tr class="border-b border-gray-50 last:border-0 dark:border-gray-700/60">
                                <td class="px-5 py-4">{{ $question['order'] }}</td>
                                <td class="px-5 py-4">{{ $question['text'] }}</td>
                                <td class="px-5 py-4">{{ $question['aspect_name'] }}</td>
                                <td class="px-5 py-4">{{ $formatNilai($question['average']) }}</td>
                                <td class="px-5 py-4">{{ $question['respondents'] }}</td>
                                <td class="px-5 py-4">{{ $question['answers'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="mb-8 rounded-2xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-6">
        <h2 class="mb-4 text-lg font-bold">Tren antarperiode</h2>
        @if($trends['suppressed'])
            <p class="text-sm text-gray-500 dark:text-gray-400">Tren disembunyikan karena terdapat agregat di bawah ambang anonimitas.</p>
        @elseif($trends['periods'] === [])
            <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada data tren untuk periode ini.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[600px] text-left text-sm">
                    <thead class="border-b border-gray-100 text-xs uppercase tracking-wider text-gray-400 dark:border-gray-700">
                        <tr>
                            <th class="px-4 py-3">Indikator</th>
                            @foreach($trends['periods'] as $period)
                                <th class="px-4 py-3">{{ $period['academic_year'] }} · S{{ $period['semester'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="border-b border-gray-50 dark:border-gray-700/60">
                            <th class="px-4 py-3">IKM</th>
                            @foreach($trends['ikm'] as $value)
                                <td class="px-4 py-3">{{ $formatNilai($value) }}</td>
                            @endforeach
                        </tr>
                        @foreach($trends['aspects'] as $series)
                            <tr class="border-b border-gray-50 last:border-0 dark:border-gray-700/60">
                                <th class="px-4 py-3">{{ $series['name'] }}</th>
                                @foreach($series['values'] as $value)
                                    <td class="px-4 py-3">{{ $formatNilai($value) }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="mb-8 grid gap-6 xl:grid-cols-2">
        <article class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="p-5 sm:p-6">
                <h2 class="text-lg font-bold">Perbandingan kategori responden</h2>
            </div>
            @if($categories['suppressed'])
                <p class="px-5 pb-6 text-sm text-gray-500 dark:text-gray-400">Seluruh bagian kategori disembunyikan untuk mencegah pengungkapan melalui total atau selisih.</p>
            @elseif($categories['groups'] === [])
                <p class="px-5 pb-6 text-sm text-gray-500 dark:text-gray-400">Tidak ada data kategori yang dapat ditampilkan.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-y border-gray-100 text-xs uppercase tracking-wider text-gray-400 dark:border-gray-700">
                            <tr><th class="px-5 py-3">Kategori</th><th class="px-5 py-3">Rata-rata</th><th class="px-5 py-3">Responden</th><th class="px-5 py-3">Jawaban</th></tr>
                        </thead>
                        <tbody>
                            @foreach($categories['groups'] as $group)
                                <tr class="border-b border-gray-50 last:border-0 dark:border-gray-700/60">
                                    <th class="px-5 py-3 font-semibold">{{ $group['label'] }}</th>
                                    <td class="px-5 py-3">{{ $formatNilai($group['average']) }}</td>
                                    <td class="px-5 py-3">{{ $group['respondents'] }}</td>
                                    <td class="px-5 py-3">{{ $group['answers'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="overflow-x-auto p-5 sm:p-6">
                    <h3 class="mb-3 text-sm font-bold">Matriks aspek dan kategori</h3>
                    <table class="w-full text-left text-sm">
                        <thead class="border-y border-gray-100 text-xs uppercase tracking-wider text-gray-400 dark:border-gray-700">
                            <tr><th class="px-3 py-2">Aspek</th><th class="px-3 py-2">Kategori</th><th class="px-3 py-2">Rata-rata</th><th class="px-3 py-2">Responden</th></tr>
                        </thead>
                        <tbody>
                            @foreach($categories['matrix'] as $cell)
                                <tr class="border-b border-gray-50 last:border-0 dark:border-gray-700/60">
                                    <td class="px-3 py-2">{{ collect($payload['aspects'])->firstWhere('aspect_id', $cell['aspect_id'])['name'] ?? '—' }}</td>
                                    <td class="px-3 py-2">{{ $cell['category'] }}</td>
                                    <td class="px-3 py-2">{{ $formatNilai($cell['average']) }}</td>
                                    <td class="px-3 py-2">{{ $cell['respondents'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </article>

        <article class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-6">
            <h2 class="mb-4 text-lg font-bold">Ranking dan prioritas aspek</h2>
            @if($ranking['suppressed'])
                <p class="text-sm text-gray-500 dark:text-gray-400">Ranking disembunyikan karena terdapat nilai yang disuppress.</p>
            @elseif($ranking['aspects'] === [])
                <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada ranking yang dapat ditampilkan.</p>
            @else
                <ol class="space-y-3">
                    @foreach($ranking['aspects'] as $item)
                        <li class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-3 last:border-0 dark:border-gray-700">
                            <div>
                                <span class="mr-2 inline-flex h-7 w-7 items-center justify-center rounded-full bg-smanda-green/10 text-xs font-extrabold text-smanda-green">{{ $item['rank'] }}</span>
                                <span class="font-semibold">{{ $item['name'] }}</span>
                                <span class="ml-2 rounded-full bg-gray-100 px-2 py-1 text-xs font-bold dark:bg-gray-700">{{ $item['category'] }}</span>
                            </div>
                            <span class="font-extrabold">{{ $formatNilai($item['average']) }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </article>
    </section>

    <section class="mb-8 rounded-2xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-6">
        <h2 class="mb-4 text-lg font-bold">Rekomendasi</h2>
        @if($payload['recommendations'] === [])
            <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada rekomendasi yang dapat ditampilkan untuk cakupan ini.</p>
        @else
            <div class="grid gap-4 lg:grid-cols-2">
                @foreach($payload['recommendations'] as $recommendation)
                    <article class="rounded-xl border border-gray-100 p-4 dark:border-gray-700">
                        <p class="font-bold">{{ $recommendation['finding'] }}</p>
                        <p class="mt-2 text-sm text-gray-600 dark:text-gray-300"><strong>Tindakan:</strong> {{ $recommendation['action'] }}</p>
                        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400"><strong>Indikator:</strong> {{ $recommendation['indicator'] }}</p>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section class="mb-8 rounded-2xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-6">
        <h2 class="mb-4 text-lg font-bold">Metodologi</h2>
        <dl class="space-y-3">
            @foreach($payload['methodology'] as $name => $definition)
                <div class="grid gap-1 border-b border-gray-100 pb-3 last:border-0 dark:border-gray-700 sm:grid-cols-[220px_1fr]">
                    <dt class="text-sm font-bold">{{ str($name)->replace('_', ' ')->title() }}</dt>
                    <dd class="text-sm text-gray-600 dark:text-gray-300">{{ $definition }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    <div class="mb-8 flex flex-wrap gap-3">
        <a href="{{ route('survei.dashboard.hasil') }}" class="rounded-lg border border-gray-200 dark:border-gray-600 px-5 py-2.5 text-sm font-bold text-gray-700 transition-colors hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green">
            Kembali ke hasil survei
        </a>
        <a href="{{ route('survei.dashboard.laporan.preview.pdf', ['token' => $snapshotToken]) }}" class="rounded-lg bg-smanda-green-dark hover:bg-smanda-green px-5 py-2.5 text-sm font-bold text-white shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green">
            Ekspor PDF
        </a>
    </div>
@endif
@endsection
