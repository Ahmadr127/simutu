<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Matriks Pelaporan Eksternal Tahun {{ $tahun }}</title>
    <style>
        @page { margin: 17mm 9mm 15mm 9mm; }
        * { box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 8.2pt;
            color: #1e293b;
            line-height: 1.35;
        }
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2.2px solid #007774;
            padding-bottom: 6px;
            margin-bottom: 10px;
        }
        .kop-table td { vertical-align: middle; }
        .kop-logo { width: 56px; }
        .kop-logo img { width: 50px; height: auto; }
        .kop-title { font-size: 13pt; font-weight: bold; color: #007774; }
        .kop-sub { font-size: 8pt; color: #475569; margin-top: 2px; }
        .kop-doc-box { text-align: right; font-size: 8pt; color: #334155; }
        .kop-doc-title { font-size: 10pt; font-weight: bold; color: #25396f; text-transform: uppercase; }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
        }
        .meta-table td {
            padding: 5px 8px;
            font-size: 8pt;
            border-right: 1px solid #e2e8f0;
        }
        .meta-table td:last-child { border-right: 0; }
        .meta-lbl { color: #64748b; font-weight: bold; font-size: 7pt; text-transform: uppercase; display: block; }
        .meta-val { color: #0f172a; font-weight: bold; }

        .data-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .data-table th {
            background-color: #25396f;
            color: #ffffff;
            font-size: 7pt;
            font-weight: bold;
            padding: 5px 2px;
            border: 1px solid #1e2d57;
            text-align: center;
            word-wrap: break-word;
        }
        .data-table td {
            border: 1px solid #cbd5e1;
            padding: 3.5px 2px;
            vertical-align: middle;
            font-size: 7pt;
            word-wrap: break-word;
        }
        .data-table td.col-text { padding: 3.5px 4px; }
        .data-table tr:nth-child(even) td { background-color: #fafbfc; }

        .b-tepat { display: inline-block; background: #dcfce7; color: #166534; font-weight: bold; font-size: 5.8pt; padding: 1px 2.5px; border-radius: 3px; white-space: nowrap; }
        .b-telat { display: inline-block; background: #ffedd5; color: #9a3412; font-weight: bold; font-size: 5.4pt; padding: 1px 2.5px; border-radius: 3px; white-space: nowrap; }
        .b-overdue { display: inline-block; background: #fef2f2; color: #b91c1c; border: 0.6px solid #fecaca; font-weight: bold; font-size: 5pt; padding: 1px 2px; border-radius: 3px; white-space: nowrap; }
        .b-belum { display: inline-block; background: #f1f5f9; color: #475569; font-weight: bold; font-size: 5.8pt; padding: 1px 2.5px; border-radius: 3px; white-space: nowrap; }
        .b-na { color: #94a3b8; }

        .legend-bar { margin-top: 8px; font-size: 7.5pt; color: #475569; }
        .footer {
            position: fixed;
            bottom: -9mm;
            left: 0;
            right: 0;
            font-size: 7pt;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 4px;
        }
    </style>
</head>
<body>
@php
    $pctTahun = $summary['target_tahun'] > 0
        ? (int) round(($summary['total_log_tahun'] / $summary['target_tahun']) * 100)
        : 0;
@endphp

@include('menu.ExportPdf.partials._running_chrome', [
    'logoBase64' => $logoBase64 ?? null,
    'chromeLogoTop' => '-12mm',
    'chromeCoverPull' => '-14mm',
    'chromeFooterBottom' => '-10mm',
    'footerLeft' => 'SIMUTU RS Azra Bogor &middot; Matriks Riwayat Pelaporan Eksternal Tahun ' . e($tahun),
    'footerRight' => 'Dicetak ' . e($printedAt) . ' WIB',
])

<div class="pdf-first-header-cover">
<table class="kop-table">
    <tr>
        <td class="kop-logo">
            @if ($logoBase64)
                <img src="{{ $logoBase64 }}" alt="Logo RS Azra">
            @endif
        </td>
        <td>
            <div class="kop-title">RUMAH SAKIT AZRA BOGOR</div>
            <div class="kop-sub">Komite Mutu &amp; Keselamatan Pasien &middot; Sistem Informasi Mutu (SIMUTU)</div>
        </td>
        <td class="kop-doc-box">
            <div class="kop-doc-title">Matriks Riwayat Pelaporan Eksternal</div>
            <div>Tahun {{ $tahun }} ({{ $summary['bulanan_count'] ?? 0 }} Bulanan@if (($summary['triwulan_count'] ?? 0) > 0) &amp; {{ $summary['triwulan_count'] }} Triwulan@endif &middot; Bulan 1 s.d. 12)</div>
        </td>
    </tr>
</table>
</div>

<table class="meta-table">
    <tr>
        <td style="width: 13%;">
            <span class="meta-lbl">Tahun</span>
            <span class="meta-val">{{ $tahun }}</span>
        </td>
        <td style="width: 21%;">
            <span class="meta-lbl">Akumulasi Realisasi</span>
            <span class="meta-val">{{ $summary['total_log_tahun'] }}/{{ $summary['target_tahun'] }} ({{ $pctTahun }}%)</span>
        </td>
        <td style="width: 16%;">
            <span class="meta-lbl">Tepat Waktu</span>
            <span class="meta-val" style="color: #166534;">{{ $summary['total_tepat_tahun'] }} Laporan</span>
        </td>
        <td style="width: 15%;">
            <span class="meta-lbl">Terlambat</span>
            <span class="meta-val" style="color: #9a3412;">{{ $summary['total_telat_tahun'] }} Laporan</span>
        </td>
        <td style="width: 16%;">
            <span class="meta-lbl">Tidak Lapor</span>
            <span class="meta-val" style="color: #b91c1c;">{{ $summary['total_overdue_tahun'] ?? 0 }} Laporan</span>
        </td>
        <td style="width: 19%;">
            <span class="meta-lbl">Tanggal Cetak</span>
            <span class="meta-val">{{ $printedAt }} WIB</span>
        </td>
    </tr>
</table>

<table class="data-table">
    <thead>
        <tr>
            <th style="width: 2.5%;">No</th>
            <th style="width: 15.3%; text-align: left; padding-left: 5px;">Laporan Wajib</th>
            <th style="width: 9.4%; text-align: left; padding-left: 5px;">Penanggung Jawab</th>
            <th style="width: 4.2%;">Batas</th>
            @for ($b = 1; $b <= 12; $b++)
                <th style="width: 5.25%;">{{ $b }}</th>
            @endfor
            <th style="width: 5.6%;">Progres</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($cards as $idx => $c)
            @php $m = $c['master']; @endphp
            <tr>
                <td style="text-align: center;">{{ $idx + 1 }}</td>
                <td class="col-text">
                    <strong>{{ $m->kode }}</strong>@if ($c['is_triwulan']) <span style="font-size: 6pt; color: #3730a3;">(TW)</span>@endif
                    <div style="font-size: 6.2pt; color: #475569; line-height: 1.25;">{{ $m->displayNama() }}</div>
                </td>
                <td class="col-text" style="font-size: 6.6pt;">{{ $m->penanggung_jawab ?: '-' }}</td>
                <td style="text-align: center; font-size: 6.4pt; color: #475569; white-space: nowrap;">Tgl {{ $m->deadline_tanggal }}</td>
                @for ($b = 1; $b <= 12; $b++)
                    @php
                        $cell = $c['months_map'][$b] ?? ['log' => null, 'status' => 'belum'];
                        $bLog = $cell['log'];
                        $bSt = $cell['status'];
                    @endphp
                    <td style="text-align: center;">
                        @if ($bSt === 'tidak_wajib')
                            <span class="b-na">&mdash;</span>
                        @elseif ($bLog)
                            <span class="{{ $bSt === 'terlambat' ? 'b-telat' : 'b-tepat' }}">
                                {{ $bSt === 'terlambat' ? 'Terlambat' : 'Tepat' }}
                            </span>
                            <div style="font-size: 5.9pt; color: #64748b;">{{ $bLog->tanggal_lapor?->format('d/m') }}</div>
                        @elseif ($bSt === 'belum_terlambat')
                            <span class="b-overdue">Tidak Lapor</span>
                        @else
                            <span class="b-belum">Belum</span>
                        @endif
                    </td>
                @endfor
                <td style="text-align: center; font-weight: bold; color: #007774;">
                    {{ $c['annual_count'] }}/{{ $c['annual_target'] }}
                    <div style="font-size: 6.4pt; color: #475569; font-weight: normal;">{{ $c['annual_pct'] }}%</div>
                </td>
            </tr>
        @endforeach
        <tr style="background: #e6f4f3; font-weight: bold;">
            <td colspan="4" style="color: #007774;">TOTAL LAPOR PER BULAN</td>
            @for ($b = 1; $b <= 12; $b++)
                <td style="text-align: center; color: #0f172a;">{{ (int) ($monthlyTotals[$b] ?? 0) }}/{{ (int) ($monthlyTargets[$b] ?? 0) }}</td>
            @endfor
            <td style="text-align: center; color: #007774;">{{ $summary['total_log_tahun'] }}/{{ $summary['target_tahun'] }}</td>
        </tr>
    </tbody>
</table>

<div class="legend-bar">
    <strong>Keterangan:</strong>
    <span class="b-tepat">Tepat</span> Dilaporkan &le; batas tanggal &nbsp;&middot;&nbsp;
    <span class="b-telat">Terlambat</span> Dilaporkan &gt; batas tanggal &nbsp;&middot;&nbsp;
    <span class="b-overdue">Tidak Lapor</span> Tidak melapor melewati batas tanggal &nbsp;&middot;&nbsp;
    <span class="b-belum">Belum</span> Belum dilaporkan (dalam tenggat) &nbsp;&middot;&nbsp;
    <span class="b-na">&mdash;</span> Non-jadwal{{ !empty($summary['triwulan_summary']) ? ' (' . $summary['triwulan_summary'] . ')' : '' }}
</div>

</body>
</html>
