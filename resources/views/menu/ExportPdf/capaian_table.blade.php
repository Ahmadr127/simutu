<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    @php
        $monthCount = max(1, count($months));
        $isWide = $monthCount > 5;

        $totalRows = count($rows);
        $countTercapai = 0;
        $countTidakTercapai = 0;
        $countNa = 0;

        foreach ($rows as $r) {
            $avgText = $r['avg_text'] ?? 'N/A';
            $baseCls = $r['base_class'] ?? 'cell-odd';
            if ($avgText === 'N/A') {
                $countNa++;
            } elseif ($baseCls === 'cell-bad') {
                $countTidakTercapai++;
            } else {
                $countTercapai++;
            }
        }

        $logoPath = public_path('assets/logo/logo-azraa.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;
    @endphp
    <style>
        @page {
            margin: 0;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: {{ $isWide ? '8px' : '9px' }};
            color: #1e293b;
            line-height: 1.35;
            padding: {{ $isWide ? '26px 32px 44px 32px' : '30px 36px 48px 36px' }};
        }

        /* ── KOP SURAT ── */
        .header {
            width: 100%;
            padding-bottom: 12px;
            margin-bottom: 14px;
            border-bottom: 2.5px solid #007774;
        }

        .header table {
            width: 100%;
            border-collapse: collapse;
        }

        .doc-org {
            font-size: 8.5px;
            font-weight: bold;
            color: #64748b;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 2px;
        }

        .doc-title {
            font-size: {{ $isWide ? '14.5px' : '15px' }};
            font-weight: bold;
            color: #1a3c6e;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .doc-sub {
            font-size: 8.5px;
            color: #475569;
            margin-top: 3px;
        }

        .header-meta {
            text-align: right;
            font-size: 8px;
            color: #64748b;
            line-height: 1.45;
            vertical-align: middle;
        }

        .header-meta strong {
            color: #1e293b;
        }

        /* ── RINGKASAN EKSEKUTIF ── */
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }

        .summary-table td {
            width: 25%;
            vertical-align: top;
        }

        .summary-card {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 7px 10px;
        }

        .summary-label {
            font-size: 7.2px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #64748b;
            font-weight: bold;
            margin-bottom: 2px;
        }

        .summary-value {
            font-size: 13px;
            font-weight: bold;
            color: #1e293b;
        }

        .summary-value.is-green { color: #15803d; }
        .summary-value.is-red   { color: #b91c1c; }
        .summary-value.is-muted { color: #64748b; }

        /* ── TABEL CAPAIAN ── */
        .capaian-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .capaian-table thead {
            display: table-header-group;
        }

        .capaian-table tbody tr {
            page-break-inside: avoid;
        }

        .capaian-table th,
        .capaian-table td {
            border: 1px solid #e2e8f0;
            padding: {{ $isWide ? '4.5px 4px' : '6px 7px' }};
            vertical-align: middle;
            word-wrap: break-word;
        }

        .capaian-table thead tr.hdr-main th {
            background-color: #007774;
            color: #ffffff;
            border-top: 1px solid #007774;
            border-bottom: 1px solid #006663;
            border-left: 1px solid #ffffff;
            border-right: 1px solid #ffffff;
            font-weight: bold;
            text-align: center;
            font-size: {{ $isWide ? '8px' : '8.8px' }};
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: {{ $isWide ? '6px 4px' : '7px 6px' }};
        }

        .capaian-table thead tr.hdr-main th:first-child {
            border-left: 1px solid #007774;
        }

        .capaian-table thead tr.hdr-main th:last-child {
            border-right: 1px solid #007774;
        }

        .capaian-table thead tr.hdr-main th.hdr-bulan-group {
            border-left: 1px solid #ffffff;
            border-right: 1px solid #ffffff;
            border-bottom: 1px solid #ffffff;
            padding: {{ $isWide ? '4.5px 4px' : '5px 6px' }};
        }

        .capaian-table thead tr.hdr-months th {
            background-color: #006663;
            color: #ffffff;
            border-top: 1px solid #ffffff;
            border-left: 1px solid #ffffff;
            border-right: 1px solid #ffffff;
            border-bottom: 1px solid #005855;
            font-weight: bold;
            text-align: center;
            font-size: {{ $isWide ? '7.5px' : '8.2px' }};
            padding: {{ $isWide ? '4.5px 3px' : '5px 5px' }};
        }

        .cell-odd {
            background-color: #ffffff;
            color: #1e293b;
        }

        .cell-even {
            background-color: #f8fafc;
            color: #1e293b;
        }

        .row-met td {
            background-color: #f1faf3;
        }

        .row-met.is-even td {
            background-color: #e8f5ec;
        }

        .row-met td.col-avg {
            background-color: #e6f4ea;
        }

        .row-bad td {
            background-color: #fff6f6;
        }

        .row-bad td.col-no {
            border-left: 1.5px solid #e06c6c;
        }

        .cell-good {
            color: #166534;
        }

        .row-bad td.cell-good {
            background-color: #dcfce7;
            color: #166534;
        }

        .cell-bad {
            color: #b91c1c;
        }

        .row-met td.cell-bad {
            background-color: #fee2e2;
            color: #b91c1c;
        }

        .cell-center {
            text-align: center;
        }

        .cell-val {
            text-align: center;
            font-weight: bold;
            white-space: nowrap;
        }

        .cell-na {
            color: #94a3b8;
            font-weight: normal;
        }

        .col-avg {
            background-color: #f8fafc;
            border-left: 1px solid #cbd5e1;
            text-align: center;
            white-space: nowrap;
        }

        .row-bad td.col-avg {
            background-color: #fff1f2;
        }

        .avg-badge {
            display: inline-block;
            padding: {{ $isWide ? '2.5px 6px' : '3px 8px' }};
            border-radius: 3px;
            font-weight: bold;
            font-size: {{ $isWide ? '9px' : '10.2px' }};
        }

        .avg-badge.is-met {
            background-color: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .avg-badge.is-not-met {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .avg-badge.is-na {
            background-color: #f1f5f9;
            color: #64748b;
            border: 1px solid #e2e8f0;
            font-weight: normal;
        }

        .ind-name {
            font-weight: bold;
            color: #1e293b;
            display: block;
        }

        .ind-meta {
            display: block;
            font-size: {{ $isWide ? '7px' : '7.6px' }};
            color: #64748b;
            margin-top: 2px;
        }

        /* ── LEGENDA ── */
        .legend-bar {
            margin-top: 10px;
            width: 100%;
            font-size: 7.5px;
            color: #475569;
        }

        .legend-box {
            display: inline-block;
            width: 9px;
            height: 9px;
            border-radius: 2px;
            vertical-align: middle;
            margin-right: 4px;
        }

        /* ── FOOTER HALAMAN ── */
        .page-footer {
            position: fixed;
            bottom: 16px;
            left: {{ $isWide ? '32px' : '36px' }};
            right: {{ $isWide ? '32px' : '36px' }};
            border-top: 1px solid #e2e8f0;
            padding-top: 6px;
            font-size: 7.2px;
            color: #94a3b8;
        }

        .page-footer table {
            width: 100%;
            border-collapse: collapse;
        }
    </style>
</head>
<body>

    {{-- ── KOP SURAT ── --}}
    <div class="header">
        <table>
            <tr>
                <td style="width: 155px; vertical-align: middle;">
                    @if ($logoBase64)
                        <div style="position: relative; height: 42px; width: 150px;">
                            <img src="{{ $logoBase64 }}" alt="RS Azra" style="position: absolute; top: -8px; left: 0; height: 58px; width: auto; max-width: 150px;">
                        </div>
                    @else
                        <div style="font-size: 16px; font-weight: bold; color: #007774; letter-spacing: 1px;">RS AZRA</div>
                        <div style="font-size: 8px; color: #64748b; margin-top: 2px;">BOGOR</div>
                    @endif
                </td>
                <td style="text-align: center; vertical-align: middle; padding: 0 10px;">
                    <div class="doc-title">{{ $title }}</div>
                    @if (!empty($unitName))
                        <div class="doc-sub">Unit Pelayanan: <strong>{{ $unitName }}</strong></div>
                    @endif
                </td>
                <td class="header-meta" style="width: 155px;">
                    Periode: <strong>Tahun {{ $tahun }}</strong><br>
                    Total Indikator: <strong>{{ $totalRows }}</strong><br>
                    Dicetak: {{ date('d/m/Y H:i') }}
                </td>
            </tr>
        </table>
    </div>

    {{-- ── RINGKASAN EKSEKUTIF ── --}}
    <table class="summary-table">
        <tr>
            <td style="padding-right: 6px;">
                <div class="summary-card">
                    <div class="summary-label">Total Indikator</div>
                    <div class="summary-value">{{ $totalRows }}</div>
                </div>
            </td>
            <td style="padding: 0 4px;">
                <div class="summary-card">
                    <div class="summary-label">Tercapai</div>
                    <div class="summary-value is-green">{{ $countTercapai }}</div>
                </div>
            </td>
            <td style="padding: 0 4px;">
                <div class="summary-card">
                    <div class="summary-label">Tidak Tercapai</div>
                    <div class="summary-value is-red">{{ $countTidakTercapai }}</div>
                </div>
            </td>
            <td style="padding-left: 6px;">
                <div class="summary-card">
                    <div class="summary-label">Belum Ada Data (N/A)</div>
                    <div class="summary-value is-muted">{{ $countNa }}</div>
                </div>
            </td>
        </tr>
    </table>

    {{-- ── TABEL CAPAIAN ── --}}
    @php
        $noColW = $isWide ? 3.5 : 5;
        $ketColW = $isWide ? 7.5 : 13;
        $monthColW = $isWide ? round(48 / $monthCount, 2) : ($monthCount <= 3 ? 11 : round(42 / $monthCount, 2));
        $indColW = max(25, 100 - $noColW - $ketColW - ($monthColW * $monthCount));
    @endphp
    <table class="capaian-table">
        <thead>
            <tr class="hdr-main">
                <th rowspan="2" style="width: {{ $noColW }}%;">NO</th>
                <th rowspan="2" style="width: {{ $indColW }}%; text-align: left;">INDIKATOR</th>
                <th colspan="{{ $monthCount }}" class="hdr-bulan-group">BULAN</th>
                <th rowspan="2" style="width: {{ $ketColW }}%;">RATA-RATA</th>
            </tr>
            <tr class="hdr-months">
                @foreach ($months as $m)
                    <th style="width: {{ $monthColW }}%;">{{ $m }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $r)
                @php
                    $baseClass = $r['base_class'] ?? 'cell-odd';
                    $avgText = $r['avg_text'] ?? 'N/A';
                    $isNa = ($avgText === 'N/A');
                    $isRowBad = (!$isNa && $baseClass === 'cell-bad');
                    $isRowMet = (!$isNa && !$isRowBad);
                    $isEven = ($loop->even);
                    $rowCls = $isRowBad ? 'row-bad' : ($isRowMet ? ('row-met' . ($isEven ? ' is-even' : '')) : '');
                    $avgBadgeCls = $isNa ? 'is-na' : ($isRowBad ? 'is-not-met' : 'is-met');
                    $targetClean = !empty($r['target_bracket']) ? 'Target ' . trim($r['target_bracket'], '()') : '';
                    $spkClean = !empty($r['nama_spk_mou']) ? 'SPK/MoU: ' . $r['nama_spk_mou'] : '';
                    $metaParts = array_filter([$targetClean, $r['unit'] ?? '', $spkClean]);
                @endphp
                <tr class="{{ $rowCls }}">
                    <td class="cell-center col-no {{ $isNa ? $baseClass : '' }}" style="font-weight: bold; color: #64748b;">{{ $r['no'] }}</td>
                    <td class="{{ $isNa ? $baseClass : '' }}">
                        <span class="ind-name">{{ $r['nama'] }}</span>
                        @if (count($metaParts) > 0)
                            <span class="ind-meta">{{ implode(' • ', $metaParts) }}</span>
                        @endif
                    </td>
                    @foreach ($r['cells'] as $cell)
                        @php
                            $cText = $cell['text'] ?? 'N/A';
                            $cCls = $cell['cls'] ?? $baseClass;
                            $valColorCls = '';
                            if ($cText === 'N/A') {
                                $valColorCls = 'cell-na';
                            } elseif ($cCls === 'cell-bad') {
                                $valColorCls = 'cell-bad';
                            } elseif ($isRowBad && $cCls === 'cell-good') {
                                $valColorCls = 'cell-good';
                            }
                        @endphp
                        <td class="cell-val {{ $isNa ? $baseClass : '' }} {{ $valColorCls }}">{{ $cText }}</td>
                    @endforeach
                    <td class="col-avg">
                        <span class="avg-badge {{ $avgBadgeCls }}">{{ $avgText }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $monthCount + 3 }}" class="cell-center" style="padding: 18px; color: #64748b;">
                        Tidak ada data indikator untuk periode yang dipilih.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- ── LEGENDA ── --}}
    <div class="legend-bar">
        <span class="legend-box" style="background: #dcfce7; border: 1px solid #86efac;"></span>Tercapai
        &nbsp;&nbsp;&nbsp;
        <span class="legend-box" style="background: #fee2e2; border: 1px solid #fca5a5;"></span>Tidak Tercapai
        &nbsp;&nbsp;&nbsp;
        <span style="color: #94a3b8;"><strong>N/A</strong> = Data belum diinput pada bulan tersebut</span>
    </div>

    {{-- ── FOOTER TETAP ── --}}
    <div class="page-footer">
        <table>
            <tr>
                <td>Sistem Informasi Manajemen Mutu (SIMMUTU) &bull; Rumah Sakit Azra Bogor</td>
                <td style="text-align: right;">Dokumen Laporan Capaian Indikator Mutu</td>
            </tr>
        </table>
    </div>

</body>
</html>
