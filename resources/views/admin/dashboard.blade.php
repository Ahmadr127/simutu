@extends('layouts.app')

@php
    $isAllUnits = !empty($canViewAllUnits);
    $unitLabel = !empty($unitDashboard['unit_names']) ? implode(', ', $unitDashboard['unit_names']) : 'unit kerja';
    $pageTitle = $isAllUnits ? 'Dashboard Indikator Mutu' : 'Grafik Indikator';
    $pageSubtitle = $isAllUnits
        ? 'Ringkasan capaian indikator mutu rumah sakit'
        : "Tren capaian dan ekspor PDF indikator mutu {$unitLabel}";
@endphp

{{-- Bagian Title Halaman --}}
@section('title', $pageTitle)
@section('subtitle', $pageSubtitle)

{{-- Bagian Konten Utama --}}
@section('content')
    <div class="page-content">
        <section class="row">
            <div class="col-12 col-lg-12">
                {{-- ===== RINGKASAN KPI (KHUSUS TIM MUTU / ADMIN) ===== --}}
                @if ($isAllUnits)
                    @include('admin.partials.cards')
                @endif

                {{-- Chart terpadu dengan filter indikator (IMN / IMPRS / Prioritas Unit / Kontrak / SPM) --}}
                @include('admin.partials.combined-chart')

            </div>

        </section>
    </div>

    @if ($isAllUnits)
    {{-- modal untuk card (khusus Tim Mutu / Admin) --}}
    <div class="modal fade" id="modalSudahIsi" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary">
                    <h5 class="text-white mb-0" id="modalSudahIsiTitle">Daftar Indikator Sudah Terisi ({{ $periodLabel ?? '' }})</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0" style="max-height: 500px; overflow-y: auto;">
                    <table class="table table-hover mb-0">
                        <thead class="sticky-top">
                            <tr>
                                <th style="width: 30%;">Nama Unit</th>
                                <th>Indikator Sudah Terisi</th>
                                <th>Progress</th>
                            </tr>
                        </thead>
                        <tbody id="modalSudahIsiTbody">
                            @forelse ($unitsSudah as $unit)
                                <tr>
                                    <td class="fw-bold text-primary">{{ $unit->nama_unit }}</td>
                                    <td>
                                        <ul class="mb-0 ps-3">
                                            @foreach ($unit->list_sudah as $ind)
                                                <li>{{ $ind }} </li>
                                            @endforeach
                                        </ul>
                                    </td>
                                    <td>
                                        <div class="fw-normal text-primary">
                                            {{ count($unit->list_sudah) }} / {{ $unit->total_indikator }}
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">Belum ada indikator yang terisi pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalBelumIsi" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-danger">
                    <h5 class="text-white mb-0" id="modalBelumIsiTitle">Daftar Indikator Belum Terisi ({{ $periodLabel ?? '' }})</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0" style="max-height: 500px; overflow-y: auto;">
                    <table class="table table-hover mb-0">
                        <thead class="sticky-top">
                            <tr>
                                <th style="width: 30%;">Nama Unit</th>
                                <th>Indikator Belum Terisi</th>
                                <th>Progress</th>
                            </tr>
                        </thead>
                        <tbody id="modalBelumIsiTbody">
                            @foreach ($unitsBelum as $unit)
                                <tr>
                                    <td class="fw-bold text-danger">{{ $unit->nama_unit }}</td>
                                    <td>
                                        <ul class="mb-0 ps-3">
                                            @foreach ($unit->list_belum as $ind)
                                                <li>{{ $ind }}</li>
                                            @endforeach
                                        </ul>
                                    </td>
                                    <td class="fw-bold text-danger">
                                        <div class="fw-normal">{{ count($unit->list_sudah) }} /
                                            {{ count($unit->list_sudah) + count($unit->list_belum) }}
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    @endif
    <div class="modal fade" id="modalDetailChart" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-xl">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-primary text-white border-bottom-0 py-3 px-4" style="border-radius: .5rem .5rem 0 0;">
                    <div>
                        <h5 class="modal-title mb-1 fw-bold" id="mdIndikatorTitle" style="color:#fff; font-size: 1.25rem; line-height: 1.35;">Nama Indikator</h5>
                        <div class="d-flex flex-wrap gap-3" style="font-size: 0.95rem; color: rgba(255,255,255,0.95); font-weight: 500;">
                            <span id="mdIndikatorUnit"><i class="bi bi-hospital me-1"></i> Unit</span>
                            <span id="mdIndikatorKategori"><i class="bi bi-tags me-1"></i> Kategori</span>
                            <span id="mdIndikatorStandar"><i class="bi bi-bullseye me-1"></i> Standar</span>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body p-0 bg-light">
                    <!-- Modal Loader -->
                    <div id="mdLoader" class="d-flex justify-content-center align-items-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <span class="ms-3 fw-semibold text-secondary fs-6">Sedang memuat rincian data...</span>
                    </div>

                    <!-- Modal Content -->
                    <div id="mdContent" class="d-none p-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div>
                                <p class="mb-0 text-muted" style="font-size: 0.88rem; font-weight: 600;">Indikator yang dipilih</p>
                                <h6 class="fw-bold mb-0 text-dark" id="mdIndikatorTitleBody" style="font-size: 1.1rem; line-height: 1.35;">—</h6>
                            </div>
                            <div class="btn-group shadow-sm" role="group" id="mdQuarterGroup">
                                <button class="btn btn-primary active md-btn-quarter" data-q="Tahun">All</button>
                                <button class="btn btn-light md-btn-quarter border" data-q="S1">S1</button>
                                <button class="btn btn-light md-btn-quarter border" data-q="S2">S2</button>
                                <button class="btn btn-light md-btn-quarter border" data-q="Q1">Q1</button>
                                <button class="btn btn-light md-btn-quarter border" data-q="Q2">Q2</button>
                                <button class="btn btn-light md-btn-quarter border" data-q="Q3">Q3</button>
                                <button class="btn btn-light md-btn-quarter border" data-q="Q4">Q4</button>
                            </div>
                        </div>
                        <div class="row g-4 mb-4">
                            <!-- Left: Chart -->
                            <div class="col-lg-7">
                                <div class="bg-white p-4 h-100 rounded shadow-sm border d-flex flex-column">
                                    <div class="d-flex justify-content-end align-items-center mb-3">
                                        <div class="chart-legend d-flex gap-3 fw-semibold text-dark" style="font-size: 0.92rem;">
                                            <span><span class="legend-dot pencapaian" style="background:#e63757; width: 10px; height: 10px;"></span> Pencapaian</span>
                                            <span><span class="legend-dot standar" style="border: 2px dashed #2c7be5; width: 10px; height: 10px;"></span> Standar</span>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1" style="position:relative; min-height: 300px;">
                                        <canvas id="mdChartCanvas"></canvas>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Right: Table N,D,% -->
                            <div class="col-lg-5">
                                <div class="bg-white p-4 h-100 rounded shadow-sm border">
                                    <h6 class="fw-bold mb-3 text-dark" style="font-size: 1.05rem;"><i class="bi bi-table text-primary me-2"></i>Rincian Nilai Bulanan</h6>
                                    <div class="table-responsive">
                                        <table class="table table-bordered text-center mb-0 align-middle md-readable-table">
                                            <thead class="table-light">
                                                <tr>
                                                    <th class="align-middle" style="width: 18%">Bulan</th>
                                                    <th class="align-middle fw-bold" id="mdLabelNum" style="width: 26%">N</th>
                                                    <th class="align-middle fw-bold" id="mdLabelDenom" style="width: 26%">D</th>
                                                    <th class="align-middle" style="width: 30%">Pencapaian</th>
                                                </tr>
                                            </thead>
                                            <tbody id="mdTbodyBulanan">
                                                <!-- Injected via JS -->
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Bottom: PDSA -->
                        <div class="row g-0">
                            <div class="col-12">
                                <div class="bg-white p-4 rounded shadow-sm border">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                        <h6 class="fw-bold mb-0 text-dark" style="font-size: 1.05rem;"><i class="bi bi-clipboard-check text-primary me-2"></i>Status PDSA</h6>
                                        <div class="dropup d-none" id="mdEditPdsaWrapper">
                                            <button type="button"
                                                class="btn btn-primary dropdown-toggle d-inline-flex align-items-center gap-2 fw-semibold"
                                                id="mdBtnEditPdsa"
                                                data-bs-toggle="dropdown"
                                                data-bs-display="static"
                                                aria-expanded="false"
                                                style="font-size: 0.92rem; padding: 0.42rem 0.95rem;">
                                                <i class="bi bi-pencil-square"></i>
                                                <span>Edit PDSA</span>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-lg border" id="mdEditPdsaMenu" style="min-width: 310px; font-size: 0.94rem; border-radius: 10px; z-index: 1080;">
                                                <!-- Injected via JS -->
                                            </ul>
                                        </div>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-hover table-bordered mb-0 align-middle md-pdsa-table">
                                            <thead class="table-light text-center">
                                                <tr>
                                                    <th style="width: 9%">Quarter</th>
                                                    <th style="width: 13%">Status</th>
                                                    <th class="text-start" style="width: 19.5%">Plan</th>
                                                    <th class="text-start" style="width: 19.5%">Do</th>
                                                    <th class="text-start" style="width: 19.5%">Study</th>
                                                    <th class="text-start" style="width: 19.5%">Act</th>
                                                </tr>
                                            </thead>
                                            <tbody id="mdTbodyPdsa">
                                                <!-- Injected via JS -->
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@push('css')
<style>
    /* Pastikan modal detail grafik selalu muat di viewport (aman dengan body zoom: 90%), bebas scroll horizontal, & bisa di-scroll vertikal sampai tabel PDSA */
    #modalDetailChart {
        overflow-x: hidden !important;
    }
    #modalDetailChart .modal-dialog {
        max-width: min(1240px, 92vw);
        width: calc(100% - 2rem);
        max-height: calc(100vh - 3.5rem) !important;
        margin: 1.75rem auto !important;
        align-items: flex-start;
    }
    #modalDetailChart .modal-content {
        width: 100%;
        max-height: calc(100vh - 3.5rem) !important;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    #modalDetailChart .modal-header {
        flex-shrink: 0;
    }
    #modalDetailChart .modal-body {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto !important;
        overflow-x: hidden !important;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
    }
    #modalDetailChart .table-responsive {
        overflow-x: hidden !important;
    }

    /* Tipografi & kontras tinggi khusus modal detail grafik agar mudah dibaca pengguna senior */
    #modalDetailChart #mdQuarterGroup .md-btn-quarter {
        font-size: 0.92rem;
        font-weight: 600;
        padding: 0.4rem 0.78rem;
    }
    #modalDetailChart .md-readable-table {
        width: 100%;
        table-layout: fixed;
        font-size: 0.96rem;
        color: #0f172a;
        font-variant-numeric: tabular-nums;
    }
    #modalDetailChart .md-readable-table thead th {
        font-size: 0.9rem;
        font-weight: 700;
        color: #1e293b;
        padding: 0.5rem 0.4rem;
        min-width: 0 !important;
        overflow-wrap: break-word;
        word-break: break-word;
    }
    #modalDetailChart .md-readable-table tbody td {
        padding: 0.45rem 0.4rem;
        font-weight: 500;
        min-width: 0 !important;
        overflow-wrap: break-word;
        word-break: break-word;
    }
    #modalDetailChart .md-pdsa-table {
        width: 100%;
        table-layout: fixed;
        font-size: 0.94rem;
        color: #0f172a;
    }
    #modalDetailChart .md-pdsa-table thead th {
        font-size: 0.9rem;
        font-weight: 700;
        color: #1e293b;
        padding: 0.55rem 0.55rem;
        min-width: 0 !important;
        overflow-wrap: break-word;
    }
    #modalDetailChart .md-pdsa-table tbody td {
        padding: 0.6rem 0.55rem;
        line-height: 1.5;
        min-width: 0 !important;
        overflow-wrap: anywhere;
        word-break: break-word;
    }
    #modalDetailChart .md-pdsa-table .badge {
        font-size: 0.82rem;
        padding: 0.38rem 0.55rem;
        white-space: normal;
    }
    #modalDetailChart .md-val-ok {
        color: #15803d !important;
        font-weight: 700;
    }
    #modalDetailChart .md-val-fail {
        color: #b91c1c !important;
        font-weight: 700;
    }
    #modalDetailChart #mdEditPdsaWrapper {
        position: relative;
    }
    #modalDetailChart #mdEditPdsaMenu {
        right: 0 !important;
        left: auto !important;
        bottom: calc(100% + 6px) !important;
        top: auto !important;
        transform: none !important;
    }
    #modalDetailChart #mdEditPdsaMenu .dropdown-item {
        padding: 0.58rem 0.9rem;
        white-space: nowrap;
    }
    #modalDetailChart #mdEditPdsaMenu .dropdown-item:hover:not(.disabled) {
        background-color: #f0fdfa;
    }

    /* Custom hover effect for the PDF Download button */
    .btn-pdf-export {
        background-color: #dc3545 !important;
        border-color: #dc3545 !important;
        color: white !important;
    }
    .btn-pdf-export:hover,
    .btn-pdf-export:focus,
    .btn-pdf-export.show {
        background-color: #e9ecef !important;
        border-color: #e9ecef !important;
        color: #495057 !important;
    }

    /* --- Detail Modal: Dark Mode Only Overrides ---
       These rules ONLY fire when [data-bs-theme="dark"] is active.
       Light mode is completely untouched. */
    [data-bs-theme="dark"] #modalDetailChart .modal-body.bg-light,
    [data-bs-theme="dark"] #modalDetailChart .modal-body {
        background-color: #1e2530 !important;
    }
    [data-bs-theme="dark"] #modalDetailChart .bg-white {
        background-color: #2b3240 !important;
        border-color: #3d4a5c !important;
    }
    [data-bs-theme="dark"] #modalDetailChart .text-dark {
        color: #e2e8f0 !important;
    }
    [data-bs-theme="dark"] #modalDetailChart .text-muted {
        color: #94a3b8 !important;
    }
    [data-bs-theme="dark"] #modalDetailChart .table-light th {
        background-color: #374151 !important;
        color: #e2e8f0 !important;
        border-color: #4b5563 !important;
    }
    [data-bs-theme="dark"] #modalDetailChart .table {
        --bs-table-color: #e2e8f0;
        --bs-table-bg: #2b3240;
        --bs-table-border-color: #4b5563;
        --bs-table-striped-bg: #323a4c;
        --bs-table-hover-bg: #3a4357;
    }
    [data-bs-theme="dark"] #mdTbodyBulanan td.fw-bold {
        background-color: #374151 !important;
        color: #e2e8f0 !important;
    }
    [data-bs-theme="dark"] #mdTbodyBulanan tr.table-secondary td {
        background-color: #374151 !important;
        color: #e2e8f0 !important;
        border-color: #4b5563 !important;
        font-weight: 600 !important;
    }
    /* Quarter buttons (Q1-Q4, inactive) — dark mode only */
    [data-bs-theme="dark"] #mdQuarterGroup .btn-light {
        background-color: #374151 !important;
        color: #e2e8f0 !important;
        border-color: #4b5563 !important;
    }
    [data-bs-theme="dark"] #mdQuarterGroup .btn-light:hover {
        background-color: #4b5563 !important;
        color: #fff !important;
    }
    /* Section headings & labels */
    [data-bs-theme="dark"] #mdContent .text-dark {
        color: #e2e8f0 !important;
    }
</style>
@endpush
@endsection
