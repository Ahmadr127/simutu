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
        border-radius: 12px;
        padding: 1.1rem 1.25rem;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease, opacity 0.15s ease;
        position: relative;
        overflow: hidden;
    }
    .mutu-kpi-card::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: var(--kpi-accent, #007774);
    }
    .mutu-kpi-card.is-interactive {
        cursor: pointer;
        text-decoration: none;
    }
    .mutu-kpi-card.is-interactive:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.07);
        border-color: var(--kpi-accent, #007774);
    }
    .mutu-kpi-label {
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #64748b;
        margin-bottom: 0.3rem;
    }
    .mutu-kpi-value {
        font-size: 1.65rem;
        font-weight: 800;
        color: #1e293b;
        line-height: 1.15;
        font-variant-numeric: tabular-nums;
    }
    .mutu-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .mutu-kpi-icon i.bi {
        width: auto !important;
        height: auto !important;
        font-size: 22px;
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .mutu-kpi-icon i.bi::before {
        display: block;
        line-height: 1;
    }
    .mutu-kpi-footer {
        margin-top: 0.8rem;
        padding-top: 0.65rem;
        border-top: 1px solid #f1f5f9;
        font-size: 0.76rem;
        color: #64748b;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.45rem;
        flex-wrap: wrap;
    }
    .kpi-modal-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 2px 8px;
        border-radius: 6px;
        font-size: 0.72rem;
        font-weight: 600;
        cursor: pointer;
        border: 1px solid transparent;
        text-decoration: none;
        transition: filter 0.15s ease, transform 0.12s ease;
        white-space: nowrap;
    }
    .kpi-modal-chip:hover {
        filter: brightness(0.94);
        transform: translateY(-1px);
    }
    .kpi-modal-chip.is-green {
        background: #ecfdf5;
        color: #047857;
        border-color: #a7f3d0;
    }
    .kpi-modal-chip.is-red {
        background: #fef2f2;
        color: #b91c1c;
        border-color: #fecaca;
    }
    .kpi-modal-chip.is-indigo {
        background: #eef2ff;
        color: #3730a3;
        border-color: #c7d2fe;
    }
    .kpi-modal-chip.is-amber {
        background: #fffbeb;
        color: #b45309;
        border-color: #fde68a;
    }
</style>

<div class="row g-3 mb-4" id="kpiCardsRow" style="transition: opacity 0.15s ease;">
    {{-- Card 1: Total Indikator (Dinamis mengikuti kategori aktif) --}}
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('master-indikator.index') }}" class="mutu-kpi-card is-interactive" id="kpiTotalCard" style="--kpi-accent: #007774;">
            <div class="d-flex align-items-start justify-content-between gap-2">
                <div>
                    <div class="mutu-kpi-label">Total Indikator</div>
                    <div class="d-flex align-items-baseline gap-2 flex-wrap">
                        <div class="mutu-kpi-value" id="kpiTotalIndikator">{{ $totalIndikator }}</div>
                        <span class="badge fw-semibold" id="kpiCategoryBadge" style="background: #e6f4f3; color: #007774; font-size: 0.72rem;">{{ $categoryLabel }}</span>
                    </div>
                </div>
                <div class="mutu-kpi-icon" style="background: #e6f4f3; color: #007774;">
                    <i class="bi bi-bookmark-check"></i>
                </div>
            </div>
            <div class="mutu-kpi-footer">
                <span id="kpiPeriodBadge">{{ $periodLabel ?? '' }}</span>
                <span class="fw-semibold" style="color: #007774;" id="kpiTotalUnit">{{ $totalUnit ?? 0 }} Unit</span>
            </div>
        </a>
    </div>

    {{-- Card 2: Kepatuhan Pengisian (Dinamis mengikuti kategori & periode aktif) --}}
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="mutu-kpi-card is-interactive" id="kpiKepatuhanCard" style="--kpi-accent: #059669;"
             data-bs-toggle="modal"
             data-bs-target="{{ $totalIndikatorBelum > 0 ? '#modalBelumIsi' : '#modalSudahIsi' }}"
             title="Klik untuk melihat rincian kepatuhan pengisian">
            <div class="d-flex align-items-start justify-content-between gap-2">
                <div class="flex-grow-1">
                    <div class="mutu-kpi-label">Kepatuhan Pengisian</div>
                    <div class="d-flex align-items-baseline gap-2">
                        <div class="mutu-kpi-value" id="kpiRatioTerisi">{{ $totalIndikatorSudah }}/{{ $totalIndikator }}</div>
                        <span class="small fw-bold" style="color: #059669;" id="kpiPersenTerisi">{{ $persenTerisi }}%</span>
                    </div>
                </div>
                <div class="mutu-kpi-icon" style="background: #ecfdf5; color: #059669;">
                    <i class="bi bi-check2-circle"></i>
                </div>
            </div>
            <div class="progress mt-2" style="height: 5px; background: #e2e8f0; border-radius: 99px;">
                <div class="progress-bar" id="kpiProgressBar" style="width: {{ $persenTerisi }}%; background: #059669; border-radius: 99px;"></div>
            </div>
            <div class="mutu-kpi-footer" style="margin-top: 0.65rem;">
                <span class="kpi-modal-chip is-green" data-bs-toggle="modal" data-bs-target="#modalSudahIsi" onclick="event.stopPropagation()" title="Lihat daftar indikator sudah terisi">
                    <span id="kpiChipTerisi">{{ $totalIndikatorSudah }} Terisi</span>
                </span>
                <span class="kpi-modal-chip is-red" data-bs-toggle="modal" data-bs-target="#modalBelumIsi" onclick="event.stopPropagation()" title="Lihat daftar indikator belum terisi">
                    <span id="kpiChipBelum">{{ $totalIndikatorBelum }} Belum</span>
                </span>
            </div>
        </div>
    </div>

    {{-- Card 3: Capaian Target Standar (Dinamis mengikuti kategori & periode aktif) --}}
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="mutu-kpi-card" id="kpiCapaianCard" style="--kpi-accent: #2563eb;">
            <div class="d-flex align-items-start justify-content-between gap-2">
                <div class="flex-grow-1">
                    <div class="mutu-kpi-label">Capaian</div>
                    <div class="d-flex align-items-baseline gap-2">
                        <div class="mutu-kpi-value" id="kpiRatioCapaian">{{ $totalTercapai }}/{{ $totalIndikator }}</div>
                        <span class="fw-bold" style="color: #2563eb; font-size: 1.05rem; font-variant-numeric: tabular-nums;" id="kpiPersenCapaian">{{ $persenCapaian }}%</span>
                    </div>
                </div>
                <div class="mutu-kpi-icon" style="background: #eff6ff; color: #2563eb;">
                    <i class="bi bi-bullseye"></i>
                </div>
            </div>
            <div class="progress mt-2" style="height: 5px; background: #e2e8f0; border-radius: 99px;">
                <div class="progress-bar" id="kpiCapaianBar" style="width: {{ $persenCapaian }}%; background: #2563eb; border-radius: 99px;"></div>
            </div>
            <div class="mutu-kpi-footer" style="margin-top: 0.65rem;">
                <span class="kpi-modal-chip is-green" style="cursor: default;" title="Indikator memenuhi target standar">
                    <span id="kpiChipTercapai">{{ $totalTercapai }} Tercapai</span>
                </span>
                <span class="kpi-modal-chip is-red" style="cursor: default;" title="Indikator terisi namun belum memenuhi target standar">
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
            <div class="d-flex align-items-start justify-content-between gap-2">
                <div class="flex-grow-1">
                    <div class="mutu-kpi-label">Penugasan PDSA</div>
                    <div class="d-flex align-items-baseline gap-2">
                        <div class="mutu-kpi-value" id="kpiTotalPdsa">{{ $pdsaTotal }}</div>
                        <span class="small text-muted fw-semibold">Tugas</span>
                    </div>
                </div>
                <div class="mutu-kpi-icon" style="background: #fffbeb; color: #d97706;">
                    <i class="bi bi-clipboard2-pulse"></i>
                </div>
            </div>

            {{-- Stacked Multi-Segment Bar: Review (Indigo) | Proses/Belum (Amber) | ACC (Green) --}}
            <div class="progress mt-2" style="height: 5px; background: #e2e8f0; border-radius: 99px; overflow: hidden;">
                <div class="progress-bar" id="kpiPdsaBarReview" style="width: {{ $pdsaPctReview }}%; background: #4f46e5;" title="Menunggu Review"></div>
                <div class="progress-bar" id="kpiPdsaBarProses" style="width: {{ $pdsaPctProses }}%; background: #f59e0b;" title="Belum Selesai / Proses Unit"></div>
                <div class="progress-bar" id="kpiPdsaBarAcc" style="width: {{ $pdsaPctAcc }}%; background: #10b981;" title="Disetujui (ACC)"></div>
            </div>

            <div class="mutu-kpi-footer" style="margin-top: 0.65rem; gap: 0.35rem;" onclick="event.stopPropagation()">
                <a href="{{ route('pdsa.index', ['tahun' => $tahunAktif, 'status_pdsa' => 'submitted']) }}"
                   id="kpiPdsaLinkReview" class="kpi-modal-chip is-indigo" title="Lihat PDSA yang menunggu review Tim Mutu">
                    <span id="kpiPdsaCountReview">{{ $pdsaReview }} Review</span>
                </a>
                <a href="{{ route('pdsa.index', ['tahun' => $tahunAktif, 'status_pdsa' => 'belum_selesai']) }}"
                   id="kpiPdsaLinkProses" class="kpi-modal-chip is-amber" title="Lihat PDSA yang belum selesai diisi oleh Unit">
                    <span id="kpiPdsaCountProses">{{ $pdsaAktif }} Proses</span>
                </a>
                <a href="{{ route('pdsa.index', ['tahun' => $tahunAktif, 'status_pdsa' => 'approved']) }}"
                   id="kpiPdsaLinkAcc" class="kpi-modal-chip is-green" title="Lihat PDSA yang sudah disetujui (ACC)">
                    <span id="kpiPdsaCountAcc">{{ $pdsaApproved }} ACC</span>
                </a>
            </div>
        </div>
    </div>
</div>
