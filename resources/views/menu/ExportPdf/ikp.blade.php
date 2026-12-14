<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Insiden Keselamatan Pasien</title>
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
            font-size: 9.2px;
            color: #111827;
            background: #ffffff;
            padding: 26px 32px 34px;
            line-height: 1.48;
        }

        /* Kop Surat */
        .kop {
            display: table;
            width: 100%;
            border-bottom: 2px solid #007774;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .kop-logo {
            display: table-cell;
            width: 115px;
            vertical-align: middle;
        }
        .kop-logo img {
            height: 44px;
            width: auto;
        }
        .kop-title {
            display: table-cell;
            vertical-align: middle;
            text-align: center;
            padding: 0 10px;
        }
        .kop-title .rs {
            font-size: 10px;
            font-weight: bold;
            color: #007774;
            letter-spacing: 0.6px;
            text-transform: uppercase;
        }
        .kop-title .doc {
            font-size: 13px;
            font-weight: bold;
            color: #1e3a5f;
            text-transform: uppercase;
            margin-top: 2px;
        }
        .kop-title .sub {
            font-size: 8px;
            color: #64748b;
            margin-top: 2px;
        }
        .kop-meta {
            display: table-cell;
            width: 115px;
            vertical-align: middle;
            text-align: right;
            font-size: 8px;
            color: #475569;
            line-height: 1.6;
        }

        /* Section headings */
        .sec-title {
            font-size: 9.8px;
            font-weight: bold;
            text-transform: uppercase;
            color: #1e3a5f;
            background: #f1f5f9;
            padding: 5px 8px;
            margin-top: 12px;
            margin-bottom: 6px;
            letter-spacing: 0.3px;
        }

        /* Tabel utama (4 kolom: nomor | label | titik dua | nilai) */
        table.ikp-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            table-layout: fixed;
        }
        table.ikp-grid > tbody > tr > td {
            padding: 5px 4px;
            vertical-align: top;
            border-bottom: 0.5px solid #e2e8f0;
        }
        table.ikp-grid td.num {
            width: 4%;
            padding-left: 4px;
            padding-right: 2px;
            font-weight: bold;
            color: #1e3a5f;
            white-space: nowrap;
        }
        table.ikp-grid td.lbl {
            width: 27%;
            padding-left: 0;
            padding-right: 6px;
            font-weight: bold;
            color: #1f2937;
            word-wrap: break-word;
        }
        table.ikp-grid td.lbl-plain {
            width: 31%;
            padding-left: 4px;
            padding-right: 6px;
            font-weight: bold;
            color: #1f2937;
            word-wrap: break-word;
        }
        table.ikp-grid td.sep {
            width: 2%;
            text-align: center;
            color: #64748b;
            padding-left: 0;
            padding-right: 0;
        }
        table.ikp-grid td.val {
            width: 67%;
            padding-left: 6px;
            padding-right: 4px;
            color: #111827;
            word-wrap: break-word;
            text-align: justify;
        }

        /* Sub-tabel untuk item ber-sub (A./B./a./b./c./d.) dengan hanging indent rapi */
        table.sub-grid {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        table.sub-grid td {
            padding: 2px 0;
            vertical-align: top;
            border: none;
        }
        table.sub-grid tr.sub-row > td {
            padding-top: 3px;
            padding-bottom: 5px;
        }
        table.sub-grid tr.sub-row:first-child > td {
            padding-top: 0;
        }
        table.sub-grid tr.sub-row:last-child > td {
            padding-bottom: 0;
        }
        table.sub-grid td.sub-num {
            width: 6%;
            font-weight: bold;
            color: #007774;
            white-space: nowrap;
            padding-right: 2px;
        }
        table.sub-grid td.sub-body {
            width: 94%;
            word-wrap: break-word;
        }
        .sub-heading {
            font-weight: bold;
            color: #1e3a5f;
            margin-bottom: 2px;
        }
        .sub-content {
            color: #111827;
            text-align: justify;
        }
        .list-line {
            margin-bottom: 2px;
            text-align: justify;
        }
        .list-line:last-child {
            margin-bottom: 0;
        }

        /* Sub-tabel key-value */
        table.kv-sub {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        table.kv-sub td {
            padding: 2px 0;
            vertical-align: top;
            border: none;
        }
        table.kv-sub td.kv-k {
            width: 30%;
            font-weight: bold;
            color: #475569;
            font-size: 8.6px;
            padding-right: 4px;
        }
        table.kv-sub td.kv-sep {
            width: 3%;
            text-align: center;
            color: #64748b;
        }
        table.kv-sub td.kv-v {
            width: 67%;
            color: #111827;
            word-wrap: break-word;
            text-align: justify;
        }

        /* Faktor kontributor 3 tingkat (tanpa penomoran angka/huruf & tanpa titik bullet) */
        .fk-block {
            margin-bottom: 6px;
        }
        .fk-block:last-child {
            margin-bottom: 0;
        }
        .fk-l1 {
            font-weight: bold;
            color: #1e3a5f;
        }
        .fk-l2 {
            padding-left: 12px;
            font-weight: bold;
            color: #334155;
            margin-top: 2px;
        }
        .fk-l3 {
            padding-left: 24px;
            color: #475569;
            margin-top: 1px;
        }

        /* Grading Box */
        .grading-wrap {
            display: table;
            width: 100%;
            margin: 10px 0 8px;
            background: #f8fafc;
        }
        .grading-left {
            display: table-cell;
            vertical-align: middle;
            padding: 7px 10px;
            width: 72%;
            text-align: justify;
        }
        .grading-right {
            display: table-cell;
            vertical-align: middle;
            text-align: center;
            width: 28%;
            padding: 7px 10px;
            font-weight: bold;
            font-size: 11px;
            text-transform: uppercase;
        }
        .g-biru { background: #2563eb; color: #ffffff; }
        .g-hijau { background: #16a34a; color: #ffffff; }
        .g-kuning { background: #eab308; color: #1f2937; }
        .g-merah { background: #dc2626; color: #ffffff; }
        .g-none { background: #94a3b8; color: #ffffff; }

        .muted {
            color: #64748b;
        }
        .footer-note {
            margin-top: 14px;
            padding-top: 6px;
            border-top: 0.5px solid #cbd5e1;
            font-size: 7.5px;
            color: #64748b;
            text-align: right;
        }
    </style>
</head>
<body>
@php
    $stripNum = function (string $text): string {
        return preg_replace('/^([0-9]+\.|[a-zA-Z]+\.)\s+/u', '', trim($text));
    };

    $umurStr = sprintf('%d Tahun %d Bulan %d Hari', $ikp->umur_tahun ?? 0, $ikp->umur_bulan ?? 0, $ikp->umur_hari ?? 0);
    $gradeKey = $ikp->grade_risiko ?: 'none';
    $gradeLabel = $ikp->resolvedGradeLabel('Belum Digraded');
    $unitTerkaitList = $ikp->unitTerkait->pluck('nama')->all();
    $tempatText = trim(($ikp->tempatInsiden?->nama ?? '') . ($ikp->tempat_insiden_detail ? ' (' . $ikp->tempat_insiden_detail . ')' : '')) ?: '-';

    $tipeHarmItems = $ikp->tipeHarm->pluck('nama')->all();

    $mitigasi = [
        ['a.', 'Untuk Pasien', $ikp->mitigasiPasien->pluck('nama')->all()],
        ['b.', 'Untuk Fasyankes', $ikp->mitigasiFasyankes->pluck('nama')->all()],
        ['c.', 'Untuk Faktor Penyebab Terkait', $ikp->mitigasiPenyebab->pluck('nama')->all()],
    ];
    $perbaikan = [
        ['a.', 'Kepada Pasien', $ikp->perbaikanPasien->pluck('nama')->all()],
        ['b.', 'Kepada Fasyankes', $ikp->perbaikanFasyankes->pluck('nama')->all()],
    ];
    $risiko = [
        ['a.', 'Untuk Pasien', $ikp->risikoPasien->pluck('nama')->all()],
        ['b.', 'Untuk Petugas', $ikp->risikoPetugas->pluck('nama')->all()],
        ['c.', 'Untuk Fasyankes / Lingkungan', $ikp->risikoFasyankes->pluck('nama')->all()],
        ['d.', 'Untuk Faktor Penyebab Terkait', $ikp->risikoFaktor->pluck('nama')->all()],
    ];
@endphp

    {{-- KOP SURAT --}}
    <div class="kop">
        <div class="kop-logo">
            @if ($logoBase64)
                <img src="{{ $logoBase64 }}" alt="RS Azra">
            @endif
        </div>
        <div class="kop-title">
            <div class="rs">Rumah Sakit Azra Bogor</div>
            <div class="doc">Laporan Insiden Keselamatan Pasien (IKP)</div>
            <div class="sub">Komite Peningkatan Mutu dan Keselamatan Pasien (PMKP)</div>
        </div>
        <div class="kop-meta">
            <div>Unit: {{ $ikp->unit?->nama_unit ?? '-' }}</div>
            <div>Cetak: {{ now()->format('d/m/Y') }}</div>
        </div>
    </div>

    {{-- DATA PASIEN --}}
    <div class="sec-title">Data Pasien</div>
    <table class="ikp-grid">
        <tbody>
            <tr>
                <td class="lbl-plain">Umur</td>
                <td class="sep">:</td>
                <td class="val">{{ $umurStr }}</td>
            </tr>
            <tr>
                <td class="lbl-plain">Penanggung Biaya Pasien</td>
                <td class="sep">:</td>
                <td class="val">{{ $ikp->penanggungBiaya?->nama ?? '-' }}</td>
            </tr>
            <tr>
                <td class="lbl-plain">Jenis Kelamin</td>
                <td class="sep">:</td>
                <td class="val">{{ $ikp->jenisKelamin?->nama ?? '-' }}</td>
            </tr>
            <tr>
                <td class="lbl-plain">Tanggal Mendapatkan Pelayanan</td>
                <td class="sep">:</td>
                <td class="val">{{ $ikp->tgl_pelayanan ? $ikp->tgl_pelayanan->format('Y-m-d') : '-' }}</td>
            </tr>
        </tbody>
    </table>

    {{-- RINCIAN KEJADIAN --}}
    <div class="sec-title">Rincian Kejadian</div>
    <table class="ikp-grid">
        <tbody>
            <tr>
                <td class="num">1.</td>
                <td class="lbl">Tanggal dan Waktu Insiden</td>
                <td class="sep">:</td>
                <td class="val">{{ $ikp->tgl_waktu_insiden ? $ikp->tgl_waktu_insiden->format('Y-m-d H:i:s') : '-' }}</td>
            </tr>
            <tr>
                <td class="num">2.</td>
                <td class="lbl">Insiden</td>
                <td class="sep">:</td>
                <td class="val"><strong>{{ $ikp->insiden ?: '-' }}</strong></td>
            </tr>
            <tr>
                <td class="num">3.</td>
                <td class="lbl">Kronologis Insiden</td>
                <td class="sep">:</td>
                <td class="val">{!! nl2br(e($ikp->kronologis ?: '-')) !!}</td>
            </tr>
            <tr>
                <td class="num">4.</td>
                <td class="lbl">Jenis Insiden</td>
                <td class="sep">:</td>
                <td class="val">{{ $ikp->jenisInsiden?->nama ?? '-' }}</td>
            </tr>
            <tr>
                <td class="num">5.</td>
                <td class="lbl">Insiden Terjadi Pada Pasien (Spesialisasi)</td>
                <td class="sep">:</td>
                <td class="val">{{ $ikp->spesialisasi?->nama ?? '-' }}</td>
            </tr>
            <tr>
                <td class="num">6.</td>
                <td class="lbl">Dampak Insiden Terhadap Pasien</td>
                <td class="sep">:</td>
                <td class="val">{{ $ikp->dampak ? $ikp->dampak->kategori . ' (Skor ' . $ikp->dampak->skor . ')' : '-' }}</td>
            </tr>
            <tr>
                <td class="num">7.</td>
                <td class="lbl">Probabilitas</td>
                <td class="sep">:</td>
                <td class="val">{{ $ikp->probabilitas ? $ikp->probabilitas->kategori . ' (Skor ' . $ikp->probabilitas->skor . ')' : '-' }}</td>
            </tr>
            <tr>
                <td class="num">8.</td>
                <td class="lbl">Orang Pertama yang Melaporkan Insiden</td>
                <td class="sep">:</td>
                <td class="val">{{ $ikp->pelaporPertama?->nama ?? '-' }}</td>
            </tr>
            <tr>
                <td class="num">9.</td>
                <td class="lbl">Insiden Menyangkut Pasien</td>
                <td class="sep">:</td>
                <td class="val">{{ $ikp->kategoriPasien?->nama ?? '-' }}</td>
            </tr>
            <tr>
                <td class="num">10.</td>
                <td class="lbl">Tempat Insiden</td>
                <td class="sep">:</td>
                <td class="val">{{ $tempatText }}</td>
            </tr>
            <tr>
                <td class="num">11.</td>
                <td class="lbl">Unit / Departemen Terkait Penyebab Insiden</td>
                <td class="sep">:</td>
                <td class="val">
                    @if (count($unitTerkaitList) > 0)
                        @foreach ($unitTerkaitList as $uNama)
                            <div class="list-line">{{ $uNama }}</div>
                        @endforeach
                    @else
                        -
                    @endif
                </td>
            </tr>
            <tr>
                <td class="num">12.</td>
                <td class="lbl">Tindak Lanjut yang Dilakukan Segera Setelah Kejadian, dan Hasilnya</td>
                <td class="sep">:</td>
                <td class="val">{!! nl2br(e($ikp->tindak_lanjut_segera ?: '-')) !!}</td>
            </tr>
            <tr>
                <td class="num">13.</td>
                <td class="lbl">Tindak Lanjut Dilakukan Oleh</td>
                <td class="sep">:</td>
                <td class="val">{{ $ikp->tindakLanjutOleh?->nama ?? '-' }}</td>
            </tr>
            <tr>
                <td class="num">14.</td>
                <td class="lbl">Apakah Kejadian Insiden yang Sama Pernah Terjadi Pada Pelayanan Lain?</td>
                <td class="sep">:</td>
                <td class="val">{{ $ikp->insidenSamaPelayananLain?->nama ?? '-' }}</td>
            </tr>
        </tbody>
    </table>

    {{-- GRADING RISIKO --}}
    <div class="grading-wrap">
        <div class="grading-left">
            <div style="font-weight: bold; color: #1e3a5f; font-size: 9px; text-transform: uppercase;">
                Grading Risiko Insiden
            </div>
            <div style="margin-top: 2px; font-size: 8.5px; color: #334155;">
                {{ $ikp->gradeRisiko?->tindak_lanjut ?? 'Skor dihitung otomatis dari Dampak x Probabilitas.' }}
            </div>
        </div>
        @php
            $pdfGradeHex = $ikp->resolvedGradeHex('#94a3b8');
            $pdfGradeText = $ikp->resolvedGradeTextColor('#94a3b8');
        @endphp
        <div class="grading-right" style="background: {{ $pdfGradeHex }}; color: {{ $pdfGradeText }};">
            {{ $gradeLabel }}
            @if ($ikp->skor_risiko !== null)
                <div style="font-size: 8.5px; font-weight: normal; margin-top: 2px;">Skor: {{ $ikp->skor_risiko }}</div>
            @endif
        </div>
    </div>

    {{-- HASIL INVESTIGASI --}}
    <div class="sec-title">Hasil Investigasi</div>
    <table class="ikp-grid">
        <tbody>
            <tr>
                <td class="num">1.</td>
                <td class="lbl">Tipe Insiden dan Sub Tipe Insiden</td>
                <td class="sep">:</td>
                <td class="val">
                    @if ($ikp->tipeInsiden || $ikp->subTipeInsiden)
                        <table class="kv-sub">
                            <tr>
                                <td class="kv-k">Tipe Insiden</td>
                                <td class="kv-sep">:</td>
                                <td class="kv-v"><strong>{{ $ikp->tipeInsiden?->nama ?? '-' }}</strong></td>
                            </tr>
                            <tr>
                                <td class="kv-k">Sub Tipe Insiden</td>
                                <td class="kv-sep">:</td>
                                <td class="kv-v">{{ $ikp->subTipeInsiden?->nama ?? '-' }}</td>
                            </tr>
                        </table>
                    @else
                        -
                    @endif
                </td>
            </tr>
            <tr>
                <td class="num">2.</td>
                <td class="lbl">Tipe Harm</td>
                <td class="sep">:</td>
                <td class="val">
                    @if (count($tipeHarmItems) > 0)
                        @foreach ($tipeHarmItems as $thNama)
                            <div class="list-line"><strong>{{ $thNama }}</strong></div>
                        @endforeach
                    @else
                        -
                    @endif

                    @if ($ikp->cedera_icd10_kode || $ikp->kausa_cedera_icd10_kode || $ikp->diagnosa_patofisiologi_kode || $ikp->derajatHarm)
                        <table class="kv-sub" style="margin-top: 5px;">
                            @if ($ikp->cedera_icd10_kode || $ikp->cedera_icd10_deskripsi)
                                <tr>
                                    <td class="kv-k">Cedera (ICD-10)</td>
                                    <td class="kv-sep">:</td>
                                    <td class="kv-v">{{ trim(($ikp->cedera_icd10_kode ?? '') . ' - ' . ($ikp->cedera_icd10_deskripsi ?? ''), ' -') }}</td>
                                </tr>
                            @endif
                            @if ($ikp->kausa_cedera_icd10_kode || $ikp->kausa_cedera_icd10_deskripsi)
                                <tr>
                                    <td class="kv-k">Kausa Cedera</td>
                                    <td class="kv-sep">:</td>
                                    <td class="kv-v">{{ trim(($ikp->kausa_cedera_icd10_kode ?? '') . ' - ' . ($ikp->kausa_cedera_icd10_deskripsi ?? ''), ' -') }}</td>
                                </tr>
                            @endif
                            @if ($ikp->diagnosa_patofisiologi_kode || $ikp->diagnosa_patofisiologi_deskripsi)
                                <tr>
                                    <td class="kv-k">Diagnosa Patofisiologi</td>
                                    <td class="kv-sep">:</td>
                                    <td class="kv-v">{{ trim(($ikp->diagnosa_patofisiologi_kode ?? '') . ' - ' . ($ikp->diagnosa_patofisiologi_deskripsi ?? ''), ' -') }}</td>
                                </tr>
                            @endif
                            @if ($ikp->derajatHarm)
                                <tr>
                                    <td class="kv-k">Derajat Harm</td>
                                    <td class="kv-sep">:</td>
                                    <td class="kv-v">{{ $ikp->derajatHarm->nama }}</td>
                                </tr>
                            @endif
                        </table>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="num">3.</td>
                <td class="lbl">Masalah</td>
                <td class="sep">:</td>
                <td class="val">{!! $ikp->masalah ? nl2br(e($ikp->masalah)) : '-' !!}</td>
            </tr>
            <tr>
                <td class="num">4.</td>
                <td class="lbl">Penyebab Insiden</td>
                <td class="sep">:</td>
                <td class="val">
                    <table class="sub-grid">
                        <tr class="sub-row">
                            <td class="sub-num">A.</td>
                            <td class="sub-body">
                                <div class="sub-heading">Penyebab Langsung</div>
                                <div class="sub-content">{!! $ikp->penyebab_langsung ? nl2br(e($ikp->penyebab_langsung)) : '<span class="muted">-</span>' !!}</div>
                            </td>
                        </tr>
                        <tr class="sub-row">
                            <td class="sub-num">B.</td>
                            <td class="sub-body">
                                <div class="sub-heading">Akar Masalah</div>
                                <div class="sub-content">{!! $ikp->akar_masalah ? nl2br(e($ikp->akar_masalah)) : '<span class="muted">-</span>' !!}</div>
                            </td>
                        </tr>
                        @if ($ikp->rootCauseKategori || $ikp->rootCauseSub)
                            <tr class="sub-row">
                                <td class="sub-num">C.</td>
                                <td class="sub-body">
                                    <div class="sub-heading">Kategori Root Cause</div>
                                    <table class="kv-sub">
                                        <tr>
                                            <td class="kv-k">Kategori</td>
                                            <td class="kv-sep">:</td>
                                            <td class="kv-v">{{ $ikp->rootCauseKategori?->nama ?? '-' }}</td>
                                        </tr>
                                        @if ($ikp->rootCauseSub)
                                            <tr>
                                                <td class="kv-k">Sub Root Cause</td>
                                                <td class="kv-sep">:</td>
                                                <td class="kv-v">{{ $ikp->rootCauseSub->nama }}</td>
                                            </tr>
                                        @endif
                                    </table>
                                </td>
                            </tr>
                        @endif
                    </table>
                </td>
            </tr>
            <tr>
                <td class="num">5.</td>
                <td class="lbl">Orang yang Terlibat Sebagai Penyebab Langsung Insiden</td>
                <td class="sep">:</td>
                <td class="val">
                    @if ($ikp->orangTerlibat || $ikp->orangTerlibatJenis)
                        <table class="kv-sub">
                            <tr>
                                <td class="kv-k">Kelompok</td>
                                <td class="kv-sep">:</td>
                                <td class="kv-v"><strong>{{ $ikp->orangTerlibat?->nama ?? '-' }}</strong></td>
                            </tr>
                            @if ($ikp->orangTerlibatJenis)
                                <tr>
                                    <td class="kv-k">Jenis Tenaga</td>
                                    <td class="kv-sep">:</td>
                                    <td class="kv-v">{{ $ikp->orangTerlibatJenis->nama }}</td>
                                </tr>
                            @endif
                        </table>
                    @else
                        -
                    @endif
                </td>
            </tr>
            <tr>
                <td class="num">6.</td>
                <td class="lbl">Proses / Fase Pelayanan Saat Terjadi Insiden</td>
                <td class="sep">:</td>
                <td class="val">
                    @if ($ikp->prosesLevel1 || $ikp->prosesLevel2 || $ikp->prosesLevel3)
                        <table class="kv-sub">
                            <tr>
                                <td class="kv-k">Fase / Proses</td>
                                <td class="kv-sep">:</td>
                                <td class="kv-v"><strong>{{ $ikp->prosesLevel1?->nama ?? '-' }}</strong></td>
                            </tr>
                            @if ($ikp->prosesLevel2)
                                <tr>
                                    <td class="kv-k">Sub Proses</td>
                                    <td class="kv-sep">:</td>
                                    <td class="kv-v">{{ $ikp->prosesLevel2->nama }}</td>
                                </tr>
                            @endif
                            @if ($ikp->prosesLevel3)
                                <tr>
                                    <td class="kv-k">Sub Sub Proses</td>
                                    <td class="kv-sep">:</td>
                                    <td class="kv-v">{{ $ikp->prosesLevel3->nama }}</td>
                                </tr>
                            @endif
                        </table>
                    @else
                        -
                    @endif
                </td>
            </tr>
            <tr>
                <td class="num">7.</td>
                <td class="lbl">Faktor-Faktor Kontributor</td>
                <td class="sep">:</td>
                <td class="val">
                    @if (!empty($faktorTree))
                        @foreach ($faktorTree as $f1)
                            <div class="fk-block">
                                <div class="fk-l1">{{ $f1['nama'] }}</div>
                                @foreach ($f1['children'] as $f2)
                                    <div class="fk-l2">{{ $stripNum($f2['nama']) }}</div>
                                    @foreach ($f2['children'] as $f3)
                                        <div class="fk-l3">{{ $stripNum($f3) }}</div>
                                    @endforeach
                                @endforeach
                            </div>
                        @endforeach
                    @else
                        -
                    @endif
                </td>
            </tr>
            <tr>
                <td class="num">8.</td>
                <td class="lbl">Faktor Mitigasi</td>
                <td class="sep">:</td>
                <td class="val">
                    <table class="sub-grid">
                        @foreach ($mitigasi as [$abjad, $judul, $items])
                            <tr class="sub-row">
                                <td class="sub-num">{{ $abjad }}</td>
                                <td class="sub-body">
                                    <div class="sub-heading">{{ $judul }}</div>
                                    @if (!empty($items))
                                        @foreach ($items as $it)
                                            <div class="list-line">{{ $it }}</div>
                                        @endforeach
                                    @else
                                        <span class="muted">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </td>
            </tr>
            <tr>
                <td class="num">9.</td>
                <td class="lbl">Cara Mendeteksi Insiden</td>
                <td class="sep">:</td>
                <td class="val">{{ $ikp->caraDeteksi?->nama ?? '-' }}</td>
            </tr>
            <tr>
                <td class="num">10.</td>
                <td class="lbl">Dampak Pada Fasyankes</td>
                <td class="sep">:</td>
                <td class="val">{{ $ikp->dampakFasyankes?->nama ?? '-' }}</td>
            </tr>
            <tr>
                <td class="num">11.</td>
                <td class="lbl">Rekomendasi</td>
                <td class="sep">:</td>
                <td class="val">{!! $ikp->rekomendasi ? nl2br(e($ikp->rekomendasi)) : '-' !!}</td>
            </tr>
            <tr>
                <td class="num">12.</td>
                <td class="lbl">Tindakan yang Akan Dilakukan</td>
                <td class="sep">:</td>
                <td class="val">{!! $ikp->tindakan_akan_dilakukan ? nl2br(e($ikp->tindakan_akan_dilakukan)) : '-' !!}</td>
            </tr>
            <tr>
                <td class="num">13.</td>
                <td class="lbl">Tindakan Perbaikan</td>
                <td class="sep">:</td>
                <td class="val">
                    <table class="sub-grid">
                        @foreach ($perbaikan as [$abjad, $judul, $items])
                            <tr class="sub-row">
                                <td class="sub-num">{{ $abjad }}</td>
                                <td class="sub-body">
                                    <div class="sub-heading">{{ $judul }}</div>
                                    @if (!empty($items))
                                        @foreach ($items as $it)
                                            <div class="list-line">{{ $it }}</div>
                                        @endforeach
                                    @else
                                        <span class="muted">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </td>
            </tr>
            <tr>
                <td class="num">14.</td>
                <td class="lbl">Tindakan Untuk Mengurangi Risiko</td>
                <td class="sep">:</td>
                <td class="val">
                    <table class="sub-grid">
                        @foreach ($risiko as [$abjad, $judul, $items])
                            <tr class="sub-row">
                                <td class="sub-num">{{ $abjad }}</td>
                                <td class="sub-body">
                                    <div class="sub-heading">{{ $judul }}</div>
                                    @if (!empty($items))
                                        @foreach ($items as $it)
                                            <div class="list-line">{{ $it }}</div>
                                        @endforeach
                                    @else
                                        <span class="muted">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </td>
            </tr>
            @if ($ikp->pembelajaran)
                <tr>
                    <td class="num">15.</td>
                    <td class="lbl">Pembelajaran</td>
                    <td class="sep">:</td>
                    <td class="val">{!! nl2br(e($ikp->pembelajaran)) !!}</td>
                </tr>
            @endif
            @if ($ikp->safety_alert)
                <tr>
                    <td class="num">16.</td>
                    <td class="lbl">Safety Alert</td>
                    <td class="sep">:</td>
                    <td class="val">{!! nl2br(e($ikp->safety_alert)) !!}</td>
                </tr>
            @endif
        </tbody>
    </table>

    {{-- REKOMENDASI, TINDAK LANJUT TIM MUTU & JENIS SKP (TAB 4 & TAB 6) --}}
    <div class="sec-title">Rekomendasi, Tindak Lanjut Tim Mutu &amp; Klasifikasi SKP</div>
    <table class="ikp-grid">
        <tbody>
            <tr>
                <td class="lbl-plain">Jenis SKP</td>
                <td class="sep">:</td>
                <td class="val">
                    @if ($ikp->skpLabel())
                        <strong>{{ $ikp->skpLabel() }}</strong>
                    @else
                        <span class="muted">Belum ditetapkan Tim Mutu</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="lbl-plain">Rekomendasi Tim Mutu</td>
                <td class="sep">:</td>
                <td class="val">{!! $ikp->rekomendasi_mutu ? nl2br(e(trim($ikp->rekomendasi_mutu))) : '<span class="muted">-</span>' !!}</td>
            </tr>
            <tr>
                <td class="lbl-plain">Rencana Tindak Lanjut</td>
                <td class="sep">:</td>
                <td class="val">{!! $ikp->tindak_lanjut_mutu ? nl2br(e(trim($ikp->tindak_lanjut_mutu))) : '<span class="muted">-</span>' !!}</td>
            </tr>
            @if ($ikp->rekomendasi_updated_at)
                <tr>
                    <td class="lbl-plain">Diperbarui Oleh</td>
                    <td class="sep">:</td>
                    <td class="val">
                        {{ $ikp->rekomendasiPengubah ? ($ikp->rekomendasiPengubah->nama_lengkap ?: $ikp->rekomendasiPengubah->username) : '-' }}
                        ({{ $ikp->rekomendasi_updated_at->format('d/m/Y H:i') }} WIB)
                    </td>
                </tr>
            @endif
            <tr>
                <td class="lbl-plain">Bukti Tindak Lanjut</td>
                <td class="sep">:</td>
                <td class="val">
                    @if ($ikp->attachments && $ikp->attachments->isNotEmpty())
                        @foreach ($ikp->attachments as $att)
                            <div class="list-line">
                                {{ $att->file_name }}
                                <span class="muted">
                                    [{{ $att->uploader_role === 'mutu' ? 'Tim Mutu' : 'Unit' }}{{ $att->created_at ? ', ' . $att->created_at->format('d/m/Y') : '' }}]
                                </span>
                            </div>
                        @endforeach
                    @else
                        <span class="muted">Belum ada dokumen bukti tindak lanjut terunggah</span>
                    @endif
                </td>
            </tr>
        </tbody>
    </table>

    {{-- EVALUASI JUST CULTURE (OPSI CETAK KHUSUS TIM MUTU) --}}
    @if (!empty($includeJustCulture))
        @php
            $jcData = is_array($ikp->just_culture_data) ? $ikp->just_culture_data : [];
            $jcCfg = $justCultureConfig ?? \App\Http\Controllers\Ikp\IkpController::justCultureConfig();
            $jcKunci = is_array($jcData['pertanyaan_kunci'] ?? null) ? $jcData['pertanyaan_kunci'] : [];
            $jcKatKey = $ikp->just_culture_kategori ?? ($jcData['kategori_perilaku'] ?? null);
            $jcKatObj = ($jcKatKey && isset($jcCfg['kategori'][$jcKatKey])) ? $jcCfg['kategori'][$jcKatKey] : null;
            $jcRespInd = is_array($jcData['respons_individu'] ?? null) ? $jcData['respons_individu'] : [];
            $jcRingkasan = $jcData['ringkasan_temuan'] ?? $ikp->just_culture_kesimpulan ?? '';
        @endphp
        <div class="sec-title">Evaluasi Algoritma Just Culture (Internal Tim Mutu)</div>
        <table class="ikp-grid">
            <tbody>
                @foreach (($jcCfg['pertanyaan_kunci'] ?? []) as $qKey => $qDef)
                    @php
                        $rawAns = $jcKunci[$qKey] ?? null;
                        $ansText = $rawAns === 'ya' ? 'YA' : ($rawAns === 'tidak' ? 'TIDAK' : '-');
                    @endphp
                    <tr>
                        <td class="lbl-plain">{{ $qDef['kode'] }}. {{ $qDef['pertanyaan'] }}</td>
                        <td class="sep">:</td>
                        <td class="val"><strong>{{ $ansText }}</strong></td>
                    </tr>
                @endforeach
                <tr>
                    <td class="lbl-plain">Kategori Perilaku Final</td>
                    <td class="sep">:</td>
                    <td class="val">
                        @if ($jcKatObj)
                            <strong>{{ $jcKatObj['label'] }}</strong> &mdash; {{ $jcKatObj['deskripsi'] }}
                        @else
                            <span class="muted">Belum ditentukan</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="lbl-plain">Ringkasan Temuan Komite</td>
                    <td class="sep">:</td>
                    <td class="val">{!! $jcRingkasan !== '' ? nl2br(e(trim($jcRingkasan))) : '<span class="muted">-</span>' !!}</td>
                </tr>
                @if (!empty($jcData['penjelasan_gray_area']))
                    <tr>
                        <td class="lbl-plain">Penjelasan Gray Area</td>
                        <td class="sep">:</td>
                        <td class="val">{!! nl2br(e($jcData['penjelasan_gray_area'])) !!}</td>
                    </tr>
                @endif
                <tr>
                    <td class="lbl-plain">Respons untuk Individu</td>
                    <td class="sep">:</td>
                    <td class="val">
                        @if (!empty($jcRespInd))
                            @foreach ($jcRespInd as $rk)
                                <div class="list-line">{{ $jcCfg['respons_individu'][$rk] ?? $rk }}</div>
                            @endforeach
                        @else
                            <span class="muted">-</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="lbl-plain">Respons untuk Sistem</td>
                    <td class="sep">:</td>
                    <td class="val">{!! !empty($jcData['respons_sistem']) ? nl2br(e($jcData['respons_sistem'])) : '<span class="muted">-</span>' !!}</td>
                </tr>
            </tbody>
        </table>
    @endif

    <div class="footer-note">
        Dokumen Rahasia Komite Keselamatan Pasien{{ !empty($includeJustCulture) ? ' (Termasuk Lampiran Internal Just Culture)' : '' }} | Dicetak melalui SIMUTU RS Azra pada {{ now()->format('d/m/Y H:i') }} WIB
    </div>
</body>
</html>
