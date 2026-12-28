<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Analisis Tren Budaya Keselamatan Pasien</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 19mm 14mm 17mm 14mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 9pt;
            color: #1e293b;
            line-height: 1.42;
            margin: 0;
            padding: 0;
        }

        /* Running Footer di setiap halaman */
        .pdf-footer {
            position: fixed;
            bottom: -11mm;
            left: 0;
            right: 0;
            height: 8mm;
            border-top: 0.75px solid #cbd5e1;
            padding-top: 3px;
            font-size: 7.8pt;
            color: #64748b;
        }
        .pdf-footer table {
            width: 100%;
            border-collapse: collapse;
        }

        /* Kop Surat Resmi RS Azra (3 Kolom Seimbang) */
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #007774;
            margin-bottom: 10px;
        }
        .kop-table td {
            vertical-align: middle;
            padding: 0 0 7px 0;
        }
        .kop-logo {
            width: 92px;
            text-align: left;
        }
        .kop-logo img {
            height: 36px;
            width: auto;
        }
        .kop-center {
            text-align: center;
            padding: 0 6px 7px 6px !important;
        }
        .kop-rs {
            font-size: 8.5pt;
            font-weight: bold;
            color: #007774;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }
        .kop-doc {
            font-size: 9.8pt;
            font-weight: bold;
            color: #1e3a5f;
            letter-spacing: 0.15px;
            margin-top: 2px;
        }
        .kop-sub {
            font-size: 8pt;
            color: #64748b;
            margin-top: 2px;
        }
        .kop-meta {
            width: 92px;
        }
        .doc-meta-strip {
            width: 100%;
            border-collapse: collapse;
            margin: -2px 0 9px 0;
            font-size: 8pt;
            color: #475569;
        }
        .doc-meta-strip td {
            padding: 2px 0;
            vertical-align: middle;
        }

        /* Ringkasan KPI 3 Tahun (Executive Strip) */
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 9px -6px;
        }
        .kpi-cell {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            padding: 6px 9px;
            vertical-align: top;
        }
        .kpi-cell-latest {
            background: #f0fdfa;
            border-color: #99f6e4;
        }
        .kpi-label {
            font-size: 7.8pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.2px;
            color: #64748b;
        }
        .kpi-val {
            font-size: 10.8pt;
            font-weight: bold;
            color: #1e3a5f;
            margin-top: 2px;
        }
        .kpi-cell-latest .kpi-val {
            color: #007774;
        }
        .kpi-sub {
            font-size: 7.8pt;
            color: #64748b;
            margin-top: 2px;
        }

        /* Section Heading */
        .section-heading {
            font-size: 8.8pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.2px;
            color: #1e3a5f;
            background: #f1f5f9;
            border-left: 3px solid #007774;
            padding: 4.5px 9px;
            margin: 9px 0 6px 0;
            page-break-after: avoid;
        }

        /* Grafik */
        .chart-box {
            text-align: center;
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            padding: 7px 9px;
            margin-bottom: 9px;
            background: #ffffff;
            page-break-inside: avoid;
        }
        .chart-box img {
            width: 100%;
            max-width: 100%;
            max-height: 195px;
            height: auto;
        }
        .chart-caption {
            font-size: 7.6pt;
            color: #64748b;
            margin-top: 4px;
            font-style: italic;
        }

        /* Tabel Data */
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 9px;
            font-size: 8.5pt;
            table-layout: fixed;
        }
        table.data-table thead {
            display: table-header-group;
        }
        table.data-table tr {
            page-break-inside: avoid;
        }
        table.data-table th {
            background: #007774;
            color: #ffffff;
            font-weight: bold;
            padding: 5px 6px;
            border: 1px solid #006663;
            text-align: left;
            font-size: 8.3pt;
            letter-spacing: 0.1px;
        }
        table.data-table td {
            padding: 4px 6px;
            border: 1px solid #cbd5e1;
            vertical-align: middle;
            word-wrap: break-word;
            font-size: 8.4pt;
            line-height: 1.35;
        }
        table.data-table tbody tr:nth-child(even) td {
            background: #fcfdfe;
        }
        table.data-table tr.avg-row td {
            background: #e6f4f3 !important;
            font-weight: bold;
            color: #0f172a;
            border-top: 1.5px solid #007774;
        }
        table.data-table tr.dim-group-row td {
            background: #eef2f7 !important;
            font-weight: bold;
            color: #1e3a5f;
            font-size: 8.4pt;
            padding: 4.5px 6px;
            page-break-after: avoid;
        }

        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .nowrap { white-space: nowrap; }

        .delta-up { color: #047857; font-weight: bold; }
        .delta-down { color: #b91c1c; font-weight: bold; }
        .score-low { color: #b91c1c; font-weight: bold; }

        /* Status Pill */
        .pill {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 7.5pt;
            font-weight: bold;
            line-height: 1.2;
            vertical-align: middle;
            white-space: nowrap;
        }
        .pill-baik {
            background: #dcfce7;
            color: #166534;
            border: 0.5px solid #86efac;
        }
        .pill-cukup {
            background: #fef3c7;
            color: #92400e;
            border: 0.5px solid #fde68a;
        }
        .pill-fokus {
            background: #fee2e2;
            color: #991b1b;
            border: 0.5px solid #fecaca;
        }

        /* Catatan Tindak Lanjut */
        .note-box {
            border: 1px solid #e2e8f0;
            border-left: 3px solid #007774;
            border-radius: 4px;
            padding: 7px 10px;
            margin-bottom: 7px;
            background: #fafbfc;
            page-break-inside: avoid;
        }
        .note-header {
            font-weight: bold;
            color: #1e3a5f;
            font-size: 8.6pt;
            margin-bottom: 3px;
        }
        .note-meta {
            font-weight: normal;
            color: #64748b;
            font-size: 8pt;
        }
        .note-body {
            text-align: justify;
            font-size: 8.5pt;
            color: #334155;
            line-height: 1.45;
        }

        /* Keterangan Ambang Skor (Tabel agar sejajar presisi di DomPDF) */
        table.legend-table {
            border-collapse: collapse;
            margin: 4px 0 10px 0;
            font-size: 7.8pt;
            color: #475569;
        }
        table.legend-table td {
            vertical-align: middle;
            padding: 2px 5px 2px 0;
            white-space: nowrap;
        }
        table.legend-table td.legend-sep {
            padding: 2px 8px;
            color: #94a3b8;
        }

        .page-break {
            page-break-before: always;
        }
    </style>
</head>
<body>
@php
    $years = $data['years'] ?? [];
    $averages = $data['averages'] ?? [];
    $dimensi = $data['dimensi'] ?? [];
    $th = $data['thresholds'] ?? [
        'batas_tinggi' => 75.0,
        'batas_rendah' => 60.0,
        'label_tinggi' => 'Budaya Tinggi',
        'label_rendah' => 'Budaya Rendah',
        'label_fokus' => 'Fokus Perbaikan',
        'warna_tinggi' => '#007774',
        'warna_rendah' => '#eab308',
        'warna_fokus' => '#ef4444',
    ];
    $batasTinggi = (float) ($th['batas_tinggi'] ?? 75.0);
    $batasRendah = (float) ($th['batas_rendah'] ?? 60.0);
    $labelTinggi = (string) ($th['label_tinggi'] ?? 'Budaya Tinggi');
    $labelRendah = (string) ($th['label_rendah'] ?? 'Budaya Rendah');
    $labelFokus = (string) ($th['label_fokus'] ?? 'Fokus Perbaikan');
    $warnaTinggi = (string) ($th['warna_tinggi'] ?? '#007774');
    $warnaRendah = (string) ($th['warna_rendah'] ?? '#eab308');
    $warnaFokus = (string) ($th['warna_fokus'] ?? '#ef4444');
    $fmtTh = fn (float $n): string => rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ',');
    $upperRendah = max(0.0, round($batasTinggi - 0.01, 2));

    $yearCount = count($years);
    $periodeLabel = $yearCount >= 2
        ? 'Tahun ' . min($years) . ' – ' . max($years)
        : ($yearCount === 1 ? 'Tahun ' . $years[0] : 'Belum Ada Data');
    $yearColWidth = $yearCount > 4 ? '52px' : '64px';
    $secNo = 1;
@endphp

{{-- Running logo (halaman 2+) & footer tetap dengan penomoran halaman --}}
@include('menu.ExportPdf.partials._running_chrome', [
    'logoBase64' => $logoBase64 ?? null,
    'footerLeft' => 'SIMUTU RS Azra Bogor &middot; Laporan Analisis Tren Budaya Keselamatan Pasien (' . e($periodeLabel) . ')',
    'footerRight' => 'Dicetak: ' . e($printedAt) . ' WIB',
])

{{-- Kop Surat Resmi RS Azra (menutup running logo pada halaman 1) --}}
<div class="pdf-first-header-cover">
<table class="kop-table">
    <tr>
        <td class="kop-logo">
            @if ($logoBase64)
                <img src="{{ $logoBase64 }}" alt="RS Azra">
            @endif
        </td>
        <td class="kop-center">
            <div class="kop-rs">Rumah Sakit Azra Bogor</div>
            <div class="kop-doc">LAPORAN ANALISIS TREN BUDAYA KESELAMATAN PASIEN</div>
            <div class="kop-sub">Komite Mutu &amp; Keselamatan Pasien</div>
        </td>
        <td class="kop-meta"></td>
    </tr>
</table>
</div>

{{-- Metadata Dokumen di Bawah Kop Surat --}}
<table class="doc-meta-strip">
    <tr>
        <td><strong>Evaluasi Renstra</strong> ({{ $periodeLabel }})</td>
        <td class="text-right nowrap">
            <strong>Periode:</strong> {{ $yearCount }} Tahun &nbsp;&middot;&nbsp;
            <strong>Tanggal:</strong> {{ \Carbon\Carbon::now()->format('d/m/Y') }}
        </td>
    </tr>
</table>

{{-- Ringkasan Eksekutif Skor Tahunan --}}
@if (!empty($averages))
    <table class="kpi-table">
        <tr>
            @foreach ($averages as $idx => $avgRow)
                @php
                    $isLatest = $idx === count($averages) - 1;
                    $delta = $avgRow['delta'] ?? null;
                @endphp
                <td class="kpi-cell {{ $isLatest ? 'kpi-cell-latest' : '' }}" style="width: {{ round(100 / count($averages), 2) }}%;">
                    <div class="kpi-label">Rata-rata Tahun {{ $avgRow['tahun'] }}</div>
                    <div class="kpi-val">
                        {{ number_format($avgRow['rata_rata'], 2, ',', '.') }}%
                        @if ($delta !== null)
                            <span style="font-size: 8pt;" class="{{ $delta >= 0 ? 'delta-up' : 'delta-down' }}">
                                ({{ $delta >= 0 ? '+' : '' }}{{ number_format($delta, 2, ',', '.') }}%)
                            </span>
                        @endif
                    </div>
                    <div class="kpi-sub">
                        @if (!empty($avgRow['bulan_pelaksanaan']))
                            {{ $avgRow['bulan_pelaksanaan'] }}
                        @endif
                        @if (!empty($avgRow['jumlah_responden']))
                            {{ !empty($avgRow['bulan_pelaksanaan']) ? ' · ' : '' }}{{ number_format($avgRow['jumlah_responden'], 0, ',', '.') }} Responden
                        @endif
                        @if (empty($avgRow['bulan_pelaksanaan']) && empty($avgRow['jumlah_responden']))
                            Skor komposit 5 dimensi
                        @endif
                    </div>
                </td>
            @endforeach
        </tr>
    </table>
@endif

{{-- 1. Grafik Perbandingan Skor 5 Dimensi --}}
@if ($chartImage)
    <div class="section-heading">{{ $secNo++ }}. Grafik Perbandingan Skor 5 Dimensi Budaya Keselamatan</div>
    <div class="chart-box">
        <img src="{{ $chartImage }}" alt="Grafik Budaya Keselamatan">
        <div class="chart-caption">Sumber: Survei Budaya Keselamatan Pasien RS Azra Bogor ({{ $periodeLabel }})</div>
    </div>
@endif

{{-- 2. Rekapitulasi Skor per Dimensi --}}
<div class="section-heading">{{ $secNo++ }}. Rekapitulasi Skor per Dimensi (%)</div>
<table class="data-table">
    <thead>
        <tr>
            <th style="width: 28px;" class="text-center">No</th>
            <th>Dimensi Budaya Keselamatan</th>
            @foreach ($years as $yr)
                <th class="text-center" style="width: {{ $yearColWidth }};">{{ $yr }}</th>
            @endforeach
            <th class="text-center" style="width: 68px;">Tren YoY</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($dimensi as $idx => $d)
            <tr>
                <td class="text-center">{{ $idx + 1 }}</td>
                <td>
                    <strong>{{ $d['nama'] }}</strong>
                </td>
                @foreach ($years as $yr)
                    @php $val = $d['scores'][$yr] ?? null; @endphp
                    <td class="text-center nowrap" style="{{ $val !== null && $val < $batasRendah ? 'color: ' . $warnaFokus . '; font-weight: bold;' : '' }}">
                        {{ $val !== null ? number_format($val, 2, ',', '.') . '%' : '-' }}
                    </td>
                @endforeach
                <td class="text-center nowrap">
                    @if ($d['delta'] !== null)
                        <span class="{{ $d['delta'] >= 0 ? 'delta-up' : 'delta-down' }}">
                            {{ $d['delta'] >= 0 ? '+' : '' }}{{ number_format($d['delta'], 2, ',', '.') }}%
                        </span>
                    @else
                        -
                    @endif
                </td>
            </tr>
        @endforeach
        @if (!empty($averages))
            <tr class="avg-row">
                <td colspan="2" class="text-right">Rata-rata Keseluruhan</td>
                @foreach ($averages as $avg)
                    <td class="text-center nowrap">{{ number_format($avg['rata_rata'], 2, ',', '.') }}%</td>
                @endforeach
                @php
                    $lastAvg = end($averages);
                    $lastDelta = $lastAvg['delta'] ?? null;
                @endphp
                <td class="text-center nowrap">
                    @if ($lastDelta !== null)
                        <span class="{{ $lastDelta >= 0 ? 'delta-up' : 'delta-down' }}">
                            {{ $lastDelta >= 0 ? '+' : '' }}{{ number_format($lastDelta, 2, ',', '.') }}%
                        </span>
                    @else
                        -
                    @endif
                </td>
            </tr>
        @endif
    </tbody>
</table>

{{-- Halaman 2: Rincian Sub-Indikator & Catatan Tindak Lanjut --}}
<div class="page-break"></div>

<div class="section-heading" style="margin-top: 0;">{{ $secNo++ }}. Rincian Skor Sub-Indikator per Dimensi (%)</div>
<table class="data-table">
    <thead>
        <tr>
            <th style="width: 58px;" class="text-center">Kode</th>
            <th>Dimensi / Sub-Indikator</th>
            @foreach ($years as $yr)
                <th class="text-center" style="width: {{ $yearColWidth }};">{{ $yr }}</th>
            @endforeach
            <th class="text-center" style="width: 88px;">Kategori</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($dimensi as $d)
            <tr class="dim-group-row">
                <td class="text-center">{{ $d['kode'] }}</td>
                <td colspan="{{ $yearCount + 2 }}">{{ $d['nama'] }}</td>
            </tr>
            @foreach ($d['subs'] as $s)
                @php
                    $latest = $s['latest'];
                    if ($latest === null) {
                        $ket = '—';
                        $pillStyle = '';
                    } elseif ($latest < $batasRendah) {
                        $ket = $labelFokus;
                        $pillStyle = 'background: #ffffff; color: ' . $warnaFokus . '; border: 1px solid ' . $warnaFokus . ';';
                    } elseif ($latest < $batasTinggi) {
                        $ket = $labelRendah;
                        $pillStyle = 'background: #fefce8; color: #854d0e; border: 1px solid ' . $warnaRendah . ';';
                    } else {
                        $ket = $labelTinggi;
                        $pillStyle = 'background: #ffffff; color: ' . $warnaTinggi . '; border: 1px solid ' . $warnaTinggi . ';';
                    }
                @endphp
                <tr>
                    <td class="text-center nowrap">{{ $s['kode'] }}</td>
                    <td>{{ $s['nama'] }}</td>
                    @foreach ($years as $yr)
                        @php $sv = $s['scores'][$yr] ?? null; @endphp
                        <td class="text-center nowrap" style="{{ $sv !== null && $sv < $batasRendah ? 'color: ' . $warnaFokus . '; font-weight: bold;' : '' }}">
                            {{ $sv !== null ? number_format($sv, 2, ',', '.') . '%' : '—' }}
                        </td>
                    @endforeach
                    <td class="text-center">
                        @if ($pillStyle)
                            <span class="pill" style="{{ $pillStyle }}">{{ $ket }}</span>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @endforeach
        @endforeach
    </tbody>
</table>
<table class="legend-table">
    <tr>
        <td><strong>Ambang Kategori (Standar {{ $labelTinggi }} &ge; {{ $fmtTh($batasTinggi) }}%):</strong></td>
        <td><span class="pill" style="background: #ffffff; color: {{ $warnaTinggi }}; border: 1px solid {{ $warnaTinggi }};">{{ $labelTinggi }}</span></td>
        <td>&ge; {{ $fmtTh($batasTinggi) }}%</td>
        <td class="legend-sep">&middot;</td>
        <td><span class="pill" style="background: #fefce8; color: #854d0e; border: 1px solid {{ $warnaRendah }};">{{ $labelRendah }}</span></td>
        <td>{{ $fmtTh($batasRendah) }}% &ndash; {{ $fmtTh($upperRendah) }}%</td>
        <td class="legend-sep">&middot;</td>
        <td><span class="pill" style="background: #ffffff; color: {{ $warnaFokus }}; border: 1px solid {{ $warnaFokus }};">{{ $labelFokus }}</span></td>
        <td>&lt; {{ $fmtTh($batasRendah) }}%</td>
    </tr>
</table>

{{-- Catatan Analisis (Key Insights) per Dimensi --}}
@php
    $dimInsights = array_filter($dimensi, fn ($d) => !empty($d['latest_catatan']));
@endphp
@if (!empty($dimInsights))
    <div class="section-heading">{{ $secNo++ }}. Catatan Analisis (Key Insights) per Dimensi</div>
    @foreach ($dimInsights as $di)
        @php
            $insightLines = array_values(array_filter(array_map(
                fn ($l) => trim(preg_replace('/^\s*[-•*]\s*/u', '', $l)),
                preg_split('/\r?\n/', (string) $di['latest_catatan'])
            )));
        @endphp
        @if (!empty($insightLines))
            <div class="note-box">
                <div class="note-header">
                    {{ $di['nama'] }}
                    @if (!empty($di['latest_catatan_year']))
                        <span class="note-meta">&mdash; Survei {{ $di['latest_catatan_year'] }}</span>
                    @endif
                </div>
                <ul style="margin: 2px 0 0 14px; padding: 0; font-size: 8.3pt; color: #334155;">
                    @foreach ($insightLines as $il)
                        <li style="margin-bottom: 2px;">{{ $il }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    @endforeach
@endif

{{-- Catatan & Program Tindak Lanjut Tahunan --}}
@php
    $notes = array_filter($averages, fn ($a) => !empty($a['catatan_tindak_lanjut']));
@endphp
@if (!empty($notes))
    <div class="section-heading">{{ $secNo++ }}. Catatan &amp; Program Tindak Lanjut Tahunan</div>
    @foreach ($notes as $n)
        <div class="note-box">
            <div class="note-header">
                Tahun {{ $n['tahun'] }}
                <span class="note-meta">
                    @if (!empty($n['bulan_pelaksanaan']))
                        ({{ $n['bulan_pelaksanaan'] }})
                    @endif
                    @if (!empty($n['jumlah_responden']))
                        &mdash; {{ number_format($n['jumlah_responden'], 0, ',', '.') }} Responden
                    @endif
                </span>
            </div>
            <div class="note-body">{{ $n['catatan_tindak_lanjut'] }}</div>
        </div>
    @endforeach
@endif

</body>
</html>
