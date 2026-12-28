{{-- Konten Resmi Formulir Evaluasi Just Culture RS Azra (Bagian I-VI)
     Dipakai identik pada PDF "Just Culture saja" maupun lampiran "Laporan IKP + Just Culture" --}}
@php
    $jcData = is_array($ikp->just_culture_data) ? $ikp->just_culture_data : [];
    $jcCfg = !empty($justCultureConfig)
        ? $justCultureConfig
        : \App\Http\Controllers\Ikp\IkpController::justCultureConfig();

    $defaultNomor = 'IKP-' . str_pad((string) $ikp->id, 4, '0', STR_PAD_LEFT) . '/' . ($ikp->tgl_waktu_insiden?->format('Y') ?? now()->format('Y'));
    $nomorLaporan = $jcData['nomor_laporan'] ?? $defaultNomor;
    $tglInsiden = $ikp->tgl_waktu_insiden ? $ikp->tgl_waktu_insiden->format('d-m-Y H:i') . ' WIB' : '-';
    $tglEvaluasiRaw = $jcData['tanggal_evaluasi'] ?? null;
    $tglEvaluasi = $tglEvaluasiRaw ? \Illuminate\Support\Carbon::parse($tglEvaluasiRaw)->format('d-m-Y') : '-';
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
            return \Illuminate\Support\Carbon::parse($raw)->format('d-m-Y');
        } catch (\Throwable $e) {
            return $raw;
        }
    };

    $signCols = [
        ['label' => 'Mengetahui 2', 'row' => $pengesahan['mengetahui_2'] ?? $pengesahan['ketua_2'] ?? []],
        ['label' => 'Mengetahui 1', 'row' => $pengesahan['mengetahui_1'] ?? $pengesahan['ketua_1'] ?? []],
        ['label' => 'Dibuat oleh',  'row' => $pengesahan['dibuat_oleh']  ?? $pengesahan['kepala_unit'] ?? []],
    ];
    $extraSignRows = is_array($pengesahan['tambahan'] ?? null) ? $pengesahan['tambahan'] : [];
    foreach ($extraSignRows as $exRow) {
        if (!is_array($exRow)) continue;
        $signCols[] = [
            'label' => !empty($exRow['label']) ? $exRow['label'] : 'Mengetahui',
            'row'   => $exRow,
        ];
    }
    $signChunks = count($signCols) <= 4 ? [$signCols] : array_chunk($signCols, 3);
@endphp

<style>
    .jc-scope {
        font-family: 'DejaVu Sans', Arial, sans-serif;
        font-size: 9pt;
        color: #111827;
        line-height: 1.4;
    }
    .jc-header-wrap {
        width: 100%;
        border-bottom: 1.5px solid #0f172a;
        padding-bottom: 6px;
        margin-bottom: 10px;
    }
    .jc-header-table {
        width: 100%;
        border-collapse: collapse;
    }
    .jc-header-table td {
        vertical-align: middle;
        border: 0;
        padding: 0;
    }
    .jc-header-logo {
        width: 82px;
        text-align: left;
    }
    .jc-header-logo img {
        max-width: 74px;
        max-height: 46px;
    }
    .jc-header-title {
        text-align: center;
    }
    .jc-header-title .jc-doc-main {
        font-size: 11.5pt;
        font-weight: bold;
        letter-spacing: 0.3px;
        text-transform: uppercase;
    }
    .jc-header-title .jc-doc-sub {
        font-size: 10pt;
        font-weight: bold;
        margin-top: 2px;
    }
    .jc-header-right {
        width: 82px;
        text-align: right;
        font-size: 7.5pt;
        color: #475569;
    }

    table.jc-meta-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 10px;
    }
    table.jc-meta-table td {
        border: 0.8px solid #334155;
        padding: 5px 8px;
        font-size: 8.8pt;
        vertical-align: top;
    }
    table.jc-meta-table td.lbl {
        width: 30%;
        background: #e2e8f0;
        font-weight: bold;
    }

    .jc-guide-box {
        margin-bottom: 10px;
        font-size: 8.6pt;
    }
    .jc-guide-title {
        font-weight: bold;
        text-transform: uppercase;
        margin-bottom: 2px;
    }
    .jc-guide-box ol {
        margin: 3px 0 0 18px;
        padding: 0;
    }

    .jc-section-heading {
        font-size: 9.2pt;
        font-weight: bold;
        text-transform: uppercase;
        margin: 12px 0 5px;
        color: #0f172a;
    }
    .jc-section-note {
        font-size: 8.3pt;
        font-style: italic;
        color: #334155;
        margin: 0 0 5px;
    }

    .jc-bordered-box {
        border: 0.8px solid #334155;
        padding: 7px 9px;
        margin-bottom: 8px;
        min-height: 54px;
        font-size: 8.8pt;
    }
    .jc-bordered-box .jc-box-label {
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
    table.jc-table tr.jc-group-row td {
        background: #f1f5f9;
        font-weight: bold;
        text-align: center;
    }

    .jc-chk {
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
    .jc-chk.checked {
        background: #0f172a;
        color: #ffffff;
    }

    .jc-kat-item {
        margin-bottom: 6px;
    }
    .jc-kat-item-desc {
        margin-left: 19px;
        font-size: 8.2pt;
        color: #334155;
    }
    .jc-resp-line {
        margin-bottom: 3.5px;
    }

    table.jc-sign-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 6px;
        page-break-inside: avoid;
    }
    table.jc-sign-table td {
        border: 0.8px solid #334155;
        text-align: center;
        vertical-align: top;
        padding: 8px 6px;
        font-size: 8.5pt;
    }
    .jc-sign-title {
        font-weight: bold;
        min-height: 24px;
    }
    .jc-sign-space {
        height: 46px;
    }
    .jc-sign-name {
        font-weight: bold;
    }
    .jc-sign-date {
        margin-top: 4px;
        font-size: 8pt;
        color: #334155;
    }
    .jc-avoid-break {
        page-break-inside: avoid;
    }
    .jc-muted {
        color: #64748b;
    }
</style>

{{-- KOP FORMULIR JUST CULTURE:
     - Jika standalone (halaman 1), ditaruh langsung di bawah body dengan .pdf-first-header-cover
       agar menutup running logo dan menampilkan kop penuh tanpa tumpang tindih.
     - Jika disisipkan di halaman lanjutan Laporan IKP ($isEmbedded = true), running logo sudah tampil
       di atas kertas sehingga kop cukup menampilkan judul tanpa menggandakan logo. --}}
@if (empty($isEmbedded))
    <div class="pdf-first-header-cover jc-scope">
        <div class="jc-header-wrap">
            <table class="jc-header-table">
                <tr>
                    <td class="jc-header-logo">
                        @if (!empty($logoBase64))
                            <img src="{{ $logoBase64 }}" alt="RS Azra">
                        @endif
                    </td>
                    <td class="jc-header-title">
                        <div class="jc-doc-main">FORMULIR EVALUASI <em>JUST CULTURE</em></div>
                        <div class="jc-doc-sub">RUMAH SAKIT AZRA</div>
                    </td>
                    <td class="jc-header-right">
                        Internal<br>Tim Mutu
                    </td>
                </tr>
            </table>
        </div>
    </div>
@endif

<div class="jc-scope">
    @if (!empty($isEmbedded))
        <div class="jc-header-wrap">
            <table class="jc-header-table">
                <tr>
                    <td class="jc-header-logo"></td>
                    <td class="jc-header-title">
                        <div class="jc-doc-main">FORMULIR EVALUASI <em>JUST CULTURE</em></div>
                        <div class="jc-doc-sub">RUMAH SAKIT AZRA</div>
                    </td>
                    <td class="jc-header-right">
                        Internal<br>Tim Mutu
                    </td>
                </tr>
            </table>
        </div>
    @endif

    {{-- IDENTITAS EVALUASI --}}
    <table class="jc-meta-table">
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
    <div class="jc-guide-box">
        <div class="jc-guide-title">PETUNJUK PENGGUNAAN FORMULIR</div>
        <div>Formulir ini adalah <strong>DECISION TREE</strong> (pohon keputusan), bukan <em>scoring system</em>. Pertanyaan dibagi menjadi:</div>
        <ol>
            <li><strong>PERTANYAAN KUNCI (Q1&ndash;Q3)</strong> : Menentukan alur keputusan utama</li>
            <li><strong>PERTANYAAN PENDUKUNG</strong> : Membantu memahami konteks, bukan menentukan kategori</li>
        </ol>
    </div>

    {{-- BAGIAN I: RINGKASAN INSIDEN --}}
    <div class="jc-section-heading">BAGIAN I: RINGKASAN INSIDEN</div>
    <div class="jc-bordered-box" style="min-height: 90px;">
        <div class="jc-box-label">Deskripsi Singkat Insiden:</div>
        <div>{!! $deskripsiInsiden !== '' ? nl2br(e($deskripsiInsiden)) : '<span class="jc-muted">-</span>' !!}</div>
    </div>

    {{-- BAGIAN II: DECISION TREE - PERTANYAAN KUNCI --}}
    <div class="jc-section-heading">BAGIAN II: DECISION TREE &ndash; PERTANYAAN KUNCI</div>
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
                            <span class="jc-chk {{ $ans === 'ya' ? 'checked' : '' }}">{{ $ans === 'ya' ? 'V' : '' }}</span> YA
                        </div>
                        <div>
                            <span class="jc-chk {{ $ans === 'tidak' ? 'checked' : '' }}">{{ $ans === 'tidak' ? 'V' : '' }}</span> TIDAK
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
    <div class="jc-section-note" style="font-style: normal; font-weight: bold;">
        Alur Decision Tree: {{ $evalTree['pesan'] }}
    </div>

    {{-- BAGIAN III: PERTANYAAN PENDUKUNG --}}
    <div class="jc-section-heading">BAGIAN III: PERTANYAAN PENDUKUNG (Untuk Konteks)</div>
    <div class="jc-section-note">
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
                <tr class="jc-group-row">
                    <td colspan="3">{{ $group['judul'] }}:</td>
                </tr>
                @foreach ($group['items'] as $pKey => $pLabel)
                    @php $pAns = $pendukung[$pKey] ?? ''; @endphp
                    <tr>
                        <td>{{ $pLabel }}</td>
                        <td style="text-align: center;">
                            <span class="jc-chk {{ $pAns === 'ya' ? 'checked' : '' }}" style="margin-right: 0;">{{ $pAns === 'ya' ? 'V' : '' }}</span>
                        </td>
                        <td style="text-align: center;">
                            <span class="jc-chk {{ $pAns === 'tidak' ? 'checked' : '' }}" style="margin-right: 0;">{{ $pAns === 'tidak' ? 'V' : '' }}</span>
                        </td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>

    {{-- BAGIAN IV: KESIMPULAN & DISKUSI KOMITE --}}
    <div class="jc-avoid-break">
        <div class="jc-section-heading">BAGIAN IV: KESIMPULAN &amp; DISKUSI KOMITE</div>
        <table class="jc-table">
            <tbody>
                <tr>
                    <td>
                        <div style="font-weight: bold; margin-bottom: 4px;">Ringkasan Temuan Komite:</div>
                        <div style="min-height: 44px;">
                            {!! $ringkasanTemuan !== '' ? nl2br(e($ringkasanTemuan)) : '<span class="jc-muted">-</span>' !!}
                        </div>
                    </td>
                </tr>
                <tr>
                    <td>
                        <div style="font-weight: bold; margin-bottom: 6px;">KATEGORI PERILAKU (pilih satu):</div>
                        @foreach ($jcCfg['kategori'] as $kKey => $kDef)
                            @php $isPicked = $kategoriFinal === $kKey; @endphp
                            <div class="jc-kat-item">
                                <div>
                                    <span class="jc-chk {{ $isPicked ? 'checked' : '' }}">{{ $isPicked ? 'V' : '' }}</span>
                                    <strong><em>{{ $kDef['label'] }}</em></strong>
                                </div>
                                <div class="jc-kat-item-desc">{{ $kDef['deskripsi'] }}</div>
                            </div>
                        @endforeach
                    </td>
                </tr>
                <tr>
                    <td>
                        <div style="font-weight: bold; margin-bottom: 4px;">Jika <em>Gray Area</em>, jelaskan alasan keputusan:</div>
                        <div style="min-height: 36px;">
                            {!! $grayArea !== '' ? nl2br(e($grayArea)) : '<span class="jc-muted">-</span>' !!}
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- BAGIAN V: RESPONS YANG DIREKOMENDASIKAN --}}
    <div class="jc-avoid-break">
        <div class="jc-section-heading">BAGIAN V: RESPONS YANG DIREKOMENDASIKAN</div>
        <div class="jc-bordered-box">
            <div class="jc-box-label">Respons untuk Individu:</div>
            @foreach ($jcCfg['respons_individu'] as $rKey => $rLabel)
                @php $checked = in_array($rKey, $respIndividu, true); @endphp
                <div class="jc-resp-line">
                    <span class="jc-chk {{ $checked ? 'checked' : '' }}">{{ $checked ? 'V' : '' }}</span>
                    {{ $rLabel }}
                </div>
            @endforeach

            <div class="jc-box-label" style="margin-top: 8px;">Respons untuk Sistem:</div>
            <div style="min-height: 36px;">
                {!! $respSistem !== '' ? nl2br(e($respSistem)) : '<span class="jc-muted">-</span>' !!}
            </div>
        </div>
    </div>

    {{-- BAGIAN VI: PENGESAHAN (Kiri ke Kanan: Mengetahui 2 | Mengetahui 1 | Dibuat oleh + Tambahan Opsional) --}}
    <div class="jc-avoid-break">
        <div class="jc-section-heading">BAGIAN VI: PENGESAHAN</div>
        @foreach ($signChunks as $chunkIdx => $chunk)
            @php $colWidth = round(100 / max(1, count($chunk)), 2); @endphp
            <table class="jc-sign-table" style="{{ $chunkIdx > 0 ? 'margin-top: 8px;' : '' }}">
                <tr>
                    @foreach ($chunk as $sc)
                        @php $sRow = is_array($sc['row']) ? $sc['row'] : []; @endphp
                        <td style="width: {{ $colWidth }}%;">
                            <div class="jc-sign-title" style="margin-bottom: 2px;">{{ $sc['label'] }}</div>
                            <div style="font-size: 8.5pt; color: #334155; min-height: 14px;">
                                {{ !empty($sRow['jabatan']) ? $sRow['jabatan'] : '...............................' }}
                            </div>
                            <div class="jc-sign-space"></div>
                            <div class="jc-sign-name">({{ !empty($sRow['nama']) ? $sRow['nama'] : '______________________' }})</div>
                            <div class="jc-sign-date">Tanggal: {{ $fmtSignDate($sRow['tanggal'] ?? null) }}</div>
                        </td>
                    @endforeach
                </tr>
            </table>
        @endforeach
    </div>
</div>
