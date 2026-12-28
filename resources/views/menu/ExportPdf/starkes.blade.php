<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rapor Standar Akreditasi (STARKES)</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 19mm 13mm 17mm 13mm;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 8.5pt;
            color: #1e293b;
            line-height: 1.38;
            margin: 0;
            padding: 0;
        }
        .pdf-footer {
            position: fixed;
            bottom: -10mm;
            left: 0;
            right: 0;
            height: 8mm;
            border-top: 0.75px solid #cbd5e1;
            padding-top: 3px;
            font-size: 7.4pt;
            color: #64748b;
        }
        .pdf-footer table { width: 100%; border-collapse: collapse; }
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #007774;
            margin-bottom: 8px;
        }
        .kop-table td { vertical-align: middle; padding-bottom: 6px; }
        .kop-logo { width: 85px; }
        .kop-logo img { height: 34px; width: auto; }
        .kop-center { text-align: center; }
        .kop-rs { font-size: 8.5pt; font-weight: bold; color: #007774; text-transform: uppercase; letter-spacing: 0.4px; }
        .kop-doc { font-size: 10pt; font-weight: bold; color: #1e3a5f; margin-top: 2px; }
        .kop-sub { font-size: 7.8pt; color: #64748b; margin-top: 2px; }
        .kop-meta { width: 85px; }

        .meta-strip {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            font-size: 7.8pt;
            color: #475569;
        }
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 5px 0;
            margin: 0 -5px 10px -5px;
        }
        .kpi-cell {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 6px 8px;
            vertical-align: top;
        }
        .kpi-label { font-size: 7pt; font-weight: bold; text-transform: uppercase; color: #64748b; }
        .kpi-val { font-size: 12pt; font-weight: bold; color: #0f172a; margin-top: 2px; }
        .kpi-sub { font-size: 7pt; color: #64748b; margin-top: 2px; }

        .sec-title {
            font-size: 9pt;
            font-weight: bold;
            color: #1e3a5f;
            border-left: 3px solid #007774;
            padding-left: 6px;
            margin: 10px 0 6px 0;
        }
        table.data-tbl {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.data-tbl th {
            background: #007774;
            color: #ffffff;
            font-size: 7.4pt;
            font-weight: bold;
            padding: 5px 6px;
            border: 0.6px solid #006663;
            text-align: left;
        }
        table.data-tbl td {
            padding: 4.5px 6px;
            border: 0.6px solid #cbd5e1;
            font-size: 7.6pt;
            vertical-align: top;
        }
        table.data-tbl tr:nth-child(even) td { background: #f8fafc; }
        table.data-tbl tfoot td {
            background: #e2e8f0 !important;
            font-weight: bold;
            border-top: 1.2px solid #94a3b8;
        }
        .text-center { text-align: center !important; }
        .badge-pill {
            display: inline-block;
            padding: 1.5px 5px;
            border-radius: 3px;
            font-size: 7pt;
            font-weight: bold;
        }
        .page-break { page-break-before: always; }
    </style>
</head>
<body>
    @include('menu.ExportPdf.partials._running_chrome', [
        'logoBase64' => $logoBase64 ?? null,
        'footerLeft' => 'SIMMUTU RS Azra &middot; Rapor Standar Akreditasi (STARKES)',
        'footerRight' => 'Dicetak ' . e($printedAt) . ' WIB oleh ' . e($printedBy),
    ])

    <div class="pdf-first-header-cover">
    <table class="kop-table">
        <tr>
            <td class="kop-logo">
                @if ($logoBase64)
                    <img src="{{ $logoBase64 }}" alt="Logo RS Azra">
                @endif
            </td>
            <td class="kop-center">
                <div class="kop-rs">Rumah Sakit Azra Bogor</div>
                <div class="kop-doc">RAPOR STANDAR AKREDITASI (STARKES — 16 BAB KEMENKES)</div>
                <div class="kop-sub">Komite Mutu &amp; Keselamatan Pasien &middot; Periode {{ $selectedPeriode?->nama_periode ?? '-' }}</div>
            </td>
            <td class="kop-meta"></td>
        </tr>
    </table>
    </div>

    <table class="meta-strip">
        <tr>
            <td>
                <strong>Ambang Rapor:</strong>
                <span style="color: {{ $aturan['warna_hijau'] ?? '#059669' }}; font-weight: bold;">&ge; {{ number_format($aturan['batas_hijau'], 0) }}% ({{ $aturan['label_hijau'] }})</span> &middot;
                <span style="color: {{ $aturan['warna_kuning'] ?? '#d97706' }}; font-weight: bold;">&ge; {{ number_format($aturan['batas_kuning'], 0) }}% ({{ $aturan['label_kuning'] }})</span> &middot;
                <span style="color: {{ $aturan['warna_merah'] ?? '#dc2626' }}; font-weight: bold;">&lt; {{ number_format($aturan['batas_kuning'], 0) }}% ({{ $aturan['label_merah'] }})</span>
            </td>
            <td style="text-align: right;"><strong>Tanggal Cetak:</strong> {{ $printedAt }}</td>
        </tr>
    </table>

    <table class="kpi-table">
        <tr>
            <td class="kpi-cell" style="width: 22%;">
                <div class="kpi-label">Total EP Aktif</div>
                <div class="kpi-val">{{ $kpi['total_ep_aktif'] }}</div>
                <div class="kpi-sub">{{ $kpi['total_ep_tdd'] }} TDD dikecualikan</div>
            </td>
            <td class="kpi-cell" style="width: 22%;">
                <div class="kpi-label">Progres Audit</div>
                <div class="kpi-val" style="color: #007774;">{{ number_format($kpi['progres_persen'], 1, ',', '.') }}%</div>
                <div class="kpi-sub">{{ $kpi['total_ep_terisi'] }}/{{ $kpi['total_ep_aktif'] }} EP terisi</div>
            </td>
            <td class="kpi-cell" style="width: 26%;">
                <div class="kpi-label">Capaian Total RS</div>
                <div class="kpi-val" style="color: {{ $kpi['status']['color'] === '#94a3b8' ? '#475569' : $kpi['status']['color'] }};">
                    {{ $kpi['capaian_persen'] !== null ? number_format($kpi['capaian_persen'], 2, ',', '.') . '%' : '—' }}
                </div>
                <div class="kpi-sub">{{ $kpi['status']['label'] }}</div>
            </td>
            <td class="kpi-cell" style="width: 15%;">
                <div class="kpi-label">Temuan (&lt;10)</div>
                <div class="kpi-val" style="color: #dc2626;">{{ $kpi['temuan_total'] }}</div>
                <div class="kpi-sub">{{ $kpi['temuan_open'] }} open</div>
            </td>
            <td class="kpi-cell" style="width: 15%;">
                <div class="kpi-label">TL Selesai</div>
                <div class="kpi-val" style="color: #25396f;">{{ $kpi['temuan_selesai'] }}/{{ $kpi['temuan_total'] }}</div>
                <div class="kpi-sub">{{ number_format($kpi['tl_persen'], 1, ',', '.') }}%</div>
            </td>
        </tr>
    </table>

    <div class="sec-title">1. Rekapitulasi Capaian 16 Bab STARKES</div>
    <table class="data-tbl">
        <thead>
            <tr>
                <th style="width: 9%;">Kel.</th>
                <th style="width: 28%;">Bab</th>
                <th class="text-center" style="width: 8%;">EP Aktif</th>
                <th class="text-center" style="width: 7%;">Terisi</th>
                <th class="text-center" style="width: 9%;">Progres</th>
                <th class="text-center" style="width: 10%;">Skor</th>
                <th class="text-center" style="width: 9%;">Capaian</th>
                <th style="width: 14%;">Status</th>
                <th class="text-center" style="width: 6%;">Open</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($babRecap as $b)
                <tr>
                    <td class="text-center"><strong>{{ $b['kelompok'] }}</strong></td>
                    <td><strong>{{ $b['kode'] }}</strong> — {{ $b['nama'] }}</td>
                    <td class="text-center">{{ $b['ep_aktif'] }}</td>
                    <td class="text-center">{{ $b['ep_terisi'] }}</td>
                    <td class="text-center">{{ number_format($b['progres_persen'], 1, ',', '.') }}%</td>
                    <td class="text-center">{{ $b['skor_didapat'] }}/{{ $b['skor_maksimal'] }}</td>
                    <td class="text-center" style="font-weight: bold; color: {{ $b['status']['color'] === '#94a3b8' ? '#475569' : $b['status']['color'] }};">
                        {{ $b['capaian_persen'] !== null ? number_format($b['capaian_persen'], 2, ',', '.') . '%' : '—' }}
                    </td>
                    <td>
                        <span class="badge-pill" style="background: {{ $b['status']['bg'] }}; color: {{ $b['status']['text'] }}; border: 0.5px solid {{ $b['status']['border'] }};">
                            {{ $b['status']['label'] }}
                        </span>
                    </td>
                    <td class="text-center">{{ $b['temuan_open'] }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2">TOTAL RUMAH SAKIT</td>
                <td class="text-center">{{ $kpi['total_ep_aktif'] }}</td>
                <td class="text-center">{{ $kpi['total_ep_terisi'] }}</td>
                <td class="text-center">{{ number_format($kpi['progres_persen'], 1, ',', '.') }}%</td>
                <td class="text-center">{{ $kpi['skor_didapat'] }}/{{ $kpi['skor_maksimal'] }}</td>
                <td class="text-center">{{ $kpi['capaian_persen'] !== null ? number_format($kpi['capaian_persen'], 2, ',', '.') . '%' : '—' }}</td>
                <td>{{ $kpi['status']['label'] }}</td>
                <td class="text-center">{{ $kpi['temuan_open'] }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="sec-title">2. Daftar Temuan &amp; Rencana Tindak Lanjut (Skor &lt; 10)</div>
    <table class="data-tbl">
        <thead>
            <tr>
                <th style="width: 8%;">Bab</th>
                <th style="width: 17%;">Standar / EP</th>
                <th class="text-center" style="width: 6%;">Skor</th>
                <th style="width: 24%;">Temuan / Catatan Auditor</th>
                <th style="width: 23%;">Rekomendasi / RTL</th>
                <th style="width: 10%;">PIC</th>
                <th class="text-center" style="width: 12%;">Target / TL</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($temuanList as $tm)
                <tr>
                    <td><strong>{{ $tm->bab_kode }}</strong></td>
                    <td><strong>{{ $tm->kode_ep }}</strong></td>
                    <td class="text-center"><strong>{{ $tm->skor }}</strong></td>
                    <td>{{ $tm->temuan ?: '—' }}</td>
                    <td>{{ $tm->rekomendasi_rtl ?: '—' }}</td>
                    <td>{{ $tm->pic ?: '—' }}</td>
                    <td class="text-center">
                        {{ $tm->target_selesai ? $tm->target_selesai->format('d/m/Y') : '—' }}<br>
                        <strong>{{ ucfirst($tm->status_tl ?: 'belum') }}</strong>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 10px; color: #64748b;">
                        Tidak ada temuan (skor &lt; 10) pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
