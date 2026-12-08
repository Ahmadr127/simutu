<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Formulir Evaluasi Just Culture — IKP #{{ $ikp->id }}</title>
    <style>
        @page {
            margin: 14mm 14mm 15mm 14mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 9pt;
            color: #111827;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        .header-wrap {
            width: 100%;
            border-bottom: 1.5px solid #0f172a;
            padding-bottom: 6px;
            margin-bottom: 10px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: middle;
        }
        .header-logo {
            width: 82px;
            text-align: left;
        }
        .header-logo img {
            max-width: 74px;
            max-height: 46px;
        }
        .header-title {
            text-align: center;
        }
        .header-title .doc-main {
            font-size: 11.5pt;
            font-weight: bold;
            letter-spacing: 0.3px;
            text-transform: uppercase;
        }
        .header-title .doc-sub {
            font-size: 10pt;
            font-weight: bold;
            margin-top: 2px;
        }
        .header-right {
            width: 82px;
            text-align: right;
            font-size: 7.5pt;
            color: #475569;
        }

        table.meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.meta-table td {
            border: 0.8px solid #334155;
            padding: 5px 8px;
            font-size: 8.8pt;
            vertical-align: top;
        }
        table.meta-table td.lbl {
            width: 30%;
            background: #e2e8f0;
            font-weight: bold;
        }

        .guide-box {
            margin-bottom: 10px;
            font-size: 8.6pt;
        }
        .guide-title {
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .guide-box ol {
            margin: 3px 0 0 18px;
            padding: 0;
        }

        .section-heading {
            font-size: 9.2pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 12px 0 5px;
            color: #0f172a;
        }
        .section-note {
            font-size: 8.3pt;
            font-style: italic;
            color: #334155;
            margin: 0 0 5px;
        }

        .bordered-box {
            border: 0.8px solid #334155;
            padding: 7px 9px;
            margin-bottom: 8px;
            min-height: 54px;
            font-size: 8.8pt;
        }
        .bordered-box .box-label {
            font-weight: bold;
            margin-bottom: 4px;
        }

        table.jc-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.jc-table th,
        table.jc-table td {
            border: 0.8px solid #334155;
            padding: 5px 7px;
            font-size: 8.5pt;
            vertical-align: top;
        }
        table.jc-table th {
            background: #e2e8f0;
            font-weight: bold;
            text-align: center;
        }
        table.jc-table tr.group-row td {
            background: #f1f5f9;
            font-weight: bold;
            text-align: center;
        }

        .chk {
            display: inline-block;
            width: 11px;
            height: 11px;
            border: 1px solid #1e293b;
            text-align: center;
            line-height: 10px;
            font-size: 8pt;
            font-weight: bold;
            margin-right: 4px;
            vertical-align: middle;
        }
        .chk.checked {
            background: #0f172a;
            color: #ffffff;
        }

        .kat-item {
            margin-bottom: 6px;
        }
        .kat-item-desc {
            margin-left: 19px;
            font-size: 8.2pt;
            color: #334155;
        }
        .resp-line {
            margin-bottom: 3.5px;
        }

        table.sign-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            page-break-inside: avoid;
        }
        table.sign-table td {
            border: 0.8px solid #334155;
            width: 33.33%;
            text-align: center;
            vertical-align: top;
            padding: 8px 6px;
            font-size: 8.5pt;
        }
        .sign-title {
            font-weight: bold;
            min-height: 24px;
        }
        .sign-space {
            height: 46px;
        }
        .sign-name {
            font-weight: bold;
        }
        .sign-date {
            margin-top: 4px;
            font-size: 8pt;
            color: #334155;
        }

        .page-break {
            page-break-before: always;
        }
        .avoid-break {
            page-break-inside: avoid;
        }
        .muted {
            color: #64748b;
        }
        .footer-note {
            margin-top: 12px;
            padding-top: 5px;
            border-top: 0.5px solid #cbd5e1;
            font-size: 7.5pt;
            color: #64748b;
            text-align: right;
        }
    </style>
</head>
<body>
@php
    $jcData = is_array($ikp->just_culture_data) ? $ikp->just_culture_data : [];
    $jcCfg = $justCultureConfig ?? \App\Http\Controllers\Ikp\IkpController::justCultureConfig();

    $defaultNomor = 'IKP-' . str_pad((string) $ikp->id, 4, '0', STR_PAD_LEFT) . '/' . ($ikp->tgl_waktu_insiden?->format('Y') ?? now()->format('Y'));
    $nomorLaporan = $jcData['nomor_laporan'] ?? $defaultNomor;
    $tglInsiden = $ikp->tgl_waktu_insiden ? $ikp->tgl_waktu_insiden->format('d/m/Y H:i') . ' WIB' : '-';
    $tglEvaluasiRaw = $jcData['tanggal_evaluasi'] ?? null;
    $tglEvaluasi = $tglEvaluasiRaw ? \Illuminate\Support\Carbon::parse($tglEvaluasiRaw)->format('d/m/Y') : '-';
    $timEvaluator = $jcData['tim_evaluator'] ?? '-';
    $unitInstalasi = $ikp->unit?->nama_unit ?? '-';
    $deskripsiInsiden = $jcData['deskripsi_insiden'] ?? trim(($ikp->insiden ?: '') . ($ikp->kronologis ? "\n" . $ikp->kronologis : ''));

    $kunci = is_array($jcData['pertanyaan_kunci'] ?? null) ? $jcData['pertanyaan_kunci'] : [];
    $pendukung = is_array($jcData['pertanyaan_pendukung'] ?? null) ? $jcData['pertanyaan_pendukung'] : [];
    $ringkasanTemuan = $jcData['ringkasan_temuan'] ?? $ikp->just_culture_kesimpulan ?? '';
    $kategoriFinal = $ikp->just_culture_kategori ?? ($jcData['kategori_perilaku'] ?? '');
    $grayArea = $jcData['penjelasan_gray_area'] ?? '';
    $respIndividu = is_array($jcData['respons_individu'] ?? null) ? $jcData['respons_individu'] : [];
    $respSistem = $jcData['respons_sistem'] ?? '';
    $pengesahan = is_array($jcData['pengesahan'] ?? null) ? $jcData['pengesahan'] : [];

    $evalTree = \App\Http\Controllers\Ikp\IkpController::evaluateJustCultureDecisionTree($kunci);

    $fmtSignDate = function (?string $raw): string {
        if (!$raw) return '__________________';
        try {
            return \Illuminate\Support\Carbon::parse($raw)->format('d/m/Y');
        } catch (\Throwable $e) {
            return $raw;
        }
    };
@endphp

    {{-- KOP FORMULIR --}}
    <div class="header-wrap">
        <table class="header-table">
            <tr>
                <td class="header-logo">
                    @if (!empty($logoBase64))
                        <img src="{{ $logoBase64 }}" alt="RS Azra">
                    @endif
                </td>
                <td class="header-title">
                    <div class="doc-main">FORMULIR EVALUASI <em>JUST CULTURE</em></div>
                    <div class="doc-sub">RUMAH SAKIT AZRA</div>
                </td>
                <td class="header-right">
                    Internal<br>Tim Mutu
                </td>
            </tr>
        </table>
    </div>

    {{-- IDENTITAS EVALUASI --}}
    <table class="meta-table">
        <tr>
            <td class="lbl">Nomor Laporan Insiden</td>
            <td>{{ $nomorLaporan }}</td>
        </tr>
        <tr>
            <td class="lbl">Tanggal Insiden</td>
            <td>{{ $tglInsiden }}</td>
        </tr>
        <tr>
            <td class="lbl">Tanggal Evaluasi</td>
            <td>{{ $tglEvaluasi }}</td>
        </tr>
        <tr>
            <td class="lbl">Tim Evaluator</td>
            <td>{{ $timEvaluator }}</td>
        </tr>
        <tr>
            <td class="lbl">Unit / Instalasi</td>
            <td>{{ $unitInstalasi }}</td>
        </tr>
    </table>

    {{-- PETUNJUK PENGGUNAAN --}}
    <div class="guide-box">
        <div class="guide-title">PETUNJUK PENGGUNAAN FORMULIR</div>
        <div>Formulir ini adalah <strong>DECISION TREE</strong> (pohon keputusan), bukan <em>scoring system</em>. Pertanyaan dibagi menjadi:</div>
        <ol>
            <li><strong>PERTANYAAN KUNCI (Q1&ndash;Q3)</strong> : Menentukan alur keputusan utama</li>
            <li><strong>PERTANYAAN PENDUKUNG</strong> : Membantu memahami konteks, bukan menentukan kategori</li>
        </ol>
    </div>

    {{-- BAGIAN I: RINGKASAN INSIDEN --}}
    <div class="section-heading">BAGIAN I: RINGKASAN INSIDEN</div>
    <div class="bordered-box" style="min-height: 90px;">
        <div class="box-label">Deskripsi Singkat Insiden:</div>
        <div>{!! $deskripsiInsiden !== '' ? nl2br(e($deskripsiInsiden)) : '<span class="muted">-</span>' !!}</div>
    </div>

    {{-- BAGIAN II: DECISION TREE - PERTANYAAN KUNCI --}}
    <div class="section-heading">BAGIAN II: DECISION TREE &ndash; PERTANYAAN KUNCI</div>
    <table class="jc-table">
        <thead>
            <tr>
                <th style="width: 7%;">Q</th>
                <th style="width: 48%;">PERTANYAAN KUNCI</th>
                <th style="width: 19%;">JAWABAN</th>
                <th style="width: 26%;">ARAH</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($jcCfg['pertanyaan_kunci'] as $qKey => $qDef)
                @php $ans = $kunci[$qKey] ?? ''; @endphp
                <tr>
                    <td style="text-align: center; font-weight: bold;">{{ $qDef['kode'] }}</td>
                    <td>{{ $qDef['pertanyaan'] }}</td>
                    <td>
                        <div style="margin-bottom: 3px;">
                            <span class="chk {{ $ans === 'ya' ? 'checked' : '' }}">{{ $ans === 'ya' ? 'V' : '' }}</span> YA
                        </div>
                        <div>
                            <span class="chk {{ $ans === 'tidak' ? 'checked' : '' }}">{{ $ans === 'tidak' ? 'V' : '' }}</span> TIDAK
                        </div>
                    </td>
                    <td>
                        <div>{{ $qDef['arah_ya'] }}</div>
                        <div>{{ $qDef['arah_tidak'] }}</div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="section-note" style="font-style: normal; font-weight: bold;">
        Alur Decision Tree: {{ $evalTree['pesan'] }}
    </div>

    {{-- BAGIAN III: PERTANYAAN PENDUKUNG --}}
    <div class="section-heading">BAGIAN III: PERTANYAAN PENDUKUNG (Untuk Konteks)</div>
    <div class="section-note">
        Catatan: Pertanyaan di bawah ini membantu memahami konteks, tetapi TIDAK mengubah kesimpulan jika Q1&ndash;Q3 sudah jelas.
    </div>
    <table class="jc-table">
        <thead>
            <tr>
                <th style="width: 76%;">PERTANYAAN PENDUKUNG</th>
                <th style="width: 12%;">YA</th>
                <th style="width: 12%;">TIDAK</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($jcCfg['pertanyaan_pendukung'] as $group)
                <tr class="group-row">
                    <td colspan="3">{{ $group['judul'] }}:</td>
                </tr>
                @foreach ($group['items'] as $pKey => $pLabel)
                    @php $pAns = $pendukung[$pKey] ?? ''; @endphp
                    <tr>
                        <td>{{ $pLabel }}</td>
                        <td style="text-align: center;">
                            <span class="chk {{ $pAns === 'ya' ? 'checked' : '' }}" style="margin-right: 0;">{{ $pAns === 'ya' ? 'V' : '' }}</span>
                        </td>
                        <td style="text-align: center;">
                            <span class="chk {{ $pAns === 'tidak' ? 'checked' : '' }}" style="margin-right: 0;">{{ $pAns === 'tidak' ? 'V' : '' }}</span>
                        </td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>

    {{-- BAGIAN IV: KESIMPULAN & DISKUSI KOMITE --}}
    <div class="avoid-break">
        <div class="section-heading">BAGIAN IV: KESIMPULAN &amp; DISKUSI KOMITE</div>
        <table class="jc-table">
            <tbody>
                <tr>
                    <td>
                        <div style="font-weight: bold; margin-bottom: 4px;">Ringkasan Temuan Komite:</div>
                        <div style="min-height: 44px;">
                            {!! $ringkasanTemuan !== '' ? nl2br(e($ringkasanTemuan)) : '<span class="muted">-</span>' !!}
                        </div>
                    </td>
                </tr>
                <tr>
                    <td>
                        <div style="font-weight: bold; margin-bottom: 6px;">KATEGORI PERILAKU (pilih satu):</div>
                        @foreach ($jcCfg['kategori'] as $kKey => $kDef)
                            @php $isPicked = $kategoriFinal === $kKey; @endphp
                            <div class="kat-item">
                                <div>
                                    <span class="chk {{ $isPicked ? 'checked' : '' }}">{{ $isPicked ? 'V' : '' }}</span>
                                    <strong><em>{{ $kDef['label'] }}</em></strong>
                                </div>
                                <div class="kat-item-desc">{{ $kDef['deskripsi'] }}</div>
                            </div>
                        @endforeach
                    </td>
                </tr>
                <tr>
                    <td>
                        <div style="font-weight: bold; margin-bottom: 4px;">Jika <em>Gray Area</em>, jelaskan alasan keputusan:</div>
                        <div style="min-height: 36px;">
                            {!! $grayArea !== '' ? nl2br(e($grayArea)) : '<span class="muted">-</span>' !!}
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- BAGIAN V: RESPONS YANG DIREKOMENDASIKAN --}}
    <div class="avoid-break">
        <div class="section-heading">BAGIAN V: RESPONS YANG DIREKOMENDASIKAN</div>
        <div class="bordered-box">
            <div class="box-label">Respons untuk Individu:</div>
            @foreach ($jcCfg['respons_individu'] as $rKey => $rLabel)
                @php $checked = in_array($rKey, $respIndividu, true); @endphp
                <div class="resp-line">
                    <span class="chk {{ $checked ? 'checked' : '' }}">{{ $checked ? 'V' : '' }}</span>
                    {{ $rLabel }}
                </div>
            @endforeach

            <div class="box-label" style="margin-top: 8px;">Respons untuk Sistem:</div>
            <div style="min-height: 36px;">
                {!! $respSistem !== '' ? nl2br(e($respSistem)) : '<span class="muted">-</span>' !!}
            </div>
        </div>
    </div>

    {{-- BAGIAN VI: PENGESAHAN --}}
    <div class="avoid-break">
        <div class="section-heading">BAGIAN VI: PENGESAHAN</div>
        @php
            $s1 = $pengesahan['ketua_1'] ?? [];
            $s2 = $pengesahan['ketua_2'] ?? [];
            $s3 = $pengesahan['kepala_unit'] ?? [];
        @endphp
        <table class="sign-table">
            <tr>
                <td>
                    <div class="sign-title">{{ !empty($s1['jabatan']) ? $s1['jabatan'] : '...............................' }}</div>
                    <div class="sign-space"></div>
                    <div class="sign-name">({{ !empty($s1['nama']) ? $s1['nama'] : '______________________' }})</div>
                    <div class="sign-date">Tgl: {{ $fmtSignDate($s1['tanggal'] ?? null) }}</div>
                </td>
                <td>
                    <div class="sign-title">{{ !empty($s2['jabatan']) ? $s2['jabatan'] : '...............................' }}</div>
                    <div class="sign-space"></div>
                    <div class="sign-name">({{ !empty($s2['nama']) ? $s2['nama'] : '______________________' }})</div>
                    <div class="sign-date">Tgl: {{ $fmtSignDate($s2['tanggal'] ?? null) }}</div>
                </td>
                <td>
                    <div class="sign-title">{{ !empty($s3['jabatan']) ? $s3['jabatan'] : '...............................' }}</div>
                    <div class="sign-space"></div>
                    <div class="sign-name">({{ !empty($s3['nama']) ? $s3['nama'] : '______________________' }})</div>
                    <div class="sign-date">Tgl: {{ $fmtSignDate($s3['tanggal'] ?? null) }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="footer-note">
        Dokumen Rahasia Internal Tim Mutu &amp; Komite Keselamatan Pasien RS Azra | Dicetak melalui SIMUTU pada {{ now()->format('d/m/Y H:i') }} WIB
    </div>
</body>
</html>
