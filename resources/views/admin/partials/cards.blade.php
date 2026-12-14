@php
    $totalIndikator = $totalIndikator ?? 0;
    $categoryLabel = $categoryLabel ?? 'INM';
    $totalIndikatorSudah = $totalIndikatorSudah ?? 0;
    $totalIndikatorBelum = $totalIndikatorBelum ?? 0;
    $persenTerisi = $persenTerisi ?? ($totalIndikator > 0 ? (int) round(($totalIndikatorSudah / $totalIndikator) * 100) : 0);
    $totalTercapai = $totalTercapai ?? 0;
    $totalBelumTercapai = $totalBelumTercapai ?? 0;
    $persenCapaian = $persenCapaian ?? ($totalIndikator > 0 ? (int) round(($totalTercapai / $totalIndikator) * 100) : 0);
    $pdsaTotal = $pdsaTotal ?? 0;
    $pdsaReview = $pdsaReview ?? 0;
    $pdsaAktif = $pdsaAktif ?? 0;
    $pdsaApproved = $pdsaApproved ?? 0;
    $pdsaPctReview = $pdsaTotal > 0 ? round(($pdsaReview / $pdsaTotal) * 100, 1) : 0;
    $pdsaPctProses = $pdsaTotal > 0 ? round(($pdsaAktif / $pdsaTotal) * 100, 1) : 0;
    $pdsaPctAcc    = $pdsaTotal > 0 ? round(($pdsaApproved / $pdsaTotal) * 100, 1) : 0;
@endphp

<style>
    .mutu-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 1.2rem 1.3rem 1.05rem;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 0.85rem;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        transition: border-color 0.15s ease, opacity 0.15s ease;
        position: relative;
    }
    .mutu-kpi-card.is-interactive {
        cursor: pointer;
        text-decoration: none;
    }
    .mutu-kpi-card.is-interactive:hover {
        border-color: var(--kpi-accent, #007774);
    }
    .mutu-kpi-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.65rem;
    }
    .mutu-kpi-head-left {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        min-width: 0;
    }
    .mutu-kpi-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .mutu-kpi-icon i.bi {
        width: auto !important;
        height: auto !important;
        font-size: 18px;
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .mutu-kpi-icon i.bi::before {
        display: block;
        line-height: 1;
    }
    .mutu-kpi-label {
        font-size: 1.04rem;
        font-weight: 700;
        color: #1e293b;
        letter-spacing: -0.015em;
        line-height: 1.2;
    }
    .mutu-kpi-arrow {
        color: #94a3b8;
        font-size: 0.85rem;
        transition: color 0.15s ease;
        flex-shrink: 0;
    }
    .mutu-kpi-card.is-interactive:hover .mutu-kpi-arrow {
        color: var(--kpi-accent, #007774);
    }
    .mutu-kpi-metric-wrap {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 0.5rem;
        flex-wrap: wrap;
    }
    .mutu-kpi-value {
        font-size: 1.8rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.1;
        letter-spacing: -0.025em;
        font-variant-numeric: tabular-nums;
    }
    .mutu-kpi-pill {
        display: inline-flex;
        align-items: center;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 0.76rem;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        line-height: 1.25;
    }
    .mutu-kpi-track {
        height: 6px;
        background: #f1f5f9;
        border-radius: 999px;
        overflow: hidden;
        display: flex;
    }
    .mutu-kpi-track .progress-bar {
        border-radius: 999px;
        transition: width 0.25s ease;
    }
    .mutu-kpi-track.is-stacked .progress-bar {
        border-radius: 0;
    }
    .mutu-kpi-meta-strip {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        padding: 0.5rem 0.7rem;
        border-radius: 9px;
        background: #f8fafc;
        border: 1px solid #f1f5f9;
        font-size: 0.77rem;
        color: #475569;
    }
    .mutu-kpi-footer {
        display: flex;
        align-items: center;
        gap: 0.45rem;
        flex-wrap: wrap;
        padding-top: 0.65rem;
        border-top: 1px solid #f1f5f9;
    }
    .kpi-stat-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 9px;
        border-radius: 8px;
        font-size: 0.74rem;
        font-weight: 600;
        background: #f8fafc;
        color: #334155;
        border: 1px solid #e2e8f0;
        text-decoration: none;
        white-space: nowrap;
        transition: background-color 0.15s ease, border-color 0.15s ease;
        font-variant-numeric: tabular-nums;
    }
    .kpi-stat-pill.is-clickable {
        cursor: pointer;
    }
    .kpi-stat-pill.is-green {
        background: #f0fdf4;
        color: #166534;
        border-color: #bbf7d0;
    }
    .kpi-stat-pill.is-green.is-clickable:hover { background: #dcfce7; border-color: #86efac; }

    .kpi-stat-pill.is-red {
        background: #fef2f2;
        color: #991b1b;
        border-color: #fecaca;
    }
    .kpi-stat-pill.is-red.is-clickable:hover { background: #fee2e2; border-color: #fca5a5; }

    .kpi-stat-pill.is-indigo {
        background: #eef2ff;
        color: #3730a3;
        border-color: #c7d2fe;
    }
    .kpi-stat-pill.is-indigo.is-clickable:hover { background: #e0e7ff; border-color: #a5b4fc; }

    .kpi-stat-pill.is-amber {
        background: #fffbeb;
        color: #92400e;
        border-color: #fde68a;
    }
    .kpi-stat-pill.is-amber.is-clickable:hover { background: #fef3c7; border-color: #fcd34d; }

    [data-bs-theme="dark"] .mutu-kpi-card {
        background: #1e2530;
        border-color: #334155;
    }
    [data-bs-theme="dark"] .mutu-kpi-label { color: #cbd5e1; }
    [data-bs-theme="dark"] .mutu-kpi-value { color: #f8fafc; }
    [data-bs-theme="dark"] .mutu-kpi-meta-strip {
        background: #27303f;
        border-color: #334155;
        color: #cbd5e1;
    }
    [data-bs-theme="dark"] .mutu-kpi-footer { border-top-color: #334155; }
    [data-bs-theme="dark"] .mutu-kpi-track { background: #334155; }
</style>

<div class="row g-3 mb-4" id="kpiCardsRow" style="transition: opacity 0.15s ease;">
    {{-- Card 1: Total Indikator (Dinamis mengikuti kategori aktif) --}}
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('master-indikator.index') }}" class="mutu-kpi-card is-interactive" id="kpiTotalCard" style="--kpi-accent: #007774;">
            <div>
                <div class="mutu-kpi-top mb-3">
                    <div class="mutu-kpi-head-left">
                        <div class="mutu-kpi-icon" style="background: #e6f4f3; color: #007774;">
                            <i class="bi bi-bookmark-check"></i>
                        </div>
                        <div class="mutu-kpi-label">Total Indikator</div>
                    </div>
                    <i class="bi bi-chevron-right mutu-kpi-arrow"></i>
                </div>
                <div class="mutu-kpi-metric-wrap">
                    <div class="mutu-kpi-value" id="kpiTotalIndikator">{{ $totalIndikator }}</div>
                    <span class="mutu-kpi-pill" id="kpiCategoryBadge" style="background: #e6f4f3; color: #007774;">{{ $categoryLabel }}</span>
                </div>
            </div>
            <div class="mutu-kpi-meta-strip">
                <span class="d-inline-flex align-items-center gap-1 text-truncate">
                    <i class="bi bi-calendar3 text-muted"></i>
                    <span id="kpiPeriodBadge">{{ $periodLabel ?? '' }}</span>
                </span>
                <span class="fw-bold text-nowrap" style="color: #007774;" id="kpiTotalUnit">{{ $totalUnit ?? 0 }} Unit</span>
            </div>
        </a>
    </div>

    {{-- Card 2: Kepatuhan Pengisian (Dinamis mengikuti kategori & periode aktif) --}}
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="mutu-kpi-card is-interactive" id="kpiKepatuhanCard" style="--kpi-accent: #059669;"
             data-bs-toggle="modal"
             data-bs-target="{{ $totalIndikatorBelum > 0 ? '#modalBelumIsi' : '#modalSudahIsi' }}"
             title="Klik untuk melihat rincian kepatuhan pengisian">
            <div>
                <div class="mutu-kpi-top mb-3">
                    <div class="mutu-kpi-head-left">
                        <div class="mutu-kpi-icon" style="background: #ecfdf5; color: #059669;">
                            <i class="bi bi-check2-circle"></i>
                        </div>
                        <div class="mutu-kpi-label">Kepatuhan Pengisian</div>
                    </div>
                    <i class="bi bi-chevron-right mutu-kpi-arrow"></i>
                </div>
                <div class="mutu-kpi-metric-wrap mb-2">
                    <div class="mutu-kpi-value" id="kpiRatioTerisi">{{ $totalIndikatorSudah }}/{{ $totalIndikator }}</div>
                    <span class="mutu-kpi-pill" style="background: #ecfdf5; color: #047857; font-size: 1.05rem; padding: 2px 10px; line-height: 1.15;" id="kpiPersenTerisi">{{ $persenTerisi }}%</span>
                </div>
                <div class="mutu-kpi-track">
                    <div class="progress-bar" id="kpiProgressBar" style="width: {{ $persenTerisi }}%; background: #059669;"></div>
                </div>
            </div>
            <div class="mutu-kpi-footer justify-content-between">
                <span class="kpi-stat-pill is-green is-clickable" data-bs-toggle="modal" data-bs-target="#modalSudahIsi" onclick="event.stopPropagation()" title="Lihat daftar indikator sudah terisi">
                    <span id="kpiChipTerisi">{{ $totalIndikatorSudah }} Terisi</span>
                </span>
                <span class="kpi-stat-pill is-red is-clickable" data-bs-toggle="modal" data-bs-target="#modalBelumIsi" onclick="event.stopPropagation()" title="Lihat daftar indikator belum terisi">
                    <span id="kpiChipBelum">{{ $totalIndikatorBelum }} Belum</span>
                </span>
            </div>
        </div>
    </div>

    {{-- Card 3: Capaian Target Standar (Dinamis mengikuti kategori & periode aktif) --}}
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="mutu-kpi-card" id="kpiCapaianCard" style="--kpi-accent: #2563eb;">
            <div>
                <div class="mutu-kpi-top mb-3">
                    <div class="mutu-kpi-head-left">
                        <div class="mutu-kpi-icon" style="background: #eff6ff; color: #2563eb;">
                            <i class="bi bi-bullseye"></i>
                        </div>
                        <div class="mutu-kpi-label">Capaian</div>
                    </div>
                </div>
                <div class="mutu-kpi-metric-wrap mb-2">
                    <div class="mutu-kpi-value" id="kpiRatioCapaian">{{ $totalTercapai }}/{{ $totalIndikator }}</div>
                    <span class="mutu-kpi-pill" style="background: #eff6ff; color: #1d4ed8; font-size: 1.05rem; padding: 2px 10px; line-height: 1.15;" id="kpiPersenCapaian">{{ $persenCapaian }}%</span>
                </div>
                <div class="mutu-kpi-track">
                    <div class="progress-bar" id="kpiCapaianBar" style="width: {{ $persenCapaian }}%; background: #2563eb;"></div>
                </div>
            </div>
            <div class="mutu-kpi-footer justify-content-between">
                <span class="kpi-stat-pill is-green" title="Indikator memenuhi target standar">
                    <span id="kpiChipTercapai">{{ $totalTercapai }} Tercapai</span>
                </span>
                <span class="kpi-stat-pill is-red" title="Indikator terisi namun belum memenuhi target standar">
                    <span id="kpiChipBelumTercapai">{{ $totalBelumTercapai }} Belum Tercapai</span>
                </span>
            </div>
        </div>
    </div>

    {{-- Card 4: Penugasan PDSA (Stacked Progress Bar + 3 Chip Filter Langsung ke /pdsa) --}}
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="mutu-kpi-card is-interactive" id="kpiPdsaCard" style="--kpi-accent: #d97706;"
             data-base-url="{{ route('pdsa.index') }}"
             data-href="{{ route('pdsa.index', ['tahun' => $tahunAktif]) }}"
             onclick="window.location.href=this.dataset.href"
             title="Klik untuk membuka halaman daftar PDSA">
            <div>
                <div class="mutu-kpi-top mb-3">
                    <div class="mutu-kpi-head-left">
                        <div class="mutu-kpi-icon" style="background: #fffbeb; color: #d97706;">
                            <i class="bi bi-clipboard2-pulse"></i>
                        </div>
                        <div class="mutu-kpi-label">Penugasan PDSA</div>
                    </div>
                    <i class="bi bi-chevron-right mutu-kpi-arrow"></i>
                </div>
                <div class="mutu-kpi-metric-wrap mb-2">
                    <div class="d-flex align-items-baseline gap-2">
                        <div class="mutu-kpi-value" id="kpiTotalPdsa">{{ $pdsaTotal }}</div>
                        <span class="small text-muted fw-semibold">Tugas</span>
                    </div>
                </div>
                {{-- Stacked Multi-Segment Bar: Review (Indigo) | Proses/Belum (Amber) | ACC (Green) --}}
                <div class="mutu-kpi-track is-stacked">
                    <div class="progress-bar" id="kpiPdsaBarReview" style="width: {{ $pdsaPctReview }}%; background: #4f46e5;" title="Menunggu Review"></div>
                    <div class="progress-bar" id="kpiPdsaBarProses" style="width: {{ $pdsaPctProses }}%; background: #f59e0b;" title="Belum Selesai / Proses Unit"></div>
                    <div class="progress-bar" id="kpiPdsaBarAcc" style="width: {{ $pdsaPctAcc }}%; background: #10b981;" title="Disetujui (ACC)"></div>
                </div>
            </div>

            <div class="mutu-kpi-footer justify-content-between" style="gap: 0.35rem;" onclick="event.stopPropagation()">
                <a href="{{ route('pdsa.index', ['tahun' => $tahunAktif, 'status_pdsa' => 'submitted']) }}"
                   id="kpiPdsaLinkReview" class="kpi-stat-pill is-indigo is-clickable" title="Lihat PDSA yang menunggu review Tim Mutu">
                    <span id="kpiPdsaCountReview">{{ $pdsaReview }} Review</span>
                </a>
                <a href="{{ route('pdsa.index', ['tahun' => $tahunAktif, 'status_pdsa' => 'belum_selesai']) }}"
                   id="kpiPdsaLinkProses" class="kpi-stat-pill is-amber is-clickable" title="Lihat PDSA yang belum selesai diisi oleh Unit">
                    <span id="kpiPdsaCountProses">{{ $pdsaAktif }} Proses</span>
                </a>
                <a href="{{ route('pdsa.index', ['tahun' => $tahunAktif, 'status_pdsa' => 'approved']) }}"
                   id="kpiPdsaLinkAcc" class="kpi-stat-pill is-green is-clickable" title="Lihat PDSA yang sudah disetujui (ACC)">
                    <span id="kpiPdsaCountAcc">{{ $pdsaApproved }} ACC</span>
                </a>
            </div>
        </div>
    </div>
</div>
