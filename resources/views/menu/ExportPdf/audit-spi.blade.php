<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Rekap Audit SPI {{ $quarterLabel }} {{ $tahun }}</title>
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

        .st-pill { display: inline-block; padding: 2px 6px; border-radius: 3px; font-size: 7pt; font-weight: bold; }
        .st-terpenuhi { background: #dcfce7; color: #166534; }
        .st-tidak_terpenuhi { background: #fff7ed; color: #c2410c; }
        .st-revisi { background: #fee2e2; color: #991b1b; }
        .st-menunggu_verifikasi_manager { background: #fef3c7; color: #92400e; }
        .st-menunggu_verifikasi { background: #e0e7ff; color: #3730a3; }
        .st-belum_upload { background: #f1f5f9; color: #475569; }
        .poin-item { padding: 4px 0; border-bottom: 1px dashed #e2e8f0; }
        .poin-item:last-child { border-bottom: 0; padding-bottom: 0; }
        .poin-item:first-child { padding-top: 0; }
        .poin-num { font-weight: bold; color: #007774; }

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
    'footerLeft' => 'SIMUTU RS Azra Bogor &middot; Laporan Rekap Audit SPI (' . e($quarterLabel) . ' ' . e($tahun) . ')',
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
            <div class="kop-sub">Satuan Pengawasan Internal (SPI) &middot; Sistem Informasi Mutu (SIMUTU)</div>
        </td>
        <td class="kop-doc-box">
            <div class="kop-doc-title">Laporan Rekap Tindak Lanjut Audit SPI</div>
            <div>{{ $quarterLabel }} &middot; Tahun {{ $tahun }}</div>
        </td>
    </tr>
</table>
</div>

<table class="meta-table">
    <tr>
        <td style="width: 24%;">
            <span class="meta-lbl">Periode Audit</span>
            <span class="meta-val">{{ $quarterLabel }} {{ $tahun }}</span>
        </td>
        <td style="width: 24%;">
            <span class="meta-lbl">Unit Target</span>
            <span class="meta-val">{{ $unitName }}</span>
        </td>
        <td style="width: 17%;">
            <span class="meta-lbl">Total Temuan</span>
            <span class="meta-val">{{ $total }} Temuan</span>
        </td>
        <td style="width: 17%;">
            <span class="meta-lbl">Capaian Terpenuhi</span>
            <span class="meta-val">{{ $terpenuhi }}/{{ $total }} ({{ $persen }}%)</span>
        </td>
        <td style="width: 18%;">
            <span class="meta-lbl">Tanggal Cetak</span>
            <span class="meta-val">{{ $printedAt }} WIB</span>
        </td>
    </tr>
</table>

{{-- Rekap per Unit & Total Persentase Keseluruhan --}}
@if (empty($isSingle) && !empty($unitRecap))
    <div style="font-size: 8.4pt; font-weight: bold; color: #25396f; margin: 4px 0 4px;">
        Rekap Capaian per Unit ({{ $quarterLabel }} {{ $tahun }})
    </div>
    <table class="data-table" style="margin-bottom: 10px;">
        <thead>
            <tr>
                <th style="width: 28px;">No</th>
                <th style="text-align: left; padding-left: 8px;">Unit Diaudit</th>
                <th style="width: 95px;">Total Temuan</th>
                <th style="width: 95px;">Terpenuhi</th>
                <th style="width: 105px;">Persentase (%)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($unitRecap as $uIdx => $ur)
                <tr>
                    <td style="text-align: center;">{{ $uIdx + 1 }}</td>
                    <td style="font-weight: bold;">{{ $ur['nama_unit'] }}</td>
                    <td style="text-align: center;">{{ $ur['total'] }}</td>
                    <td style="text-align: center; color: #166534; font-weight: bold;">{{ $ur['terpenuhi'] }}</td>
                    <td style="text-align: center; font-weight: bold;">{{ $ur['persen'] }}%</td>
                </tr>
            @endforeach
            <tr style="background: #e6f4f3; font-weight: bold;">
                <td colspan="2" style="color: #007774;">TOTAL PERSENTASE KESELURUHAN</td>
                <td style="text-align: center; color: #0f172a;">{{ $total }}</td>
                <td style="text-align: center; color: #166534;">{{ $terpenuhi }}</td>
                <td style="text-align: center; color: #007774;">{{ $persen }}%</td>
            </tr>
        </tbody>
    </table>
@endif

<table class="data-table">
    <thead>
        <tr>
            <th style="width: 24px;">No</th>
            <th style="width: 66px;">Tanggal</th>
            <th style="width: 118px;">Unit &amp; Triwulan</th>
            <th style="width: 150px;">Judul Temuan</th>
            <th>Rincian Poin Rekomendasi, Bukti, Status, &amp; Verifikator</th>
        </tr>
    </thead>
    <tbody>
        @php
            $groupsToRender = $auditGroups ?? [];
            if (empty($groupsToRender) && isset($audits) && $audits->isNotEmpty()) {
                foreach ($audits as $a) {
                    $t = $a->tanggal_audit ?? $a->created_at;
                    $groupsToRender[] = [
                        'tanggal_audit_label' => $t ? $t->format('d/m/Y') : '-',
                        'quarter' => $a->quarter,
                        'tahun' => $a->tahun,
                        'nama_unit' => $a->unit?->nama_unit ?? '-',
                        'judul_temuan' => $a->judul_temuan,
                        'total' => 1,
                        'terpenuhi' => $a->status_verifikasi === \App\Models\ManajemenRisiko\SpiAudit::STATUS_TERPENUHI ? 1 : 0,
                        'items' => [$a],
                    ];
                }
            }
        @endphp
        @forelse ($groupsToRender as $gIdx => $grp)
            <tr>
                <td style="text-align: center; font-weight: bold;">{{ $gIdx + 1 }}</td>
                <td style="text-align: center;">{{ $grp['tanggal_audit_label'] }}</td>
                <td>
                    <div style="font-weight: bold; color: #0f172a;">{{ $grp['nama_unit'] }}</div>
                    <div style="font-size: 7pt; color: #64748b;">{{ $grp['quarter'] }} &middot; {{ $grp['tahun'] }}</div>
                </td>
                <td>
                    <div style="font-weight: bold; color: #0f172a;">{{ $grp['judul_temuan'] }}</div>
                    <div style="font-size: 7pt; color: #007774; margin-top: 2px;">
                        Terpenuhi: {{ $grp['terpenuhi'] }}/{{ $grp['total'] }} poin
                    </div>
                </td>
                <td>
                    @foreach ($grp['items'] as $pIdx => $audit)
                        <div class="poin-item">
                            <div>
                                <span class="poin-num">{{ $audit->nomor_poin ?? $loop->iteration }}.</span>
                                {!! nl2br(e($audit->cleanRekomendasiText())) !!}
                            </div>
                            <div style="margin-top: 3px; font-size: 7.2pt; color: #475569;">
                                <span class="st-pill st-{{ $audit->status_verifikasi }}">{{ $audit->statusLabel() }}</span>
                                &nbsp;&middot;&nbsp; Bukti: <strong>{{ $audit->attachments->count() }} file</strong>
                                @if ($audit->managerVerifier)
                                    &nbsp;&middot;&nbsp; Verif Manager: {{ $audit->managerVerifier->nama_lengkap ?: $audit->managerVerifier->username }}
                                    @if ($audit->manager_verified_at)
                                        ({{ $audit->manager_verified_at->format('d/m/Y') }})
                                    @endif
                                @endif
                                @if ($audit->verifier)
                                    &nbsp;&middot;&nbsp; Verif SPI: {{ $audit->verifier->nama_lengkap ?: $audit->verifier->username }}
                                    @if ($audit->verified_at)
                                        ({{ $audit->verified_at->format('d/m/Y') }})
                                    @endif
                                @endif
                            </div>
                            @if ($audit->catatan_revisi)
                                <div style="margin-top: 2px; font-size: 7.2pt; color: #991b1b;">
                                    Catatan Revisi: {{ $audit->catatan_revisi }}
                                </div>
                            @elseif ($audit->manager_catatan)
                                <div style="margin-top: 2px; font-size: 7.2pt; color: #0f766e;">
                                    Catatan Manager: {{ $audit->manager_catatan }}
                                </div>
                            @endif
                        </div>
                    @endforeach
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" style="text-align: center; padding: 18px; color: #64748b;">
                    Belum ada data temuan Audit SPI pada periode {{ $quarterLabel }} {{ $tahun }}.
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

</body>
</html>
