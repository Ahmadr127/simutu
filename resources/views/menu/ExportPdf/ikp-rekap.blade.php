<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Laporan Insiden Keselamatan Pasien (IKP) — {{ $periodeLabel }}</title>
    <style>
        @page {
            margin: 16mm 12mm 16mm 12mm;
        }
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
        .kop-title { font-size: 13pt; font-weight: bold; color: #007774; margin: 0; }
        .kop-sub { font-size: 8pt; color: #475569; margin-top: 2px; }
        .kop-doc-box { text-align: right; font-size: 8pt; color: #334155; }
        .kop-doc-title { font-size: 10.5pt; font-weight: bold; color: #25396f; text-transform: uppercase; }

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
            vertical-align: top;
        }
        .meta-table td:last-child { border-right: 0; }
        .meta-lbl { color: #64748b; font-weight: bold; font-size: 7pt; text-transform: uppercase; display: block; }
        .meta-val { color: #0f172a; font-weight: bold; }

        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .summary-table td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            text-align: center;
            background: #ffffff;
        }
        .sum-num { font-size: 12pt; font-weight: bold; color: #0f172a; display: block; }
        .sum-lbl { font-size: 7.2pt; color: #475569; text-transform: uppercase; }

        .data-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
        }
        .data-table th {
            background: #007774;
            color: #ffffff;
            font-weight: bold;
            font-size: 7.8pt;
            padding: 6px 5px;
            border: 1px solid #00615e;
            text-align: center;
        }
        .data-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            font-size: 8pt;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .data-table tr:nth-child(even) td { background: #f8fafc; }

        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 7.2pt;
            font-weight: bold;
            color: #ffffff;
        }
        .badge-biru { background: #2563eb; }
        .badge-hijau { background: #16a34a; }
        .badge-kuning { background: #ca8a04; color: #ffffff; }
        .badge-merah { background: #dc2626; }
        .badge-none { background: #64748b; }

        .status-text { font-weight: bold; font-size: 7.6pt; color: #334155; }
        .rt-ok { color: #15803d; font-weight: bold; }
        .rt-late { color: #b91c1c; font-weight: bold; }

        .footer-note {
            margin-top: 10px;
            font-size: 7.4pt;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 5px;
        }
    </style>
</head>
<body>
    <table class="kop-table">
        <tr>
            @if (!empty($logoBase64))
                <td class="kop-logo"><img src="{{ $logoBase64 }}" alt="Logo RS Azra"></td>
            @endif
            <td>
                <div class="kop-title">RUMAH SAKIT AZRA BOGOR</div>
                <div class="kop-sub">Komite Mutu &amp; Keselamatan Pasien · Sistem Informasi Mutu (SIMUTU)</div>
            </td>
            <td class="kop-doc-box">
                <div class="kop-doc-title">Rekap Laporan Insiden Keselamatan Pasien (IKP)</div>
                <div>Periode: {{ $periodeLabel }}</div>
            </td>
        </tr>
    </table>

    <table class="meta-table">
        <tr>
            <td style="width: 44%;">
                <span class="meta-lbl">Cakupan Unit</span>
                <span class="meta-val">{{ $scopeUnitLabel }}</span>
            </td>
            <td style="width: 24%;">
                <span class="meta-lbl">Periode Laporan</span>
                <span class="meta-val">{{ $periodeLabel }}</span>
            </td>
            <td style="width: 18%;">
                <span class="meta-lbl">Dicetak Oleh</span>
                <span class="meta-val">{{ $printedBy }}</span>
            </td>
            <td style="width: 14%;">
                <span class="meta-lbl">Tanggal Cetak</span>
                <span class="meta-val">{{ $printedAt }}</span>
            </td>
        </tr>
    </table>

    <table class="summary-table">
        <tr>
            <td>
                <span class="sum-num">{{ $total }}</span>
                <span class="sum-lbl">Total Insiden</span>
            </td>
            <td>
                <span class="sum-num" style="color:#007774;">{{ $rtPersen }}%</span>
                <span class="sum-lbl">Respon &le; 2x24 Jam ({{ $rtTepat }}/{{ $total }})</span>
            </td>
            <td>
                <span class="sum-num" style="color:#2563eb;">{{ $gradeCounts['BIRU'] }}</span>
                <span class="sum-lbl">Pita Biru</span>
            </td>
            <td>
                <span class="sum-num" style="color:#16a34a;">{{ $gradeCounts['HIJAU'] }}</span>
                <span class="sum-lbl">Pita Hijau</span>
            </td>
            <td>
                <span class="sum-num" style="color:#ca8a04;">{{ $gradeCounts['KUNING'] }}</span>
                <span class="sum-lbl">Pita Kuning</span>
            </td>
            <td>
                <span class="sum-num" style="color:#dc2626;">{{ $gradeCounts['MERAH'] }}</span>
                <span class="sum-lbl">Pita Merah</span>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 13%;">Nomor &amp; Tanggal</th>
                <th style="width: 14%;">Unit Pelapor</th>
                <th style="width: 9%;">Jenis</th>
                <th style="width: 32%;">Ringkasan Insiden</th>
                <th style="width: 10%;">Pita Risiko</th>
                <th style="width: 9%;">Respon Time</th>
                <th style="width: 9%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $idx => $item)
                @php
                    $gCode = strtoupper((string) ($item->grade_risiko ?? ''));
                    $gLabel = $item->resolvedGradeLabel('-');
                    $badgeCls = match ($gCode) {
                        'BIRU' => 'badge-biru',
                        'HIJAU' => 'badge-hijau',
                        'KUNING' => 'badge-kuning',
                        'MERAH' => 'badge-merah',
                        default => 'badge-none',
                    };
                    $rtMeta = $item->responseTimeMeta();
                    $rtText = $rtMeta['label'] ?? '-';
                    $rtCls = $item->response_time_category === \App\Models\Ikp\Ikp::RT_GT_48H ? 'rt-late' : ($rtText !== '-' ? 'rt-ok' : '');
                    $stKey = (string) ($item->status_laporan ?? 'dilaporkan');
                @endphp
                <tr>
                    <td style="text-align: center;">{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ $item->nomorLaporan() }}</strong><br>
                        <span style="color:#64748b;">{{ $item->tgl_waktu_insiden ? $item->tgl_waktu_insiden->format('d/m/Y H:i') : '-' }}</span>
                    </td>
                    <td>{{ $item->unit->nama_unit ?? '-' }}</td>
                    <td style="text-align: center;"><strong>{{ $item->jenis_insiden_kode ?? '-' }}</strong></td>
                    <td>{{ \Illuminate\Support\Str::limit((string) ($item->insiden ?? '-'), 180) }}</td>
                    <td style="text-align: center;">
                        <span class="badge {{ $badgeCls }}">{{ $gLabel }}</span>
                    </td>
                    <td style="text-align: center;" class="{{ $rtCls }}">{{ $rtText }}</td>
                    <td style="text-align: center;" class="status-text">{{ $statusLabels[$stKey] ?? ucfirst($stKey) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center; padding: 14px; color: #64748b;">
                        Tidak ada laporan insiden keselamatan pasien untuk filter periode dan unit terpilih.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-note">
        Dokumen rekap ini dicetak secara otomatis dari SIMUTU RS Azra (tanpa menyertakan data evaluasi Just Culture).
    </div>
</body>
</html>
