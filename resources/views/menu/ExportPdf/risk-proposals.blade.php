<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Usulan Risk Register</title>
    <style>
        @page { margin: 18mm 12mm 16mm 12mm; }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 8.5pt;
            color: #1e293b;
            line-height: 1.4;
        }
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2.2px solid #007774;
            padding-bottom: 6px;
            margin-bottom: 10px;
        }
        .kop-table td { vertical-align: middle; }
        .kop-logo { width: 58px; }
        .kop-logo img { width: 52px; height: auto; }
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
        .meta-lbl { color: #64748b; font-weight: bold; font-size: 7.2pt; text-transform: uppercase; display: block; }
        .meta-val { color: #0f172a; font-weight: bold; }

        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th {
            background-color: #25396f;
            color: #ffffff;
            font-size: 7.6pt;
            font-weight: bold;
            padding: 6px 5px;
            border: 1px solid #1e2d57;
            text-align: center;
        }
        .data-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            vertical-align: top;
            font-size: 7.8pt;
        }
        .data-table tr:nth-child(even) td { background-color: #fafbfc; }

        .badge { display: inline-block; padding: 2px 6px; border-radius: 3px; font-size: 7pt; font-weight: bold; }
        .st-diajukan { background: #fef3c7; color: #92400e; }
        .st-diterima { background: #dcfce7; color: #166534; }
        .st-ditolak  { background: #fee2e2; color: #991b1b; }
        .jenis-tag   { background: #eef2ff; color: #3730a3; }

        .footer {
            position: fixed;
            bottom: -10mm;
            left: 0;
            right: 0;
            font-size: 7.2pt;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 4px;
        }
    </style>
</head>
<body>
@include('menu.ExportPdf.partials._running_chrome', [
    'logoBase64' => $logoBase64 ?? null,
    'chromeLogoTop' => '-12mm',
    'chromeCoverPull' => '-14mm',
    'footerLeft' => 'SIMUTU RS Azra Bogor &middot; Laporan Usulan Risk Register (' . e($periodeLabel) . ')',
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
            <div class="kop-doc-title">Laporan Usulan Risk Register</div>
            <div>{{ $periodeLabel }}</div>
        </td>
    </tr>
</table>
</div>

<table class="meta-table">
    <tr>
        <td style="width: 26%;">
            <span class="meta-lbl">Periode Usulan</span>
            <span class="meta-val">{{ $periodeLabel }}</span>
        </td>
        <td style="width: 22%;">
            <span class="meta-lbl">Jenis Risiko</span>
            <span class="meta-val">{{ $jenisFilter }}</span>
        </td>
        <td style="width: 18%;">
            <span class="meta-lbl">Status Filter</span>
            <span class="meta-val">{{ $statusFilter }}</span>
        </td>
        <td style="width: 16%;">
            <span class="meta-lbl">Total Usulan</span>
            <span class="meta-val">{{ $proposals->count() }} Usulan</span>
        </td>
        <td style="width: 18%;">
            <span class="meta-lbl">Tanggal Cetak</span>
            <span class="meta-val">{{ $printedAt }} WIB</span>
        </td>
    </tr>
</table>

<table class="data-table">
    <thead>
        <tr>
            <th style="width: 24px;">No</th>
            <th style="width: 78px;">Bulan / Thn</th>
            <th style="width: 105px;">Unit Pengusul</th>
            <th style="width: 82px;">Jenis Risiko</th>
            <th style="width: 170px;">Judul / Pernyataan Risiko</th>
            <th style="width: 220px;">Uraian (Kronologis)</th>
            <th style="width: 72px;">Status</th>
            <th style="width: 145px;">Catatan Tim Mutu</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($proposals as $idx => $prop)
            <tr>
                <td style="text-align: center;">{{ $idx + 1 }}</td>
                <td style="text-align: center;">
                    <div style="font-weight: bold;">{{ $prop->bulanLabel() }}</div>
                    <div style="font-size: 7pt; color: #64748b;">{{ $prop->tahun_usulan }}</div>
                </td>
                <td>
                    <div style="font-weight: bold;">{{ $prop->unit?->nama_unit ?? '-' }}</div>
                    <div style="font-size: 6.9pt; color: #64748b;">{{ $prop->pembuat?->nama_lengkap ?: ($prop->pembuat?->username ?? '-') }}</div>
                </td>
                <td style="text-align: center;">
                    @if ($prop->jenis_risiko)
                        <span class="badge jenis-tag">{{ $prop->jenis_risiko }}</span>
                    @else
                        <span style="color: #94a3b8;">-</span>
                    @endif
                </td>
                <td style="font-weight: bold;">{{ $prop->judul_risiko }}</td>
                <td>{!! nl2br(e($prop->uraian_usulan)) !!}</td>
                <td style="text-align: center;">
                    <span class="badge st-{{ $prop->status_usulan }}">{{ $prop->statusLabel() }}</span>
                </td>
                <td>{{ $prop->catatan_mutu ?: '-' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="8" style="text-align: center; padding: 18px; color: #64748b;">
                    Belum ada data usulan Risk Register untuk filter yang dipilih.
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

</body>
</html>
