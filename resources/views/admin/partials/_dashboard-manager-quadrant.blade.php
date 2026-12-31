@php
    $canIkp = $user && $user->hasPermission('ikp');
    $canSpiPerm = $user && $user->hasPermission('audit_spi');
    $canPdsa = $user && $user->hasPermission('pdsa');

    $belumTerisiVal = max(0, $totalIndikator - $pengisianDoneVal);
    $siapValidasiTotal = $hasMultiUnits
        ? (int) ($muKpi['total_siap_validasi'] ?? max(0, $pengisianDoneVal - $validasiDoneVal))
        : max(0, $pengisianDoneVal - $validasiDoneVal);

    $indikatorByCategory = $ud['indikator_by_category'] ?? [];
    $belumDiisiItems = array_slice(
        array_values(array_filter($indikatorPreview, fn ($ind) => empty($ind['terisi']))),
        0,
        4
    );

    // Data Q2 IKP (terisolasi khusus unitIds())
    $ikpOverview = $ud['ikp_overview'] ?? null;
    $ikpRecentList = $ud['ikp_recent_list'] ?? [];
    $pdsaActionList = $ud['pdsa_action_list'] ?? [];
    $ikpTotal = (int) ($ikpOverview['total'] ?? 0);
    $ikpJenisList = $ikpOverview['jenis_insiden'] ?? [];
    $ikpPetaItems = $ikpOverview['peta_risiko_items'] ?? [];
    $ikpPitaTotal = array_sum(array_map(fn ($it) => (int) ($it['jumlah'] ?? 0), $ikpPetaItems));
    $ikpRt = $ikpOverview['response_time'] ?? [];
    $ikpRtTepat = (int) ($ikpRt['tepat_waktu'] ?? 0);
    $ikpRtPersen = (int) ($ikpRt['persen_tepat_waktu'] ?? 0);
    $ikpRtLt24 = (int) ($ikpRt['lt_24h'] ?? 0);
    $ikpRt2448 = (int) ($ikpRt['h24_48'] ?? 0);
    $ikpRtGt48 = (int) ($ikpRt['gt_48h'] ?? 0);
    $ikpTaskPending = (int) ($tanggungan['ikp']['pending'] ?? 0);
    $ikpTaskUrl = $tanggungan['ikp']['url'] ?? route('ikp.index', ['tahun' => $tahunLabel, 'bulan' => $bulanNum]);
    $ikpIndexBaseParams = ['tahun' => $tahunLabel, 'bulan' => $bulanNum];

    // Data Q3 Manajemen Risiko & Audit SPI
    $mrOv = $ud['risiko_overview'] ?? [];
    $mrQuarter = (string) ($mrOv['quarter'] ?? ('Q' . (int) ceil(max(1, min(12, $bulanNum)) / 3)));
    $mrAktif = (int) ($mrOv['risiko_aktif'] ?? ($tanggungan['manajemen_risiko']['total'] ?? 0));
    $mrTingkatRs = (int) ($mrOv['risiko_tingkat_rs'] ?? 0);
    $mrTerpantau = (int) ($mrOv['terpantau'] ?? 0);
    $mrBelumPantau = (int) ($mrOv['belum_pantau'] ?? ($tanggungan['manajemen_risiko']['pending'] ?? 0));
    $mrPersenPantau = (int) ($mrOv['persen_pantau'] ?? 0);
    $mrKejadian = (int) ($mrOv['ada_kejadian'] ?? 0);
    $mrUsulanPending = (int) ($mrOv['usulan_pending'] ?? 0);
    $spiTotal = (int) ($mrOv['spi_total'] ?? ($tanggungan['audit_spi']['total'] ?? 0));
    $spiTerpenuhi = (int) ($mrOv['spi_terpenuhi'] ?? 0);
    $spiMenunggu = (int) ($mrOv['spi_menunggu'] ?? 0);
    $spiRevisi = (int) ($mrOv['spi_revisi'] ?? ($tanggungan['audit_spi']['revisi_count'] ?? 0));
    $spiBelumUpload = (int) ($mrOv['spi_belum_upload'] ?? ($tanggungan['audit_spi']['belum_upload'] ?? 0));
    $spiPending = (int) ($mrOv['spi_pending'] ?? ($tanggungan['audit_spi']['pending'] ?? 0));
    $spiPersen = (int) ($mrOv['spi_persen'] ?? 0);
    $risikoUnitTanggungan = $mrOv['unit_tanggungan'] ?? [];
    $mrUrl = $tanggungan['manajemen_risiko']['url'] ?? route('manajemen-risiko.index', ['tab' => 'pemantauan', 'tahun' => $tahunLabel, 'bulan' => $bulanNum]);
    $spiUrl = $tanggungan['audit_spi']['url'] ?? route('audit-spi.index', ['tahun' => $tahunLabel]);

    // Data Q4 PDSA
    $pdsaItem = $tanggungan['pdsa'] ?? null;
    $pdsaPending = (int) ($pdsaItem['pending'] ?? 0);
    $pdsaTotal = (int) ($pdsaItem['total'] ?? 0);
    $pdsaCadence = (string) ($pdsaItem['cadence'] ?? 'Triwulanan');
    $pdsaUrl = $pdsaItem['url'] ?? route('pdsa.index', ['tahun' => $tahunLabel]);
@endphp

@push('css')
<style>
    /* =========================================================================
       DASHBOARD 4 KUADRAN MANAGER / VALIDATOR (Seragam dengan Dashboard Overview)
       ========================================================================= */
    .mq-grid .quadrant-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .mq-grid .quadrant-card:hover {
        border-color: #007774;
        box-shadow: 0 6px 20px rgba(0, 119, 116, 0.08) !important;
    }
    .mq-grid .quadrant-header {
        padding: 0.9rem 1.15rem;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        flex-wrap: wrap;
    }
    .mq-grid .quadrant-title {
        font-size: 0.92rem;
        font-weight: 700;
        color: #25396f;
        margin: 0;
        letter-spacing: 0.2px;
        text-transform: uppercase;
    }
    .mq-grid .quadrant-body {
        padding: 1rem 1.15rem;
    }
    .mq-grid .kpi-mini-box {
        background: #f8fafc;
        border: 1px solid #eef2f6;
        border-radius: 8px;
        padding: 0.68rem 0.85rem;
        height: 100%;
    }
    .mq-grid .kpi-mini-label {
        font-size: 0.8rem;
        color: #64748b;
        font-weight: 600;
        margin-bottom: 3px;
    }
    .mq-grid .kpi-mini-value {
        font-size: 1.38rem;
        font-weight: 800;
        color: #1e293b;
        line-height: 1.2;
        font-variant-numeric: tabular-nums;
    }
    .mq-grid .cat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.72rem 0.85rem;
        height: 100%;
    }
    .mq-grid .cat-card[role="button"],
    .mq-grid a.cat-card {
        cursor: pointer;
        text-decoration: none;
        display: block;
        transition: transform 0.16s ease, box-shadow 0.16s ease, filter 0.16s ease;
    }
    .mq-grid .cat-card[role="button"]:hover,
    .mq-grid a.cat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 14px rgba(15, 23, 42, 0.08);
        filter: brightness(0.985);
    }
    .mq-grid .cat-card-title {
        font-size: 0.86rem;
        font-weight: 700;
        color: #1e293b;
        line-height: 1.25;
    }
    .mq-grid .cat-card-pct {
        font-size: 0.82rem;
        font-weight: 700;
        flex-shrink: 0;
        font-variant-numeric: tabular-nums;
    }
    .mq-grid .cat-card-meta {
        font-size: 0.8rem;
        color: #475569;
    }
    .mq-grid .cat-card-meta strong {
        font-size: 0.82rem;
    }

    /* IKP visual tokens (identik dengan Overview Q2) */
    .mq-grid .ikp-clickable-kpi {
        cursor: pointer;
        text-decoration: none;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
    }
    .mq-grid .ikp-clickable-kpi:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 12px rgba(15, 23, 42, 0.08);
        border-color: #cbd5e1;
    }
    .mq-grid .ikp-rt-ratio {
        font-size: 0.8rem;
        font-weight: 700;
        color: #334155;
        font-variant-numeric: tabular-nums;
    }
    [data-bs-theme="dark"] .mq-grid .ikp-rt-ratio {
        color: #e2e8f0;
    }
    .mq-grid .ikp-jenis-grid {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 8px;
    }
    .mq-grid .ikp-jenis-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 0.48rem 0.35rem;
        text-align: center;
        text-decoration: none;
        display: block;
        transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease, background-color 0.16s ease;
    }
    .mq-grid .ikp-jenis-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 12px rgba(15, 23, 42, 0.08);
        border-color: #cbd5e1;
        background: #ffffff;
    }
    .mq-grid .ikp-jenis-label {
        font-size: 0.74rem;
        font-weight: 700;
        color: #475569;
        line-height: 1.2;
    }
    .mq-grid .ikp-jenis-count {
        font-size: 1.18rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.25;
        margin-top: 2px;
        font-variant-numeric: tabular-nums;
    }
    .mq-grid .ikp-risk-bar {
        display: flex;
        width: 100%;
        height: 22px;
        border-radius: 7px;
        overflow: hidden;
        background-color: #e2e8f0;
    }
    .mq-grid .ikp-risk-seg {
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.72rem;
        font-weight: 700;
        color: #ffffff;
        text-decoration: none;
        transition: filter 0.15s ease;
        overflow: hidden;
        white-space: nowrap;
    }
    .mq-grid .ikp-risk-seg:hover {
        filter: brightness(1.08);
    }
    .mq-grid .ikp-risk-legend {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 6px 10px;
        margin-top: 8px;
    }
    .mq-grid .ikp-risk-legend-item {
        display: flex;
        align-items: center;
        gap: 5px;
        font-size: 0.73rem;
        color: #475569;
        white-space: nowrap;
        text-decoration: none;
        padding: 2px 4px;
        margin: -2px -4px;
        border-radius: 6px;
        transition: background-color 0.15s ease;
    }
    .mq-grid .ikp-risk-legend-item:hover {
        background-color: #f1f5f9;
        color: #0f172a;
    }
    .mq-grid .ikp-risk-legend-item strong {
        color: #0f172a;
        font-weight: 700;
    }
    .mq-grid .ikp-risk-legend-pct {
        color: #64748b;
        font-size: 0.69rem;
        font-weight: 500;
    }
    .mq-grid .ikp-risk-dot {
        width: 10px;
        height: 10px;
        border-radius: 3px;
        display: inline-block;
        flex-shrink: 0;
    }
    @media (max-width: 575.98px) {
        .mq-grid .ikp-risk-legend {
            grid-template-columns: repeat(2, 1fr);
        }
        .mq-grid .ikp-jenis-grid {
            grid-template-columns: repeat(3, 1fr);
        }
    }

    /* Header helpers & badges */
    .mq-period-tag {
        font-size: 0.75rem;
        font-weight: 600;
        color: #64748b;
        white-space: nowrap;
    }
    .mq-cta-link {
        font-size: 0.78rem;
        font-weight: 700;
        color: #007774;
        text-decoration: none;
        white-space: nowrap;
        display: inline-flex;
        align-items: center;
        gap: 0.2rem;
    }
    .mq-cta-link:hover {
        color: #005c5a;
        text-decoration: underline;
    }
    .mq-btn-lapor {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.38rem 0.88rem;
        border-radius: 8px;
        font-size: 0.82rem;
        font-weight: 700;
        background: #007774;
        color: #ffffff;
        border: 1px solid #007774;
        text-decoration: none;
        white-space: nowrap;
        transition: background-color 0.15s ease;
    }
    .mq-btn-lapor:hover {
        background: #005f5c;
        border-color: #005f5c;
        color: #ffffff;
    }

    /* Q1 Multi-Unit list inside Quadrant */
    .mq-unit-list-wrap {
        border: 1px solid #edf2f7;
        border-radius: 10px;
        overflow: hidden;
        background: #ffffff;
    }
    .mq-unit-list-scroll {
        max-height: 268px;
        overflow-y: auto;
    }
    .mq-unit-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.65rem;
        padding: 0.56rem 0.75rem;
        border-bottom: 1px solid #f1f5f9;
        transition: background-color 0.14s ease;
    }
    .mq-unit-row:last-child {
        border-bottom: 0;
    }
    .mq-unit-row:hover {
        background: #f8fafc;
    }
    .mq-unit-info {
        flex: 1 1 38%;
        min-width: 0;
    }
    .mq-unit-name {
        font-size: 0.82rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.25;
    }
    .mq-unit-sub {
        font-size: 0.7rem;
        color: #64748b;
        margin-top: 1px;
    }
    .mq-unit-prog {
        flex: 0 0 135px;
    }
    .mq-unit-act {
        flex-shrink: 0;
    }
    .mq-btn-xs {
        display: inline-flex;
        align-items: center;
        gap: 0.15rem;
        padding: 0.25rem 0.58rem;
        border-radius: 7px;
        font-size: 0.72rem;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
        transition: background-color 0.14s ease, border-color 0.14s ease, color 0.14s ease;
    }
    .mq-btn-xs.is-primary {
        background: #007774;
        border: 1px solid #007774;
        color: #ffffff;
    }
    .mq-btn-xs.is-primary:hover {
        background: #005f5c;
        border-color: #005f5c;
        color: #ffffff;
    }
    .mq-btn-xs.is-outline {
        background: #f0fdfa;
        border: 1px solid #99f6e4;
        color: #007774;
    }
    .mq-btn-xs.is-outline:hover {
        background: #ccfbf1;
        border-color: #5eead4;
        color: #005c5a;
    }
    .mq-btn-xs.is-secondary {
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        color: #334155;
    }
    .mq-btn-xs.is-secondary:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
        color: #0f172a;
    }
    @media (max-width: 575.98px) {
        .mq-unit-row {
            flex-wrap: wrap;
        }
        .mq-unit-prog {
            flex: 1 1 100%;
        }
    }

    /* Q1 Single-Unit unfilled list */
    .mq-unfilled-box {
        margin-top: 0.75rem;
        padding-top: 0.7rem;
        border-top: 1px dashed #e2e8f0;
    }
    .mq-unfilled-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        padding: 0.34rem 0.55rem;
        border-radius: 7px;
        background: #f8fafc;
        border: 1px solid #eef2f6;
        text-decoration: none;
        color: #1e293b;
        font-size: 0.76rem;
        font-weight: 600;
        transition: border-color 0.14s ease, background-color 0.14s ease;
    }
    .mq-unfilled-item:hover {
        border-color: #007774;
        background: #f0fdfa;
        color: #0f172a;
    }

    /* Q2 & Q3 Footer Strips */
    .mq-footer-strip {
        margin-top: 0.85rem;
        padding: 0.55rem 0.75rem;
        border-radius: 8px;
        background: #f8fafc;
        border: 1px solid #eef2f6;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        flex-wrap: wrap;
        font-size: 0.76rem;
    }
    .mq-footer-strip.is-warn {
        background: #fffbeb;
        border-color: #fde68a;
        color: #92400e;
    }
    .mq-footer-strip.is-ok {
        background: #ecfdf5;
        border-color: #a7f3d0;
        color: #047857;
    }

    /* Q3 Unit Tanggungan Chips */
    .mq-unit-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.24rem 0.6rem;
        border-radius: 999px;
        background: #fffbeb;
        border: 1px solid #fcd34d;
        color: #92400e;
        font-size: 0.72rem;
        font-weight: 700;
        text-decoration: none;
        transition: background-color 0.14s ease, border-color 0.14s ease;
    }
    .mq-unit-chip:hover {
        background: #fef3c7;
        border-color: #d97706;
        color: #78350f;
    }

    /* Q4 Compact Checklist & PDSA Sub-Card */
    .mq-stage-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.65rem;
        padding: 0.56rem 0.72rem;
        border-radius: 9px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        transition: border-color 0.14s ease;
    }
    .mq-stage-row.is-complete {
        border-color: #bbf7d0;
        background: #f7fef9;
    }
    .mq-stage-row:hover {
        border-color: #007774;
    }
    .mq-stage-main {
        flex: 1 1 auto;
        min-width: 0;
    }
    .mq-stage-top {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 0.45rem;
        margin-bottom: 4px;
    }
    .mq-stage-title {
        font-size: 0.82rem;
        font-weight: 700;
        color: #0f172a;
    }
    .mq-stage-ratio {
        font-size: 0.74rem;
        font-weight: 700;
        color: #334155;
        font-variant-numeric: tabular-nums;
    }
    .mq-stage-bar {
        width: 100%;
        height: 5px;
        border-radius: 999px;
        background: #e2e8f0;
        overflow: hidden;
        margin-bottom: 3px;
    }
    .mq-stage-fill {
        height: 100%;
        border-radius: 999px;
    }
    .mq-stage-sub {
        font-size: 0.7rem;
        color: #64748b;
    }
    .mq-stage-sub.is-complete {
        color: #047857;
        font-weight: 600;
    }
    .mq-pdsa-box {
        margin-top: 0.75rem;
        padding: 0.72rem 0.85rem;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.65rem;
        flex-wrap: wrap;
    }
    .mq-pdsa-box.is-pending {
        background: #fffbeb;
        border-color: #fcd34d;
    }
    .mq-pdsa-box.is-ok {
        background: #f0fdfa;
        border-color: #99f6e4;
    }

    /* Dark Mode Overrides */
    [data-bs-theme="dark"] .mq-grid .quadrant-card,
    [data-bs-theme="dark"] .mq-unit-list-wrap,
    [data-bs-theme="dark"] .mq-stage-row {
        background: #1e293b;
        border-color: #334155;
    }
    [data-bs-theme="dark"] .mq-grid .quadrant-header {
        border-bottom-color: #334155;
    }
    [data-bs-theme="dark"] .mq-grid .quadrant-title,
    [data-bs-theme="dark"] .mq-grid .kpi-mini-value,
    [data-bs-theme="dark"] .mq-grid .ikp-jenis-count,
    [data-bs-theme="dark"] .mq-unit-name,
    [data-bs-theme="dark"] .mq-stage-title {
        color: #f1f5f9;
    }
    [data-bs-theme="dark"] .mq-grid .kpi-mini-box,
    [data-bs-theme="dark"] .mq-grid .ikp-jenis-card,
    [data-bs-theme="dark"] .mq-unfilled-item,
    [data-bs-theme="dark"] .mq-footer-strip,
    [data-bs-theme="dark"] .mq-pdsa-box {
        background: #172033;
        border-color: #334155;
    }
    [data-bs-theme="dark"] .mq-unit-row {
        border-bottom-color: #334155;
    }
    [data-bs-theme="dark"] .mq-unit-row:hover {
        background: #243045;
    }
</style>
@endpush

<div class="row g-3 mq-grid" id="managerQuadrantGrid">
    {{-- ==========================================================
         KUADRAN 1: INDIKATOR MUTU & SPM
    ========================================================== --}}
    <div class="col-12 col-xl-6">
        <div class="quadrant-card shadow-sm h-100 d-flex flex-column">
            <div class="quadrant-header">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-graph-up-arrow" style="color: #007774; font-size: 1.05rem;"></i>
                    <h5 class="quadrant-title">Indikator Mutu</h5>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="mq-period-tag">{{ $bulanLabel }} {{ $tahunLabel }}</span>
                    @if($canGrafik)
                        <a href="{{ route('dashboard.indikator-mutu', ['tahun' => $tahunLabel]) }}" class="mq-cta-link">
                            <span>Lihat Grafik &amp; Export</span>
                            <i class="bi bi-arrow-right"></i>
                        </a>
                    @endif
                </div>
            </div>

            <div class="quadrant-body flex-grow-1 d-flex flex-column justify-content-between">
                <div>
                    {{-- 3 KPI Mini-Box --}}
                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <div class="kpi-mini-box">
                                <div class="kpi-mini-label">Terisi</div>
                                <div class="kpi-mini-value" style="color: #007774;">
                                    {{ $pengisianDoneVal }}<span class="fs-6 fw-normal text-muted">/{{ $totalIndikator }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="kpi-mini-box">
                                <div class="kpi-mini-label">Belum Terisi</div>
                                <div class="kpi-mini-value {{ $belumTerisiVal > 0 ? 'text-danger' : 'text-success' }}">
                                    {{ $belumTerisiVal }}
                                </div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="kpi-mini-box">
                                <div class="kpi-mini-label">Tervalidasi</div>
                                <div class="kpi-mini-value" style="color: #25396f;">
                                    {{ $validasiDoneVal }}<span class="fs-6 fw-normal text-muted">/{{ $totalIndikator }}</span>
                                </div>
                                <div class="small mt-1" style="font-size: 0.69rem; font-weight: 600; color: {{ $siapValidasiTotal > 0 ? '#b45309' : '#64748b' }};">
                                    {{ $siapValidasiTotal }} siap divalidasi
                                </div>
                            </div>
                        </div>
                    </div>

                    @if($hasMultiUnits)
                        {{-- MULTI-UNIT: Pantauan Kepatuhan per Unit Binaan + Filter Pill --}}
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                            <span class="small fw-bold text-muted" style="font-size: 0.74rem; text-transform: uppercase; letter-spacing: 0.03em;">
                                Kepatuhan Unit Binaan
                            </span>
                            <div class="mu-filter-pills" id="mqUnitFilterBar" role="group" aria-label="Filter Unit Binaan">
                                <button type="button" class="mu-filter-btn is-active" data-mq-filter="all" style="font-size: 0.7rem; padding: 0.2rem 0.56rem;">
                                    Semua ({{ $muCountAll }})
                                </button>
                                <button type="button" class="mu-filter-btn" data-mq-filter="belum_isi" style="font-size: 0.7rem; padding: 0.2rem 0.56rem;">
                                    Belum Isi ({{ $muCountBelumIsi }})
                                </button>
                                <button type="button" class="mu-filter-btn" data-mq-filter="siap_validasi" style="font-size: 0.7rem; padding: 0.2rem 0.56rem;">
                                    Siap Validasi ({{ $muCountSiapVal }})
                                </button>
                            </div>
                        </div>

                        <div class="mq-unit-list-wrap">
                            <div class="{{ count($byUnit) > 6 ? 'mq-unit-list-scroll' : '' }}" id="mqUnitListBody">
                                @foreach($byUnit as $uRow)
                                    @php
                                        $uIndTot = (int) ($uRow['indikator_total'] ?? 0);
                                        $uPengDone = (int) ($uRow['pengisian_done'] ?? 0);
                                        $uPengPct = $uRow['pengisian_pct'];
                                        $uPengStatus = (string) ($uRow['pengisian_status'] ?? 'kosong');
                                        $uSiapVal = (int) ($uRow['siap_validasi'] ?? 0);
                                        $uSpmTot = (int) ($uRow['spm_total'] ?? 0);
                                        $uUrls = $uRow['urls'] ?? [];

                                        $isBelumIsiRow = in_array($uPengStatus, ['belum', 'sebagian'], true);
                                        $statusMap = [
                                            'belum'    => ['label' => 'Belum Isi', 'cls' => 'is-belum', 'bar' => '#dc2626'],
                                            'sebagian' => ['label' => 'Sebagian',  'cls' => 'is-sebagian', 'bar' => '#d97706'],
                                            'lengkap'  => ['label' => 'Lengkap',   'cls' => 'is-lengkap', 'bar' => '#059669'],
                                            'kosong'   => ['label' => 'Tidak Ada', 'cls' => 'is-kosong', 'bar' => '#94a3b8'],
                                        ];
                                        $stInfo = $statusMap[$uPengStatus] ?? $statusMap['kosong'];

                                        if ($canValidasi && $uSiapVal > 0) {
                                            $actUrl = $uUrls['validasi'] ?? '#';
                                            $actLabel = 'Validasi';
                                            $actCls = 'is-primary';
                                        } elseif ($canPengisian && $isBelumIsiRow) {
                                            $actUrl = $uUrls['pengisian'] ?? '#';
                                            $actLabel = 'Pengisian';
                                            $actCls = 'is-outline';
                                        } else {
                                            $actUrl = $canGrafik
                                                ? ($uUrls['grafik'] ?? '#')
                                                : ($canPengisian
                                                    ? ($uUrls['pengisian'] ?? '#')
                                                    : ($canKamus ? route('kamus-indikator.index', ['unit_id' => $uRow['unit_id']]) : '#'));
                                            $actLabel = 'Detail';
                                            $actCls = 'is-secondary';
                                        }
                                    @endphp
                                    <div class="mq-unit-row"
                                         data-belum-isi="{{ $isBelumIsiRow ? '1' : '0' }}"
                                         data-siap-validasi="{{ $uSiapVal > 0 ? '1' : '0' }}">
                                        <div class="mq-unit-info">
                                            <div class="mq-unit-name text-truncate" title="{{ $uRow['nama_unit'] }}">
                                                {{ $uRow['nama_unit'] }}
                                            </div>
                                            <div class="mq-unit-sub">
                                                {{ $uIndTot }} indikator{{ $uSpmTot > 0 ? " · {$uSpmTot} SPM" : '' }}
                                                @if($uSiapVal > 0)
                                                    <span class="ms-1 fw-semibold" style="color: #b45309;">· {{ $uSiapVal }} siap val</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="mq-unit-prog">
                                            <div class="d-flex align-items-center justify-content-between gap-1 mb-1">
                                                <span class="mu-ratio" style="font-size: 0.76rem;">
                                                    {{ $uIndTot > 0 ? "{$uPengDone}/{$uIndTot}" : '—' }}
                                                </span>
                                                <span class="mu-st-pill {{ $stInfo['cls'] }}">{{ $stInfo['label'] }}</span>
                                            </div>
                                            @if($uIndTot > 0)
                                                <div class="mu-mini-bar">
                                                    <div class="mu-mini-fill" style="width: {{ min(100, max(0, (int) $uPengPct)) }}%; background: {{ $stInfo['bar'] }};"></div>
                                                </div>
                                            @endif
                                        </div>

                                        <div class="mq-unit-act">
                                            <a href="{{ $actUrl }}" class="mq-btn-xs {{ $actCls }}">
                                                <span>{{ $actLabel }}</span>
                                                <i class="bi bi-arrow-right-short"></i>
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                                <div id="mqUnitFilterEmpty" class="text-center py-3 text-muted small d-none">
                                    Tidak ada unit binaan yang cocok dengan filter ini.
                                </div>
                            </div>
                        </div>
                    @else
                        {{-- SINGLE-UNIT (mis. Manager IT): Grid .cat-card + Daftar Indikator Belum Diisi --}}
                        @if(!empty($indikatorByCategory))
                            @php
                                $catColClass = count($indikatorByCategory) >= 3 ? 'col-6 col-md-4' : 'col-6';
                            @endphp
                            <div class="row g-2">
                                @foreach($indikatorByCategory as $cat)
                                    @php
                                        $catUrl = $canGrafik
                                            ? route('dashboard.indikator-mutu', ['type' => $cat['key'], 'tahun' => $tahunLabel])
                                            : ($canPengisian ? route('laporan-analis.index', ['tahun' => $tahunLabel, 'bulan' => $bulanNum]) : '#');
                                    @endphp
                                    <div class="{{ $catColClass }}">
                                        <a href="{{ $catUrl }}"
                                           class="cat-card {{ $cat['color_class'] ?? '' }}"
                                           title="Buka {{ $cat['label'] }} ({{ $cat['terisi'] }}/{{ $cat['total'] }})"
                                           style="background-color: {{ $cat['bg'] }}; border-color: {{ $cat['border'] }};">
                                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                                <span class="cat-card-title" style="color: {{ $cat['text'] }};">{{ $cat['label'] }}</span>
                                                <span class="cat-card-pct" style="color: {{ $cat['text'] }};">{{ $cat['pct'] }}%</span>
                                            </div>
                                            <div class="progress mb-2" style="height: 6px; background-color: {{ $cat['track'] }}; border-radius: 999px;">
                                                <div class="progress-bar" role="progressbar" style="width: {{ min(100, max(0, (int) $cat['pct'])) }}%; background-color: {{ $cat['bar'] }}; border-radius: 999px;"></div>
                                            </div>
                                            <div class="cat-card-meta d-flex justify-content-between">
                                                <span>Terisi</span>
                                                <strong class="text-dark">{{ $cat['terisi'] }}/{{ $cat['total'] }}</strong>
                                            </div>
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center py-3 text-muted small">
                                Belum ada indikator aktif pada periode ini.
                            </div>
                        @endif

                        {{-- Daftar Ringkas Maks. 4 Indikator Belum Diisi --}}
                        <div class="mq-unfilled-box">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                <span class="small fw-bold text-muted" style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.03em;">
                                    Indikator Belum Diisi ({{ $belumTerisiVal }})
                                </span>
                                @if($belumTerisiVal > 0 && $canPengisian)
                                    <a href="{{ route('laporan-analis.index', ['tahun' => $tahunLabel, 'bulan' => $bulanNum]) }}" class="mq-cta-link" style="font-size: 0.72rem;">
                                        <span>Isi Pengisian</span>
                                        <i class="bi bi-arrow-right-short"></i>
                                    </a>
                                @endif
                            </div>

                            @if(!empty($belumDiisiItems))
                                @php
                                    $quickFillUrl = $canPengisian
                                        ? route('laporan-analis.index', ['tahun' => $tahunLabel, 'bulan' => $bulanNum])
                                        : route('laporan-validator.index', ['tahun' => $tahunLabel, 'bulan' => $bulanNum]);
                                @endphp
                                <div class="d-flex flex-column gap-1">
                                    @foreach($belumDiisiItems as $bInd)
                                        <a href="{{ $quickFillUrl }}" class="mq-unfilled-item" title="{{ $bInd['nama'] }}">
                                            <span class="text-truncate">{{ $bInd['nama'] }}</span>
                                            <span class="du-ind-status-pill is-unfilled">Belum Diisi</span>
                                        </a>
                                    @endforeach
                                </div>
                            @elseif($totalIndikator > 0)
                                <div class="mq-footer-strip is-ok mt-0">
                                    <span><i class="bi bi-check-circle-fill me-1"></i>Semua indikator bulan {{ $bulanLabel }} sudah terisi.</span>
                                </div>
                            @else
                                <div class="small text-muted">Tidak ada indikator tertunda.</div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ==========================================================
         KUADRAN 2: INSIDEN KESELAMATAN PASIEN (IKP) — SCOPED UNIT
    ========================================================== --}}
    @if($canIkp)
        <div class="col-12 col-xl-6">
            <div class="quadrant-card shadow-sm h-100 d-flex flex-column">
                <div class="quadrant-header">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-shield-exclamation" style="color: #dc2626; font-size: 1.05rem;"></i>
                        <h5 class="quadrant-title">Insiden Keselamatan Pasien (IKP)</h5>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="mq-period-tag">{{ $bulanLabel }} {{ $tahunLabel }}</span>
                        <a href="{{ route('ikp.export.rekap-pdf', ['tahun' => $tahunLabel, 'bulan' => $bulanNum]) }}"
                           target="_blank"
                           class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1 fw-semibold"
                           style="font-size: 0.76rem; padding: 0.28rem 0.6rem;"
                           title="Export PDF Rekap IKP unit binaan ({{ $bulanLabel }} {{ $tahunLabel }})">
                            <i class="bi bi-file-earmark-pdf"></i>
                            <span>PDF Rekap</span>
                        </a>
                        @if(!$isNonAktif && !$isClosed)
                            <a href="{{ route('ikp.create') }}" class="mq-btn-lapor">
                                <i class="bi bi-plus-lg"></i>
                                <span>Lapor IKP</span>
                            </a>
                        @endif
                    </div>
                </div>

                <div class="quadrant-body flex-grow-1 d-flex flex-column justify-content-between">
                    <div>
                        {{-- 2 KPI Mini-Box Identik Overview Q2 --}}
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <a href="{{ route('ikp.index', $ikpIndexBaseParams) }}"
                                   class="kpi-mini-box ikp-clickable-kpi"
                                   title="Lihat seluruh laporan IKP unit binaan">
                                    <div class="kpi-mini-label">Total Insiden</div>
                                    <div class="kpi-mini-value">{{ $ikpTotal }}</div>
                                    <div class="small text-muted mt-1" style="font-size: 0.72rem;">
                                        {{ $hasMultiUnits ? 'Unit binaan' : 'Unit kerja' }} · {{ $bulanLabel }} {{ $tahunLabel }}
                                    </div>
                                </a>
                            </div>
                            <div class="col-6">
                                <div class="kpi-mini-box d-flex flex-column justify-content-between">
                                    <div class="kpi-mini-label">Respon Time &le; 2x24 Jam</div>
                                    <div class="d-flex align-items-baseline justify-content-between gap-1 flex-wrap">
                                        <a href="{{ route('ikp.index', array_merge($ikpIndexBaseParams, ['respon_time' => 'tepat_waktu'])) }}"
                                           class="kpi-mini-value text-decoration-none"
                                           style="color: #007774;">
                                            {{ $ikpRtPersen }}%
                                        </a>
                                        <span class="ikp-rt-ratio">
                                            {{ $ikpRtTepat }}/{{ $ikpTotal }} tepat waktu
                                        </span>
                                    </div>
                                    <div class="d-flex flex-wrap gap-1 mt-2" style="font-size: 0.68rem;">
                                        <a href="{{ route('ikp.index', array_merge($ikpIndexBaseParams, ['respon_time' => 'lt_24h'])) }}"
                                           class="px-1 py-0 rounded fw-semibold text-decoration-none"
                                           style="background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;"
                                           title="Filter laporan ≤ 1x24 jam">&le;1x24j: {{ $ikpRtLt24 }}</a>
                                        <a href="{{ route('ikp.index', array_merge($ikpIndexBaseParams, ['respon_time' => '24_48h'])) }}"
                                           class="px-1 py-0 rounded fw-semibold text-decoration-none"
                                           style="background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;"
                                           title="Filter laporan 1–2x24 jam">1–2x24j: {{ $ikpRt2448 }}</a>
                                        <a href="{{ route('ikp.index', array_merge($ikpIndexBaseParams, ['respon_time' => 'gt_48h'])) }}"
                                           class="px-1 py-0 rounded fw-semibold text-decoration-none"
                                           style="background:#fef3c7;color:#b45309;border:1px solid #fde68a;"
                                           title="Filter laporan > 2x24 jam">&gt;2x24j: {{ $ikpRtGt48 }}</a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- 5 Kartu Sebaran Jenis Insiden --}}
                        <div class="mb-3">
                            <div class="small fw-semibold text-muted mb-2" style="font-size: 0.76rem;">
                                Sebaran Jenis Insiden
                            </div>
                            <div class="ikp-jenis-grid">
                                @foreach($ikpJenisList as $j)
                                    <a href="{{ route('ikp.index', array_merge($ikpIndexBaseParams, ['jenis_insiden' => $j['kode']])) }}"
                                       class="ikp-jenis-card"
                                       title="{{ $j['nama'] }} (Klik untuk filter)">
                                        <div class="ikp-jenis-label">{{ $j['singkat'] }}</div>
                                        <div class="ikp-jenis-count">{{ $j['jumlah'] }}</div>
                                    </a>
                                @endforeach
                            </div>
                        </div>

                        {{-- Pita Risiko (Stacked Bar + Legenda 4 Grade) --}}
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small fw-semibold text-muted" style="font-size: 0.76rem;">Pita Risiko</span>
                                <span class="small text-muted" style="font-size: 0.73rem;">
                                    {{ $ikpPitaTotal > 0 ? $ikpPitaTotal . ' Kasus' : 'Belum ada data' }}
                                </span>
                            </div>
                            <div class="ikp-risk-bar" title="{{ $ikpPitaTotal > 0 ? "Total {$ikpPitaTotal} insiden ter-grade" : 'Belum ada insiden' }}">
                                @foreach($ikpPetaItems as $pi)
                                    @php
                                        $piCount = (int) ($pi['jumlah'] ?? 0);
                                        $piPct = $ikpPitaTotal > 0 ? round(($piCount / $ikpPitaTotal) * 100, 2) : 0;
                                        $piHex = $pi['warna_hex'] ?? '#64748b';
                                        $piText = $pi['text_color'] ?? '#ffffff';
                                    @endphp
                                    @if($piCount > 0)
                                        <a href="{{ route('ikp.index', array_merge($ikpIndexBaseParams, ['grade_risiko' => $pi['grade']])) }}"
                                           class="ikp-risk-seg"
                                           style="width: {{ $piPct }}%; background: {{ $piHex }}; color: {{ $piText }};"
                                           title="Grade {{ $pi['label'] }}: {{ $piCount }} kasus ({{ round($piPct) }}%)">
                                            {{ $piPct >= 8 ? $piCount : '' }}
                                        </a>
                                    @endif
                                @endforeach
                            </div>
                            <div class="ikp-risk-legend">
                                @foreach($ikpPetaItems as $pi)
                                    @php
                                        $piCount = (int) ($pi['jumlah'] ?? 0);
                                        $piPct = $ikpPitaTotal > 0 ? round(($piCount / $ikpPitaTotal) * 100) : 0;
                                        $piHex = $pi['warna_hex'] ?? '#64748b';
                                    @endphp
                                    <a href="{{ route('ikp.index', array_merge($ikpIndexBaseParams, ['grade_risiko' => $pi['grade']])) }}"
                                       class="ikp-risk-legend-item"
                                       title="Filter Pita Risiko {{ $pi['label'] }}">
                                        <span class="ikp-risk-dot" style="background: {{ $piHex }};"></span>
                                        <span>{{ $pi['label'] }}</span>
                                        <strong>{{ $piCount }}</strong>
                                        <span class="ikp-risk-legend-pct">({{ $piPct }}%)</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                        {{-- Daftar Ringkas maks. 5 IKP Terbaru Unit Binaan --}}
                        @if(!empty($ikpRecentList))
                            <div class="mt-3 pt-2 border-top">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small fw-semibold text-muted" style="font-size: 0.76rem;">
                                        IKP Terbaru {{ $tahunLabel }} ({{ count($ikpRecentList) }})
                                    </span>
                                    <a href="{{ route('ikp.index', ['tahun' => $tahunLabel]) }}" class="small fw-semibold text-decoration-none" style="font-size: 0.73rem; color: #007774;">
                                        Lihat Semua &rarr;
                                    </a>
                                </div>
                                <div class="d-flex flex-column gap-1">
                                    @foreach($ikpRecentList as $rIkp)
                                        <div class="d-flex align-items-center justify-content-between gap-2 px-2 py-1 rounded border bg-white" style="font-size: 0.76rem;">
                                            <div class="min-w-0 flex-grow-1">
                                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                                    <a href="{{ $rIkp['show_url'] }}" class="fw-bold text-dark text-decoration-none">
                                                        {{ $rIkp['nomor'] }}
                                                    </a>
                                                    <span class="text-muted">· {{ $rIkp['tanggal'] }}</span>
                                                    <span class="badge" style="background: {{ $rIkp['grade_hex'] }}; color: #ffffff; font-size: 0.65rem; padding: 0.16rem 0.4rem;">
                                                        {{ $rIkp['grade_label'] }}
                                                    </span>
                                                </div>
                                                <div class="text-muted text-truncate" style="font-size: 0.71rem;" title="{{ $rIkp['unit'] }} — {{ $rIkp['ringkas'] }}">
                                                    {{ $rIkp['unit'] }} · {{ $rIkp['status_label'] }}
                                                </div>
                                            </div>
                                            <a href="{{ $rIkp['pdf_url'] }}" target="_blank"
                                               class="btn btn-outline-danger btn-sm flex-shrink-0 d-inline-flex align-items-center gap-1"
                                               style="font-size: 0.7rem; padding: 0.16rem 0.45rem;"
                                               title="Cetak PDF {{ $rIkp['nomor'] }}">
                                                <i class="bi bi-file-earmark-pdf"></i> PDF
                                            </a>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Footer Strip: Status Tugas Tindak Lanjut IKP Aktif --}}
                    @if($ikpTaskPending > 0)
                        <div class="mq-footer-strip is-warn">
                            <span class="fw-semibold">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                {{ $ikpTaskPending }} tugas perlu tindak lanjut
                            </span>
                            <a href="{{ $ikpTaskUrl }}" class="mq-cta-link" style="color: #92400e;">
                                <span>Tindak Lanjuti</span>
                                <i class="bi bi-arrow-right-short"></i>
                            </a>
                        </div>
                    @else
                        <div class="mq-footer-strip is-ok">
                            <span class="fw-semibold">
                                <i class="bi bi-check-circle-fill me-1"></i>
                                Aman · Tidak ada tugas tindak lanjut IKP aktif
                            </span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- ==========================================================
         KUADRAN 3: MANAJEMEN RISIKO & AUDIT SPI
    ========================================================== --}}
    @if($canRisikoPerm || $canSpiPerm)
        <div class="col-12 col-xl-6">
            <div class="quadrant-card shadow-sm h-100 d-flex flex-column">
                <div class="quadrant-header">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-shield-check" style="color: #1d4ed8; font-size: 1.05rem;"></i>
                        <h5 class="quadrant-title">Manajemen Risiko &amp; Audit SPI</h5>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="mq-period-tag">{{ $bulanLabel }} {{ $tahunLabel }} · {{ $mrQuarter }}</span>
                        @if($canRisikoPerm)
                            <a href="{{ $mrUrl }}" class="mq-cta-link">
                                <span>Lihat Detail</span>
                                <i class="bi bi-arrow-right"></i>
                            </a>
                        @elseif($canSpiPerm)
                            <a href="{{ $spiUrl }}" class="mq-cta-link">
                                <span>Lihat SPI</span>
                                <i class="bi bi-arrow-right"></i>
                            </a>
                        @endif
                    </div>
                </div>

                <div class="quadrant-body flex-grow-1 d-flex flex-column justify-content-between">
                    <div>
                        {{-- 3 KPI Mini-Box --}}
                        <div class="row g-2 mb-3">
                            @if($canRisikoPerm)
                                <div class="col-4">
                                    <div class="kpi-mini-box">
                                        <div class="kpi-mini-label">Risiko Aktif</div>
                                        <div class="kpi-mini-value" style="color: #1d4ed8;">{{ $mrAktif }}</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="kpi-mini-box">
                                        <div class="kpi-mini-label">Terpantau</div>
                                        <div class="kpi-mini-value" style="color: #007774;">
                                            {{ $mrTerpantau }}<span class="fs-6 fw-normal text-muted">/{{ $mrAktif }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="kpi-mini-box">
                                        <div class="kpi-mini-label">Ada Kejadian</div>
                                        <div class="kpi-mini-value {{ $mrKejadian > 0 ? 'text-danger' : 'text-success' }}">
                                            {{ $mrKejadian }}
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="col-4">
                                    <div class="kpi-mini-box">
                                        <div class="kpi-mini-label">Temuan SPI</div>
                                        <div class="kpi-mini-value" style="color: #1d4ed8;">{{ $spiTotal }}</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="kpi-mini-box">
                                        <div class="kpi-mini-label">Terpenuhi</div>
                                        <div class="kpi-mini-value" style="color: #007774;">
                                            {{ $spiTerpenuhi }}<span class="fs-6 fw-normal text-muted">/{{ $spiTotal }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="kpi-mini-box">
                                        <div class="kpi-mini-label">Perlu TL</div>
                                        <div class="kpi-mini-value {{ $spiPending > 0 ? 'text-danger' : 'text-success' }}">
                                            {{ $spiPending }}
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>

                        {{-- 2 .cat-card Progress Bar: Manajemen Risiko Unit & Audit SPI --}}
                        @php
                            $q3ColClass = ($canRisikoPerm && $canSpiPerm) ? 'col-12 col-sm-6' : 'col-12';
                        @endphp
                        <div class="row g-2">
                            @if($canRisikoPerm)
                                <div class="{{ $q3ColClass }}">
                                    <a href="{{ $mrUrl }}"
                                       class="cat-card"
                                       style="background-color: #eff6ff; border-color: #bfdbfe;">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                            <span class="cat-card-title" style="color: #1d4ed8;">Manajemen Risiko Unit</span>
                                            <span class="cat-card-pct" style="color: #1d4ed8;">
                                                {{ $mrAktif > 0 ? "{$mrPersenPantau}%" : '—' }}
                                            </span>
                                        </div>
                                        <div class="progress mb-2" style="height: 6px; background-color: #dbeafe; border-radius: 999px;">
                                            <div class="progress-bar" role="progressbar"
                                                 style="width: {{ $mrAktif > 0 ? min(100, max(0, $mrPersenPantau)) : 0 }}%; background-color: #2563eb; border-radius: 999px;"></div>
                                        </div>
                                        @if($mrAktif === 0)
                                            <div class="cat-card-meta d-flex justify-content-between align-items-center">
                                                <span>Status</span>
                                                <span class="du-badge-neutral" style="font-size: 0.68rem;">Belum ada risk register</span>
                                            </div>
                                        @else
                                            <div class="cat-card-meta d-flex justify-content-between">
                                                <span>Terpantau ({{ $bulanLabel }})</span>
                                                <strong class="text-dark">{{ $mrTerpantau }}/{{ $mrAktif }}</strong>
                                            </div>
                                            <div class="cat-card-meta d-flex justify-content-between mt-1">
                                                <span>Belum Dipantau</span>
                                                <strong class="{{ $mrBelumPantau > 0 ? 'text-danger' : 'text-success' }}">{{ $mrBelumPantau }}</strong>
                                            </div>
                                        @endif
                                        @if($mrUsulanPending > 0)
                                            <div class="mt-2 pt-1 border-top" style="border-color: #bfdbfe !important; font-size: 0.72rem; color: #b45309; font-weight: 700;">
                                                <i class="bi bi-hourglass-split me-1"></i>{{ $mrUsulanPending }} usulan menunggu review
                                            </div>
                                        @endif
                                    </a>
                                </div>
                            @endif

                            @if($canSpiPerm)
                                <div class="{{ $q3ColClass }}">
                                    <a href="{{ $spiUrl }}"
                                       class="cat-card"
                                       style="background-color: #f8fafc; border-color: #cbd5e1;">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                            <span class="cat-card-title" style="color: #475569;">Audit SPI (Triwulanan)</span>
                                            <span class="cat-card-pct" style="color: #475569;">
                                                {{ $spiTotal > 0 ? "{$spiPersen}%" : '—' }}
                                            </span>
                                        </div>
                                        <div class="progress mb-2" style="height: 6px; background-color: #e2e8f0; border-radius: 999px;">
                                            <div class="progress-bar" role="progressbar"
                                                 style="width: {{ $spiTotal > 0 ? min(100, max(0, $spiPersen)) : 0 }}%; background-color: #64748b; border-radius: 999px;"></div>
                                        </div>
                                        <div class="cat-card-meta d-flex justify-content-between">
                                            <span>Terpenuhi ({{ $tahunLabel }})</span>
                                            <strong class="text-dark">{{ $spiTerpenuhi }}/{{ $spiTotal }}</strong>
                                        </div>
                                        <div class="cat-card-meta d-flex justify-content-between mt-1">
                                            <span>Terbuka / Revisi</span>
                                            <strong class="{{ $spiPending > 0 ? 'text-danger' : 'text-success' }}">{{ $spiPending }}</strong>
                                        </div>
                                        @if($spiRevisi > 0 || $spiBelumUpload > 0)
                                            <div class="mt-2 pt-1 border-top" style="border-color: #e2e8f0 !important; font-size: 0.71rem; color: #b45309; font-weight: 600;">
                                                {{ $spiRevisi > 0 ? "{$spiRevisi} revisi" : '' }}{{ $spiRevisi > 0 && $spiBelumUpload > 0 ? ' · ' : '' }}{{ $spiBelumUpload > 0 ? "{$spiBelumUpload} belum upload" : '' }}
                                            </div>
                                        @endif
                                    </a>
                                </div>
                            @endif
                        </div>

                        {{-- Blok Ringkas Terpisah: Risiko Tingkat Unit vs Risiko Tingkat RS (Read-Only) --}}
                        @if($canRisikoPerm)
                            <div class="row g-2 mt-2">
                                <div class="col-6">
                                    <a href="{{ route('manajemen-risiko.index', ['tahun' => $tahunLabel, 'bulan' => $bulanNum]) }}"
                                       class="d-flex align-items-center justify-content-between gap-2 px-2 py-2 rounded border text-decoration-none bg-white"
                                       style="font-size: 0.76rem; color: #1e293b;">
                                        <span class="fw-semibold text-truncate">
                                            <i class="bi bi-building me-1 text-primary"></i>Risiko Tingkat Unit
                                        </span>
                                        <span class="badge bg-primary rounded-pill">{{ $mrAktif }}</span>
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="{{ route('manajemen-risiko.index', ['tahun' => $tahunLabel, 'bulan' => $bulanNum, 'kategori' => 'tingkat_rs']) }}"
                                       class="d-flex align-items-center justify-content-between gap-2 px-2 py-2 rounded border text-decoration-none bg-white"
                                       style="font-size: 0.76rem; color: #1e293b;"
                                       title="Daftar Risiko Tingkat RS (Mode Baca Saja)">
                                        <span class="fw-semibold text-truncate">
                                            <i class="bi bi-hospital me-1 text-secondary"></i>Tingkat RS <small class="text-muted fw-normal">(Read-Only)</small>
                                        </span>
                                        <span class="badge bg-secondary rounded-pill">{{ $mrTingkatRs }}</span>
                                    </a>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Multi-Unit: Strip Chip Unit dengan Tanggungan Risiko/SPI --}}
                    @if($hasMultiUnits)
                        @if(!empty($risikoUnitTanggungan))
                            <div class="mq-footer-strip is-warn align-items-start flex-column gap-2">
                                <span class="fw-bold" style="font-size: 0.73rem;">
                                    <i class="bi bi-exclamation-circle-fill me-1"></i>
                                    Unit binaan dengan tanggungan Risiko / SPI:
                                </span>
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach($risikoUnitTanggungan as $ru)
                                        @if(($ru['risiko_pending'] ?? 0) > 0)
                                            <a href="{{ $ru['risiko_url'] }}" class="mq-unit-chip" title="Buka Pemantauan Risiko {{ $ru['nama_unit'] }}">
                                                <span>{{ $ru['nama_unit'] }}</span>
                                                <span class="badge rounded-pill" style="background: #d97706; color: #ffffff; font-size: 0.65rem;">
                                                    Risiko {{ $ru['risiko_pending'] }}
                                                </span>
                                            </a>
                                        @endif
                                        @if(($ru['spi_pending'] ?? 0) > 0)
                                            <a href="{{ $ru['spi_url'] }}" class="mq-unit-chip" title="Buka Audit SPI {{ $ru['nama_unit'] }}">
                                                <span>{{ $ru['nama_unit'] }}</span>
                                                <span class="badge rounded-pill" style="background: #dc2626; color: #ffffff; font-size: 0.65rem;">
                                                    SPI {{ $ru['spi_pending'] }}
                                                </span>
                                            </a>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <div class="mq-footer-strip is-ok">
                                <span class="fw-semibold">
                                    <i class="bi bi-check-circle-fill me-1"></i>
                                    Semua unit binaan aman
                                </span>
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- ==========================================================
         KUADRAN 4: PELAPORAN BULANAN & PDSA
    ========================================================== --}}
    @if($visibleStagesTotal > 0 || $canPdsa || $canKamus)
        <div class="col-12 col-xl-6">
            <div class="quadrant-card shadow-sm h-100 d-flex flex-column">
                <div class="quadrant-header">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-clipboard2-check" style="color: #007774; font-size: 1.05rem;"></i>
                        <h5 class="quadrant-title">Pelaporan Bulanan &amp; PDSA</h5>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        @if($visibleStagesTotal > 0)
                            <span class="du-progress-pill {{ $completedStagesCount >= $visibleStagesTotal ? 'is-all-done' : '' }}">
                                {{ $completedStagesCount }}/{{ $visibleStagesTotal }} Selesai
                            </span>
                        @endif
                        @if($canKamus)
                            <a href="{{ route('kamus-indikator.index') }}" class="mq-cta-link">
                                <i class="bi bi-journal-text"></i>
                                <span>Profil Indikator</span>
                            </a>
                        @endif
                    </div>
                </div>

                <div class="quadrant-body flex-grow-1 d-flex flex-column justify-content-between">
                    {{-- Daftar Kompak Tahapan Pelaporan Bulan Ini --}}
                    <div class="d-flex flex-column gap-2">
                        @forelse($checklistItems as $item)
                            @php
                                $rowState = $item['state'];
                                $isTopPriority = ($rowState === 'pending') && (($item['key'] ?? null) === $primaryStageKey);
                                $btnCls = $rowState === 'pending'
                                    ? ($isTopPriority ? 'is-primary' : 'is-outline')
                                    : 'is-secondary';
                                $barCol = $rowState === 'complete' ? '#059669' : '#007774';
                            @endphp
                            <div class="mq-stage-row is-{{ $rowState }}">
                                <span class="du-step-badge {{ $rowState === 'complete' ? 'is-complete' : ($isTopPriority ? 'is-primary-step' : '') }}" aria-hidden="true">
                                    @if($rowState === 'complete')
                                        <i class="bi bi-check-lg"></i>
                                    @else
                                        {{ $loop->iteration }}
                                    @endif
                                </span>
                                <div class="mq-stage-main">
                                    <div class="mq-stage-top">
                                        <span class="mq-stage-title">{{ $item['title'] }}</span>
                                        <span class="mq-stage-ratio">{{ $item['done'] }}/{{ $item['total'] }}</span>
                                    </div>
                                    @if($item['pct'] !== null)
                                        <div class="mq-stage-bar">
                                            <div class="mq-stage-fill" style="width: {{ min(100, max(0, (int) $item['pct'])) }}%; background: {{ $barCol }};"></div>
                                        </div>
                                    @endif
                                    <div class="mq-stage-sub is-{{ $rowState }}">
                                        {{ $item['status_txt'] }}
                                    </div>
                                </div>
                                <a href="{{ $item['url'] }}" class="mq-btn-xs {{ $btnCls }}">
                                    <span>{{ $item['cta'] }}</span>
                                    <i class="bi bi-arrow-right-short"></i>
                                </a>
                            </div>
                        @empty
                            <div class="text-center py-3 text-muted small">
                                Tidak ada pelaporan bulanan untuk role Anda.
                            </div>
                        @endforelse
                    </div>

                    {{-- Sub-Kartu PDSA Triwulanan + Daftar Ringkas maks. 5 PDSA Aktif Unit Binaan --}}
                    @if($canPdsa)
                        <div class="d-flex flex-column gap-2 mt-2">
                            <div class="mq-pdsa-box {{ $pdsaPending > 0 ? 'is-pending' : 'is-ok' }}">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <span class="du-panel-icon" style="background: {{ $pdsaPending > 0 ? '#fde68a' : '#ccfbf1' }}; color: {{ $pdsaPending > 0 ? '#92400e' : '#007774' }};">
                                        <i class="bi bi-clipboard2-pulse"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <span class="fw-bold" style="font-size: 0.84rem; color: #0f172a;">PDSA Triwulanan</span>
                                            <span class="du-cadence-tag" style="{{ $pdsaPending > 0 ? '' : 'background:#ffffff;color:#007774;border-color:#99f6e4;' }}">
                                                {{ str_replace('•', '·', $pdsaCadence) }}
                                            </span>
                                        </div>
                                        <div class="small mt-1" style="font-size: 0.74rem; color: {{ $pdsaPending > 0 ? '#92400e' : '#047857' }}; font-weight: 600;">
                                            @if($pdsaPending > 0)
                                                {{ $pdsaPending }} tugas aktif / revisi (dari {{ $pdsaTotal }} PDSA {{ $tahunLabel }})
                                            @else
                                                <i class="bi bi-check2 me-1"></i>Aman · Tidak ada PDSA tertunda
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <a href="{{ $pdsaUrl }}" class="mq-btn-xs {{ $pdsaPending > 0 ? 'is-primary' : 'is-outline' }}">
                                    <span>Kelola PDSA</span>
                                    <i class="bi bi-arrow-right-short"></i>
                                </a>
                            </div>

                            @if(!empty($pdsaActionList))
                                <div class="d-flex flex-column gap-1">
                                    @foreach($pdsaActionList as $pItem)
                                        <div class="d-flex align-items-center justify-content-between gap-2 px-2 py-1 rounded border bg-white" style="font-size: 0.76rem;">
                                            <div class="min-w-0 flex-grow-1">
                                                <div class="fw-semibold text-dark text-truncate" title="{{ $pItem['indikator'] }}">
                                                    {{ $pItem['indikator'] }}
                                                </div>
                                                <div class="d-flex align-items-center gap-1 flex-wrap text-muted" style="font-size: 0.7rem;">
                                                    <span>{{ $pItem['unit'] }}</span>
                                                    <span>· {{ $pItem['quarter'] }} {{ $pItem['tahun'] }}</span>
                                                    <span class="badge bg-{{ $pItem['status_color'] }}" style="font-size: 0.64rem; padding: 0.14rem 0.38rem;">
                                                        {{ $pItem['status_label'] }}
                                                    </span>
                                                </div>
                                            </div>
                                            <a href="{{ $pItem['action_url'] }}"
                                               class="btn btn-sm {{ in_array($pItem['status_key'], ['assigned', 'revised'], true) ? 'btn-primary' : 'btn-outline-primary' }} flex-shrink-0 text-nowrap"
                                               style="font-size: 0.7rem; padding: 0.18rem 0.5rem;">
                                                {{ $pItem['action_label'] }}
                                            </a>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>

@if($hasMultiUnits)
    @push('js')
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const filterBar = document.getElementById('mqUnitFilterBar');
        const listBody = document.getElementById('mqUnitListBody');
        const emptyBox = document.getElementById('mqUnitFilterEmpty');
        if (!filterBar || !listBody) return;

        const buttons = filterBar.querySelectorAll('.mu-filter-btn');
        const rows = listBody.querySelectorAll('.mq-unit-row');

        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const mode = btn.getAttribute('data-mq-filter') || 'all';
                buttons.forEach(b => b.classList.toggle('is-active', b === btn));

                let visible = 0;
                rows.forEach(function (row) {
                    let show = true;
                    if (mode === 'belum_isi') {
                        show = row.getAttribute('data-belum-isi') === '1';
                    } else if (mode === 'siap_validasi') {
                        show = row.getAttribute('data-siap-validasi') === '1';
                    }
                    row.classList.toggle('d-none', !show);
                    if (show) visible++;
                });

                if (emptyBox) {
                    emptyBox.classList.toggle('d-none', visible > 0);
                }
            });
        });
    });
    </script>
    @endpush
@endif
