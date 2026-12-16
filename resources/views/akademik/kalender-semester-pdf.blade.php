<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kalender Akademik {{ $labelSemester }} ({{ $tahunAjaran }}) - SMA Negeri 2 Medan</title>
    <style>
        @page { margin: 14mm 14mm 16mm 14mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1f2937; line-height: 1.35; margin: 0; }
        .header { border-bottom: 2px solid #059669; padding-bottom: 8px; margin-bottom: 12px; }
        .header-title { font-size: 15px; font-weight: bold; color: #065f46; margin: 0 0 2px 0; }
        .header-sub { font-size: 11px; font-weight: bold; color: #374151; margin: 0; }
        .header-meta { font-size: 8.5px; color: #6b7280; margin-top: 3px; }
        .legend { margin-bottom: 10px; font-size: 8.5px; }
        .legend-item { display: inline-block; margin-right: 14px; }
        .dot { display: inline-block; width: 7px; height: 7px; border-radius: 50%; margin-right: 4px; vertical-align: middle; }
        .dot-akademik { background-color: #059669; }
        .dot-ujian { background-color: #d97706; }
        .dot-libur { background-color: #dc2626; }
        .dot-kegiatan { background-color: #2563eb; }

        .months-table { width: 100%; border-collapse: separate; border-spacing: 8px; margin: -8px; }
        .month-cell { width: 50%; vertical-align: top; border: 1px solid #e5e7eb; border-radius: 6px; padding: 6px; background: #ffffff; }
        .month-title { font-size: 10.5px; font-weight: bold; color: #065f46; text-align: center; margin-bottom: 4px; padding-bottom: 3px; border-bottom: 1px solid #e5e7eb; }
        .cal-grid { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .cal-grid th { font-size: 7.5px; color: #6b7280; text-align: center; padding: 2px 0; border-bottom: 1px solid #f3f4f6; }
        .cal-grid td { text-align: center; padding: 2.5px 1px; font-size: 8px; vertical-align: top; height: 18px; }
        .sunday { color: #dc2626; }
        .day-num { display: block; font-weight: bold; }
        .day-dots { line-height: 5px; height: 6px; }
        .mini-dot { display: inline-block; width: 4px; height: 4px; border-radius: 50%; margin: 0 0.5px; }
        .has-event { background-color: #f0fdf4; border-radius: 3px; }

        .section-title { font-size: 11.5px; font-weight: bold; color: #065f46; margin: 16px 0 6px 0; padding-bottom: 4px; border-bottom: 1.5px solid #059669; }
        .agenda-table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        .agenda-table th { background-color: #ecfdf5; color: #065f46; font-size: 8.5px; text-align: left; padding: 6px; border: 1px solid #d1fae5; }
        .agenda-table td { padding: 5.5px 6px; border: 1px solid #e5e7eb; font-size: 8.5px; vertical-align: top; }
        .agenda-table tr:nth-child(even) { background-color: #f9fafb; }
        .badge { display: inline-block; padding: 1.5px 6px; border-radius: 8px; font-size: 7.5px; font-weight: bold; text-transform: uppercase; }
        .badge-akademik { background-color: #d1fae5; color: #065f46; }
        .badge-ujian { background-color: #fef3c7; color: #92400e; }
        .badge-libur { background-color: #fee2e2; color: #991b1b; }
        .badge-kegiatan { background-color: #dbeafe; color: #1e40af; }
        .footer { margin-top: 14px; font-size: 7.5px; color: #9ca3af; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <p class="header-title">KALENDER AKADEMIK SMA NEGERI 2 MEDAN</p>
        <p class="header-sub">{{ $labelSemester }} — Tahun Ajaran {{ $tahunAjaran }}</p>
        <p class="header-meta">Jl. Karangsari No. 435, Polonia, Medan • Dicetak pada {{ $generatedAt }} WIB</p>
    </div>

    <div class="legend">
        <strong>Keterangan Warna:</strong>&nbsp;&nbsp;
        <span class="legend-item"><span class="dot dot-akademik"></span>Akademik</span>
        <span class="legend-item"><span class="dot dot-ujian"></span>Ujian / Penilaian</span>
        <span class="legend-item"><span class="dot dot-libur"></span>Libur</span>
        <span class="legend-item"><span class="dot dot-kegiatan"></span>Kegiatan</span>
    </div>

    <table class="months-table">
        @foreach(array_chunk($months, 2) as $pair)
            <tr>
                @foreach($pair as $m)
                    <td class="month-cell">
                        <div class="month-title">{{ $m['name'] }} {{ $m['year'] }}</div>
                        <table class="cal-grid">
                            <thead>
                                <tr>
                                    <th>Sen</th>
                                    <th>Sel</th>
                                    <th>Rab</th>
                                    <th>Kam</th>
                                    <th>Jum</th>
                                    <th>Sab</th>
                                    <th class="sunday">Min</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($m['weeks'] as $week)
                                    <tr>
                                        @foreach($week as $cell)
                                            @if($cell === null)
                                                <td></td>
                                            @else
                                                <td class="{{ !empty($cell['events']) ? 'has-event' : '' }} {{ $cell['is_sunday'] ? 'sunday' : '' }}">
                                                    <span class="day-num">{{ $cell['day'] }}</span>
                                                    <div class="day-dots">
                                                        @foreach(array_slice($cell['events'], 0, 3) as $ev)
                                                            <span class="mini-dot dot-{{ $ev['kategori'] ?? 'akademik' }}"></span>
                                                        @endforeach
                                                    </div>
                                                </td>
                                            @endif
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </td>
                @endforeach
            </tr>
        @endforeach
    </table>

    <div class="section-title">Daftar Hari Penting &amp; Kegiatan Akademik ({{ $labelSemester }})</div>
    <table class="agenda-table">
        <thead>
            <tr>
                <th style="width: 26px; text-align: center;">No</th>
                <th style="width: 135px;">Tanggal</th>
                <th style="width: 80px;">Kategori</th>
                <th>Kegiatan / Hari Penting</th>
                <th style="width: 170px;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($events as $idx => $ev)
                @php
                    $mulai = \Carbon\Carbon::parse($ev['tanggal'])->translatedFormat('d M Y');
                    $selesai = !empty($ev['sampai']) ? \Carbon\Carbon::parse($ev['sampai'])->translatedFormat('d M Y') : null;
                    $kat = $ev['kategori'] ?? 'akademik';
                    $katLabel = match($kat) {
                        'ujian' => 'Ujian',
                        'libur' => 'Libur',
                        'kegiatan' => 'Kegiatan',
                        default => 'Akademik',
                    };
                @endphp
                <tr>
                    <td style="text-align: center;">{{ $idx + 1 }}</td>
                    <td>{{ $mulai }}{{ $selesai ? ' s.d. '.$selesai : '' }}</td>
                    <td><span class="badge badge-{{ $kat }}">{{ $katLabel }}</span></td>
                    <td><strong>{{ $ev['judul'] }}</strong></td>
                    <td>{{ $ev['deskripsi'] ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; color: #6b7280; padding: 14px;">
                        Belum ada agenda kegiatan akademik yang tercatat pada {{ $labelSemester }} {{ $tahunAjaran }}.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dokumen resmi Portal Akademik SMA Negeri 2 Medan
    </div>
</body>
</html>
