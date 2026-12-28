<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Laporan Grafik Indikator (Batch)</title>
    <style>
        @page {
            margin: 25px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 10px;
            color: #1c1c1c;
            padding: 30px;
        }

        /* ── Page break between indicators ── */
        .indicator-page {
            page-break-before: always;
        }

        .indicator-page:first-child {
            page-break-before: avoid;
        }

        .header {
            width: 100%;
            margin-top: 0.5cm;
            margin-bottom: 20px;
            border-bottom: 2px solid #1a3c6e;
            padding-bottom: 15px;
        }

        .header table {
            width: 100%;
            border-collapse: collapse;
        }

        .rs-name {
            font-size: 12px;
            font-weight: bold;
            color: #1a3c6e;
            text-transform: uppercase;
        }

        .doc-title {
            font-size: 15px;
            font-weight: bold;
            color: #1a3c6e;
        }

        .ind-header {
            margin-bottom: 15px;
        }

        .ind-title {
            font-size: 14px;
            font-weight: bold;
            color: #1a2b4b;
            margin-bottom: 5px;
        }

        .ind-meta {
            font-size: 10px;
            color: #666;
        }

        .content-wrapper {
            display: table;
            width: 100%;
            border-spacing: 20px 0;
            margin-left: -20px;
        }

        .left-col {
            display: table-cell;
            width: 65%;
            vertical-align: top;
        }

        .right-col {
            display: table-cell;
            width: 35%;
            vertical-align: top;
        }

        .chart-container {
            text-align: center;
            padding: 10px;
            border: 1px solid #f1f4f8;
            border-radius: 8px;
        }

        .chart-image {
            width: 100%;
            height: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
        }

        .data-table th {
            background: #1a3c6e;
            color: #fff;
            padding: 6px 4px;
            font-size: 9px;
            border: 1px solid #1a3c6e;
        }

        .data-table td {
            padding: 5px 4px;
            border: 1px solid #dde4f0;
            text-align: center;
            font-size: 9px;
        }

        .footer {
            position: fixed;
            bottom: 20px;
            width: 100%;
            text-align: center;
            font-size: 8px;
            color: #aaa;
        }
    </style>
</head>

<body>
@php
    $logoPath = public_path('assets/logo/logo-azraa.png');
    $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;
@endphp

    @foreach ($indicators as $item)
        @php
            $indicator = $item['indicator'];
            $monthlyData = $item['monthlyData'];
            $pdsaData = $item['pdsaData'] ?? null;
        @endphp

        <div class="indicator-page">

            {{-- ── Page Header ── --}}
            <div class="header">
                <table>
                    <tr>
                        <td style="width: 150px; vertical-align: middle;">
                            @if ($logoBase64)
                                <div style="position: relative; height: 42px; width: 150px;">
                                    <img src="{{ $logoBase64 }}" alt="RS Azra" style="position: absolute; top: -8px; left: 0; height: 58px; width: auto; max-width: 150px;">
                                </div>
                            @else
                                <div style="font-size: 16px; font-weight: bold; color: #007774; letter-spacing: 1px;">RS AZRA
                                </div>
                                <div style="font-size: 8px; color: #666; margin-top: 2px;">BOGOR</div>
                            @endif
                        </td>
                        <td style="text-align: center; vertical-align: middle;">
                            <div class="doc-title">Laporan Grafik Indikator Mutu</div>
                        </td>
                        <td
                            style="text-align: right; font-size: 8px; color: #999; width: 150px; line-height: 1.3; vertical-align: middle;">
                            Periode: <strong>{{ $tahun }}</strong><br>
                            Dicetak: {{ date('d F Y H:i') }}
                        </td>
                    </tr>
                </table>
            </div>

            @php
                $isAbsolutPdf = \App\Models\tbl_indikator::isAbsolutRow($indicator);
            @endphp

            {{-- ── Indicator Name & Meta ── --}}
            <div class="ind-header">
                <div class="ind-title">{{ $indicator->nama_indikator }}</div>
                <div class="ind-meta">
                    <strong>Unit:</strong> {{ $indicator->nama_unit ?? 'Seluruh Rumah Sakit' }} &nbsp; | &nbsp;
                    <strong>Kategori:</strong> {{ $indicator->kategori_indikator }} &nbsp; | &nbsp;
                    <strong>Standar:</strong> {{ \App\Models\tbl_indikator::formatTargetRow($indicator) }}
                    @if (!empty($indicator->nama_spk_mou))
                        <br><strong>SPK / MoU / Mitra:</strong> {{ $indicator->nama_spk_mou }}
                    @endif
                </div>
            </div>

            {{-- ── Chart (left) + Monthly Table (right) ── --}}
            <div class="content-wrapper">
                <div class="left-col">
                    <div class="chart-container">
                        <img src="{{ $item['chart'] }}" class="chart-image">
                    </div>
                    <div style="margin-top: 10px; font-size: 8px; color: #888; font-style: italic;">
                        * Grafik menampilkan tren bulanan periode tahun {{ $tahun }}
                    </div>
                </div>
                <div class="right-col">
                    <div style="font-weight: bold; color: #1a3c6e; margin-bottom: 5px; font-size: 10px;">Rincian Nilai
                        Bulanan</div>
                    <table class="data-table">
                        <thead>
                            @if ($isAbsolutPdf)
                                <tr>
                                    <th>Bulan</th>
                                    <th>Jumlah Kejadian</th>
                                    <th>Capaian</th>
                                </tr>
                            @else
                                <tr>
                                    <th rowspan="2">Bulan</th>
                                    <th colspan="2">Data Dasar</th>
                                    <th rowspan="2">%</th>
                                </tr>
                                <tr>
                                    <th>N</th>
                                    <th>D</th>
                                </tr>
                            @endif
                        </thead>
                        <tbody>
                            @foreach ($monthlyData as $row)
                                @php
                                    $valPencapaian = $row['pencapaian'];
                                    $rowTercapai = $row['tercapai'] ?? ($valPencapaian !== null ? \App\Models\tbl_indikator::isTercapaiRow($indicator, $valPencapaian) : null);
                                    $valColor = $rowTercapai === null ? '#64748b' : ($rowTercapai ? '#198754' : '#dc3545');
                                @endphp
                                <tr>
                                    <td style="text-align: left; font-weight: bold;">{{ substr($row['bulan'], 0, 3) }}</td>
                                    @if ($isAbsolutPdf)
                                        <td>{{ !empty($row['has_data']) ? number_format($row['numerator'], 0, ',', '.') : '-' }}</td>
                                        <td style="font-weight: bold; color: {{ $valColor }};">
                                            {{ $valPencapaian !== null ? \App\Models\tbl_indikator::formatCapaianRow($indicator, $valPencapaian) : '-' }}
                                        </td>
                                    @else
                                        <td>{{ number_format($row['numerator'], 0, ',', '.') }}</td>
                                        <td>{{ number_format($row['denominator'], 0, ',', '.') }}</td>
                                        <td style="font-weight: bold; color: {{ $valColor }};">
                                            {{ $valPencapaian !== null ? \App\Models\tbl_indikator::formatCapaianRow($indicator, $valPencapaian) : '-' }}
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- ── PDSA (always shown) ── --}}
            @if (!empty($pdsaData))
                <div style="margin-top: 30px; page-break-inside: avoid;">
                    <div
                        style="font-weight: bold; color: #1a3c6e; margin-bottom: 5px; font-size: 10px; border-bottom: 1px solid #1a3c6e; padding-bottom: 3px;">
                        Status PDSA (Plan-Do-Study-Act) Tahun {{ $tahun }}
                    </div>
                    <table class="data-table" style="margin-top: 10px; font-size: 9px;">
                        <thead>
                            <tr>
                                <th style="width: 6%;">Quarter</th>
                                <th style="width: 12%;">Status</th>
                                <th style="width: 20.5%;">Plan</th>
                                <th style="width: 20.5%;">Do</th>
                                <th style="width: 20.5%;">Study</th>
                                <th style="width: 20.5%;">Act</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pdsaData as $tw => $pdsa)
                                @if ($pdsa)
                                    <tr>
                                        <td style="font-weight: bold;">{{ $tw }}</td>
                                        <td>{{ $pdsa['status'] }}</td>
                                        <td style="text-align: left; vertical-align: top;">{{ $pdsa['plan'] ?: '-' }}
                                        </td>
                                        <td style="text-align: left; vertical-align: top;">{{ $pdsa['do'] ?: '-' }}
                                        </td>
                                        <td style="text-align: left; vertical-align: top;">{{ $pdsa['study'] ?: '-' }}
                                        </td>
                                        <td style="text-align: left; vertical-align: top;">{{ $pdsa['action'] ?: '-' }}
                                        </td>
                                    </tr>
                                @else
                                    <tr style="color: #aaa; font-style: italic;">
                                        <td style="font-weight: bold; color: #999;">{{ $tw }}</td>
                                        <td style="color: #aaa;">Belum ada PDSA</td>
                                        <td>-</td>
                                        <td>-</td>
                                        <td>-</td>
                                        <td>-</td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>

                    {{-- ── Analisa Dampak & Rencana Tindak Lanjut ── --}}
                    <div
                        style="font-weight: bold; color: #1a3c6e; margin-top: 15px; margin-bottom: 5px; font-size: 10px; border-bottom: 1px solid #1a3c6e; padding-bottom: 3px;">
                        Analisa Dampak &amp; Rencana Tindak Lanjut
                    </div>
                    <table class="data-table" style="margin-top: 8px; font-size: 9px;">
                        <thead>
                            <tr>
                                <th style="width: 8%;">Quarter</th>
                                <th style="width: 30%;">Dampak Primer</th>
                                <th style="width: 30%;">Dampak Sekunder</th>
                                <th style="width: 32%;">Rencana Tindak Lanjut</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pdsaData as $tw => $pdsa)
                                @if ($pdsa && (!empty($pdsa['dampak_primer']) || !empty($pdsa['dampak_sekunder']) || !empty($pdsa['rencana_tindak_lanjut'])))
                                    <tr>
                                        <td style="font-weight: bold;">{{ $tw }}</td>
                                        <td style="text-align: left; vertical-align: top;">{{ $pdsa['dampak_primer'] ?: '-' }}</td>
                                        <td style="text-align: left; vertical-align: top;">{{ $pdsa['dampak_sekunder'] ?: '-' }}</td>
                                        <td style="text-align: left; vertical-align: top;">{{ $pdsa['rencana_tindak_lanjut'] ?: '-' }}</td>
                                    </tr>
                                @elseif ($pdsa)
                                    <tr style="color: #888;">
                                        <td style="font-weight: bold; color: #555;">{{ $tw }}</td>
                                        <td style="text-align: center; color: #999;" colspan="3">Belum ada analisa dampak</td>
                                    </tr>
                                @else
                                    <tr style="color: #aaa; font-style: italic;">
                                        <td style="font-weight: bold; color: #999;">{{ $tw }}</td>
                                        <td style="text-align: center; color: #aaa;" colspan="3">Belum ada PDSA</td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

        </div>{{-- end .indicator-page --}}
    @endforeach

    <div class="footer">
        Dicetak pada {{ date('d F Y H:i') }} &bull; SIM Mutu RS AZRA Bogor
    </div>

</body>

</html>
