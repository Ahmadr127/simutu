@extends('layouts.app')

@section('title', 'Dashboard Utama')
@section('subtitle', 'Ringkasan 4 Pilar Mutu & Keselamatan Pasien RS Azra')

@push('css')
<style>
    .quadrant-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .quadrant-card.quadrant-clickable {
        cursor: pointer;
    }
    .quadrant-card.quadrant-clickable:hover {
        border-color: #007774;
        box-shadow: 0 6px 20px rgba(0, 119, 116, 0.10) !important;
    }
    .quadrant-header {
        padding: 0.9rem 1.15rem;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }
    .quadrant-title {
        font-size: 0.95rem;
        font-weight: 700;
        color: #25396f;
        margin: 0;
        letter-spacing: 0.2px;
        text-transform: uppercase;
    }
    .quadrant-body {
        padding: 1rem 1.15rem;
    }
    .kpi-mini-box {
        background: #f8fafc;
        border: 1px solid #eef2f6;
        border-radius: 8px;
        padding: 0.7rem 0.85rem;
    }
    .kpi-mini-label {
        font-size: 0.82rem;
        color: #64748b;
        font-weight: 600;
        margin-bottom: 3px;
    }
    .kpi-mini-value {
        font-size: 1.4rem;
        font-weight: 800;
        color: #1e293b;
        line-height: 1.2;
    }
    .cat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.75rem 0.85rem;
        height: 100%;
    }
    .cat-card-title {
        font-size: 0.88rem;
        font-weight: 700;
        color: #1e293b;
        line-height: 1.25;
    }
    .cat-card-pct {
        font-size: 0.82rem;
        font-weight: 700;
        flex-shrink: 0;
    }
    .cat-card-meta {
        font-size: 0.82rem;
        color: #475569;
    }
    .cat-card[role="button"] {
        cursor: pointer;
        transition: transform 0.16s ease, box-shadow 0.16s ease, filter 0.16s ease;
    }
    .cat-card[role="button"]:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 14px rgba(15, 23, 42, 0.08);
        filter: brightness(0.985);
    }
    .cat-card[role="button"]:active {
        transform: translateY(0);
    }
    .cat-card-meta strong {
        font-size: 0.85rem;
    }
    .preview-tag {
        font-size: 0.68rem;
        font-weight: 600;
        color: #64748b;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        padding: 2px 8px;
        border-radius: 4px;
    }
    .risk-pill {
        font-size: 0.72rem;
        font-weight: 600;
        padding: 4px 8px;
        border-radius: 6px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .overview-select {
        width: auto !important;
        min-width: 120px;
        padding: 0.3rem 2.25rem 0.3rem 0.75rem !important;
        background-position: right 0.65rem center !important;
        font-size: 0.78rem;
        border-color: #cbd5e1;
        color: #1e293b;
        cursor: pointer;
    }
    .ikp-month-grid {
        display: grid;
        grid-template-columns: repeat(6, 1fr);
        gap: 8px;
    }
    @media (max-width: 576px) {
        .ikp-month-grid {
            grid-template-columns: repeat(4, 1fr);
        }
    }
    .ikp-month-box {
        border-radius: 7px;
        padding: 0.5rem 0.35rem;
        text-align: center;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .ikp-month-box.is-good {
        background-color: #2e9460;
        border: 1px solid #257c50;
        color: #ffffff;
    }
    .ikp-month-box.is-bad {
        background-color: #2563eb;
        border: 1px solid #1d4ed8;
        color: #ffffff;
    }
    .ikp-month-box.is-future {
        background-color: #f1f5f9;
        border: 1px solid #e2e8f0;
        color: #94a3b8;
        cursor: default !important;
    }
    .ikp-month-box.is-selected {
        box-shadow: 0 0 0 2px #25396f;
        transform: translateY(-1px);
    }
    .ikp-month-name {
        font-size: 0.84rem;
        font-weight: 700;
        line-height: 1.2;
    }
    .ikp-month-status {
        font-size: 0.74rem;
        font-weight: 600;
        opacity: 0.95;
        margin-top: 3px;
    }
    .legend-dot {
        display: inline-block;
        width: 9px;
        height: 9px;
        border-radius: 2px;
        margin-right: 4px;
    }
    .ikp-risk-bar {
        display: flex;
        width: 100%;
        height: 22px;
        border-radius: 7px;
        overflow: hidden;
        background-color: #e2e8f0;
    }
    .ikp-risk-seg {
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.72rem;
        font-weight: 700;
        color: #ffffff;
        transition: width 0.25s ease;
        user-select: none;
        overflow: hidden;
        white-space: nowrap;
    }
    .ikp-risk-seg-biru   { background-color: #2563eb; }
    .ikp-risk-seg-hijau  { background-color: #16a34a; }
    .ikp-risk-seg-kuning { background-color: #eab308; color: #422006; }
    .ikp-risk-seg-merah  { background-color: #dc2626; }
    .ikp-risk-legend {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 6px 10px;
        margin-top: 8px;
    }
    .ikp-risk-legend-item {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 0.74rem;
        color: #475569;
        white-space: nowrap;
    }
    .ikp-risk-legend-item strong {
        color: #0f172a;
        font-weight: 700;
    }
    .ikp-risk-legend-pct {
        color: #64748b;
        font-size: 0.7rem;
        font-weight: 500;
    }
    .ikp-risk-dot {
        width: 10px;
        height: 10px;
        border-radius: 3px;
        display: inline-block;
        flex-shrink: 0;
    }
    .ikp-jenis-grid {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 8px;
    }
    .ikp-jenis-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 0.5rem 0.4rem;
        text-align: center;
        cursor: pointer;
        transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease, background-color 0.16s ease;
    }
    .ikp-jenis-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 12px rgba(15, 23, 42, 0.08);
        border-color: #cbd5e1;
        background: #ffffff;
    }
    .ikp-clickable-kpi {
        cursor: pointer;
        transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
    }
    .ikp-clickable-kpi:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 12px rgba(15, 23, 42, 0.08);
        border-color: #cbd5e1;
    }
    .ikp-risk-seg {
        cursor: pointer;
        transition: filter 0.15s ease;
    }
    .ikp-risk-seg:hover {
        filter: brightness(1.08);
    }
    .ikp-risk-legend-item[role="button"] {
        cursor: pointer;
        padding: 3px 6px;
        margin: -3px -6px;
        border-radius: 6px;
        transition: background-color 0.15s ease;
    }
    .ikp-risk-legend-item[role="button"]:hover {
        background-color: #f1f5f9;
    }
    .ikp-jenis-label {
        font-size: 0.76rem;
        font-weight: 700;
        color: #475569;
        line-height: 1.2;
    }
    .ikp-jenis-count {
        font-size: 1.2rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.25;
        margin-top: 2px;
        font-variant-numeric: tabular-nums;
    }
    @media (max-width: 575.98px) {
        .ikp-risk-legend {
            grid-template-columns: repeat(2, 1fr);
        }
        .ikp-jenis-grid {
            grid-template-columns: repeat(3, 1fr);
        }
    }
</style>
@endpush

@section('content')
@php
    $namaBulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
@endphp

<div class="row g-3">
    {{-- ==========================================================
         KUADRAN 1: INDIKATOR MUTU (DATA LIVE - KLIK KE DETAIL)
    ========================================================== --}}
    <div class="col-12 col-xl-6">
        <div class="quadrant-card quadrant-clickable shadow-sm h-100 d-flex flex-column"
             onclick="openMutuCategory(event, null)">
            <div class="quadrant-header flex-wrap">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-graph-up-arrow" style="color: #007774; font-size: 1.05rem;"></i>
                    <h5 class="quadrant-title">Indikator Mutu</h5>
                </div>
                <div class="d-flex align-items-center gap-2" onclick="event.stopPropagation()">
                    <select id="mutuFilterTahun" class="form-select form-select-sm overview-select">
                        @foreach ($daftarTahun as $th)
                            <option value="{{ $th }}" {{ $selectedTahun == $th ? 'selected' : '' }}>Tahun {{ $th }}</option>
                        @endforeach
                    </select>
                    <select id="mutuFilterBulan" class="form-select form-select-sm overview-select">
                        <option value="all" {{ $selectedBulan === null ? 'selected' : '' }}>Semua Bulan</option>
                        @foreach ($namaBulan as $num => $label)
                            <option value="{{ $num }}" {{ $selectedBulan === $num ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div id="mutuOverviewBody" class="quadrant-body flex-grow-1 d-flex flex-column justify-content-between" style="transition: opacity 0.15s ease;">
                {{-- Ringkasan 3 Metrik Utama --}}
                <div class="row g-2 mb-3">
                    <div class="col-4">
                        <div class="kpi-mini-box">
                            <div class="kpi-mini-label">Terisi</div>
                            <div class="kpi-mini-value" style="color: #007774;" id="mutuTotalTerisi">
                                {{ $overviewMutu['total_terisi'] }}<span class="fs-6 fw-normal text-muted">/{{ $overviewMutu['total_indikator'] }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="kpi-mini-box">
                            <div class="kpi-mini-label">Belum Terisi</div>
                            <div class="kpi-mini-value text-danger" id="mutuTotalBelum">
                                {{ $overviewMutu['total_belum'] }}
                            </div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="kpi-mini-box">
                            <div class="kpi-mini-label">PDSA Terisi</div>
                            <div class="kpi-mini-value" style="color: #25396f;" id="mutuTotalPdsa">
                                {{ $overviewMutu['total_pdsa_terisi'] }}<span class="fs-6 fw-normal text-muted">/{{ $overviewMutu['total_pdsa_total'] }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Grid Kategori Indikator --}}
                @php
                    $catChartColors = [
                        'imn'               => ['bg' => '#fff1f3', 'border' => '#fecdd6', 'track' => '#fbd0d9', 'bar' => '#e63757', 'text' => '#be123c'],
                        'imprs'             => ['bg' => '#f0fdf4', 'border' => '#bbf7d0', 'track' => '#d1fae5', 'bar' => '#198754', 'text' => '#15803d'],
                        'unit'              => ['bg' => '#f8fafc', 'border' => '#e2e8f0', 'track' => '#e2e8f0', 'bar' => '#6c757d', 'text' => '#475569'],
                        'kontrak_klinis'    => ['bg' => '#ecfeff', 'border' => '#a5f3fc', 'track' => '#cffafe', 'bar' => '#0dcaf0', 'text' => '#0e7490'],
                        'kontrak_manajemen' => ['bg' => '#f5f3ff', 'border' => '#ddd6fe', 'track' => '#e9d5ff', 'bar' => '#6f42c1', 'text' => '#5b21b6'],
                        'mutu_unit'         => ['bg' => '#eff6ff', 'border' => '#bfdbfe', 'track' => '#dbeafe', 'bar' => '#0d6efd', 'text' => '#1d4ed8'],
                        'spm'               => ['bg' => '#fff7ed', 'border' => '#fed7aa', 'track' => '#ffedd5', 'bar' => '#fd7e14', 'text' => '#c2410c'],
                    ];
                @endphp
                <div class="row g-2" id="mutuCategoriesGrid">
                    @foreach ($overviewMutu['categories'] as $cat)
                        @php
                            $pct = $cat['total'] > 0 ? round(($cat['terisi'] / $cat['total']) * 100) : 0;
                            $catColor = $catChartColors[$cat['key']] ?? ['bg' => '#f8fafc', 'border' => '#e2e8f0', 'track' => '#e2e8f0', 'bar' => '#007774', 'text' => '#007774'];
                        @endphp
                        <div class="col-6 col-md-4">
                            <div class="cat-card" data-cat="{{ $cat['key'] }}"
                                 role="button" tabindex="0"
                                 title="Buka Dashboard Indikator Mutu — {{ $cat['label'] }}"
                                 onclick="openMutuCategory(event, '{{ $cat['key'] }}')"
                                 onkeydown="if(event.key==='Enter'||event.key===' '){openMutuCategory(event, '{{ $cat['key'] }}')}"
                                 style="background-color: {{ $catColor['bg'] }}; border-color: {{ $catColor['border'] }};">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <span class="cat-card-title" style="color: {{ $catColor['text'] }};">{{ $cat['label'] }}</span>
                                    <span class="cat-card-pct js-cat-pct" style="color: {{ $catColor['text'] }};">{{ $pct }}%</span>
                                </div>
                                <div class="progress mb-2" style="height: 6px; background-color: {{ $catColor['track'] }}; border-radius: 999px;">
                                    <div class="progress-bar js-cat-bar" role="progressbar" style="width: {{ $pct }}%; background-color: {{ $catColor['bar'] }}; border-radius: 999px;"></div>
                                </div>
                                <div class="cat-card-meta d-flex justify-content-between">
                                    <span>Terisi</span>
                                    <strong class="text-dark js-cat-terisi">{{ $cat['terisi'] }}/{{ $cat['total'] }}</strong>
                                </div>
                                <div class="cat-card-meta d-flex justify-content-between mt-1">
                                    <span>PDSA</span>
                                    @if ($cat['has_pdsa'])
                                        <strong class="text-dark js-cat-pdsa">{{ $cat['pdsa_terisi'] }}/{{ $cat['pdsa_total'] }}</strong>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach

                    {{-- Kartu Audit Akreditasi (STARKES) mengisi slot col-12 col-md-8 sejajar SPM --}}
                    @php
                        $st = $overviewStarkes ?? [];
                        $stStatus = $st['status'] ?? ['key' => 'belum', 'label' => 'Belum Diaudit', 'color' => '#94a3b8', 'bg' => '#f1f5f9', 'text' => '#475569', 'border' => '#cbd5e1'];
                        $stCapaian = $st['capaian_persen'] ?? null;
                        $stEpTerisi = (int) ($st['ep_terisi'] ?? 0);
                        $stEpAktif = (int) ($st['ep_aktif'] ?? 0);
                        $stTemuanOpen = (int) ($st['temuan_open'] ?? 0);
                        $stProgres = (float) ($st['progres_persen'] ?? 0);
                        $stUrl = route('starkes.dashboard', array_filter(['periode_id' => $st['periode_id'] ?? null]));
                    @endphp
                    <div class="col-12 col-md-8">
                        <div class="cat-card h-100 d-flex flex-column justify-content-between"
                             id="starkesOverviewCard"
                             role="button" tabindex="0"
                             title="Buka Audit Akreditasi (STARKES) — 16 Bab Kemenkes"
                             onclick="event.stopPropagation(); window.location.href='{{ $stUrl }}'"
                             onkeydown="if(event.key==='Enter'||event.key===' '){event.stopPropagation(); window.location.href='{{ $stUrl }}'}"
                             style="background-color: #f0fdfa; border-color: #99f6e4;">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2 flex-wrap">
                                <div>
                                    <span class="cat-card-title d-block" style="color: #007774;">Audit Akreditasi (STARKES)</span>
                                    <span class="js-st-badge d-inline-block mt-1 px-2 py-0 rounded-pill fw-semibold"
                                          style="font-size: 0.68rem; background: {{ $stStatus['bg'] }}; color: {{ $stStatus['text'] }}; border: 1px solid {{ $stStatus['border'] }};">
                                        {{ $stStatus['label'] }}
                                    </span>
                                </div>
                                <span class="cat-card-pct js-st-capaian" style="color: {{ $stStatus['color'] === '#94a3b8' ? '#475569' : $stStatus['color'] }}; font-size: 1.05rem;">
                                    {{ $stCapaian !== null ? number_format($stCapaian, 1, ',', '.') . '%' : '—' }}
                                </span>
                            </div>
                            <div class="progress mb-2" style="height: 6px; background-color: #ccfbf1; border-radius: 999px;">
                                <div class="progress-bar js-st-bar" role="progressbar"
                                     style="width: {{ $stCapaian !== null ? min(100, $stCapaian) : $stProgres }}%; background-color: {{ $stStatus['color'] }}; border-radius: 999px;"></div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap cat-card-meta">
                                <span>EP Terisi: <strong class="text-dark js-st-ep">{{ $stEpTerisi }}/{{ $stEpAktif }} EP</strong></span>
                                <span>Temuan Open: <strong class="js-st-temuan {{ $stTemuanOpen > 0 ? 'text-danger' : 'text-success' }}">{{ $stTemuanOpen }}</strong></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end mt-3">
                    <a href="{{ route('dashboard.indikator-mutu') }}"
                       onclick="openMutuCategory(event, null); return false;"
                       class="text-decoration-none fw-semibold"
                       style="font-size: 0.8rem; color: #007774;">
                        Lihat Detail <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- ==========================================================
         KUADRAN 2: INSIDEN KESELAMATAN PASIEN (DATA LIVE)
    ========================================================== --}}
    @php
        $ikpDefaultTahun = (int) ($overviewIkp['tahun'] ?? date('Y'));
        $ikpBulanSingkat = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agt',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $ikpTotal = (int) ($overviewIkp['total'] ?? 0);
        $ikpPeta = $overviewIkp['peta_risiko'] ?? ['biru' => 0, 'hijau' => 0, 'kuning' => 0, 'merah' => 0];
        $ikpSkp = (int) ($overviewIkp['skp_terkait'] ?? 0);
        $ikpUnit = (int) ($overviewIkp['unit_terkait'] ?? 0);
        $ikpJenisList = $overviewIkp['jenis_insiden'] ?? [];
        $ikpBulanan = $overviewIkp['bulanan'] ?? [];
    @endphp
    <div class="col-12 col-xl-6">
        <div class="quadrant-card quadrant-clickable shadow-sm h-100 d-flex flex-column"
             onclick="openIkpFiltered(event, {})">
            <div class="quadrant-header flex-wrap">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-shield-exclamation" style="color: #dc2626; font-size: 1.05rem;"></i>
                    <h5 class="quadrant-title">Insiden Keselamatan Pasien</h5>
                </div>
                <div class="d-flex align-items-center gap-2" onclick="event.stopPropagation()">
                    <select id="ikpFilterTahun" class="form-select form-select-sm overview-select">
                        @foreach (($daftarTahunIkp ?? $daftarTahun) as $th)
                            <option value="{{ $th }}" {{ $ikpDefaultTahun == $th ? 'selected' : '' }}>Tahun {{ $th }}</option>
                        @endforeach
                    </select>
                    <select id="ikpFilterBulan" class="form-select form-select-sm overview-select">
                        <option value="all" selected>Semua Bulan</option>
                        @foreach ($namaBulan as $num => $label)
                            <option value="{{ $num }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            @php
                $petaItems = $overviewIkp['peta_risiko_items'] ?? [];
                $pitaTotal = array_sum(array_map(fn ($it) => (int) ($it['jumlah'] ?? 0), $petaItems));

                $rtData = $overviewIkp['response_time'] ?? [];
                $rtTepat = (int) ($rtData['tepat_waktu'] ?? 0);
                $rtPersen = (int) ($rtData['persen_tepat_waktu'] ?? 0);
                $rtLt24 = (int) ($rtData['lt_24h'] ?? 0);
                $rt2448 = (int) ($rtData['h24_48'] ?? 0);
                $rtGt48 = (int) ($rtData['gt_48h'] ?? 0);
            @endphp
            <div class="quadrant-body flex-grow-1 d-flex flex-column justify-content-between" id="ikpOverviewBody">
                <div>
                    {{-- 2 Kartu KPI Utama (Tinggi Seragam h-100) --}}
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <div class="kpi-mini-box ikp-clickable-kpi h-100 d-flex flex-column justify-content-between"
                                 role="button" tabindex="0"
                                 title="Lihat seluruh laporan IKP sesuai filter aktif"
                                 onclick="openIkpFiltered(event, {})"
                                 onkeydown="if(event.key==='Enter'||event.key===' '){openIkpFiltered(event, {})}">
                                <div class="kpi-mini-label">Total Insiden</div>
                                <div class="kpi-mini-value" id="ikpTotalInsiden">{{ $ikpTotal }}</div>
                                <div class="small text-muted mt-1" style="font-size: 0.72rem;">Laporan terverifikasi</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="kpi-mini-box ikp-clickable-kpi h-100 d-flex flex-column justify-content-between"
                                 id="ikpResponTimeBox"
                                 role="button" tabindex="0"
                                 onclick="openIkpFiltered(event, { respon_time: 'tepat_waktu' })"
                                 onkeydown="if(event.key==='Enter'||event.key===' '){openIkpFiltered(event, { respon_time: 'tepat_waktu' })}"
                                 title="< 1x24 Jam: {{ $rtLt24 }} | 1-2x24 Jam: {{ $rt2448 }} | > 2x24 Jam: {{ $rtGt48 }} (Klik untuk filter tepat waktu)">
                                <div class="kpi-mini-label">Respon Time &lt; 2x24 Jam</div>
                                <div class="d-flex align-items-baseline justify-content-between gap-1 flex-wrap">
                                    <div class="kpi-mini-value" style="color: #007774;" id="ikpResponTimePersen">{{ $rtPersen }}%</div>
                                    <span class="small text-muted" id="ikpResponTimeRatio" style="font-size: 0.72rem;">
                                        {{ $rtTepat }}/{{ $ikpTotal }} tepat waktu
                                    </span>
                                </div>
                                <div class="d-flex flex-wrap gap-1 mt-2" id="ikpResponTimeBreakdown" style="font-size: 0.68rem;">
                                    <span class="px-1 py-0 rounded fw-semibold"
                                          style="background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;"
                                          onclick="openIkpFiltered(event, { respon_time: 'lt_24h' })"
                                          title="Filter laporan < 1x24 jam">&lt;1x24j: {{ $rtLt24 }}</span>
                                    <span class="px-1 py-0 rounded fw-semibold"
                                          style="background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;"
                                          onclick="openIkpFiltered(event, { respon_time: '24_48h' })"
                                          title="Filter laporan 1-2x24 jam">1–2x24j: {{ $rt2448 }}</span>
                                    <span class="px-1 py-0 rounded fw-semibold"
                                          style="background:#fef3c7;color:#b45309;border:1px solid #fde68a;"
                                          onclick="openIkpFiltered(event, { respon_time: 'gt_48h' })"
                                          title="Filter laporan terlambat > 2x24 jam">&gt;2x24j: {{ $rtGt48 }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Sebaran Jenis Insiden (Angka Jumlah Saja) --}}
                    <div class="mb-3">
                        <div class="small fw-semibold text-muted mb-2" style="font-size: 0.78rem;">
                            Sebaran Jenis Insiden
                        </div>
                        <div class="ikp-jenis-grid" id="ikpJenisStrip">
                            @foreach ($ikpJenisList as $j)
                                <div class="ikp-jenis-card"
                                     role="button" tabindex="0"
                                     onclick="openIkpFiltered(event, { jenis_insiden: '{{ $j['kode'] }}' })"
                                     onkeydown="if(event.key==='Enter'||event.key===' '){openIkpFiltered(event, { jenis_insiden: '{{ $j['kode'] }}' })}"
                                     title="{{ $j['nama'] }} (Klik untuk filter)">
                                    <div class="ikp-jenis-label">{{ $j['singkat'] }}</div>
                                    <div class="ikp-jenis-count">{{ $j['jumlah'] }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Pita Risiko (Balok Gabungan Warna + Legenda 4 Kolom) --}}
                    <div class="mb-3" id="ikpPitaRisikoWrap">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-semibold text-muted" style="font-size: 0.78rem;">Pita Risiko</span>
                            <span class="small text-muted" id="ikpPitaTotalLabel" style="font-size: 0.74rem;">
                                {{ $pitaTotal > 0 ? $pitaTotal . ' Kasus' : 'Belum ada data' }}
                            </span>
                        </div>
                        <div class="ikp-risk-bar" id="ikpPitaRisikoBar" title="{{ $pitaTotal > 0 ? "Total {$pitaTotal} insiden ter-grade" : 'Belum ada insiden' }}">
                            @foreach ($petaItems as $pi)
                                @php
                                    $piCount = (int) ($pi['jumlah'] ?? 0);
                                    $piPct = $pitaTotal > 0 ? round(($piCount / $pitaTotal) * 100, 2) : 0;
                                    $piHex = $pi['warna_hex'] ?? '#64748b';
                                    $piText = $pi['text_color'] ?? '#ffffff';
                                @endphp
                                @if ($piCount > 0)
                                    <div class="ikp-risk-seg" style="width: {{ $piPct }}%; background: {{ $piHex }}; color: {{ $piText }};"
                                         role="button" onclick="openIkpFiltered(event, { grade_risiko: '{{ e($pi['grade']) }}' })"
                                         title="Grade {{ $pi['label'] }}: {{ $piCount }} kasus ({{ round($piPct) }}%) — Klik untuk filter">
                                        {{ $piPct >= 8 ? $piCount : '' }}
                                    </div>
                                @endif
                            @endforeach
                        </div>
                        <div class="ikp-risk-legend" id="ikpPitaRisikoLegend">
                            @foreach ($petaItems as $pi)
                                @php
                                    $piCount = (int) ($pi['jumlah'] ?? 0);
                                    $piPct = $pitaTotal > 0 ? round(($piCount / $pitaTotal) * 100) : 0;
                                    $piHex = $pi['warna_hex'] ?? '#64748b';
                                @endphp
                                <div class="ikp-risk-legend-item" role="button" tabindex="0"
                                     onclick="openIkpFiltered(event, { grade_risiko: '{{ e($pi['grade']) }}' })"
                                     onkeydown="if(event.key==='Enter'||event.key===' '){openIkpFiltered(event, { grade_risiko: '{{ e($pi['grade']) }}' })}"
                                     title="Filter Pita Risiko {{ $pi['label'] }}">
                                    <span class="ikp-risk-dot" style="background:{{ $piHex }};"></span>
                                    <span>{{ $pi['label'] }}</span>
                                    <strong>{{ $piCount }}</strong>
                                    <span class="ikp-risk-legend-pct">({{ $piPct }}%)</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div class="small fw-semibold text-muted" style="font-size: 0.78rem;">
                            Status Bulanan (<span id="ikpYearLabel">{{ $ikpDefaultTahun }}</span>)
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-3" style="font-size: 0.74rem; color: #475569; font-weight: 600;">
                            <span><span class="legend-dot" style="background: #2e9460;"></span>Nihil</span>
                            <span><span class="legend-dot" style="background: #2563eb;"></span>Ada Insiden</span>
                            <span><span class="legend-dot" style="background: #cbd5e1;"></span>Belum Berjalan</span>
                        </div>
                    </div>
                    <div class="ikp-month-grid" id="ikpMonthGrid" onclick="event.stopPropagation()">
                        @foreach ($ikpBulanSingkat as $mNum => $mShort)
                            @php
                                $mData = $ikpBulanan[$mNum] ?? ['status' => 'good', 'insiden' => 0, 'is_future' => false];
                                $isFuture = (bool) ($mData['is_future'] ?? ($mData['status'] === 'future'));
                                $insCount = (int) ($mData['insiden'] ?? 0);
                                $isGood = !$isFuture && $insCount === 0;
                                $boxClass = $isFuture ? 'is-future' : ($isGood ? 'is-good' : 'is-bad');
                                $boxTitle = $isFuture
                                    ? "{$namaBulan[$mNum]}: Belum berjalan"
                                    : ($isGood ? "{$namaBulan[$mNum]}: Nihil (0 insiden)" : "{$namaBulan[$mNum]}: {$insCount} insiden");
                                $boxStatusText = $isFuture ? '-' : ($isGood ? 'Nihil' : "{$insCount} Kasus");
                            @endphp
                            <div class="ikp-month-box {{ $boxClass }}"
                                 data-month="{{ $mNum }}"
                                 data-insiden="{{ $insCount }}"
                                 data-future="{{ $isFuture ? '1' : '0' }}"
                                 title="{{ $boxTitle }}"
                                 style="cursor: {{ $isFuture ? 'default' : 'pointer' }};">
                                <div class="ikp-month-name">{{ $mShort }}</div>
                                <div class="ikp-month-status">{{ $boxStatusText }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ==========================================================
         KUADRAN 3: MANAJEMEN RISIKO (DATA LIVE — 6 KARTU BERWARNA)
    ========================================================== --}}
    @php
        $mr = $overviewRisiko ?? [];
        $mrTahun = (int) ($mr['tahun'] ?? date('Y'));
        $mrBulan = (int) ($mr['bulan'] ?? date('n'));
        $mrBulanLabel = $mr['bulan_label'] ?? ($namaBulan[$mrBulan] ?? '');
        $mrQuarter = $mr['quarter'] ?? ('Q' . (int) ceil($mrBulan / 3));
        $mrCards = $mr['cards'] ?? [];
        $mrSpi = $mr['audit_spi'] ?? ['quarter' => $mrQuarter, 'terpenuhi' => 0, 'total' => 0, 'persen' => 0];
        $mrEks = $mr['pelaporan_eksternal'] ?? ['terlapor' => 0, 'target' => 12, 'persen' => 0];

        $mrRiskBoxList = [
            [
                'key' => 'tingkat_rs',
                'label' => 'Risk Register Tingkat RS',
                'bg' => '#eff6ff', 'border' => '#bfdbfe', 'track' => '#dbeafe', 'bar' => '#2563eb', 'text' => '#1d4ed8',
            ],
            [
                'key' => 'tingkat_unit',
                'label' => 'Risk Register Tingkat Unit',
                'bg' => '#f0f9ff', 'border' => '#bae6fd', 'track' => '#e0f2fe', 'bar' => '#0284c7', 'text' => '#0369a1',
            ],
            [
                'key' => 'ppi',
                'label' => 'Risk Register PPI',
                'bg' => '#fefce8', 'border' => '#fde047', 'track' => '#fef08a', 'bar' => '#ca8a04', 'text' => '#a16207',
            ],
            [
                'key' => 'k3',
                'label' => 'Risk Register K3',
                'bg' => '#fff1f2', 'border' => '#fecdd3', 'track' => '#ffe4e6', 'bar' => '#e11d48', 'text' => '#be123c',
            ],
        ];
    @endphp
    <div class="col-12 col-xl-6">
        <div class="quadrant-card quadrant-clickable shadow-sm h-100 d-flex flex-column"
             onclick="window.location.href='{{ route('manajemen-risiko.index', ['tahun' => $mrTahun, 'bulan' => $mrBulan]) }}'">
            <div class="quadrant-header flex-wrap">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-clipboard2-pulse" style="color: #d97706; font-size: 1.05rem;"></i>
                    <h5 class="quadrant-title">Manajemen Risiko</h5>
                </div>
                <span class="text-muted fw-semibold" style="font-size: 0.76rem;">
                    {{ $mrBulanLabel }} {{ $mrTahun }} &middot; {{ $mrQuarter }}
                </span>
            </div>
            <div class="quadrant-body flex-grow-1 d-flex flex-column justify-content-between">
                {{-- Ringkasan 3 Metrik Utama Manajemen Risiko --}}
                <div class="row g-2 mb-3">
                    <div class="col-4">
                        <div class="kpi-mini-box">
                            <div class="kpi-mini-label">Risiko Aktif</div>
                            <div class="kpi-mini-value" style="color: #1d4ed8;">
                                {{ (int) ($mr['total_aktif'] ?? 0) }}
                            </div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="kpi-mini-box">
                            <div class="kpi-mini-label">Terpantau</div>
                            <div class="kpi-mini-value" style="color: #007774;">
                                {{ (int) ($mr['total_terpantau'] ?? 0) }}<span class="fs-6 fw-normal text-muted">/{{ (int) ($mr['total_aktif'] ?? 0) }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="kpi-mini-box">
                            <div class="kpi-mini-label">Ada Kejadian</div>
                            <div class="kpi-mini-value {{ (int) ($mr['total_kejadian'] ?? 0) > 0 ? 'text-danger' : 'text-success' }}">
                                {{ (int) ($mr['total_kejadian'] ?? 0) }}
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Grid 6 Kartu Berwarna (Pola Identik Kuadran 1: 2x3 di Desktop, 3x2 di Mobile) --}}
                <div class="row g-2">
                    @foreach ($mrRiskBoxList as $box)
                        @php
                            $stat = $mrCards[$box['key']] ?? ['risiko_aktif' => 0, 'terpantau' => 0, 'ada_kejadian' => 0, 'persen_pantau' => 0];
                            $targetUrl = route('manajemen-risiko.index', [
                                'kategori' => $box['key'],
                                'tahun' => $mrTahun,
                                'bulan' => $mrBulan,
                            ]);
                        @endphp
                        <div class="col-6 col-md-4">
                            <div class="cat-card"
                                 role="button" tabindex="0"
                                 title="Buka {{ $box['label'] }} ({{ $mrBulanLabel }} {{ $mrTahun }})"
                                 onclick="event.stopPropagation(); window.location.href='{{ $targetUrl }}'"
                                 onkeydown="if(event.key==='Enter'||event.key===' '){event.stopPropagation(); window.location.href='{{ $targetUrl }}'}"
                                 style="background-color: {{ $box['bg'] }}; border-color: {{ $box['border'] }};">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <span class="cat-card-title" style="color: {{ $box['text'] }};">{{ $box['label'] }}</span>
                                    <span class="cat-card-pct" style="color: {{ $box['text'] }};">{{ $stat['persen_pantau'] }}%</span>
                                </div>
                                <div class="progress mb-2" style="height: 6px; background-color: {{ $box['track'] }}; border-radius: 999px;">
                                    <div class="progress-bar" role="progressbar" style="width: {{ $stat['persen_pantau'] }}%; background-color: {{ $box['bar'] }}; border-radius: 999px;"></div>
                                </div>
                                <div class="cat-card-meta d-flex justify-content-between">
                                    <span>Risiko Aktif</span>
                                    <strong class="text-dark">{{ $stat['risiko_aktif'] }}</strong>
                                </div>
                                <div class="cat-card-meta d-flex justify-content-between mt-1">
                                    <span>Kejadian ({{ $mrBulanLabel ? substr($mrBulanLabel, 0, 3) : '' }})</span>
                                    <strong class="{{ $stat['ada_kejadian'] > 0 ? 'text-danger' : 'text-dark' }}">
                                        {{ $stat['ada_kejadian'] }}/{{ $stat['terpantau'] }}
                                    </strong>
                                </div>
                            </div>
                        </div>
                    @endforeach

                    {{-- Kartu 5: Audit SPI (Slate / Abu-abu — Live DB) --}}
                    @php
                        $spiUrl = route('audit-spi.index', ['tahun' => $mrTahun, 'quarter' => $mrSpi['quarter']]);
                        $eksUrl = route('pelaporan-eksternal.index', ['tahun' => $mrTahun, 'bulan' => $mrBulan]);
                    @endphp
                    <div class="col-6 col-md-4">
                        <div class="cat-card"
                             role="button" tabindex="0"
                             title="Buka Audit SPI — Progres Triwulan {{ $mrSpi['quarter'] }} {{ $mrTahun }}"
                             onclick="event.stopPropagation(); window.location.href='{{ $spiUrl }}'"
                             onkeydown="if(event.key==='Enter'||event.key===' '){event.stopPropagation(); window.location.href='{{ $spiUrl }}'}"
                             style="background-color: #f8fafc; border-color: #cbd5e1;">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <span class="cat-card-title" style="color: #475569;">Audit SPI</span>
                                <span class="cat-card-pct" style="color: #475569;">{{ $mrSpi['persen'] }}%</span>
                            </div>
                            <div class="progress mb-2" style="height: 6px; background-color: #e2e8f0; border-radius: 999px;">
                                <div class="progress-bar" role="progressbar" style="width: {{ $mrSpi['persen'] }}%; background-color: #64748b; border-radius: 999px;"></div>
                            </div>
                            <div class="cat-card-meta d-flex justify-content-between">
                                <span>Terpenuhi ({{ $mrSpi['quarter'] }})</span>
                                <strong class="text-dark">{{ $mrSpi['terpenuhi'] }}/{{ $mrSpi['total'] }}</strong>
                            </div>
                            <div class="cat-card-meta d-flex justify-content-between mt-1">
                                <span>Menunggu Verif</span>
                                <strong class="text-dark">{{ (int) ($mrSpi['menunggu'] ?? 0) }}</strong>
                            </div>
                        </div>
                    </div>

                    {{-- Kartu 6: Pelaporan Eksternal (Hijau / Emerald — Live DB) --}}
                    <div class="col-6 col-md-4">
                        <div class="cat-card"
                             role="button" tabindex="0"
                             title="Buka Pelaporan Eksternal — {{ $mrEks['terlapor'] }}/{{ $mrEks['target'] }} Lapor ({{ $mrBulanLabel }} {{ $mrTahun }})"
                             onclick="event.stopPropagation(); window.location.href='{{ $eksUrl }}'"
                             onkeydown="if(event.key==='Enter'||event.key===' '){event.stopPropagation(); window.location.href='{{ $eksUrl }}'}"
                             style="background-color: #ecfdf5; border-color: #a7f3d0;">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <span class="cat-card-title" style="color: #047857;">Pelaporan Eksternal</span>
                                <span class="cat-card-pct" style="color: #047857;">{{ $mrEks['persen'] }}%</span>
                            </div>
                            <div class="progress mb-2" style="height: 6px; background-color: #d1fae5; border-radius: 999px;">
                                <div class="progress-bar" role="progressbar" style="width: {{ $mrEks['persen'] }}%; background-color: #059669; border-radius: 999px;"></div>
                            </div>
                            <div class="cat-card-meta d-flex justify-content-between">
                                <span>Bulan Berjalan</span>
                                <strong class="text-dark">{{ $mrEks['terlapor'] }}/{{ $mrEks['target'] }} Lapor</strong>
                            </div>
                            <div class="cat-card-meta d-flex justify-content-between mt-1">
                                <span>Belum Lapor</span>
                                <strong class="{{ (int) ($mrEks['belum'] ?? 0) > 0 ? 'text-danger' : 'text-success' }}">{{ (int) ($mrEks['belum'] ?? max(0, $mrEks['target'] - $mrEks['terlapor'])) }}</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mt-3">
                    <span class="small text-muted" style="font-size: 0.76rem;">
                        @if (($mr['usulan_pending'] ?? 0) > 0)
                            <span class="fw-semibold text-warning">{{ $mr['usulan_pending'] }} usulan baru menunggu review</span>
                        @else
                            Pemantauan Risk Register aktif
                        @endif
                    </span>
                    <a href="{{ route('manajemen-risiko.index', ['tahun' => $mrTahun, 'bulan' => $mrBulan]) }}"
                       onclick="event.stopPropagation()"
                       class="text-decoration-none fw-semibold"
                       style="font-size: 0.8rem; color: #007774;">
                        Lihat Detail <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- ==========================================================
         KUADRAN 4: BUDAYA KESELAMATAN (DATA LIVE — ROLLING 3 TAHUN)
    ========================================================== --}}
    @php
        $budayaYears = $overviewBudaya['years'] ?? [];
        $budayaAverages = $overviewBudaya['averages'] ?? [];
        $budayaPalette = ['#cbd5e1', '#52b2b0', '#007774'];
        $budayaYearLabel = count($budayaYears) >= 2
            ? min($budayaYears) . ' – ' . max($budayaYears)
            : (count($budayaYears) === 1 ? 'Tahun ' . $budayaYears[0] : 'Belum Ada Data');
    @endphp
    <div class="col-12 col-xl-6">
        <div class="quadrant-card quadrant-clickable shadow-sm h-100 d-flex flex-column"
             onclick="window.location.href='{{ route('budaya-keselamatan.index') }}'">
            <div class="quadrant-header">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-people-fill" style="color: #25396f; font-size: 1.05rem;"></i>
                    <h5 class="quadrant-title">Budaya Keselamatan</h5>
                </div>
                <span class="text-muted fw-semibold" style="font-size: 0.76rem;">
                    Tren 3 Tahun ({{ $budayaYearLabel }})
                </span>
            </div>
            <div class="quadrant-body flex-grow-1 d-flex flex-column justify-content-between">
                {{-- Ringkasan Rata-rata 3 Tahun Terakhir (Otomatis Rolling) --}}
                @if (!empty($budayaAverages))
                    <div class="row g-2 mb-3">
                        @foreach ($budayaAverages as $idx => $avgRow)
                            @php
                                $isLatest = $idx === count($budayaAverages) - 1;
                                $valColor = $isLatest ? '#007774' : ($idx === count($budayaAverages) - 2 ? '#0f766e' : '#64748b');
                                $delta = $avgRow['delta'];
                            @endphp
                            <div class="col-{{ count($budayaAverages) === 1 ? '12' : (count($budayaAverages) === 2 ? '6' : '4') }}">
                                <div class="kpi-mini-box h-100">
                                    <div class="kpi-mini-label">Skor {{ $avgRow['tahun'] }}</div>
                                    <div class="d-flex align-items-baseline gap-1 flex-wrap">
                                        <span class="kpi-mini-value" style="font-size: 1.25rem; color: {{ $valColor }};">
                                            {{ number_format($avgRow['rata_rata'], 2, ',', '.') }}%
                                        </span>
                                        @if ($delta !== null)
                                            <span style="font-size: 0.7rem; font-weight: 700; color: {{ $delta >= 0 ? '#16a34a' : '#dc2626' }};">
                                                {{ $delta >= 0 ? '+' : '' }}{{ number_format($delta, 1, ',', '.') }}%
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div onclick="event.stopPropagation()">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <span class="small fw-semibold text-muted" style="font-size: 0.78rem;">
                            Skor per Dimensi Budaya (%) &middot; <span class="fw-normal">Klik batang untuk drill-down</span>
                        </span>
                        <div class="d-flex align-items-center gap-3" style="font-size: 0.74rem; color: #475569; font-weight: 600;">
                            @foreach ($budayaYears as $yIdx => $yr)
                                <span class="d-inline-flex align-items-center gap-1">
                                    <span class="legend-dot" style="background: {{ $budayaPalette[$yIdx] ?? '#007774' }};"></span>{{ $yr }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                    <div style="height: 185px; position: relative;">
                        <canvas id="budayaKeselamatanChart" style="cursor: pointer;"></canvas>
                    </div>
                </div>

                <div class="d-flex justify-content-end mt-2">
                    <a href="{{ route('budaya-keselamatan.index') }}"
                       onclick="event.stopPropagation()"
                       class="text-decoration-none fw-semibold d-inline-flex align-items-center gap-1"
                       style="font-size: 0.82rem; color: #007774;">
                        <span>Lihat Detail &amp; Drill-Down</span>
                        <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script src="{{ asset('js/chart.umd.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Filter AJAX khusus Kuadran 1 (Indikator Mutu) tanpa memengaruhi kuadran lain
    const filterTahunEl = document.getElementById('mutuFilterTahun');
    const filterBulanEl = document.getElementById('mutuFilterBulan');
    const mutuBodyEl = document.getElementById('mutuOverviewBody');
    const overviewMutuUrl = "{{ route('dashboard.overview-mutu') }}";

    async function refreshOverviewMutu() {
        if (!filterTahunEl || !filterBulanEl || !mutuBodyEl) return;
        const params = new URLSearchParams({
            tahun: filterTahunEl.value,
            bulan: filterBulanEl.value
        });
        mutuBodyEl.style.opacity = '0.5';
        try {
            const res = await fetch(`${overviewMutuUrl}?${params.toString()}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) throw new Error('Gagal memuat data');
            const data = await res.json();

            const terisiEl = document.getElementById('mutuTotalTerisi');
            const belumEl = document.getElementById('mutuTotalBelum');
            const pdsaEl = document.getElementById('mutuTotalPdsa');

            if (terisiEl) {
                terisiEl.innerHTML = `${data.total_terisi}<span class="fs-6 fw-normal text-muted">/${data.total_indikator}</span>`;
            }
            if (belumEl) {
                belumEl.textContent = data.total_belum;
            }
            if (pdsaEl) {
                pdsaEl.innerHTML = `${data.total_pdsa_terisi}<span class="fs-6 fw-normal text-muted">/${data.total_pdsa_total}</span>`;
            }

            (data.categories || []).forEach(function (cat) {
                const card = document.querySelector(`#mutuCategoriesGrid .cat-card[data-cat="${cat.key}"]`);
                if (!card) return;
                const pct = cat.total > 0 ? Math.round((cat.terisi / cat.total) * 100) : 0;
                const pctEl = card.querySelector('.js-cat-pct');
                const barEl = card.querySelector('.js-cat-bar');
                const catTerisiEl = card.querySelector('.js-cat-terisi');
                const catPdsaEl = card.querySelector('.js-cat-pdsa');

                if (pctEl) pctEl.textContent = `${pct}%`;
                if (barEl) barEl.style.width = `${pct}%`;
                if (catTerisiEl) catTerisiEl.textContent = `${cat.terisi}/${cat.total}`;
                if (catPdsaEl && cat.has_pdsa) catPdsaEl.textContent = `${cat.pdsa_terisi}/${cat.pdsa_total}`;
            });

            if (data.starkes) {
                const stCard = document.getElementById('starkesOverviewCard');
                if (stCard) {
                    const st = data.starkes;
                    const stStatus = st.status || {};
                    const capEl = stCard.querySelector('.js-st-capaian');
                    const badgeEl = stCard.querySelector('.js-st-badge');
                    const barEl = stCard.querySelector('.js-st-bar');
                    const epEl = stCard.querySelector('.js-st-ep');
                    const tmEl = stCard.querySelector('.js-st-temuan');

                    if (capEl) {
                        capEl.textContent = st.capaian_persen !== null && st.capaian_persen !== undefined
                            ? Number(st.capaian_persen).toFixed(1).replace('.', ',') + '%'
                            : '—';
                        capEl.style.color = stStatus.color === '#94a3b8' ? '#475569' : (stStatus.color || '#007774');
                    }
                    if (badgeEl && stStatus.label) {
                        badgeEl.textContent = stStatus.label;
                        badgeEl.style.background = stStatus.bg || '#f1f5f9';
                        badgeEl.style.color = stStatus.text || '#475569';
                        badgeEl.style.borderColor = stStatus.border || '#cbd5e1';
                    }
                    if (barEl) {
                        const w = st.capaian_persen !== null && st.capaian_persen !== undefined
                            ? Math.min(100, Number(st.capaian_persen))
                            : Number(st.progres_persen || 0);
                        barEl.style.width = `${w}%`;
                        barEl.style.backgroundColor = stStatus.color || '#94a3b8';
                    }
                    if (epEl) epEl.textContent = `${st.ep_terisi ?? 0}/${st.ep_aktif ?? 0} EP`;
                    if (tmEl) {
                        const openCnt = Number(st.temuan_open || 0);
                        tmEl.textContent = openCnt;
                        tmEl.classList.toggle('text-danger', openCnt > 0);
                        tmEl.classList.toggle('text-success', openCnt <= 0);
                    }
                }
            }
        } catch (err) {
            console.error(err);
        } finally {
            mutuBodyEl.style.opacity = '1';
        }
    }

    if (filterTahunEl) filterTahunEl.addEventListener('change', refreshOverviewMutu);
    if (filterBulanEl) filterBulanEl.addEventListener('change', refreshOverviewMutu);

    // Kuadran 2: Filter independen Tahun & Bulan + Status Bulanan IKP (Live AJAX)
    const ikpFilterTahun = document.getElementById('ikpFilterTahun');
    const ikpFilterBulan = document.getElementById('ikpFilterBulan');
    const ikpYearLabel = document.getElementById('ikpYearLabel');
    const ikpBodyEl = document.getElementById('ikpOverviewBody');
    const ikpMonthBoxes = document.querySelectorAll('#ikpMonthGrid .ikp-month-box');
    const ikpTotalEl = document.getElementById('ikpTotalInsiden');
    const ikpPitaBarEl = document.getElementById('ikpPitaRisikoBar');
    const ikpPitaLegendEl = document.getElementById('ikpPitaRisikoLegend');
    const ikpPitaTotalLabelEl = document.getElementById('ikpPitaTotalLabel');
    const ikpRtBoxEl = document.getElementById('ikpResponTimeBox');
    const ikpRtPersenEl = document.getElementById('ikpResponTimePersen');
    const ikpRtRatioEl = document.getElementById('ikpResponTimeRatio');
    const ikpJenisStripEl = document.getElementById('ikpJenisStrip');
    const ikpOverviewUrl = @json(route('dashboard.overview-ikp'));

    async function refreshOverviewIkp() {
        const selectedYear = ikpFilterTahun ? ikpFilterTahun.value : '';
        const selectedMonth = ikpFilterBulan ? ikpFilterBulan.value : 'all';

        if (ikpYearLabel && selectedYear) {
            ikpYearLabel.textContent = selectedYear;
        }
        if (ikpBodyEl) ikpBodyEl.style.opacity = '0.55';

        try {
            const url = `${ikpOverviewUrl}?tahun=${encodeURIComponent(selectedYear)}&bulan=${encodeURIComponent(selectedMonth)}`;
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error('Gagal memuat data IKP');
            const data = await res.json();

            const total = Number(data.total || 0);
            if (ikpTotalEl) ikpTotalEl.textContent = total;

            const grades = Array.isArray(data.peta_risiko_items)
                ? data.peta_risiko_items.map(it => ({
                    key: String(it.grade || ''),
                    label: String(it.label || it.grade || ''),
                    color: String(it.warna_hex || '#64748b'),
                    textColor: String(it.text_color || '#ffffff'),
                    count: Number(it.jumlah || 0),
                }))
                : [];
            const nTotalPita = grades.reduce((acc, g) => acc + g.count, 0);

            if (ikpPitaTotalLabelEl) {
                ikpPitaTotalLabelEl.textContent = nTotalPita > 0 ? `${nTotalPita} Kasus` : 'Belum ada data';
            }

            const escAttr = (v) => String(v).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/'/g, '&#39;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

            if (ikpPitaLegendEl) {
                ikpPitaLegendEl.innerHTML = grades.map(g => {
                    const pct = nTotalPita > 0 ? Math.round((g.count / nTotalPita) * 100) : 0;
                    const safeKey = escAttr(g.key);
                    const safeLbl = escAttr(g.label);
                    const safeCol = escAttr(g.color);
                    return `<div class="ikp-risk-legend-item" role="button" tabindex="0" onclick="openIkpFiltered(event, { grade_risiko: '${safeKey}' })" title="Filter Pita Risiko ${safeLbl}">` +
                        `<span class="ikp-risk-dot" style="background:${safeCol};"></span>` +
                        `<span>${safeLbl}</span>` +
                        `<strong>${g.count}</strong>` +
                        `<span class="ikp-risk-legend-pct">(${pct}%)</span>` +
                        `</div>`;
                }).join('');
            }

            if (ikpPitaBarEl) {
                ikpPitaBarEl.title = nTotalPita > 0 ? `Total ${nTotalPita} insiden ter-grade` : 'Belum ada insiden';
                ikpPitaBarEl.innerHTML = grades.filter(s => s.count > 0).map(s => {
                    const pct = (s.count / nTotalPita) * 100;
                    const text = pct >= 8 ? s.count : '';
                    const safeKey = escAttr(s.key);
                    const safeLbl = escAttr(s.label);
                    const safeCol = escAttr(s.color);
                    const safeTxt = escAttr(s.textColor);
                    return `<div class="ikp-risk-seg" style="width: ${pct.toFixed(2)}%; background: ${safeCol}; color: ${safeTxt};" role="button" onclick="openIkpFiltered(event, { grade_risiko: '${safeKey}' })" title="Grade ${safeLbl}: ${s.count} kasus (${Math.round(pct)}%) — Klik untuk filter">${text}</div>`;
                }).join('');
            }

            const rt = data.response_time || {};
            const rtTepat = Number(rt.tepat_waktu || 0);
            const rtPersen = Number(rt.persen_tepat_waktu || 0);
            const rtLt24Val = Number(rt.lt_24h || 0);
            const rt2448Val = Number(rt.h24_48 || 0);
            const rtGt48Val = Number(rt.gt_48h || 0);
            if (ikpRtPersenEl) ikpRtPersenEl.textContent = `${rtPersen}%`;
            if (ikpRtRatioEl) ikpRtRatioEl.textContent = `${rtTepat}/${total} tepat waktu`;
            if (ikpRtBoxEl) {
                ikpRtBoxEl.title = `< 1x24 Jam: ${rtLt24Val} | 1-2x24 Jam: ${rt2448Val} | > 2x24 Jam: ${rtGt48Val} (Klik untuk filter tepat waktu)`;
            }
            const ikpRtBreakdownEl = document.getElementById('ikpResponTimeBreakdown');
            if (ikpRtBreakdownEl) {
                ikpRtBreakdownEl.innerHTML =
                    `<span class="px-1 py-0 rounded fw-semibold" style="background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;" onclick="openIkpFiltered(event, { respon_time: 'lt_24h' })" title="Filter laporan < 1x24 jam">&lt;1x24j: ${rtLt24Val}</span>` +
                    `<span class="px-1 py-0 rounded fw-semibold" style="background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;" onclick="openIkpFiltered(event, { respon_time: '24_48h' })" title="Filter laporan 1-2x24 jam">1–2x24j: ${rt2448Val}</span>` +
                    `<span class="px-1 py-0 rounded fw-semibold" style="background:#fef3c7;color:#b45309;border:1px solid #fde68a;" onclick="openIkpFiltered(event, { respon_time: 'gt_48h' })" title="Filter laporan terlambat > 2x24 jam">&gt;2x24j: ${rtGt48Val}</span>`;
            }

            if (ikpJenisStripEl && Array.isArray(data.jenis_insiden)) {
                ikpJenisStripEl.innerHTML = data.jenis_insiden.map(j =>
                    `<div class="ikp-jenis-card" role="button" tabindex="0" onclick="openIkpFiltered(event, { jenis_insiden: '${String(j.kode || '').replace(/'/g, '')}' })" title="${String(j.nama || '').replace(/"/g, '&quot;')} (Klik untuk filter)">` +
                    `<div class="ikp-jenis-label">${j.singkat}</div>` +
                    `<div class="ikp-jenis-count">${j.jumlah ?? 0}</div>` +
                    `</div>`
                ).join('');
            }

            const bulanan = data.bulanan || {};
            ikpMonthBoxes.forEach(function (box) {
                const m = box.getAttribute('data-month');
                const mObj = bulanan[m] || { insiden: 0, is_future: false };
                const isFuture = Boolean(mObj.is_future || mObj.status === 'future');
                const ins = Number(mObj.insiden || 0);
                const isGood = !isFuture && ins === 0;

                box.setAttribute('data-insiden', String(ins));
                box.setAttribute('data-future', isFuture ? '1' : '0');
                box.style.cursor = isFuture ? 'default' : 'pointer';
                box.classList.toggle('is-future', isFuture);
                box.classList.toggle('is-good', isGood);
                box.classList.toggle('is-bad', !isFuture && !isGood);
                box.classList.toggle('is-selected', !isFuture && selectedMonth !== 'all' && m === selectedMonth);

                const statusEl = box.querySelector('.ikp-month-status');
                if (statusEl) statusEl.textContent = isFuture ? '-' : (isGood ? 'Nihil' : `${ins} Kasus`);
            });
        } catch (err) {
            console.error(err);
        } finally {
            if (ikpBodyEl) ikpBodyEl.style.opacity = '1';
        }
    }

    if (ikpFilterTahun) ikpFilterTahun.addEventListener('change', refreshOverviewIkp);
    if (ikpFilterBulan) ikpFilterBulan.addEventListener('change', refreshOverviewIkp);

    ikpMonthBoxes.forEach(function (box) {
        box.addEventListener('click', function () {
            if (!ikpFilterBulan || this.getAttribute('data-future') === '1') return;
            const m = this.getAttribute('data-month');
            ikpFilterBulan.value = (ikpFilterBulan.value === m) ? 'all' : m;
            refreshOverviewIkp();
        });
    });

    // Kuadran 4: Grafik Perbandingan Skor 5 Dimensi Budaya Keselamatan (Live Rolling 3 Tahun)
    const budayaCtx = document.getElementById('budayaKeselamatanChart');
    const budayaLiveData = @json($overviewBudaya ?? ['years' => [], 'dimensi' => []]);
    const budayaDetailBaseUrl = @json(route('budaya-keselamatan.index'));
    if (budayaCtx && Array.isArray(budayaLiveData.dimensi) && budayaLiveData.dimensi.length > 0) {
        const formatIdNum = (v) => (v === null || v === undefined) ? '-' : String(v).replace('.', ',');
        const palette = ['#cbd5e1', '#52b2b0', '#007774'];
        const years = budayaLiveData.years || [];
        const dims = budayaLiveData.dimensi || [];

        const datasets = years.map((yr, idx) => ({
            label: String(yr),
            data: dims.map(d => (d.scores && d.scores[yr] !== undefined ? d.scores[yr] : null)),
            backgroundColor: palette[idx] || '#007774',
            borderRadius: 4,
            barPercentage: 0.82,
            categoryPercentage: 0.68,
            maxBarThickness: 18
        }));

        new Chart(budayaCtx, {
            type: 'bar',
            data: {
                labels: dims.map(d => d.nama_singkat),
                datasets: datasets
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                onClick: function (evt, elements) {
                    if (elements && elements.length > 0) {
                        const dimObj = dims[elements[0].index];
                        if (dimObj && dimObj.id) {
                            window.location.href = `${budayaDetailBaseUrl}?dimensi=${dimObj.id}`;
                        }
                    }
                },
                interaction: {
                    mode: 'index',
                    intersect: false
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            title: function (items) {
                                const d = dims[items[0].dataIndex];
                                return d ? d.nama : items[0].label;
                            },
                            label: function (ctx) {
                                return ` ${ctx.dataset.label}: ${formatIdNum(ctx.raw)}%`;
                            },
                            footer: function () {
                                return 'Klik untuk lihat rincian sub-indikator';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        border: { display: false },
                        ticks: {
                            stepSize: 25,
                            color: '#94a3b8',
                            font: { size: 10.5 },
                            callback: function (value) { return value + '%'; }
                        },
                        grid: { color: '#f1f5f9' }
                    },
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: {
                            color: '#334155',
                            font: { size: 11, weight: '600' },
                            padding: 4
                        }
                    }
                }
            }
        });
    }
});

window.openMutuCategory = function (event, catKey) {
    if (event) {
        event.stopPropagation();
    }
    const baseUrl = "{{ route('dashboard.indikator-mutu') }}";
    const params = new URLSearchParams();
    if (catKey) params.set('type', catKey);

    const tahunEl = document.getElementById('mutuFilterTahun');
    if (tahunEl && tahunEl.value) params.set('tahun', tahunEl.value);

    const bulanEl = document.getElementById('mutuFilterBulan');
    if (bulanEl && bulanEl.value) {
        params.set('bulan', bulanEl.value);
    }

    const qs = params.toString();
    window.location.href = qs ? (baseUrl + '?' + qs) : baseUrl;
};

window.openIkpFiltered = function (event, extraParams) {
    if (event) {
        event.stopPropagation();
    }
    const baseUrl = "{{ route('ikp.index') }}";
    const params = new URLSearchParams();

    const tahunEl = document.getElementById('ikpFilterTahun');
    if (tahunEl && tahunEl.value) params.set('tahun', tahunEl.value);

    const bulanEl = document.getElementById('ikpFilterBulan');
    if (bulanEl && bulanEl.value && bulanEl.value !== 'all') {
        params.set('bulan', bulanEl.value);
    }

    if (extraParams && typeof extraParams === 'object') {
        Object.entries(extraParams).forEach(([k, v]) => {
            if (v !== null && v !== undefined && v !== '') {
                params.set(k, String(v));
            }
        });
    }

    const qs = params.toString();
    window.location.href = qs ? (baseUrl + '?' + qs) : baseUrl;
};
</script>
@endpush
