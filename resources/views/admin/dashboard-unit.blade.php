@extends('layouts.app')

@php
    $user = auth()->user();
    $ud = $unitDashboard ?? [];
    $periode = $ud['periode'] ?? [];
    $mutu = $ud['mutu'] ?? [];
    $tanggungan = $ud['tanggungan'] ?? [];

    $periodeNama = $periode['nama_periode'] ?? ('Periode Mutu ' . ($tahunAktif ?? now()->year));
    $triwulanLabel = $periode['triwulan_label'] ?? ('Triwulan ' . ([1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'][(int) ceil(now()->month / 3)] ?? 'I'));
    $bulanNum = (int) ($periode['bulan'] ?? now()->month);
    $bulanLabel = $periode['bulan_label'] ?? '';
    $tahunLabel = (int) ($periode['tahun'] ?? ($tahunAktif ?? now()->year));
    $isNonAktif = !empty($periode['is_non_aktif']);
    $isClosed = !empty($periode['is_closed']);

    $totalIndikator = (int) ($mutu['total_indikator'] ?? 0);
    $spmTotal = (int) ($mutu['spm_total'] ?? 0);
    $kategoriRingkas = $mutu['kategori_ringkas'] ?? 'Belum ada indikator aktif';
    $indikatorPreview = $mutu['indikator_preview'] ?? [];
    $indikatorPreviewTotal = (int) ($mutu['indikator_preview_total'] ?? count($indikatorPreview));
    $hasMultiUnits = (bool) ($ud['is_multi_unit'] ?? ($user && method_exists($user, 'hasMultipleUnits') && $user->hasMultipleUnits()));
    $byUnit = $ud['by_unit'] ?? [];
    $muKpi = $ud['multi_unit_kpi'] ?? [];

    $canPengisian = $user && $user->hasPermission('laporan_analis');
    $canValidasi = $user && $user->hasPermission('laporan_validator');
    $isManagerQuadrant = (bool) ($ud['is_manager_quadrant'] ?? $canValidasi);
    $canAnalisa = $user && $user->hasPermission('analisa_data');
    $canSpmPerm = $user && ($user->hasPermission('laporan_spm') || $user->hasPermission('analisa_spm'));
    $canSpmCol = $canSpmPerm && !empty($muKpi['has_any_spm']);
    $canRisikoPerm = $user && $user->hasPermission('manajemen_risiko');

    // Daftar Checklist Kewajiban Rutin Bulanan (Kolom Kiri)
    $checklistItems = [];

    if ($user && $user->hasPermission('laporan_analis')) {
        $done = (int) ($mutu['pengisian_done'] ?? 0);
        $pct = (int) ($mutu['pengisian_pct'] ?? 0);
        $sisa = max(0, $totalIndikator - $done);
        $isComplete = $totalIndikator > 0 && $pct >= 100;
        $needsAction = $totalIndikator > 0 && $pct < 100;

        $checklistItems[] = [
            'key'        => 'pengisian',
            'title'      => 'Pengisian Indikator',
            'done'       => $done,
            'total'      => $totalIndikator,
            'unit_text'  => 'indikator',
            'pct'        => $totalIndikator > 0 ? $pct : null,
            'state'      => $isComplete ? 'complete' : ($needsAction ? 'pending' : 'neutral'),
            'status_txt' => $isComplete ? 'Lengkap bulan ini' : ($needsAction ? "{$sisa} belum terisi" : 'Belum ada indikator bulan ini'),
            'url'        => route('laporan-analis.index', ['tahun' => $tahunLabel, 'bulan' => $bulanNum]),
            'cta'        => $needsAction ? 'Mulai Isi' : 'Lihat',
            'is_primary' => $needsAction,
        ];
    }

    if ($user && $user->hasPermission('laporan_validator')) {
        $done = (int) ($mutu['validasi_done'] ?? 0);
        $pct = (int) ($mutu['validasi_pct'] ?? 0);
        $sisa = max(0, $totalIndikator - $done);
        $isComplete = $totalIndikator > 0 && $pct >= 100;
        $needsAction = $totalIndikator > 0 && $pct < 100;

        $checklistItems[] = [
            'key'        => 'validasi',
            'title'      => 'Validasi Indikator',
            'done'       => $done,
            'total'      => $totalIndikator,
            'unit_text'  => 'indikator',
            'pct'        => $totalIndikator > 0 ? $pct : null,
            'state'      => $isComplete ? 'complete' : ($needsAction ? 'pending' : 'neutral'),
            'status_txt' => $isComplete ? 'Lengkap bulan ini' : ($needsAction ? "{$sisa} belum divalidasi" : 'Belum ada data divalidasi'),
            'url'        => route('laporan-validator.index', ['tahun' => $tahunLabel, 'bulan' => $bulanNum]),
            'cta'        => $needsAction ? 'Mulai Validasi' : 'Lihat',
            'is_primary' => $needsAction,
        ];
    }

    if ($user && $user->hasPermission('analisa_data')) {
        $done = (int) ($mutu['analisa_done'] ?? 0);
        $pct = (int) ($mutu['analisa_pct'] ?? 0);
        $sisa = max(0, $totalIndikator - $done);
        $isComplete = $totalIndikator > 0 && $pct >= 100;
        $needsAction = $totalIndikator > 0 && $pct < 100;

        $checklistItems[] = [
            'key'        => 'analisa',
            'title'      => 'Analisa & RTL Indikator',
            'done'       => $done,
            'total'      => $totalIndikator,
            'unit_text'  => 'indikator',
            'pct'        => $totalIndikator > 0 ? $pct : null,
            'state'      => $isComplete ? 'complete' : ($needsAction ? 'pending' : 'neutral'),
            'status_txt' => $isComplete ? 'Lengkap bulan ini' : ($needsAction ? "{$sisa} belum dianalisa" : 'Belum ada data dianalisa'),
            'url'        => route('analisa-data.index', ['tahun' => $tahunLabel, 'bulan' => $bulanNum]),
            'cta'        => $needsAction ? 'Isi Analisa' : 'Lihat',
            'is_primary' => $needsAction,
        ];
    }

    if ($user && ($user->hasPermission('laporan_spm') || $user->hasPermission('analisa_spm')) && $spmTotal > 0) {
        $spmDone = (int) ($mutu['spm_terisi'] ?? 0);
        $spmPct = (int) ($mutu['spm_pct'] ?? 0);
        $sisaSpm = max(0, $spmTotal - $spmDone);
        $isComplete = $spmPct >= 100;
        $needsAction = $spmPct < 100;

        $checklistItems[] = [
            'key'        => 'spm',
            'title'      => $user->hasPermission('laporan_spm') ? 'Pengisian SPM' : 'Analisa SPM',
            'done'       => $spmDone,
            'total'      => $spmTotal,
            'unit_text'  => 'SPM',
            'pct'        => $spmPct,
            'state'      => $isComplete ? 'complete' : 'pending',
            'status_txt' => $isComplete ? 'Lengkap bulan ini' : "{$sisaSpm} SPM belum terisi",
            'url'        => $mutu['spm_url'] ?? route('laporan-spm.index', ['tahun' => $tahunLabel, 'bulan' => $bulanNum]),
            'cta'        => $needsAction ? 'Isi SPM' : 'Lihat',
            'is_primary' => $needsAction,
        ];
    }

    // Tentukan 1 tahap prioritas utama untuk tombol solid primary (#007774)
    $primaryStageKey = null;
    $pengisianDoneVal = (int) ($mutu['pengisian_done'] ?? 0);
    $validasiDoneVal = (int) ($mutu['validasi_done'] ?? 0);
    if ($canValidasi && $pengisianDoneVal > $validasiDoneVal) {
        foreach ($checklistItems as $ci) {
            if (($ci['key'] ?? '') === 'validasi' && ($ci['state'] ?? '') === 'pending') {
                $primaryStageKey = 'validasi';
                break;
            }
        }
    }
    if ($primaryStageKey === null) {
        foreach ($checklistItems as $ci) {
            if (($ci['state'] ?? '') === 'pending') {
                $primaryStageKey = $ci['key'] ?? null;
                break;
            }
        }
    }

    $visibleStagesTotal = count($checklistItems);
    $completedStagesCount = count(array_filter($checklistItems, fn ($ci) => ($ci['state'] ?? '') === 'complete'));

    // Pisahkan Inbox Penugasan & Tindak Lanjut (Kolom Kanan): pending di atas, aman/kosong di bawah
    $pendingInbox = [];
    $amanInbox = [];
    $totalPendingTasks = 0;
    foreach ($tanggungan as $key => $item) {
        $pCount = (int) ($item['pending'] ?? 0);
        if ($pCount > 0) {
            $pendingInbox[$key] = $item;
            $totalPendingTasks += $pCount;
        } else {
            $amanInbox[$key] = $item;
        }
    }
    $pendingCategoryCount = count($pendingInbox);

    $canKamus = $user && $user->hasPermission('kamus_indikator');
    $canGrafik = $user && $user->hasPermission('grafik_indikator');
    $canLaporIkp = $user && $user->hasPermission('ikp') && !$isNonAktif && !$isClosed;
    $indikatorListUrl = ($user && $user->hasPermission('laporan_analis'))
        ? route('laporan-analis.index', ['tahun' => $tahunLabel, 'bulan' => $bulanNum])
        : ($canKamus ? route('kamus-indikator.index') : '#');

    // Data khusus tampilan Pantauan Multi-Unit
    $analisaDoneVal = (int) ($mutu['analisa_done'] ?? 0);
    $muUnitDenganInd = (int) ($muKpi['unit_dengan_indikator'] ?? 0);
    $muUnitLengkap = (int) ($muKpi['unit_lengkap_isi'] ?? 0);
    $muUnitBelumLengkap = (int) ($muKpi['unit_belum_lengkap'] ?? 0);
    $muSiapValidasi = (int) ($muKpi['total_siap_validasi'] ?? 0);
    $muTotalTanggungan = (int) ($muKpi['total_tanggungan'] ?? $totalPendingTasks);

    $muTanggunganLabelParts = [];
    if (!empty($tanggungan['ikp']['pending'])) {
        $muTanggunganLabelParts[] = 'IKP';
    }
    if (!empty($tanggungan['audit_spi']['pending'])) {
        $muTanggunganLabelParts[] = 'Audit SPI';
    }
    if (!empty($tanggungan['pdsa']['pending'])) {
        $muTanggunganLabelParts[] = 'PDSA';
    }
    if (!empty($tanggungan['manajemen_risiko']['pending'])) {
        $muTanggunganLabelParts[] = 'Risiko';
    }
    $muTanggunganBreakdown = implode(' · ', $muTanggunganLabelParts);

    $muKpiCards = [];
    if ($hasMultiUnits) {
        $muKpiCards[] = [
            'label' => 'Kepatuhan Pengisian Unit',
            'icon'  => 'bi-building-check',
            'ico_bg' => '#e6f4f3',
            'ico_color' => '#007774',
            'value' => "{$muUnitLengkap} / {$muUnitDenganInd} Unit",
            'sub'   => $muUnitDenganInd === 0
                ? 'Belum ada indikator aktif'
                : ($muUnitBelumLengkap > 0
                    ? "{$muUnitBelumLengkap} unit belum lengkap diisi"
                    : 'Semua unit sudah mengisi'),
            'sub_tone' => $muUnitDenganInd === 0 ? 'muted' : ($muUnitBelumLengkap > 0 ? 'warn' : 'ok'),
        ];

        if ($canValidasi) {
            if ($muSiapValidasi > 0) {
                $valSub = "{$muSiapValidasi} siap divalidasi sekarang";
                $valTone = 'warn';
            } elseif ($totalIndikator === 0) {
                $valSub = 'Belum ada indikator aktif';
                $valTone = 'muted';
            } elseif ($validasiDoneVal >= $totalIndikator) {
                $valSub = 'Semua indikator tervalidasi';
                $valTone = 'ok';
            } elseif ($pengisianDoneVal === 0) {
                $valSub = 'Menunggu pengisian unit';
                $valTone = 'muted';
            } else {
                $valSub = 'Menunggu pengisian lanjutan';
                $valTone = 'muted';
            }

            $muKpiCards[] = [
                'label' => 'Validasi Indikator',
                'icon'  => 'bi-patch-check',
                'ico_bg' => '#fef3c7',
                'ico_color' => '#b45309',
                'value' => "{$validasiDoneVal} / {$totalIndikator}",
                'sub'   => $valSub,
                'sub_tone' => $valTone,
            ];
        }

        if ($canAnalisa) {
            $sisaAnalisa = max(0, $totalIndikator - $analisaDoneVal);
            $muKpiCards[] = [
                'label' => 'Analisa & RTL',
                'icon'  => 'bi-journal-check',
                'ico_bg' => '#e0f2fe',
                'ico_color' => '#0369a1',
                'value' => "{$analisaDoneVal} / {$totalIndikator}",
                'sub'   => $totalIndikator === 0
                    ? 'Belum ada indikator aktif'
                    : ($sisaAnalisa === 0 ? 'Lengkap bulan ini' : "{$sisaAnalisa} indikator belum dianalisa"),
                'sub_tone' => $totalIndikator === 0 ? 'muted' : ($sisaAnalisa === 0 ? 'ok' : 'muted'),
            ];
        }

        if (!empty($tanggungan)) {
            $muKpiCards[] = [
                'label' => 'Tanggungan Lintas Unit',
                'icon'  => 'bi-inbox',
                'ico_bg' => $muTotalTanggungan > 0 ? '#fee2e2' : '#ecfdf5',
                'ico_color' => $muTotalTanggungan > 0 ? '#b91c1c' : '#047857',
                'value' => $muTotalTanggungan > 0 ? "{$muTotalTanggungan} Tugas Aktif" : 'Semua Aman',
                'sub'   => $muTotalTanggungan > 0
                    ? ($muTanggunganBreakdown ?: 'Memerlukan tindak lanjut')
                    : 'Tidak ada penugasan tertunda',
                'sub_tone' => $muTotalTanggungan > 0 ? 'danger' : 'ok',
            ];
        }
    }

    $muCountAll = count($byUnit);
    $muCountBelumIsi = count(array_filter($byUnit, fn ($u) => in_array($u['pengisian_status'] ?? '', ['belum', 'sebagian'], true)));
    $muCountSiapVal = count(array_filter($byUnit, fn ($u) => (int) ($u['siap_validasi'] ?? 0) > 0));
    $muCountTanggungan = count(array_filter($byUnit, fn ($u) => (int) ($u['total_tanggungan'] ?? 0) > 0));
@endphp

@section('title', $isManagerQuadrant ? ($hasMultiUnits ? 'Dashboard Unit Binaan' : 'Dashboard Unit') : 'Dashboard Unit')
@section('subtitle', $ud['subtitle'] ?? 'Ringkasan capaian mutu & tugas unit kerja')
@section('subtitle_title', $ud['subtitle_full'] ?? ($ud['subtitle'] ?? ''))
@section('header_title_extra')
    <span class="du-pill du-pill-periode">
        <i class="bi bi-calendar2-week"></i>
        @if($isManagerQuadrant)
            {{ $periodeNama }} · {{ $triwulanLabel }}
        @else
            {{ $periodeNama }} &bull; {{ $triwulanLabel }}
        @endif
    </span>
    @if($isNonAktif)
        <span class="du-pill du-pill-closed">
            <i class="bi bi-lock-fill"></i>
            Periode {{ $tahunLabel }} Non-Aktif
        </span>
    @elseif($isClosed)
        <span class="du-pill du-pill-closed">
            <i class="bi bi-lock-fill"></i>
            {{ $bulanLabel }} {{ $tahunLabel }} Di-Closing
        </span>
    @endif
@endsection

@push('css')
<style>
    /* Strip Status Periode & Closing Ringkas */
    .du-strip {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        padding: 0.55rem 0.95rem;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        margin-bottom: 1rem;
    }
    .du-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.28rem 0.72rem;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 600;
        line-height: 1.25;
    }
    .du-pill-periode {
        background: #e6f4f3;
        color: #005c5a;
        border: 1px solid #b5e0dd;
    }
    .du-pill-open {
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
    }
    .du-pill-closed {
        background: #fef2f2;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }

    /* Panel Utama 2 Kolom Action Center */
    .du-panel {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        height: 100%;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    .du-panel-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.65rem;
        padding: 0.95rem 1.15rem;
        border-bottom: 1px solid #edf2f7;
    }
    .du-panel-title {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        font-size: 0.95rem;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
    }
    .du-panel-icon {
        width: 32px;
        height: 32px;
        border-radius: 9px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        flex-shrink: 0;
    }
    .du-panel-body {
        padding: 0.85rem 1.1rem 1.05rem;
        flex: 1 1 auto;
        display: flex;
        flex-direction: column;
        gap: 0.65rem;
    }

    /* Baris Checklist Kewajiban Bulanan (Kolom Kiri) */
    .du-check-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.85rem;
        padding: 0.8rem 0.9rem;
        border-radius: 11px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .du-check-row.is-pending {
        border-color: #cbd5e1;
        background: #ffffff;
    }
    .du-check-row.is-complete {
        border-color: #bbf7d0;
        background: #f7fef9;
    }
    .du-check-row:hover {
        border-color: #007774;
        box-shadow: 0 3px 10px rgba(0, 119, 116, 0.06);
    }
    .du-step-badge {
        width: 26px;
        height: 26px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.76rem;
        font-weight: 800;
        flex-shrink: 0;
        line-height: 1;
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #cbd5e1;
    }
    .du-step-badge.is-primary-step {
        background: #e6f4f3;
        color: #007774;
        border-color: #99f6e4;
    }
    .du-step-badge.is-complete {
        background: #059669;
        color: #ffffff;
        border-color: #059669;
        font-size: 0.85rem;
    }
    .du-progress-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        padding: 0.2rem 0.62rem;
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 700;
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #cbd5e1;
        font-variant-numeric: tabular-nums;
    }
    .du-progress-pill.is-all-done {
        background: #ecfdf5;
        color: #047857;
        border-color: #a7f3d0;
    }
    .du-cta-link {
        font-size: 0.78rem;
        font-weight: 700;
        color: #007774;
        text-decoration: none;
        white-space: nowrap;
        display: inline-flex;
        align-items: center;
        gap: 0.2rem;
    }
    .du-cta-link:hover {
        color: #005c5a;
        text-decoration: underline;
    }

    .du-check-main {
        flex: 1 1 auto;
        min-width: 0;
    }
    .du-check-top {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 0.5rem;
        flex-wrap: wrap;
        margin-bottom: 0.35rem;
    }
    .du-check-name {
        font-size: 0.88rem;
        font-weight: 700;
        color: #0f172a;
    }
    .du-check-ratio {
        font-size: 0.78rem;
        font-weight: 700;
        color: #334155;
        font-variant-numeric: tabular-nums;
    }
    .du-progress-track {
        width: 100%;
        height: 6px;
        border-radius: 999px;
        background: #e2e8f0;
        overflow: hidden;
        margin-bottom: 0.35rem;
    }
    .du-progress-fill {
        height: 100%;
        border-radius: 999px;
    }
    .du-check-sub {
        font-size: 0.75rem;
        color: #64748b;
    }
    .du-check-sub.is-pending {
        color: #475569;
        font-weight: 600;
    }
    .du-check-sub.is-complete {
        color: #047857;
        font-weight: 600;
    }
    .du-btn-act {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.25rem;
        min-width: 152px;
        padding: 0.38rem 0.75rem;
        border-radius: 8px;
        font-size: 0.78rem;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
        flex-shrink: 0;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }
    .du-btn-act.is-primary {
        background: #007774;
        border: 1px solid #007774;
        color: #ffffff;
    }
    .du-btn-act.is-primary:hover {
        background: #005f5c;
        border-color: #005f5c;
        color: #ffffff;
    }
    .du-btn-act.is-outline-teal {
        background: #f0fdfa;
        border: 1px solid #99f6e4;
        color: #007774;
    }
    .du-btn-act.is-outline-teal:hover {
        background: #ccfbf1;
        border-color: #5eead4;
        color: #005f5c;
    }
    .du-btn-act.is-secondary {
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        color: #334155;
    }
    .du-btn-act.is-secondary:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
        color: #0f172a;
    }

    /* Pratinjau Status Indikator Bulan Ini (Grid 2 Kolom di Kartu Bawah Single-Unit) */
    .du-ind-preview {
        margin-top: 0.85rem;
        padding-top: 0.85rem;
        border-top: 1px dashed #e2e8f0;
    }
    .du-ind-preview-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        margin-bottom: 0.55rem;
    }
    .du-ind-preview-title {
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: #64748b;
    }
    .du-ind-preview-list {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.45rem 0.65rem;
    }
    @media (max-width: 767.98px) {
        .du-ind-preview-list {
            grid-template-columns: 1fr;
        }
    }
    .du-ind-preview-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        padding: 0.34rem 0.55rem;
        border-radius: 8px;
        background: #f8fafc;
        border: 1px solid #eef2f6;
        font-size: 0.76rem;
    }
    .du-ind-preview-name {
        color: #1e293b;
        font-weight: 600;
        min-width: 0;
    }
    .du-ind-unit-tag {
        font-size: 0.66rem;
        font-weight: 600;
        color: #475569;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 999px;
        padding: 0.05rem 0.42rem;
        flex-shrink: 0;
    }
    .du-ind-status-pill {
        font-size: 0.68rem;
        font-weight: 700;
        padding: 0.12rem 0.5rem;
        border-radius: 999px;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .du-ind-status-pill.is-filled {
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
    }
    .du-ind-status-pill.is-unfilled {
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #cbd5e1;
    }

    /* Baris Inbox Penugasan & Tindak Lanjut (Kolom Kanan) */
    .du-inbox-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.78rem 0.9rem;
        border-radius: 11px;
        border: 1px solid #fcd34d;
        background: #fffbeb;
        text-decoration: none;
        color: inherit;
        cursor: pointer;
        transition: border-color 0.16s ease, background-color 0.16s ease, transform 0.16s ease, box-shadow 0.16s ease;
    }
    .du-inbox-row:hover {
        border-color: #d97706;
        background: #fef3c7;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(217, 119, 6, 0.12);
        color: inherit;
    }
    .du-inbox-row.is-aman {
        padding: 0.6rem 0.85rem;
        border-color: #e2e8f0;
        background: #f8fafc;
    }
    .du-inbox-row.is-aman:hover {
        border-color: #007774;
        background: #ffffff;
        box-shadow: 0 3px 10px rgba(0, 119, 116, 0.08);
    }
    .du-inbox-ico {
        width: 36px;
        height: 36px;
        border-radius: 9px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
        background: #fde68a;
        color: #92400e;
    }
    .du-inbox-row.is-aman .du-inbox-ico {
        width: 32px;
        height: 32px;
        font-size: 0.9rem;
        background: #e2e8f0;
        color: #475569;
    }
    .du-inbox-title-wrap {
        display: flex;
        align-items: center;
        gap: 0.45rem;
        flex-wrap: wrap;
    }
    .du-inbox-title {
        font-size: 0.86rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.25;
    }
    .du-cadence-tag {
        display: inline-flex;
        align-items: center;
        padding: 0.1rem 0.48rem;
        border-radius: 999px;
        font-size: 0.68rem;
        font-weight: 700;
        background: #fef3c7;
        color: #92400e;
        border: 1px solid #fcd34d;
        white-space: nowrap;
    }
    .du-inbox-row.is-aman .du-cadence-tag {
        background: #eef2f6;
        color: #475569;
        border-color: #cbd5e1;
        font-weight: 600;
    }
    .du-inbox-sub {
        font-size: 0.74rem;
        color: #92400e;
        font-weight: 500;
        margin-top: 0.15rem;
    }
    .du-inbox-row.is-aman .du-inbox-sub {
        color: #64748b;
        font-weight: 400;
    }
    .du-inbox-right {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        flex-shrink: 0;
    }
    .du-badge-warn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 28px;
        padding: 0.2rem 0.55rem;
        border-radius: 999px;
        font-size: 0.76rem;
        font-weight: 700;
        background: #d97706;
        color: #ffffff;
    }
    .du-badge-ok {
        display: inline-flex;
        align-items: center;
        gap: 0.2rem;
        padding: 0.18rem 0.55rem;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 600;
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
    }
    .du-badge-neutral {
        display: inline-flex;
        align-items: center;
        gap: 0.2rem;
        padding: 0.18rem 0.55rem;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 600;
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #cbd5e1;
        white-space: nowrap;
    }
    .du-chevron {
        font-size: 0.88rem;
        color: #b45309;
        transition: transform 0.16s ease, color 0.16s ease;
    }
    .du-inbox-row.is-aman .du-chevron {
        color: #94a3b8;
    }
    .du-inbox-row:hover .du-chevron {
        transform: translateX(3px);
        color: #92400e;
    }
    .du-inbox-row.is-aman:hover .du-chevron {
        color: #007774;
    }
    .du-divider {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        margin: 0.2rem 0;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #94a3b8;
    }
    .du-divider::before,
    .du-divider::after {
        content: "";
        flex: 1;
        height: 1px;
        background: #e2e8f0;
    }

    /* Strip Bawah Ringkas: Ringkasan Indikator Unit */
    .du-footer-strip {
        margin-top: 1rem;
        padding: 0.95rem 1.15rem;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
    }
    .du-footer-top {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.85rem;
    }

    /* ============================================================
       MULTI-UNIT COMMAND VIEW (Manager / User dengan >1 Unit)
       ============================================================ */
    .mu-kpi-grid {
        display: grid;
        grid-template-columns: repeat(var(--mu-kpi-cols, 4), minmax(0, 1fr));
        gap: 0.85rem;
        margin-bottom: 1rem;
    }
    @media (max-width: 991.98px) {
        .mu-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 575.98px) {
        .mu-kpi-grid {
            grid-template-columns: 1fr;
        }
    }
    .mu-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 0.95rem 1.05rem;
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
    }
    .mu-kpi-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }
    .mu-kpi-label {
        font-size: 0.78rem;
        font-weight: 700;
        color: #475569;
    }
    .mu-kpi-ico {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.92rem;
        flex-shrink: 0;
    }
    .mu-kpi-val {
        font-size: 1.32rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
        font-variant-numeric: tabular-nums;
    }
    .mu-kpi-sub {
        font-size: 0.75rem;
        font-weight: 600;
        line-height: 1.35;
    }
    .mu-kpi-sub.is-ok { color: #047857; }
    .mu-kpi-sub.is-warn { color: #b45309; }
    .mu-kpi-sub.is-danger { color: #b91c1c; }
    .mu-kpi-sub.is-muted { color: #64748b; font-weight: 500; }

    .mu-filter-pills {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.4rem;
    }
    .mu-filter-btn {
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        font-size: 0.75rem;
        font-weight: 700;
        padding: 0.28rem 0.68rem;
        border-radius: 999px;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }
    .mu-filter-btn:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
        color: #0f172a;
    }
    .mu-filter-btn.is-active {
        background: #007774;
        border-color: #007774;
        color: #ffffff;
    }

    .mu-table {
        width: 100%;
        margin-bottom: 0;
        border-collapse: separate;
        border-spacing: 0;
    }
    .mu-table thead th {
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #475569;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 0.72rem 0.9rem;
        white-space: nowrap;
    }
    .mu-table tbody td {
        padding: 0.78rem 0.9rem;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        font-size: 0.84rem;
        color: #1e293b;
    }
    .mu-table tbody tr:last-child td {
        border-bottom: 0;
    }
    .mu-table tbody tr:hover td {
        background: #f8fafc;
    }
    .mu-unit-name {
        font-weight: 700;
        color: #0f172a;
        line-height: 1.3;
    }
    .mu-unit-meta {
        font-size: 0.73rem;
        color: #64748b;
        margin-top: 2px;
    }
    .mu-peng-wrap {
        min-width: 145px;
    }
    .mu-peng-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.45rem;
        margin-bottom: 5px;
    }
    .mu-ratio {
        font-weight: 700;
        color: #0f172a;
        font-variant-numeric: tabular-nums;
        font-size: 0.82rem;
    }
    .mu-mini-bar {
        width: 100%;
        height: 5px;
        border-radius: 999px;
        background: #e2e8f0;
        overflow: hidden;
    }
    .mu-mini-fill {
        height: 100%;
        border-radius: 999px;
    }
    .mu-st-pill {
        display: inline-flex;
        align-items: center;
        padding: 0.12rem 0.48rem;
        border-radius: 999px;
        font-size: 0.68rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .mu-st-pill.is-belum {
        background: #fef2f2;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }
    .mu-st-pill.is-sebagian {
        background: #fffbeb;
        color: #b45309;
        border: 1px solid #fde68a;
    }
    .mu-st-pill.is-lengkap {
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
    }
    .mu-st-pill.is-kosong {
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #cbd5e1;
    }
    .mu-siap-pill {
        display: inline-flex;
        align-items: center;
        padding: 0.1rem 0.44rem;
        border-radius: 999px;
        font-size: 0.68rem;
        font-weight: 700;
        background: #fffbeb;
        color: #b45309;
        border: 1px solid #fcd34d;
        white-space: nowrap;
    }
    .mu-task-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 0.3rem;
    }
    .mu-task-chip {
        display: inline-flex;
        align-items: center;
        padding: 0.14rem 0.5rem;
        border-radius: 999px;
        font-size: 0.7rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .mu-task-chip.is-danger {
        background: #fef2f2;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }
    .mu-task-chip.is-warn {
        background: #fffbeb;
        color: #b45309;
        border: 1px solid #fde68a;
    }
    .mu-btn-row {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.25rem;
        padding: 0.34rem 0.72rem;
        border-radius: 8px;
        font-size: 0.76rem;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }
    .mu-btn-row.is-primary {
        background: #007774;
        border: 1px solid #007774;
        color: #ffffff;
    }
    .mu-btn-row.is-primary:hover {
        background: #005f5c;
        border-color: #005f5c;
        color: #ffffff;
    }
    .mu-btn-row.is-outline {
        background: #f0fdfa;
        border: 1px solid #99f6e4;
        color: #007774;
    }
    .mu-btn-row.is-outline:hover {
        background: #ccfbf1;
        border-color: #5eead4;
        color: #005f5c;
    }
    .mu-btn-row.is-secondary {
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        color: #334155;
    }
    .mu-btn-row.is-secondary:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
        color: #0f172a;
    }
    [data-bs-theme="dark"] .mu-kpi-card {
        background: #1e293b;
        border-color: #334155;
    }
    [data-bs-theme="dark"] .mu-kpi-val,
    [data-bs-theme="dark"] .mu-unit-name,
    [data-bs-theme="dark"] .mu-ratio {
        color: #f1f5f9;
    }
    [data-bs-theme="dark"] .mu-kpi-label,
    [data-bs-theme="dark"] .mu-unit-meta {
        color: #94a3b8;
    }
    [data-bs-theme="dark"] .mu-table thead th {
        background: #172033;
        color: #94a3b8;
        border-bottom-color: #334155;
    }
    [data-bs-theme="dark"] .mu-table tbody td {
        border-bottom-color: #334155;
        color: #e2e8f0;
    }
    [data-bs-theme="dark"] .mu-table tbody tr:hover td {
        background: #243045;
    }
    [data-bs-theme="dark"] .mu-mini-bar {
        background: #334155;
    }
    [data-bs-theme="dark"] .mu-filter-btn {
        background: #273449;
        border-color: #475569;
        color: #e2e8f0;
    }
    [data-bs-theme="dark"] .mu-filter-btn.is-active {
        background: #007774;
        border-color: #007774;
        color: #ffffff;
    }
    .du-summary-left {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        min-width: 0;
    }
    .du-summary-ico {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: #e6f4f3;
        color: #007774;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }
    .du-summary-title {
        font-size: 0.9rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.25;
    }
    .du-summary-sub {
        font-size: 0.78rem;
        color: #64748b;
        margin-top: 0.12rem;
    }
    .du-summary-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.55rem;
    }
    .du-btn-grafik {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.48rem 0.95rem;
        border-radius: 9px;
        font-size: 0.82rem;
        font-weight: 700;
        background: #007774;
        color: #ffffff;
        border: 1px solid #007774;
        text-decoration: none;
        transition: background-color 0.15s ease, transform 0.15s ease;
    }
    .du-btn-grafik:hover {
        background: #005f5c;
        border-color: #005f5c;
        color: #ffffff;
        transform: translateY(-1px);
    }
    .du-btn-profil {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.48rem 0.85rem;
        border-radius: 9px;
        font-size: 0.8rem;
        font-weight: 600;
        background: #f8fafc;
        color: #334155;
        border: 1px solid #cbd5e1;
        text-decoration: none;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }
    .du-btn-profil:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
        color: #0f172a;
    }
    .du-btn-lapor-ikp {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.38rem 0.8rem;
        border-radius: 8px;
        font-size: 0.78rem;
        font-weight: 700;
        background: #007774;
        color: #ffffff;
        border: 1px solid #007774;
        text-decoration: none;
        white-space: nowrap;
        flex-shrink: 0;
        transition: background-color 0.15s ease, transform 0.15s ease;
    }
    .du-btn-lapor-ikp:hover {
        background: #005f5c;
        border-color: #005f5c;
        color: #ffffff;
        transform: translateY(-1px);
    }
    .du-ikp-quick-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.65rem;
        padding: 0.7rem 1.15rem;
        background: #f8fafc;
        border-top: 1px solid #eef2f6;
        border-bottom-left-radius: 14px;
        border-bottom-right-radius: 14px;
    }
    .du-ikp-quick-text {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.78rem;
        color: #475569;
        line-height: 1.3;
    }
    .du-ikp-quick-text strong {
        color: #1e293b;
        font-weight: 700;
    }
    [data-bs-theme="dark"] .du-ikp-quick-bar {
        background: #172033;
        border-top-color: #334155;
    }
    [data-bs-theme="dark"] .du-ikp-quick-text {
        color: #94a3b8;
    }
    [data-bs-theme="dark"] .du-ikp-quick-text strong {
        color: #f1f5f9;
    }

    /* Dark Mode Overrides */
    [data-bs-theme="dark"] .du-strip,
    [data-bs-theme="dark"] .du-panel,
    [data-bs-theme="dark"] .du-footer-strip,
    [data-bs-theme="dark"] .du-check-row,
    [data-bs-theme="dark"] .du-inbox-row.is-aman {
        background: #1e293b;
        border-color: #334155;
    }
    [data-bs-theme="dark"] .du-panel-head {
        border-bottom-color: #334155;
    }
    [data-bs-theme="dark"] .du-check-row.is-pending {
        background: #1e293b;
        border-color: #475569;
    }
    [data-bs-theme="dark"] .du-inbox-row {
        background: #2b2618;
        border-color: #92400e;
    }
    [data-bs-theme="dark"] .du-check-row.is-complete {
        background: #132a24;
        border-color: #065f46;
    }
    [data-bs-theme="dark"] .du-panel-title,
    [data-bs-theme="dark"] .du-check-name,
    [data-bs-theme="dark"] .du-inbox-title,
    [data-bs-theme="dark"] .du-summary-title {
        color: #f1f5f9;
    }
    [data-bs-theme="dark"] .du-check-ratio,
    [data-bs-theme="dark"] .du-check-sub,
    [data-bs-theme="dark"] .du-summary-sub,
    [data-bs-theme="dark"] .du-inbox-row.is-aman .du-inbox-sub {
        color: #94a3b8;
    }
    [data-bs-theme="dark"] .du-check-sub.is-pending {
        color: #cbd5e1;
    }
    [data-bs-theme="dark"] .du-inbox-sub {
        color: #fbbf24;
    }
    [data-bs-theme="dark"] .du-check-sub.is-complete {
        color: #34d399;
    }
    [data-bs-theme="dark"] .du-progress-track {
        background: #334155;
    }
    [data-bs-theme="dark"] .du-btn-act.is-secondary,
    [data-bs-theme="dark"] .du-btn-profil {
        background: #273449;
        border-color: #475569;
        color: #e2e8f0;
    }
    [data-bs-theme="dark"] .du-divider::before,
    [data-bs-theme="dark"] .du-divider::after {
        background: #334155;
    }
</style>
@endpush

@section('content')
    @if($isManagerQuadrant)
        @include('admin.partials._dashboard-manager-quadrant')
    @elseif($hasMultiUnits)
        {{-- ============================================================
             MODE MULTI-UNIT: Pantauan Lintas Unit Binaan (Manager / Multi-Unit)
             ============================================================ --}}

        {{-- Baris 1: 4 Kartu KPI Ringkas (menyesuaikan izin user) --}}
        <div class="mu-kpi-grid" style="--mu-kpi-cols: {{ max(1, count($muKpiCards)) }};">
            @foreach($muKpiCards as $card)
                <div class="mu-kpi-card">
                    <div class="mu-kpi-top">
                        <span class="mu-kpi-label">{{ $card['label'] }}</span>
                        <span class="mu-kpi-ico" style="background: {{ $card['ico_bg'] }}; color: {{ $card['ico_color'] }};">
                            <i class="bi {{ $card['icon'] }}"></i>
                        </span>
                    </div>
                    <div class="mu-kpi-val">{{ $card['value'] }}</div>
                    <div class="mu-kpi-sub is-{{ $card['sub_tone'] }}">{{ $card['sub'] }}</div>
                </div>
            @endforeach
        </div>

        {{-- Baris 2: Kartu Utama "Pantauan Progres per Unit Binaan" --}}
        <div class="du-panel">
            <div class="du-panel-head flex-wrap">
                <div>
                    <h5 class="du-panel-title">
                        <span class="du-panel-icon" style="background: #e6f4f3; color: #007774;">
                            <i class="bi bi-buildings"></i>
                        </span>
                        <span>Pantauan Progres per Unit Binaan</span>
                    </h5>
                    <div class="text-muted small mt-1" style="font-size: 0.76rem; padding-left: 41px;">
                        Urut dari unit yang paling perlu dihimbau untuk bulan {{ $bulanLabel }}
                    </div>
                </div>

                <div class="mu-filter-pills" id="muUnitFilterBar" role="group" aria-label="Filter Unit Binaan">
                    <button type="button" class="mu-filter-btn is-active" data-mu-filter="all">
                        Semua ({{ $muCountAll }})
                    </button>
                    <button type="button" class="mu-filter-btn" data-mu-filter="belum_isi">
                        Belum Isi ({{ $muCountBelumIsi }})
                    </button>
                    @if($canValidasi)
                        <button type="button" class="mu-filter-btn" data-mu-filter="siap_validasi">
                            Siap Validasi ({{ $muCountSiapVal }})
                        </button>
                    @endif
                    @if(!empty($tanggungan))
                        <button type="button" class="mu-filter-btn" data-mu-filter="tanggungan">
                            Ada Tanggungan ({{ $muCountTanggungan }})
                        </button>
                    @endif
                </div>
            </div>

            <div class="table-responsive">
                <table class="mu-table" id="muUnitMonitorTable">
                    <thead>
                        <tr>
                            <th>Unit Binaan</th>
                            <th>Pengisian</th>
                            @if($canValidasi)
                                <th>Validasi</th>
                            @endif
                            @if($canAnalisa)
                                <th>Analisa</th>
                            @endif
                            @if($canSpmCol)
                                <th>SPM</th>
                            @endif
                            @if(!empty($tanggungan))
                                <th>Tanggungan</th>
                            @endif
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($byUnit as $uRow)
                            @php
                                $uIndTot = (int) ($uRow['indikator_total'] ?? 0);
                                $uPengDone = (int) ($uRow['pengisian_done'] ?? 0);
                                $uPengPct = $uRow['pengisian_pct'];
                                $uPengStatus = (string) ($uRow['pengisian_status'] ?? 'kosong');
                                $uValDone = (int) ($uRow['validasi_done'] ?? 0);
                                $uSiapVal = (int) ($uRow['siap_validasi'] ?? 0);
                                $uAnaDone = (int) ($uRow['analisa_done'] ?? 0);
                                $uSpmTot = (int) ($uRow['spm_total'] ?? 0);
                                $uSpmDone = (int) ($uRow['spm_done'] ?? 0);
                                $uPdsaPen = (int) ($uRow['pdsa_pending'] ?? 0);
                                $uIkpPen = (int) ($uRow['ikp_pending'] ?? 0);
                                $uRisTot = (int) ($uRow['risiko_total'] ?? 0);
                                $uRisPen = (int) ($uRow['risiko_pending'] ?? 0);
                                $uSpiPen = (int) ($uRow['spi_pending'] ?? 0);
                                $uTotTang = (int) ($uRow['total_tanggungan'] ?? 0);
                                $uUrls = $uRow['urls'] ?? [];

                                $isBelumIsiRow = in_array($uPengStatus, ['belum', 'sebagian'], true);
                                $statusBadgeMap = [
                                    'belum'    => ['label' => 'Belum Isi', 'cls' => 'is-belum', 'bar' => '#dc2626'],
                                    'sebagian' => ['label' => 'Sebagian',  'cls' => 'is-sebagian', 'bar' => '#d97706'],
                                    'lengkap'  => ['label' => 'Lengkap',   'cls' => 'is-lengkap', 'bar' => '#059669'],
                                    'kosong'   => ['label' => 'Tidak Ada', 'cls' => 'is-kosong', 'bar' => '#94a3b8'],
                                ];
                                $stInfo = $statusBadgeMap[$uPengStatus] ?? $statusBadgeMap['kosong'];

                                if ($canValidasi && $uSiapVal > 0) {
                                    $rowActionUrl = $uUrls['validasi'] ?? '#';
                                    $rowActionLabel = 'Validasi';
                                    $rowActionClass = 'is-primary';
                                } elseif ($canPengisian && $isBelumIsiRow) {
                                    $rowActionUrl = $uUrls['pengisian'] ?? '#';
                                    $rowActionLabel = 'Lihat Pengisian';
                                    $rowActionClass = 'is-outline';
                                } else {
                                    $rowActionUrl = $canGrafik
                                        ? ($uUrls['grafik'] ?? '#')
                                        : ($canPengisian
                                            ? ($uUrls['pengisian'] ?? '#')
                                            : ($canKamus ? route('kamus-indikator.index', ['unit_id' => $uRow['unit_id']]) : '#'));
                                    $rowActionLabel = 'Detail';
                                    $rowActionClass = 'is-secondary';
                                }
                            @endphp
                            <tr class="mu-unit-row"
                                data-belum-isi="{{ $isBelumIsiRow ? '1' : '0' }}"
                                data-siap-validasi="{{ $uSiapVal > 0 ? '1' : '0' }}"
                                data-tanggungan="{{ $uTotTang > 0 ? '1' : '0' }}">
                                <td>
                                    <div class="mu-unit-name">{{ $uRow['nama_unit'] }}</div>
                                    <div class="mu-unit-meta">
                                        {{ $uIndTot }} indikator{{ $uSpmTot > 0 ? " · {$uSpmTot} SPM" : '' }}
                                    </div>
                                </td>

                                <td>
                                    <div class="mu-peng-wrap">
                                        <div class="mu-peng-top">
                                            <span class="mu-ratio">
                                                {{ $uIndTot > 0 ? "{$uPengDone}/{$uIndTot}" : '—' }}
                                            </span>
                                            <span class="mu-st-pill {{ $stInfo['cls'] }}">
                                                {{ $stInfo['label'] }}
                                            </span>
                                        </div>
                                        @if($uIndTot > 0)
                                            <div class="mu-mini-bar">
                                                <div class="mu-mini-fill" style="width: {{ min(100, max(0, (int) $uPengPct)) }}%; background: {{ $stInfo['bar'] }};"></div>
                                            </div>
                                        @endif
                                    </div>
                                </td>

                                @if($canValidasi)
                                    <td>
                                        @if($uIndTot > 0)
                                            <div class="d-inline-flex align-items-center gap-1 flex-wrap">
                                                <span class="mu-ratio">{{ $uValDone }}/{{ $uIndTot }}</span>
                                                @if($uSiapVal > 0)
                                                    <span class="mu-siap-pill">{{ $uSiapVal }} siap</span>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                @endif

                                @if($canAnalisa)
                                    <td>
                                        @if($uIndTot > 0)
                                            <span class="mu-ratio">{{ $uAnaDone }}/{{ $uIndTot }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                @endif

                                @if($canSpmCol)
                                    <td>
                                        @if($uSpmTot > 0)
                                            <a href="{{ $uUrls['spm'] ?? '#' }}" class="mu-ratio text-decoration-none" title="Buka SPM {{ $uRow['nama_unit'] }}">
                                                {{ $uSpmDone }}/{{ $uSpmTot }}
                                            </a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                @endif

                                @if(!empty($tanggungan))
                                    <td>
                                        @if($uTotTang > 0)
                                            <div class="mu-task-chips">
                                                @if($uIkpPen > 0)
                                                    <span class="mu-task-chip is-danger">IKP {{ $uIkpPen }}</span>
                                                @endif
                                                @if($uSpiPen > 0)
                                                    <span class="mu-task-chip is-danger">SPI {{ $uSpiPen }}</span>
                                                @endif
                                                @if($uPdsaPen > 0)
                                                    <span class="mu-task-chip is-warn">PDSA {{ $uPdsaPen }}</span>
                                                @endif
                                                @if($uRisPen > 0)
                                                    <span class="mu-task-chip is-warn">Risiko {{ $uRisPen }}</span>
                                                @endif
                                            </div>
                                        @elseif($canRisikoPerm && $uRisTot === 0)
                                            <span class="du-badge-neutral">Risiko belum ada</span>
                                        @else
                                            <span class="du-badge-ok"><i class="bi bi-check2"></i> Aman</span>
                                        @endif
                                    </td>
                                @endif

                                <td class="text-end">
                                    <a href="{{ $rowActionUrl }}" class="mu-btn-row {{ $rowActionClass }}">
                                        <span>{{ $rowActionLabel }}</span>
                                        <i class="bi bi-arrow-right-short"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                        <tr id="muFilterEmptyRow" class="d-none">
                            <td colspan="7" class="text-center py-4 text-muted small">
                                Tidak ada unit binaan yang cocok dengan filter ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Baris 3: Strip Bawah Kompak --}}
        <div class="du-footer-strip">
            <div class="du-footer-top">
                <div class="du-summary-left">
                    <div class="du-summary-ico">
                        <i class="bi bi-bar-chart-line"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="du-summary-title">
                            Ringkasan Indikator &mdash; {{ $totalIndikator }} Indikator Aktif{{ $spmTotal > 0 ? " · {$spmTotal} SPM" : '' }}
                        </div>
                        <div class="du-summary-sub">
                            <span>{{ $kategoriRingkas }}</span>
                            @if($canLaporIkp)
                                <span class="ms-2 text-muted">· Ada insiden? Laporkan maks. 2&times;24 jam.</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="du-summary-actions">
                    @if($canLaporIkp)
                        <a href="{{ route('ikp.create') }}" class="du-btn-lapor-ikp">
                            <i class="bi bi-plus-lg"></i>
                            <span>Buat Laporan IKP</span>
                        </a>
                    @endif
                    @if($canKamus)
                        <a href="{{ route('kamus-indikator.index') }}" class="du-btn-profil">
                            <i class="bi bi-journal-text"></i>
                            <span>Profil Indikator</span>
                        </a>
                    @endif
                    @if($canGrafik)
                        <a href="{{ route('dashboard.indikator-mutu') }}" class="du-btn-grafik">
                            <i class="bi bi-graph-up"></i>
                            <span>Lihat Grafik &amp; Export PDF</span>
                            <i class="bi bi-arrow-right-short"></i>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @else
        {{-- ============================================================
             MODE SINGLE-UNIT: Action Center 2 Kolom Seimbang + Kartu Bawah
             ============================================================ --}}
        <div class="row g-3">
            {{-- KOLOM KIRI: Kewajiban Bulan [Nama Bulan] --}}
            <div class="col-12 col-lg-6">
                <div class="du-panel">
                    <div class="du-panel-head">
                        <h5 class="du-panel-title">
                            <span class="du-panel-icon" style="background: #e6f4f3; color: #007774;">
                                <i class="bi bi-clipboard2-check"></i>
                            </span>
                            <span>Pelaporan Bulan {{ $bulanLabel }}</span>
                        </h5>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            @if($visibleStagesTotal > 0)
                                <span class="du-progress-pill {{ $completedStagesCount >= $visibleStagesTotal ? 'is-all-done' : '' }}">
                                    {{ $completedStagesCount }}/{{ $visibleStagesTotal }} Selesai
                                </span>
                            @endif
                            @if($user && $user->hasPermission('grafik_indikator'))
                                <a href="{{ route('dashboard.indikator-mutu', ['tahun' => $tahunLabel]) }}" class="du-cta-link">
                                    <span>Lihat Grafik &amp; Export</span>
                                    <i class="bi bi-arrow-right"></i>
                                </a>
                            @endif
                        </div>
                    </div>
                    <div class="du-panel-body">
                        @forelse($checklistItems as $item)
                            @php
                                $rowState = $item['state'];
                                $isTopPriority = ($rowState === 'pending') && (($item['key'] ?? null) === $primaryStageKey);
                                $btnClass = $rowState === 'pending'
                                    ? ($isTopPriority ? 'is-primary' : 'is-outline-teal')
                                    : 'is-secondary';
                                $barColor = $rowState === 'complete' ? '#059669' : '#007774';
                            @endphp
                            <div class="du-check-row is-{{ $rowState }}">
                                <span class="du-step-badge {{ $rowState === 'complete' ? 'is-complete' : ($isTopPriority ? 'is-primary-step' : '') }}" aria-hidden="true">
                                    @if($rowState === 'complete')
                                        <i class="bi bi-check-lg"></i>
                                    @else
                                        {{ $loop->iteration }}
                                    @endif
                                </span>
                                <div class="du-check-main">
                                    <div class="du-check-top">
                                        <span class="du-check-name">{{ $item['title'] }}</span>
                                        <span class="du-check-ratio">{{ $item['done'] }} / {{ $item['total'] }} {{ $item['unit_text'] }}</span>
                                    </div>
                                    @if($item['pct'] !== null)
                                        <div class="du-progress-track {{ $rowState === 'pending' ? 'is-pending' : '' }}">
                                            <div class="du-progress-fill" style="width: {{ min(100, max(0, $item['pct'])) }}%; background: {{ $barColor }};"></div>
                                        </div>
                                    @endif
                                    <div class="du-check-sub is-{{ $rowState }}">
                                        @if($rowState === 'complete')
                                            <i class="bi bi-check2 me-1"></i>{{ $item['status_txt'] }}
                                        @else
                                            {{ $item['status_txt'] }}
                                        @endif
                                    </div>
                                </div>
                                <a href="{{ $item['url'] }}" class="du-btn-act {{ $btnClass }}">
                                    <span>{{ $item['cta'] }}</span>
                                    <i class="bi bi-arrow-right-short"></i>
                                </a>
                            </div>
                        @empty
                            <div class="text-center py-4 text-muted small">
                                <i class="bi bi-check2-circle fs-3 d-block mb-2 text-success opacity-75"></i>
                                Tidak ada pelaporan bulanan yang perlu diisi pada role Anda.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- KOLOM KANAN: Penugasan & Tindak Lanjut (Inbox Prioritas) --}}
            <div class="col-12 col-lg-6">
                <div class="du-panel">
                    <div class="du-panel-head">
                        <h5 class="du-panel-title">
                            <span class="du-panel-icon" style="background: #fef3c7; color: #b45309;">
                                <i class="bi bi-inbox"></i>
                            </span>
                            <span>Penugasan &amp; Tindak Lanjut</span>
                        </h5>
                        @if($totalPendingTasks > 0)
                            <span class="du-badge-warn" title="{{ $pendingCategoryCount }} kategori memerlukan aksi">
                                {{ $totalPendingTasks }} Tugas Aktif
                            </span>
                        @else
                            <span class="du-badge-ok"><i class="bi bi-check2"></i> Semua Aman</span>
                        @endif
                    </div>
                    <div class="du-panel-body">
                        @if(empty($tanggungan))
                            <div class="text-center py-4 text-muted small">
                                <i class="bi bi-check2-circle fs-3 d-block mb-2 text-success opacity-75"></i>
                                Tidak ada modul penugasan aktif untuk role Anda.
                            </div>
                        @else
                            {{-- Item yang memiliki tugas > 0 tampil paling atas --}}
                            @foreach($pendingInbox as $item)
                                <a href="{{ $item['url'] }}"
                                   class="du-inbox-row"
                                   title="Klik untuk langsung membuka daftar {{ $item['label'] }} yang perlu ditindaklanjuti">
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <div class="du-inbox-ico">
                                            <i class="bi {{ $item['icon'] }}"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="du-inbox-title-wrap">
                                                <span class="du-inbox-title">{{ $item['label'] }}</span>
                                                @if(!empty($item['cadence']))
                                                    <span class="du-cadence-tag">{{ $item['cadence'] }}</span>
                                                @endif
                                            </div>
                                            <div class="du-inbox-sub text-truncate">{{ $item['sub_warn'] }}</div>
                                        </div>
                                    </div>
                                    <div class="du-inbox-right">
                                        <span class="du-badge-warn">{{ $item['pending'] }}</span>
                                        <i class="bi bi-chevron-right du-chevron" aria-hidden="true"></i>
                                    </div>
                                </a>
                            @endforeach

                            {{-- Pemisah halus jika ada pending dan ada yang aman/kosong --}}
                            @if(!empty($pendingInbox) && !empty($amanInbox))
                                <div class="du-divider">Sudah Terpenuhi / Tidak Ada Tugas</div>
                            @endif

                            {{-- Item berstatus 0 / Aman / Belum Ada Data tampil ringkas di bawah --}}
                            @foreach($amanInbox as $item)
                                <a href="{{ $item['url'] }}"
                                   class="du-inbox-row is-aman"
                                   title="Klik untuk membuka {{ $item['label'] }}">
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <div class="du-inbox-ico">
                                            <i class="bi {{ $item['icon'] }}"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="du-inbox-title-wrap">
                                                <span class="du-inbox-title">{{ $item['label'] }}</span>
                                                @if(!empty($item['cadence']))
                                                    <span class="du-cadence-tag">{{ $item['cadence'] }}</span>
                                                @endif
                                            </div>
                                            <div class="du-inbox-sub text-truncate">{{ $item['sub_ok'] }}</div>
                                        </div>
                                    </div>
                                    <div class="du-inbox-right">
                                        @if(!empty($item['is_empty']))
                                            <span class="du-badge-neutral">Belum Ada Data</span>
                                        @else
                                            <span class="du-badge-ok"><i class="bi bi-check2"></i> Aman</span>
                                        @endif
                                        <i class="bi bi-chevron-right du-chevron" aria-hidden="true"></i>
                                    </div>
                                </a>
                            @endforeach
                        @endif
                    </div>
                    @if($canLaporIkp)
                        <div class="du-ikp-quick-bar">
                            <div class="du-ikp-quick-text">
                                <i class="bi bi-shield-exclamation text-danger" style="font-size: 0.95rem;"></i>
                                <span><strong>Ada insiden baru di unit?</strong> Laporkan maksimal 2&times;24 jam.</span>
                            </div>
                            <a href="{{ route('ikp.create') }}" class="du-btn-lapor-ikp">
                                <i class="bi bi-plus-lg"></i>
                                <span>Buat Laporan IKP</span>
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Kartu Bawah: Ringkasan Indikator Unit + Pratinjau Status Indikator Bulan Ini (Grid 2 Kolom) --}}
        <div class="du-footer-strip">
            <div class="du-footer-top">
                <div class="du-summary-left">
                    <div class="du-summary-ico">
                        <i class="bi bi-bar-chart-line"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="du-summary-title">
                            Ringkasan Indikator Unit &mdash; {{ $totalIndikator }} Indikator Aktif{{ $spmTotal > 0 ? " · {$spmTotal} SPM" : '' }}
                        </div>
                        <div class="du-summary-sub text-truncate" title="{{ $kategoriRingkas }}">
                            {{ $kategoriRingkas }}
                        </div>
                    </div>
                </div>
                <div class="du-summary-actions">
                    @if($canKamus)
                        <a href="{{ route('kamus-indikator.index') }}" class="du-btn-profil">
                            <i class="bi bi-journal-text"></i>
                            <span>Profil Indikator</span>
                        </a>
                    @endif
                    @if($canGrafik)
                        <a href="{{ route('dashboard.indikator-mutu') }}" class="du-btn-grafik">
                            <i class="bi bi-graph-up"></i>
                            <span>Lihat Grafik &amp; Export PDF</span>
                            <i class="bi bi-arrow-right-short"></i>
                        </a>
                    @endif
                </div>
            </div>

            {{-- Pratinjau Status Indikator Bulan Ini (maks. 6 item, grid 2 kolom desktop) --}}
            @if(!empty($indikatorPreview))
                <div class="du-ind-preview">
                    <div class="du-ind-preview-head">
                        <span class="du-ind-preview-title">Status Indikator Bulan Ini</span>
                        @if($indikatorPreviewTotal > count($indikatorPreview))
                            <a href="{{ $indikatorListUrl }}" class="small fw-semibold text-decoration-none" style="color: #007774; font-size: 0.74rem;">
                                +{{ $indikatorPreviewTotal - count($indikatorPreview) }} indikator lainnya &rarr;
                            </a>
                        @endif
                    </div>
                    <div class="du-ind-preview-list">
                        @foreach($indikatorPreview as $ind)
                            <div class="du-ind-preview-item">
                                <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1">
                                    <span class="du-ind-preview-name text-truncate" title="{{ $ind['nama'] }}">
                                        {{ $ind['nama'] }}
                                    </span>
                                </div>
                                @if(!empty($ind['terisi']))
                                    <span class="du-ind-status-pill is-filled">Terisi</span>
                                @else
                                    <span class="du-ind-status-pill is-unfilled">Belum Diisi</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endif
@endsection

@if(!$isManagerQuadrant && $hasMultiUnits)
    @push('js')
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const filterBar = document.getElementById('muUnitFilterBar');
        const table = document.getElementById('muUnitMonitorTable');
        const emptyRow = document.getElementById('muFilterEmptyRow');
        if (!filterBar || !table) return;

        const buttons = filterBar.querySelectorAll('.mu-filter-btn');
        const rows = table.querySelectorAll('tbody tr.mu-unit-row');

        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const mode = btn.getAttribute('data-mu-filter') || 'all';
                buttons.forEach(b => b.classList.toggle('is-active', b === btn));

                let visibleCount = 0;
                rows.forEach(function (row) {
                    let show = true;
                    if (mode === 'belum_isi') {
                        show = row.getAttribute('data-belum-isi') === '1';
                    } else if (mode === 'siap_validasi') {
                        show = row.getAttribute('data-siap-validasi') === '1';
                    } else if (mode === 'tanggungan') {
                        show = row.getAttribute('data-tanggungan') === '1';
                    }
                    row.classList.toggle('d-none', !show);
                    if (show) visibleCount++;
                });

                if (emptyRow) {
                    emptyRow.classList.toggle('d-none', visibleCount > 0);
                }
            });
        });
    });
    </script>
    @endpush
@endif
