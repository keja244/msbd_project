<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $payload['report']['title'] }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 62px 30px 48px;
        }

        body {
            color: #1f2937;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10px;
            line-height: 1.45;
        }

        h1, h2, h3, p {
            margin: 0;
        }

        h1 {
            color: #123b33;
            font-size: 22px;
            line-height: 1.2;
            margin: 8px 0 5px;
        }

        h2 {
            border-bottom: 1px solid #cbd5d1;
            color: #123b33;
            font-size: 14px;
            margin: 16px 0 8px;
            padding-bottom: 5px;
            page-break-after: avoid;
        }

        h3 {
            color: #1f2937;
            font-size: 10px;
            margin: 9px 0 5px;
            page-break-after: avoid;
        }

        p {
            margin: 3px 0;
        }

        .running-header {
            border-bottom: 1px solid #d5ded9;
            color: #475569;
            font-size: 8px;
            height: 24px;
            left: 0;
            position: fixed;
            right: 0;
            top: -43px;
        }

        .running-header table,
        .running-footer table {
            border-collapse: collapse;
            table-layout: fixed;
            width: 100%;
        }

        .running-header td,
        .running-footer td {
            padding: 0;
            vertical-align: middle;
        }

        .running-label {
            color: #166534;
            font-weight: bold;
            margin-right: 8px;
        }

        .running-label.temporary {
            color: #9a3412;
        }

        .running-title {
            color: #123b33;
            font-weight: bold;
        }

        .running-period,
        .footer-pages {
            color: #64748b;
            text-align: right;
        }

        .running-footer {
            border-top: 1px solid #d5ded9;
            color: #64748b;
            font-size: 8px;
            height: 20px;
            left: 0;
            position: fixed;
            right: 0;
            bottom: -32px;
            padding-top: 5px;
        }

        .page-number:before {
            content: counter(page);
        }

        .label {
            border-radius: 3px;
            display: inline-block;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 0.4px;
            padding: 5px 8px;
        }

        .label-final {
            background: #dcfce7;
            color: #166534;
        }

        .label-temporary {
            background: #ffedd5;
            color: #9a3412;
        }

        .muted {
            color: #64748b;
        }

        .report-header {
            border-bottom: 2px solid #166534;
            margin-bottom: 12px;
            padding-bottom: 10px;
        }

        .report-kicker {
            color: #64748b;
            font-size: 8px;
            font-weight: bold;
            letter-spacing: 1px;
            margin-left: 7px;
            text-transform: uppercase;
        }

        .report-meta {
            color: #475569;
            font-size: 9px;
        }

        .report-meta strong {
            color: #334155;
        }

        .notice {
            background: #f8fafc;
            border-left: 3px solid #d97706;
            color: #7c2d12;
            margin-top: 7px;
            padding: 6px 8px;
        }

        .notice.final {
            border-left-color: #15803d;
            color: #334155;
        }

        .section-number {
            color: #15803d;
            font-size: 9px;
            margin-right: 5px;
            vertical-align: 1px;
        }

        .section-break {
            page-break-before: always;
        }

        .summary {
            border-collapse: separate;
            border-spacing: 5px;
            margin: 0 -5px 8px;
            page-break-inside: avoid;
            table-layout: fixed;
            width: 100%;
        }

        .summary td {
            background: #f8fafc;
            border: 1px solid #dbe3e8;
            border-left: 3px solid #15803d;
            padding: 8px 9px;
            vertical-align: top;
        }

        .metric-label {
            color: #475569;
            display: block;
            font-size: 9px;
        }

        .summary strong {
            color: #0f172a;
            display: block;
            font-size: 15px;
            margin-top: 4px;
        }

        .summary .comparison-title {
            font-size: 10px;
            margin: 0 0 4px;
        }

        .summary .comparison-value {
            font-size: 9px;
            font-weight: normal;
            line-height: 1.5;
        }

        .data {
            border-collapse: collapse;
            font-size: 10px;
            margin: 5px 0 12px;
            table-layout: fixed;
            width: 100%;
        }

        .data thead {
            display: table-header-group;
        }

        .data tfoot {
            display: table-footer-group;
        }

        .data tr {
            page-break-inside: avoid;
        }

        .data.keep-together {
            page-break-inside: avoid;
        }

        .data th,
        .data td {
            border: 1px solid #cbd5e1;
            overflow-wrap: break-word;
            padding: 6px 7px;
            text-align: left;
            vertical-align: top;
        }

        .data th {
            background: #eaf1ed;
            color: #183b32;
            font-size: 9px;
            font-weight: bold;
        }

        .data tbody tr:nth-child(even) td {
            background: #f8fafc;
        }

        .question-text {
            line-height: 1.4;
        }

        .recommendation-card {
            background: #f8fafc;
            border: 1px solid #dbe3e8;
            border-left: 3px solid #15803d;
            margin: 7px 0;
            padding: 8px 10px;
            page-break-inside: avoid;
        }

        .recommendation-card h3 {
            margin: 0 0 6px;
        }

        .recommendation-card p {
            margin: 3px 0;
        }

        .methodology-item {
            margin: 0 0 8px;
            page-break-inside: avoid;
        }

        .methodology dt {
            color: #334155;
            font-size: 9px;
            font-weight: bold;
            margin: 0 0 2px;
            page-break-after: avoid;
        }

        .methodology dd {
            color: #475569;
            margin: 0;
        }
    </style>
</head>
<body>
    @php
        $report = $payload['report'];
        $summary = $payload['summary'];
        $period = $payload['filters']['period'];
        $formatNilai = static fn ($value) => $value === null
            ? '—'
            : number_format((float) $value, 2);
        $formatMetric = static function (array $metric) {
            if (($metric['available'] ?? true) === false) {
                return 'Tidak tersedia untuk role divisi';
            }
            if (($metric['suppressed'] ?? false) === true) {
                return 'Data disembunyikan';
            }

            return $metric['value'] ?? '—';
        };
        $periodLabel = $period['academic_year'].' · Semester '.$period['semester'];
    @endphp

    <div class="running-header">
        <table>
            <colgroup><col width="70%"><col width="30%"></colgroup>
            <tr>
                <td>
                    <span class="running-label {{ $report['data_may_change'] ? 'temporary' : '' }}">{{ $report['label'] }}</span>
                    <span class="running-title">{{ $report['title'] }}</span>
                </td>
                <td class="running-period">{{ $periodLabel }}</td>
            </tr>
        </table>
    </div>
    <div class="running-footer">
        <table>
            <colgroup><col width="70%"><col width="30%"></colgroup>
            <tr>
                <td>{{ $report['title'] }} · {{ $periodLabel }}</td>
                <td class="footer-pages">Halaman <span class="page-number"></span></td>
            </tr>
        </table>
    </div>

    <header class="report-header">
        <span class="label {{ $report['data_may_change'] ? 'label-temporary' : 'label-final' }}">{{ $report['label'] }}</span>
        <span class="report-kicker">Generator Laporan Survei</span>
        <h1>{{ $report['title'] }}</h1>
        <div class="report-meta">
            <p><strong>Periode:</strong> {{ $periodLabel }} · {{ $period['start_date'] }}—{{ $period['end_date'] }}</p>
            <p><strong>Aspek terpilih:</strong>
                @forelse($payload['filters']['aspects'] as $aspect)
                    {{ $loop->first ? '' : ', ' }}{{ $aspect['name'] }}
                @empty
                    Tidak ada aspek
                @endforelse
            </p>
            <p><strong>Tanggal cetak:</strong> {{ $printedAt }}</p>
        </div>
        @if($report['data_may_change'])
            <p class="notice"><strong>Laporan sementara:</strong> data dapat berubah. Data diambil pada {{ $report['data_as_of'] }}.</p>
        @else
            <p class="notice final">Data final diambil pada {{ $report['data_as_of'] }}.</p>
        @endif
    </header>

    <section class="section overview">
        <h2><span class="section-number">01</span>Ringkasan utama</h2>
        <table class="summary">
            <colgroup><col width="25%"><col width="25%"><col width="25%"><col width="25%"></colgroup>
            <tbody>
                <tr>
                    <td><span class="metric-label">Jumlah partisipasi</span><strong>{{ $formatMetric($summary['participations']) }}</strong></td>
                    <td><span class="metric-label">Responden berskor</span><strong>{{ $formatMetric($summary['scored_respondents']) }}</strong></td>
                    <td><span class="metric-label">Jawaban berskor</span><strong>{{ $formatMetric($summary['scored_answers']) }}</strong></td>
                    <td><span class="metric-label">Pertanyaan aktif</span><strong>{{ $formatMetric($summary['active_questions']) }}</strong></td>
                </tr>
                <tr>
                    <td>
                        <span class="metric-label">IKM</span>
                        <strong>{{ $summary['ikm']['suppressed'] ? 'Data disembunyikan' : $formatNilai($summary['ikm']['value']) }}</strong>
                        <span class="muted">Cakupan: {{ $summary['ikm']['scope'] }}</span>
                    </td>
                    <td>
                        <span class="metric-label">Nilai konversi</span>
                        <strong>{{ $summary['conversion']['suppressed'] ? 'Data disembunyikan' : $formatNilai($summary['conversion']['value']) }}</strong>
                        @unless($summary['conversion']['suppressed'])
                            <span class="muted">Faktor konversi {{ $formatNilai($summary['conversion']['factor']) }}</span>
                        @endunless
                    </td>
                    <td colspan="2">
                        <span class="metric-label comparison-title">Perbandingan periode</span>
                        @if($summary['comparison']['suppressed'])
                            <span class="comparison-value">Data perbandingan disembunyikan untuk menjaga anonimitas.</span>
                        @elseif($summary['comparison']['period'])
                            <span class="comparison-value">
                                {{ $summary['comparison']['period']['academic_year'] }} · Semester {{ $summary['comparison']['period']['semester'] }} ·
                                IKM {{ $formatNilai($summary['comparison']['ikm']) }} · perubahan {{ $formatNilai($summary['comparison']['ikm_delta']) }}
                            </span>
                        @else
                            <span class="comparison-value">Belum ada periode pembanding berstatus Selesai.</span>
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>

        <h3>Hasil per aspek</h3>
        <table class="data keep-together">
            <colgroup>
                <col width="19%"><col width="9%"><col width="8%"><col width="12%"><col width="9%">
                <col width="10%"><col width="10%"><col width="10%"><col width="13%">
            </colgroup>
            <thead>
                <tr>
                    <th>Aspek</th><th>Rata-rata</th><th>Bobot</th><th>Kontribusi IKM</th>
                    <th>Konversi</th><th>Pertanyaan</th><th>Responden</th><th>Jawaban</th><th>Perubahan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payload['aspects'] as $aspect)
                    <tr>
                        <td>{{ $aspect['name'] }}</td>
                        @if($aspect['suppressed'])
                            <td colspan="4">Data disembunyikan (ambang anonimitas)</td>
                            <td>{{ $aspect['question_count'] }}</td>
                            <td colspan="3">Data disembunyikan</td>
                        @else
                            <td>{{ $formatNilai($aspect['average']) }}</td>
                            <td>{{ $formatNilai($aspect['weight']) }}</td>
                            <td>{{ $formatNilai($aspect['ikm_contribution']) }}</td>
                            <td>{{ $formatNilai($aspect['conversion']) }}</td>
                            <td>{{ $aspect['question_count'] }}</td>
                            <td>{{ $aspect['respondents'] }}</td>
                            <td>{{ $aspect['answers'] }}</td>
                            <td>{{ $formatNilai($aspect['delta']) }}</td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="9">Tidak ada aspek pada cakupan laporan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <section class="section section-break">
        <h2><span class="section-number">02</span>Hasil per pertanyaan</h2>
        @if($payload['questions'] === [])
            <p class="muted">Tidak ada rincian pertanyaan yang dapat ditampilkan pada cakupan ini.</p>
        @else
            <table class="data">
                <colgroup>
                    <col width="7%"><col width="43%"><col width="22%"><col width="10%"><col width="9%"><col width="9%">
                </colgroup>
                <thead>
                    <tr><th>Urutan</th><th>Pertanyaan</th><th>Aspek</th><th>Rata-rata</th><th>Responden</th><th>Jawaban</th></tr>
                </thead>
                <tbody>
                    @foreach($payload['questions'] as $question)
                        <tr>
                            <td>{{ $question['order'] }}</td>
                            <td class="question-text">{{ $question['text'] }}</td>
                            <td>{{ $question['aspect_name'] }}</td>
                            <td>{{ $question['suppressed'] ? 'Data disembunyikan' : $formatNilai($question['average']) }}</td>
                            <td>{{ $question['suppressed'] ? 'Data disembunyikan' : $question['respondents'] }}</td>
                            <td>{{ $question['suppressed'] ? 'Data disembunyikan' : $question['answers'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section class="section analysis">
        <h2><span class="section-number">03</span>Analisis dan rekomendasi</h2>
        <h3>Tren antarperiode</h3>
        @if($payload['trends']['suppressed'])
            <p class="muted">Tren disembunyikan karena terdapat agregat di bawah ambang anonimitas.</p>
        @elseif($payload['trends']['periods'] === [])
            <p class="muted">Belum ada data tren untuk periode ini.</p>
        @else
            <table class="data keep-together">
                <colgroup>
                    <col width="24%">
                    @foreach($payload['trends']['periods'] as $trendPeriod)
                        <col width="{{ 76 / count($payload['trends']['periods']) }}%">
                    @endforeach
                </colgroup>
                <thead>
                    <tr>
                        <th>Indikator</th>
                        @foreach($payload['trends']['periods'] as $trendPeriod)
                            <th>{{ $trendPeriod['academic_year'] }} · S{{ $trendPeriod['semester'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th>IKM</th>
                        @foreach($payload['trends']['ikm'] as $value)
                            <td>{{ $formatNilai($value) }}</td>
                        @endforeach
                    </tr>
                    @foreach($payload['trends']['aspects'] as $series)
                        <tr>
                            <th>{{ $series['name'] }}</th>
                            @foreach($series['values'] as $value)
                                <td>{{ $formatNilai($value) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <h3>Perbandingan kategori responden</h3>
        @if($payload['categories']['suppressed'])
            <p class="muted">Seluruh bagian kategori disembunyikan untuk mencegah pengungkapan melalui total atau selisih.</p>
        @elseif($payload['categories']['groups'] === [])
            <p class="muted">Tidak ada data kategori yang dapat ditampilkan.</p>
        @else
            <table class="data keep-together">
                <colgroup><col width="34%"><col width="22%"><col width="22%"><col width="22%"></colgroup>
                <thead><tr><th>Kategori</th><th>Rata-rata</th><th>Responden</th><th>Jawaban</th></tr></thead>
                <tbody>
                    @foreach($payload['categories']['groups'] as $group)
                        <tr><td>{{ $group['label'] }}</td><td>{{ $formatNilai($group['average']) }}</td><td>{{ $group['respondents'] }}</td><td>{{ $group['answers'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
            <h3>Matriks aspek dan kategori</h3>
            <table class="data keep-together">
                <colgroup><col width="34%"><col width="22%"><col width="22%"><col width="22%"></colgroup>
                <thead><tr><th>Aspek</th><th>Kategori</th><th>Rata-rata</th><th>Responden</th></tr></thead>
                <tbody>
                    @foreach($payload['categories']['matrix'] as $cell)
                        <tr>
                            <td>{{ collect($payload['aspects'])->firstWhere('aspect_id', $cell['aspect_id'])['name'] ?? '—' }}</td>
                            <td>{{ $cell['category'] }}</td>
                            <td>{{ $formatNilai($cell['average']) }}</td>
                            <td>{{ $cell['respondents'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <h3>Ranking dan prioritas aspek</h3>
        @if($payload['ranking']['suppressed'])
            <p class="muted">Ranking disembunyikan karena terdapat nilai yang disuppress.</p>
        @elseif($payload['ranking']['aspects'] === [])
            <p class="muted">Belum ada ranking yang dapat ditampilkan.</p>
        @else
            <table class="data keep-together">
                <colgroup><col width="11%"><col width="35%"><col width="22%"><col width="16%"><col width="16%"></colgroup>
                <thead><tr><th>Peringkat</th><th>Aspek</th><th>Kategori</th><th>Rata-rata</th><th>Perubahan</th></tr></thead>
                <tbody>
                    @foreach($payload['ranking']['aspects'] as $item)
                        <tr><td>{{ $item['rank'] }}</td><td>{{ $item['name'] }}</td><td>{{ $item['category'] }}</td><td>{{ $formatNilai($item['average']) }}</td><td>{{ $formatNilai($item['delta']) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <h3>Rekomendasi</h3>
        @if($payload['recommendations'] === [])
            <p class="muted">Belum ada rekomendasi yang dapat ditampilkan untuk cakupan ini.</p>
        @else
            @foreach($payload['recommendations'] as $recommendation)
                <div class="recommendation-card">
                    <h3>{{ $recommendation['finding'] }}</h3>
                    <p><strong>Tindakan:</strong> {{ $recommendation['action'] }}</p>
                    <p><strong>Indikator:</strong> {{ $recommendation['indicator'] }}</p>
                </div>
            @endforeach
        @endif
    </section>

    <section class="section section-break methodology-section">
        <h2><span class="section-number">04</span>Metodologi</h2>
        <dl class="methodology">
            @foreach($payload['methodology'] as $name => $definition)
                <div class="methodology-item">
                    <dt>{{ str($name)->replace('_', ' ')->title() }}</dt>
                    <dd>{{ $definition }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
</body>
</html>
