<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Pemantauan Risk Register {{ $semester }} {{ $tahun }}</title>
    <style>
        @page {
            margin: 18mm 12mm 16mm 12mm;
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 8.5pt;
            color: #1e293b;
            line-height: 1.4;
        }
        /* Kop Surat Resmi RS Azra */
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2.2px solid #007774;
            padding-bottom: 6px;
            margin-bottom: 10px;
        }
        .kop-table td {
            vertical-align: middle;
        }
        .kop-logo {
            width: 58px;
        }
        .kop-logo img {
            width: 52px;
            height: auto;
        }
        .kop-title {
            font-size: 13pt;
            font-weight: bold;
            color: #007774;
            letter-spacing: 0.3px;
            margin: 0;
        }
        .kop-sub {
            font-size: 8pt;
            color: #475569;
            margin-top: 2px;
        }
        .kop-doc-box {
            text-align: right;
            font-size: 8pt;
            color: #334155;
        }
        .kop-doc-title {
            font-size: 10pt;
            font-weight: bold;
            color: #25396f;
            text-transform: uppercase;
        }

        /* Metadata Strip */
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
        .meta-table td:last-child {
            border-right: 0;
        }
        .meta-lbl {
            color: #64748b;
            font-weight: bold;
            font-size: 7.2pt;
            text-transform: uppercase;
            display: block;
        }
        .meta-val {
            color: #0f172a;
            font-weight: bold;
        }

        /* Tabel Data */
        .data-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin-top: 4px;
        }
        .data-table th {
            background-color: #25396f;
            color: #ffffff;
            font-size: 7.3pt;
            font-weight: bold;
            padding: 6px 4px;
            border: 1px solid #1e2d57;
            text-align: center;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .data-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 5px;
            vertical-align: top;
            font-size: 7.5pt;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .data-table th.col-month,
        .data-table td.col-month {
            padding: 5px 2px;
            text-align: center;
        }
        .data-table tr:nth-child(even) td {
            background-color: #fafbfc;
        }
        .badge-ok {
            display: inline-block;
            background: #dcfce7;
            color: #166534;
            font-weight: bold;
            font-size: 6.6pt;
            padding: 1.5px 4px;
            border-radius: 3px;
        }
        .badge-ada {
            display: inline-block;
            background: #fee2e2;
            color: #991b1b;
            font-weight: bold;
            font-size: 6.6pt;
            padding: 1.5px 4px;
            border-radius: 3px;
        }
        .badge-empty {
            color: #94a3b8;
            font-size: 7.5pt;
        }
        .kendala-note {
            margin-top: 3px;
            font-size: 7.2pt;
            color: #92400e;
            background: #fffbeb;
            padding: 2px 4px;
            border-left: 2px solid #f59e0b;
        }
        .cat-tag {
            display: inline-block;
            font-size: 6.8pt;
            font-weight: bold;
            color: #007774;
            background: #e6f4f3;
            padding: 1px 4px;
            border-radius: 3px;
            margin-bottom: 2px;
        }

        .legend-bar {
            margin-top: 8px;
            font-size: 7.6pt;
            color: #475569;
        }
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
@php
    $bulanSingkat = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agt',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
@endphp

@include('menu.ExportPdf.partials._running_chrome', [
    'logoBase64' => $logoBase64 ?? null,
    'chromeLogoTop' => '-12mm',
    'chromeCoverPull' => '-14mm',
    'footerLeft' => 'SIMUTU RS Azra Bogor &middot; Dokumen Laporan Pemantauan Risk Register (' . e($semesterLabel) . ' ' . e($tahun) . ')',
    'footerRight' => 'Dicetak ' . e($printedAt) . ' WIB',
])

{{-- Kop Surat RS Azra (menutup running logo pada halaman 1) --}}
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
            <div class="kop-doc-title">Laporan Pemantauan Risk Register</div>
            <div>{{ $semesterLabel }} &middot; Tahun {{ $tahun }}</div>
        </td>
    </tr>
</table>
</div>

{{-- Metadata Strip --}}
<table class="meta-table">
    <tr>
        <td style="width: 30%;">
            <span class="meta-lbl">Kategori Risk Register</span>
            <span class="meta-val">{{ $kategoriTitle }}</span>
        </td>
        <td style="width: 26%;">
            <span class="meta-lbl">Unit Kerja</span>
            <span class="meta-val">{{ $unitName }}</span>
        </td>
        <td style="width: 24%;">
            <span class="meta-lbl">Periode Pemantauan</span>
            <span class="meta-val">{{ $semesterLabel }} {{ $tahun }}</span>
        </td>
        <td style="width: 20%;">
            <span class="meta-lbl">Tanggal Cetak</span>
            <span class="meta-val">{{ $printedAt }} WIB</span>
        </td>
    </tr>
</table>

{{-- Tabel Pemantauan 6 Bulan --}}
<table class="data-table">
    <thead>
        <tr>
            <th style="width: 3%;">No</th>
            <th style="width: 13%;">Unit &amp; Kategori</th>
            <th style="width: 21%;">Pernyataan Risiko &amp; Kendala</th>
            <th style="width: 21%;">Upaya Mitigasi Awal</th>
            @foreach ($months as $m)
                <th class="col-month" style="width: 3.5%;">{{ $bulanSingkat[$m] ?? $m }}</th>
            @endforeach
            <th style="width: 21%;">Status Kejadian &amp; Redesign Mitigasi</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($risks as $idx => $risk)
            @php
                $monByMonth = $risk->monitorings->keyBy('bulan');
                $incidentMons = $risk->monitorings
                    ->where('status_kejadian', 'ada_kejadian')
                    ->sortBy('bulan');
            @endphp
            <tr>
                <td style="text-align: center;">{{ $idx + 1 }}</td>
                <td>
                    <span class="cat-tag">{{ $risk->kategoriLabel() }}</span>
                    <div style="font-weight: bold; color: #0f172a;">{{ $risk->unit?->nama_unit ?? 'Tingkat RS' }}</div>
                    <div style="font-size: 7pt; color: #64748b; margin-top: 2px;">
                        Lampiran: {{ $risk->attachments->count() }} file
                    </div>
                </td>
                <td>
                    <div>{!! nl2br(e($risk->pernyataan_risiko)) !!}</div>
                    @if ($risk->keterangan_kendala)
                        <div class="kendala-note">
                            <strong>Kendala:</strong> {{ $risk->keterangan_kendala }}
                        </div>
                    @endif
                </td>
                <td>{!! nl2br(e($risk->upaya_mitigasi)) !!}</td>
                @foreach ($months as $m)
                    @php $mRow = $monByMonth->get($m); @endphp
                    <td class="col-month" style="vertical-align: middle;">
                        @if (!$mRow)
                            <span class="badge-empty">-</span>
                        @elseif ($mRow->status_kejadian === 'ada_kejadian')
                            <span class="badge-ada">Ada</span>
                        @else
                            <span class="badge-ok">Nihil</span>
                        @endif
                    </td>
                @endforeach
                <td>
                    @if ($incidentMons->isNotEmpty())
                        @foreach ($incidentMons as $inc)
                            <div style="margin-bottom: 5px; padding-bottom: 4px; border-bottom: 0.5px dashed #cbd5e1;">
                                <div style="font-weight: bold; color: #991b1b; font-size: 7.3pt;">
                                    Ada Kejadian &mdash; {{ $bulanSingkat[$inc->bulan] ?? $inc->bulan }} {{ $tahun }}
                                </div>
                                <div style="margin-top: 2px;">
                                    <strong>Kronologis:</strong> {{ $inc->kronologis ?: ($inc->evaluasi ?: '-') }}
                                </div>
                                <div style="margin-top: 2px; color: #0f172a;">
                                    <strong>Redesign Mitigasi:</strong> {{ $inc->redesign_mitigasi ?: ($inc->rencana_tindak_lanjut ?: '-') }}
                                </div>
                                @if ($inc->kendala_bulan)
                                    <div style="margin-top: 2px; color: #92400e;">
                                        <strong>Kendala:</strong> {{ $inc->kendala_bulan }}
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    @else
                        <div><span class="badge-ok">Tidak Ada Kejadian</span></div>
                        <div style="font-size: 7.2pt; color: #475569; margin-top: 3px;">
                            Mitigasi awal berjalan sesuai rencana sepanjang {{ $semesterLabel }}.
                        </div>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="{{ 5 + count($months) }}" style="text-align: center; padding: 18px; color: #64748b;">
                    Belum ada data Risk Register untuk periode {{ $semesterLabel }} {{ $tahun }}.
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="legend-bar">
    <strong>Keterangan Status Bulanan:</strong>
    <span class="badge-ok">Nihil</span> Tidak Ada Kejadian &nbsp;&middot;&nbsp;
    <span class="badge-ada">Ada</span> Ada Kejadian &nbsp;&middot;&nbsp;
    <span class="badge-empty">-</span> Belum Dipantau
</div>

</body>
</html>
