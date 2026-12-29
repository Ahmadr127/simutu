@extends('layouts.app')

@section('title', 'Audit SPI')
@section('subtitle', 'Pemantauan tindak lanjut poin rekomendasi temuan Satuan Pengawasan Internal (SPI) per Triwulan')

@push('css')
<style>
    .spi-card {
        background: #ffffff;
        border: 1px solid #e9eef5;
        border-radius: 14px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }

    /* Tab Navigasi Atas (khusus Oversight: SPI / Direktur / Admin) */
    .spi-nav-tabs {
        display: inline-flex;
        gap: 0.4rem;
        padding: 0.3rem;
        background: #f1f5f9;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
    }
    .spi-nav-tab {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.48rem 0.95rem;
        border-radius: 9px;
        font-size: 0.83rem;
        font-weight: 600;
        color: #475569;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .spi-nav-tab:hover {
        color: #0f172a;
        background: rgba(255, 255, 255, 0.7);
    }
    .spi-nav-tab.is-active {
        background: #ffffff;
        color: #007774;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.08);
    }

    /* KPI Summary Cards */
    .spi-kpi-card {
        background: #ffffff;
        border: 1px solid #e9eef5;
        border-radius: 14px;
        padding: 1.05rem 1.2rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        height: 100%;
    }
    .spi-kpi-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.45px;
        color: #64748b;
        margin-bottom: 0.25rem;
    }
    .spi-kpi-value {
        font-size: 1.65rem;
        font-weight: 800;
        line-height: 1.1;
        font-variant-numeric: tabular-nums;
        color: #0f172a;
    }
    .spi-kpi-sub {
        font-size: 0.73rem;
        color: #64748b;
        margin-top: 0.25rem;
    }
    .spi-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
    }

    /* Triwulan Strip */
    .spi-q-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 0.75rem 1rem;
        text-decoration: none;
        display: block;
        transition: border-color 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
    }
    .spi-q-card:hover {
        border-color: #007774;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);
    }
    .spi-q-card.is-active {
        background: #f0fdfa;
        border-color: #007774;
        box-shadow: 0 0 0 1px rgba(0, 119, 116, 0.12);
    }

    /* Tables */
    .spi-table {
        margin-bottom: 0;
    }
    .spi-table thead th {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #475569;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 0.75rem 0.9rem;
        white-space: nowrap;
    }
    .spi-table tbody td {
        padding: 0.9rem 0.9rem;
        vertical-align: top;
        font-size: 0.86rem;
        border-bottom: 1px solid #f1f5f9;
        color: #1e293b;
    }
    .spi-table tbody tr:last-child td {
        border-bottom: 0;
    }
    .spi-table tbody tr:hover td {
        background-color: #f8fafc;
    }

    /* Unit & Periode Cell */
    .spi-unit-name {
        font-size: 0.9rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.3;
    }
    .spi-period-meta {
        margin-top: 3px;
        font-size: 0.76rem;
        font-weight: 500;
        color: #64748b;
        font-variant-numeric: tabular-nums;
    }

    /* Status Badges */
    .spi-status-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 4px 11px;
        border-radius: 999px;
        font-size: 0.73rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .spi-st-belum_upload        { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
    .spi-st-menunggu_verifikasi { background: #e0e7ff; color: #3730a3; border: 1px solid #c7d2fe; }
    .spi-st-revisi              { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
    .spi-st-terpenuhi           { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
    .spi-st-tidak_terpenuhi     { background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; }

    /* Revision Note Callout */
    .spi-rev-note {
        margin-top: 0.55rem;
        padding: 0.5rem 0.75rem;
        border-radius: 8px;
        background: #fef2f2;
        color: #991b1b;
        font-size: 0.78rem;
        line-height: 1.45;
    }

    /* Document Links */
    .spi-doc-link {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 9px;
        border-radius: 7px;
        font-size: 0.75rem;
        font-weight: 600;
        text-decoration: none;
        background: #f8fafc;
        color: #1e293b;
        border: 1px solid #e2e8f0;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }
    .spi-doc-link:hover {
        background: #eef2f6;
        border-color: #cbd5e1;
        color: #0f172a;
    }

    /* Modal Scroll Safety (Body Scroll + Fixed Footer) */
    .spi-modal-scroll .modal-content {
        max-height: 88vh;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    .spi-modal-scroll .modal-header,
    .spi-modal-scroll .modal-footer {
        flex-shrink: 0;
    }
    .spi-modal-scroll .modal-body {
        overflow-y: auto;
        flex: 1 1 auto;
        min-height: 0;
    }

    /* Soft Badges (kompatibel Bootstrap 5.0 dengan warna eksplisit) */
    .spi-badge-soft-primary {
        background-color: #e6f4f3;
        color: #007774;
        border: 1px solid #99f6e4;
        font-weight: 600;
    }
    .spi-badge-soft-danger {
        background-color: #fef2f2;
        color: #dc2626;
        border: 1px solid #fecaca;
        font-weight: 600;
    }

    /* Multi-unit picker & structured points */
    .spi-unit-picker {
        max-height: 190px;
        overflow-y: auto;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        padding: 0.75rem 0.85rem;
        background: #f8fafc;
    }
    .spi-unit-option {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.35rem 0.5rem;
        border-radius: 0.375rem;
        cursor: pointer;
        transition: background-color 0.12s ease;
    }
    .spi-unit-option:hover {
        background-color: #e2e8f0;
    }
    .spi-unit-option .form-check-input {
        float: none;
        margin: 0;
        flex-shrink: 0;
    }
    .spi-point-num {
        width: 28px;
        height: 28px;
        border-radius: 8px;
        background: #e6f4f3;
        color: #007774;
        font-weight: 800;
        font-size: 0.78rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    /* Modal Info Typography */
    .spi-modal-kicker {
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #64748b;
        margin-bottom: 0.2rem;
    }
    .spi-modal-finding-title {
        font-size: 0.98rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.4;
    }
    .spi-modal-finding-rec {
        font-size: 0.87rem;
        color: #334155;
        line-height: 1.55;
        white-space: pre-line;
    }

    /* Doc card inside verify/upload modals */
    .spi-verify-doc-item {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.65rem 0.8rem;
    }
</style>
@endpush

@section('content')
<section class="section">
    {{-- Navigasi Tab Atas Khusus Oversight / Pemilik Akses Laporan Lengkap SPI --}}
    @if ($isOversight || !empty($canViewFullReports))
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="spi-nav-tabs">
                <a href="{{ route('audit-spi.index', ['tahun' => $selectedTahun]) }}" class="spi-nav-tab is-active">
                    <i class="bi bi-list-check"></i>
                    <span>Temuan &amp; Tindak Lanjut</span>
                </a>
                @if (!empty($canViewFullReports))
                    <a href="{{ route('audit-spi.reports.index', ['tahun' => $selectedTahun]) }}" class="spi-nav-tab">
                        <i class="bi bi-shield-lock-fill text-danger"></i>
                        <span>Laporan Lengkap Audit SPI</span>
                        @if ($spiReportsCount > 0)
                            <span class="badge rounded-pill spi-badge-soft-danger" style="font-size: 0.68rem;">
                                {{ $spiReportsCount }}
                            </span>
                        @endif
                    </a>
                @endif
            </div>
        </div>
    @else
        {{-- Banner Info Isolasi Hak Akses (Unit Diaudit) --}}
        <div class="alert alert-light border d-flex align-items-center gap-2 mb-3 py-2 px-3"
             style="border-radius: 12px; background: #f8fafc; border-color: #e2e8f0 !important;">
            <i class="bi bi-shield-lock text-primary"></i>
            <span class="small text-secondary">
                Menampilkan poin rekomendasi Audit SPI khusus untuk unit kerja Anda. Unggah, ganti, atau kelola bukti PDF/gambar saat status <strong>Belum Upload</strong> atau <strong>Revisi</strong>.
            </span>
        </div>
    @endif

    @if (!empty($lockBanner) && !empty($isPeriodeLocked))
        <div class="alert d-flex align-items-center gap-2 mb-3 py-2 px-3 border-0 shadow-sm"
             style="border-radius: 10px; background: #fef2f2; color: #991b1b; border-left: 4px solid #dc2626 !important;">
            <i class="bi bi-lock-fill fs-5 flex-shrink-0"></i>
            <span class="small fw-semibold">{{ $lockBanner }}</span>
        </div>
    @endif

    {{-- Ringkasan 4 Kartu KPI --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="spi-kpi-card">
                <div>
                    <div class="spi-kpi-label">Total Rekomendasi</div>
                    <div class="spi-kpi-value" style="color: #25396f;">{{ $summary['total'] }}</div>
                    <div class="spi-kpi-sub">{{ $selectedQuarter ?: 'Q1–Q4' }} {{ $selectedTahun }} &middot; Capaian {{ $summary['persen'] }}%</div>
                </div>
                <div class="spi-kpi-icon" style="background: #eef2ff; color: #25396f;">
                    <i class="bi bi-journal-text"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="spi-kpi-card">
                <div>
                    <div class="spi-kpi-label">Terpenuhi</div>
                    <div class="spi-kpi-value" style="color: #059669;">{{ $summary['terpenuhi'] }}</div>
                    <div class="spi-kpi-sub">{{ $summary['persen'] }}% dari {{ $summary['total'] }} rekomendasi</div>
                </div>
                <div class="spi-kpi-icon" style="background: #ecfdf5; color: #059669;">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="spi-kpi-card">
                <div>
                    <div class="spi-kpi-label">Perlu Tindak Lanjut</div>
                    <div class="spi-kpi-value" style="color: #d97706;">{{ $summary['menunggu'] + $summary['revisi'] + $summary['belum_upload'] }}</div>
                    <div class="spi-kpi-sub">
                        {{ $summary['menunggu'] }} verifikasi &middot; {{ $summary['revisi'] }} revisi &middot; {{ $summary['belum_upload'] }} belum upload
                    </div>
                </div>
                <div class="spi-kpi-icon" style="background: #fef3c7; color: #d97706;">
                    <i class="bi bi-hourglass-split"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="spi-kpi-card" style="{{ $summary['tidak_terpenuhi'] > 0 ? 'border-color: #fecaca; background: linear-gradient(180deg, #fef2f2 0%, #ffffff 48%);' : '' }}">
                <div>
                    <div class="spi-kpi-label">Tidak Terpenuhi</div>
                    <div class="spi-kpi-value" style="color: #dc2626;">{{ $summary['tidak_terpenuhi'] }}</div>
                    <div class="spi-kpi-sub">Dari {{ $summary['total'] }} rekomendasi</div>
                </div>
                <div class="spi-kpi-icon" style="background: #fef2f2; color: #dc2626;">
                    <i class="bi bi-x-circle-fill"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Strip Rekap Persentase per Triwulan (Q1–Q4) --}}
    <div class="row g-2 mb-3">
        @foreach (['Q1', 'Q2', 'Q3', 'Q4'] as $qKey)
            @php
                $qs = $quarterStats[$qKey] ?? ['total' => 0, 'terpenuhi' => 0, 'persen' => 0];
                $isActiveQ = $selectedQuarter === $qKey;
                $qUrl = route('audit-spi.index', array_filter([
                    'tahun' => $selectedTahun,
                    'quarter' => $isActiveQ ? 'all' : $qKey,
                    'unit_id' => $selectedUnitId,
                    'status_verifikasi' => $selectedStatus ?: null,
                    'q' => $searchQuery !== '' ? $searchQuery : null,
                ]));
            @endphp
            <div class="col-6 col-md-3">
                <a href="{{ $qUrl }}" class="spi-q-card {{ $isActiveQ ? 'is-active' : '' }}"
                   title="{{ $isActiveQ ? 'Klik lagi untuk menampilkan semua triwulan (Q1–Q4)' : 'Tampilkan temuan Triwulan ' . $qKey }}">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold small {{ $isActiveQ ? 'text-dark' : 'text-secondary' }}">
                            Triwulan {{ $qKey }} <span class="fw-normal text-muted">{{ $selectedTahun }}</span>
                        </span>
                        <span class="fw-bold" style="color: #007774; font-size: 0.92rem; font-variant-numeric: tabular-nums;">{{ $qs['persen'] }}%</span>
                    </div>
                    <div class="progress mb-2" style="height: 5px; background: #e2e8f0; border-radius: 99px;">
                        <div class="progress-bar" style="width: {{ $qs['persen'] }}%; background: #007774; border-radius: 99px;"></div>
                    </div>
                    <div class="small text-muted" style="font-size: 0.74rem;">
                        Terpenuhi: <strong class="text-dark">{{ $qs['terpenuhi'] }}/{{ $qs['total'] }}</strong>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    {{-- Filter Bar --}}
    <div class="spi-card mb-3">
        <div class="p-3">
            <form method="GET" action="{{ route('audit-spi.index') }}">
                <input type="hidden" name="quarter" value="{{ $selectedQuarter === '' ? 'all' : $selectedQuarter }}">
                @php
                    $showUnitFilter = $isOversight || !empty($canSelectUnit);
                @endphp
                <div class="row g-2 align-items-end">
                    <div class="{{ $showUnitFilter ? 'col-6 col-md-2' : 'col-6 col-md-3' }}">
                        <label class="form-label small fw-semibold text-secondary mb-1">Tahun</label>
                        <select name="tahun" class="form-select form-select-sm" onchange="this.form.submit()">
                            @foreach ($tahunList as $th)
                                <option value="{{ $th }}" {{ (int) $selectedTahun === (int) $th ? 'selected' : '' }}>
                                    Tahun {{ $th }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if ($showUnitFilter)
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-semibold text-secondary mb-1">Unit Diaudit</label>
                            <select name="unit_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">{{ $isOversight ? 'Semua Unit' : 'Semua Unit Saya' }}</option>
                                @foreach ($units as $u)
                                    <option value="{{ $u->id }}" {{ (string) $selectedUnitId === (string) $u->id ? 'selected' : '' }}>
                                        {{ $u->nama_unit }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold text-secondary mb-1">Status Verifikasi</label>
                        <select name="status_verifikasi" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua Status</option>
                            <option value="perlu_tl" {{ $selectedStatus === 'perlu_tl' ? 'selected' : '' }}>Perlu Tindak Lanjut (Belum Upload / Revisi)</option>
                            @foreach ($statusLabels as $sk => $sl)
                                <option value="{{ $sk }}" {{ $selectedStatus === $sk ? 'selected' : '' }}>{{ $sl }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="{{ $showUnitFilter ? 'col-6 col-md-4' : 'col-12 col-md-6' }}">
                        <label class="form-label small fw-semibold text-secondary mb-1">Cari Temuan / Rekomendasi</label>
                        <div class="d-flex gap-1">
                            <input type="text" name="q" value="{{ $searchQuery }}" class="form-control form-control-sm" placeholder="Kata kunci...">
                            <button type="submit" class="btn btn-sm btn-primary px-2 flex-shrink-0" title="Terapkan filter">
                                <i class="bi bi-search"></i>
                            </button>
                            <a href="{{ route('audit-spi.index') }}" class="btn btn-sm btn-reset-soft px-2 flex-shrink-0" title="Reset filter">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Rekap Capaian per Unit & Total Persentase Keseluruhan --}}
    @if (!empty($unitRecap))
        <div class="spi-card mb-3" style="overflow: hidden;">
            <div class="px-4 py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 bg-white">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="mb-0 fw-bold" style="color: #25396f; font-size: 0.92rem;">
                        Rekap Capaian Audit SPI per Unit
                    </h6>
                    <span class="badge bg-light text-secondary border fw-semibold" style="font-size: 0.72rem;">
                        {{ $selectedQuarter ?: 'Q1–Q4' }} {{ $selectedTahun }}
                    </span>
                </div>
                <span class="badge rounded-pill px-3 py-2 fw-bold" style="background: #e6f4f3; color: #007774; font-size: 0.78rem;">
                    Total Keseluruhan: {{ $summary['terpenuhi'] }}/{{ $summary['total'] }} ({{ $summary['persen'] }}%)
                </span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle spi-table">
                    <thead>
                        <tr>
                            <th class="ps-4">Unit Diaudit</th>
                            <th class="text-center" style="width: 135px;">Total Rekomendasi</th>
                            <th class="text-center" style="width: 105px;">Terpenuhi</th>
                            <th class="text-center" style="width: 135px;">Menunggu / Revisi</th>
                            <th class="text-center" style="width: 115px;">Belum Upload</th>
                            <th class="text-center" style="width: 125px;">Tidak Terpenuhi</th>
                            <th class="text-center pe-4" style="width: 175px;">Persentase (%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($unitRecap as $ur)
                            <tr>
                                <td class="ps-4 fw-semibold text-dark py-2">{{ $ur['nama_unit'] }}</td>
                                <td class="text-center fw-bold py-2">{{ $ur['total'] }}</td>
                                <td class="text-center fw-bold text-success py-2">{{ $ur['terpenuhi'] }}</td>
                                <td class="text-center text-muted py-2">{{ $ur['menunggu'] + $ur['revisi'] }}</td>
                                <td class="text-center text-muted py-2">{{ $ur['belum_upload'] }}</td>
                                <td class="text-center py-2 {{ $ur['tidak_terpenuhi'] > 0 ? 'fw-bold text-danger' : 'text-muted' }}">{{ $ur['tidak_terpenuhi'] }}</td>
                                <td class="text-center pe-4 py-2">
                                    <div class="d-flex align-items-center justify-content-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 6px; max-width: 84px; background: #e2e8f0; border-radius: 99px;">
                                            <div class="progress-bar" style="width: {{ $ur['persen'] }}%; background: {{ $ur['persen'] >= 80 ? '#059669' : ($ur['persen'] >= 50 ? '#d97706' : '#dc2626') }};"></div>
                                        </div>
                                        <strong class="text-dark" style="min-width: 38px; font-variant-numeric: tabular-nums;">{{ $ur['persen'] }}%</strong>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot style="background: #f8fafc; border-top: 1px solid #e2e8f0;">
                        <tr class="fw-bold">
                            <td class="ps-4 py-2 text-dark">TOTAL PERSENTASE KESELURUHAN</td>
                            <td class="text-center py-2 text-dark">{{ $summary['total'] }}</td>
                            <td class="text-center py-2 text-success">{{ $summary['terpenuhi'] }}</td>
                            <td class="text-center py-2 text-dark">{{ $summary['menunggu'] + $summary['revisi'] }}</td>
                            <td class="text-center py-2 text-dark">{{ $summary['belum_upload'] }}</td>
                            <td class="text-center py-2 {{ $summary['tidak_terpenuhi'] > 0 ? 'text-danger' : 'text-dark' }}">{{ $summary['tidak_terpenuhi'] }}</td>
                            <td class="text-center pe-4 py-2" style="color: #007774; font-size: 0.92rem; font-variant-numeric: tabular-nums;">{{ $summary['persen'] }}%</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif

    {{-- Tabel Daftar Temuan & Poin Rekomendasi Audit SPI --}}
    <div class="spi-card" style="overflow: hidden;">
        <div class="px-4 py-3 border-bottom bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <h6 class="mb-0 fw-bold" style="color: #0f172a; font-size: 0.95rem;">
                    Daftar Temuan &amp; Poin Rekomendasi Audit SPI
                </h6>
                <span class="badge rounded-pill bg-light text-secondary border fw-semibold" style="font-size: 0.72rem;">
                    {{ $audits->count() }} Rekomendasi
                </span>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('audit-spi.export.pdf', array_filter(['tahun' => $selectedTahun, 'quarter' => $selectedQuarter, 'unit_id' => $selectedUnitId])) }}"
                   target="_blank" class="btn btn-sm btn-outline-danger fw-semibold px-3">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
                </a>
                @if ($isOversight)
                    <button type="button" class="btn btn-sm btn-success fw-semibold px-3"
                            data-bs-toggle="modal" data-bs-target="#modalCreateSpi">
                        <i class="bi bi-plus-lg me-1"></i> Tambah Temuan SPI
                    </button>
                @endif
            </div>
        </div>
        <div class="table-responsive">
            <table class="table spi-table">
                <thead>
                    <tr>
                        <th class="text-center ps-3" style="width: 48px;">No</th>
                        <th style="width: 118px;">Tanggal</th>
                        <th style="width: 155px;">Unit &amp; Periode</th>
                        <th style="min-width: 280px;">Temuan &amp; Poin Rekomendasi SPI</th>
                        <th style="width: 220px;">Bukti Dokumen</th>
                        <th class="text-center" style="width: 160px;">Status Verifikasi</th>
                        <th class="text-center pe-3" style="width: 132px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($audits as $idx => $audit)
                        @php
                            $tglAuditDate = $audit->tanggal_audit ?? $audit->created_at;
                            $tglAuditIso = $tglAuditDate ? $tglAuditDate->format('Y-m-d') : '';
                            $tglAuditLabel = $tglAuditDate ? $tglAuditDate->format('d/m/Y') : '-';
                            $attachmentsPayload = $audit->attachments->map(function ($att) {
                                $bytes = (int) $att->file_size;
                                $sizeLbl = $bytes >= 1048576
                                    ? number_format($bytes / 1048576, 2) . ' MB'
                                    : ($bytes >= 1024 ? number_format($bytes / 1024, 1) . ' KB' : $bytes . ' B');

                                return [
                                    'id' => $att->id,
                                    'file_name' => $att->file_name,
                                    'file_size_label' => $sizeLbl,
                                    'is_pdf' => $att->isPdf(),
                                    'uploader_name' => $att->uploader?->name ?? 'Unit',
                                    'uploaded_at' => $att->created_at?->format('d/m/Y H:i') ?? '-',
                                    'view_url' => route('audit-spi.attachment.view', $att),
                                    'download_url' => route('audit-spi.attachment.view', ['attachment' => $att->id, 'download' => 1]),
                                    'destroy_url' => route('audit-spi.attachment.destroy', $att),
                                    'replace_url' => route('audit-spi.attachment.replace', $att),
                                ];
                            })->values()->all();

                            $auditPayload = [
                                'id' => $audit->id,
                                'tahun' => $audit->tahun,
                                'quarter' => $audit->quarter,
                                'tanggal_audit' => $tglAuditIso,
                                'tanggal_audit_label' => $tglAuditLabel,
                                'unit_id' => $audit->unit_id,
                                'unit_nama' => $audit->unit?->nama_unit ?? '-',
                                'judul_temuan' => $audit->judul_temuan,
                                'rekomendasi' => $audit->rekomendasi,
                                'status_verifikasi' => $audit->status_verifikasi,
                                'catatan_revisi' => $audit->catatan_revisi ?? '',
                                'update_url' => route('audit-spi.update', $audit),
                                'upload_url' => route('audit-spi.upload', $audit),
                                'verify_url' => route('audit-spi.verify', $audit),
                                'destroy_url' => route('audit-spi.destroy', $audit),
                                'unit_bisa_upload' => $audit->unitBisaUpload(),
                                'unit_bisa_kelola_bukti' => $audit->unitBisaKelolaBukti(),
                                'attachments' => $attachmentsPayload,
                            ];
                            $canManageRowAtt = (!empty($canManageAttachments) || (!$isOversight && $audit->unitBisaKelolaBukti())) && empty($isPeriodeLocked);
                        @endphp
                        <tr>
                            <td class="text-center text-muted ps-3 fw-semibold">{{ $idx + 1 }}</td>
                            <td class="text-nowrap" style="font-variant-numeric: tabular-nums;">
                                <div class="fw-semibold text-dark">{{ $tglAuditLabel }}</div>
                            </td>
                            <td>
                                <div class="spi-unit-name">{{ $audit->unit?->nama_unit ?? '-' }}</div>
                                <div class="spi-period-meta">{{ $audit->quarter }} &middot; {{ $audit->tahun }}</div>
                            </td>
                            <td>
                                <div class="fw-bold text-dark" style="font-size: 0.9rem; line-height: 1.35;">{{ $audit->judul_temuan }}</div>
                                <div class="text-secondary mt-1" style="font-size: 0.83rem; line-height: 1.55;">
                                    <span class="fw-semibold text-dark">Rekomendasi:</span> {!! nl2br(e($audit->rekomendasi)) !!}
                                </div>
                                @if ($audit->catatan_revisi)
                                    <div class="spi-rev-note">
                                        <i class="bi bi-exclamation-circle-fill me-1"></i>
                                        <strong>Catatan Revisi SPI:</strong> {{ $audit->catatan_revisi }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if ($audit->attachments->isNotEmpty())
                                    <div class="d-flex flex-column gap-1">
                                        @foreach ($audit->attachments as $att)
                                            <div class="d-flex align-items-center justify-content-between gap-1">
                                                <a href="{{ route('audit-spi.attachment.view', $att) }}" target="_blank"
                                                   class="spi-doc-link text-truncate" style="max-width: 175px;"
                                                   title="Preview {{ $att->file_name }}">
                                                    <i class="bi {{ $att->isPdf() ? 'bi-file-earmark-pdf-fill text-danger' : 'bi-file-earmark-image-fill text-primary' }}"></i>
                                                    <span class="text-truncate">{{ $att->file_name }}</span>
                                                </a>
                                                @if ($canManageRowAtt)
                                                    <form action="{{ route('audit-spi.attachment.destroy', $att) }}" method="POST" class="d-inline"
                                                          data-confirm="Hapus dokumen bukti {{ $att->file_name }}?">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-link btn-sm text-danger p-0" title="Hapus file">
                                                            <i class="bi bi-x-circle"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-muted small fst-italic">Belum ada dokumen</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="spi-status-badge spi-st-{{ $audit->status_verifikasi }}">
                                    {{ $audit->statusLabel() }}
                                </span>
                                @if ($audit->verified_at)
                                    <div class="text-muted mt-1" style="font-size: 0.71rem; font-variant-numeric: tabular-nums;">
                                        {{ $audit->verified_at->format('d/m/Y H:i') }}
                                    </div>
                                @endif
                            </td>
                            <td class="text-center pe-3 text-nowrap">
                                <div class="d-inline-flex gap-1">
                                    @if ($isOversight)
                                        <button type="button" class="btn btn-sm btn-warning text-white py-1 px-2 js-spi-edit"
                                                data-audit='@json($auditPayload)' title="Edit Temuan">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                    @endif

                                    @if ($canVerify)
                                        <button type="button" class="btn btn-sm btn-primary py-1 px-2 js-spi-aksi"
                                                data-audit='@json($auditPayload)' title="Verifikasi SPI &amp; Kelola Bukti Unit">
                                            <i class="bi bi-clipboard2-check"></i>
                                        </button>
                                    @elseif ($canManageRowAtt)
                                        <button type="button" class="btn btn-sm btn-primary py-1 px-2 js-spi-upload"
                                                data-audit='@json($auditPayload)' title="{{ $audit->status_verifikasi === 'revisi' ? 'Kelola & Upload Ulang Bukti Revisi' : ($audit->status_verifikasi === 'menunggu_verifikasi' ? 'Kelola / Ganti / Hapus Bukti Tindak Lanjut' : 'Upload / Kelola Bukti Tindak Lanjut') }}">
                                            <i class="bi {{ $audit->attachments->isNotEmpty() ? 'bi-folder2-open' : 'bi-upload' }}"></i>
                                        </button>
                                    @else
                                        <span class="btn btn-sm btn-outline-secondary py-1 px-2 disabled"
                                              title="Bukti terkunci karena status temuan sudah diverifikasi">
                                            <i class="bi bi-lock-fill"></i>
                                        </span>
                                    @endif

                                    <a href="{{ route('audit-spi.export.pdf', ['audit_id' => $audit->id, 'tahun' => $audit->tahun, 'quarter' => $audit->quarter]) }}"
                                       target="_blank" class="btn btn-sm btn-danger py-1 px-2" title="Cetak PDF Temuan">
                                        <i class="bi bi-file-earmark-pdf"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="d-flex flex-column align-items-center justify-content-center py-2">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center mb-3"
                                         style="width: 56px; height: 56px; background: #f1f5f9; color: #64748b;">
                                        <i class="bi bi-shield-check fs-4"></i>
                                    </div>
                                    <div class="fw-semibold text-dark mb-1">Belum ada temuan Audit SPI pada periode ini</div>
                                    <p class="text-muted small mb-0">
                                        {{ $isOversight ? 'Klik "Tambah Temuan SPI" untuk menambahkan poin-poin rekomendasi audit bagi satu atau beberapa unit kerja.' : 'Belum terdapat rekomendasi Audit SPI untuk unit Anda pada filter yang dipilih.' }}
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>

{{-- Modal Tambah Temuan SPI Multi-Unit & Poin Rekomendasi Terstruktur (1, 2, 3, ...) --}}
@if ($isOversight)
    <div class="modal fade spi-modal-scroll" id="modalCreateSpi" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form action="{{ route('audit-spi.store') }}" method="POST" id="formCreateSpi" class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
                @csrf
                <div class="modal-header bg-white border-bottom py-3 px-4">
                    <div>
                        <h5 class="modal-title fw-bold mb-0" style="font-size: 1.02rem; color: #0f172a;">Tambah Temuan &amp; Poin Rekomendasi Audit SPI</h5>
                        <div class="small text-muted">Setiap poin rekomendasi dicatat terpisah agar persentase ketercapaian unit terhitung akurat.</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-dark">Tanggal Audit <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_audit" id="createSpiTanggal" class="form-control form-control-sm" value="{{ now()->format('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-dark">Triwulan <span class="text-danger">*</span></label>
                            <select name="quarter" id="createSpiQuarter" class="form-select form-select-sm" required>
                                @foreach (['Q1', 'Q2', 'Q3', 'Q4'] as $qk)
                                    <option value="{{ $qk }}" {{ ($selectedQuarter ?: ('Q' . (int) ceil(now()->month / 3))) === $qk ? 'selected' : '' }}>{{ $qk }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <label class="form-label small fw-semibold text-dark mb-0 d-inline-flex align-items-center gap-2">
                                    <span>Unit Target Diaudit <span class="text-danger">*</span></span>
                                    <span class="badge rounded-pill spi-badge-soft-primary" id="createSpiUnitCount">0 unit dipilih</span>
                                </label>
                                <div class="d-flex align-items-center gap-2">
                                    <input type="text" id="createSpiUnitSearch" class="form-control form-control-sm py-0" style="width: 170px; height: 26px; font-size: 0.76rem;" placeholder="Cari nama unit...">
                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="btnSpiSelectAllUnits" style="font-size: 0.75rem;">Pilih Semua</button>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-danger text-decoration-none" id="btnSpiClearUnits" style="font-size: 0.75rem;">Bersihkan</button>
                                </div>
                            </div>
                            <div class="spi-unit-picker" id="createSpiUnitList">
                                <div class="row g-2">
                                    @foreach (($auditTargetUnits ?? $activeUnits ?? $units) as $u)
                                        <div class="col-6 col-md-4 spi-unit-item" data-unit-name="{{ strtolower($u->nama_unit) }}">
                                            <label class="spi-unit-option small mb-0">
                                                <input type="checkbox" name="unit_ids[]" value="{{ $u->id }}" class="form-check-input m-0 flex-shrink-0 js-spi-unit-chk">
                                                <span class="text-dark text-truncate" title="{{ $u->nama_unit }}">{{ $u->nama_unit }}</span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="form-text small">Bisa memilih 1 unit atau beberapa unit sekaligus bila temuan berlaku lintas unit.</div>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark">Judul Temuan <span class="text-danger">*</span></label>
                            <input type="text" name="judul_temuan" maxlength="255" class="form-control form-control-sm"
                                   placeholder="Ringkasan temuan audit SPI..." required>
                        </div>

                        <div class="col-12">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label small fw-semibold text-dark mb-0">
                                    Poin-Poin Rekomendasi SPI (Terstruktur 1, 2, 3, ...) <span class="text-danger">*</span>
                                </label>
                                <button type="button" class="btn btn-sm btn-outline-success py-0 px-2 fw-semibold" id="btnAddSpiPoint" style="font-size: 0.76rem;">
                                    <i class="bi bi-plus-lg me-1"></i>Tambah Poin
                                </button>
                            </div>
                            <div id="spiPointsContainer" class="d-flex flex-column gap-2">
                                <div class="d-flex align-items-start gap-2 spi-point-row">
                                    <span class="spi-point-num">1</span>
                                    <textarea name="poin_rekomendasi[]" rows="2" class="form-control form-control-sm"
                                              placeholder="Tuliskan poin rekomendasi perbaikan & bukti yang wajib diunggah unit..." required></textarea>
                                    <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2 js-remove-spi-point" title="Hapus poin" disabled>
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="small text-muted mt-2" id="spiCreateSummaryHint">
                                Setiap poin akan dihitung terpisah dalam persentase ketercapaian unit.
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top py-2 px-4">
                    <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-success fw-semibold px-4">
                        <i class="bi bi-save me-1"></i> Simpan Poin Rekomendasi
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Temuan SPI --}}
    <div class="modal fade spi-modal-scroll" id="modalEditSpi" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form id="formEditSpi" method="POST" class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
                @csrf
                @method('PUT')
                <div class="modal-header bg-white border-bottom py-3 px-4">
                    <h5 class="modal-title fw-bold mb-0" style="font-size: 1.02rem; color: #0f172a;">Edit Temuan Audit SPI</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-dark">Tanggal Audit <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_audit" id="editSpiTanggal" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold text-dark">Triwulan <span class="text-danger">*</span></label>
                            <select name="quarter" id="editSpiQuarter" class="form-select form-select-sm" required>
                                @foreach (['Q1', 'Q2', 'Q3', 'Q4'] as $qk)
                                    <option value="{{ $qk }}">{{ $qk }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold text-dark">Unit Target <span class="text-danger">*</span></label>
                            <select name="unit_id" id="editSpiUnit" class="form-select form-select-sm" required>
                                @foreach (($auditTargetUnits ?? $activeUnits ?? $units) as $u)
                                    <option value="{{ $u->id }}">{{ $u->nama_unit }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark">Judul Temuan <span class="text-danger">*</span></label>
                            <input type="text" name="judul_temuan" id="editSpiJudul" maxlength="255" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark">Rekomendasi SPI <span class="text-danger">*</span></label>
                            <textarea name="rekomendasi" id="editSpiRek" rows="4" class="form-control form-control-sm" required></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top py-2 px-4">
                    <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-warning text-white fw-semibold px-4">
                        <i class="bi bi-save me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif

{{-- Modal Upload & Kelola Bukti Dokumen (Khusus Unit Diaudit — Multi-Upload + Ganti/Hapus File) --}}
<div class="modal fade spi-modal-scroll" id="modalUploadSpi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <div class="modal-header bg-white border-bottom py-3 px-4">
                <div>
                    <h5 class="modal-title fw-bold mb-0" style="font-size: 1rem; color: #0f172a;">Kelola &amp; Unggah Bukti Tindak Lanjut Audit SPI</h5>
                    <div class="small text-muted mt-1" id="uploadSpiMeta"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <div class="spi-modal-kicker">Judul Temuan</div>
                    <div class="spi-modal-finding-title" id="uploadSpiJudul"></div>
                </div>

                <div class="mb-3">
                    <div class="spi-modal-kicker">Poin Rekomendasi SPI</div>
                    <div class="spi-modal-finding-rec" id="uploadSpiRek"></div>
                </div>

                <div class="spi-rev-note mb-3 d-none" id="uploadSpiCatatanWrap">
                    <i class="bi bi-exclamation-circle-fill me-1"></i>
                    <strong>Catatan Revisi SPI:</strong> <span id="uploadSpiCatatan"></span>
                </div>

                {{-- Daftar File Bukti yang Sudah Diunggah Unit (Preview / Ganti / Hapus) --}}
                <div class="mb-3 d-none" id="uploadSpiExistingWrap">
                    <div class="spi-modal-kicker mb-2">Dokumen Bukti Tersimpan</div>
                    <div id="uploadSpiDocsList" class="d-flex flex-column gap-2"></div>
                </div>

                <hr class="my-3" style="border-color: #e2e8f0;">

                <form id="formUploadSpi" method="POST" enctype="multipart/form-data">
                    @csrf
                    <label class="form-label small fw-semibold text-dark">Tambah / Unggah Dokumen Bukti Baru (PDF / JPG / PNG) <span class="text-danger">*</span></label>
                    <input type="file" name="lampiran[]" class="form-control form-control-sm"
                           accept="application/pdf,image/jpeg,image/png,.pdf,.jpg,.jpeg,.png" multiple required>
                    <div class="form-text small">Mendukung multi-upload hingga 10 file (maks. 5 MB/file). Disimpan privat untuk unit terkait, SPI, dan Direktur.</div>
                </form>
            </div>
            <div class="modal-footer bg-light border-top py-2 px-4">
                <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Tutup</button>
                <button type="submit" form="formUploadSpi" class="btn btn-sm btn-success fw-semibold px-4">
                    <i class="bi bi-upload me-1"></i> Unggah &amp; Kirim Verifikasi
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Hidden forms for Unit Replace & Delete Attachment --}}
<form id="formSpiReplaceAtt" method="POST" enctype="multipart/form-data" class="d-none">
    @csrf
    <input type="file" name="file_pengganti" id="inputSpiReplaceFile" accept="application/pdf,image/jpeg,image/png,.pdf,.jpg,.jpeg,.png">
</form>
<form id="formSpiDeleteAtt" method="POST" class="d-none">
    @csrf
    @method('DELETE')
</form>

{{-- Modal Verifikasi SPI (Berdampingan: Daftar Dokumen Bukti Unit vs Kontrol Verifikasi SPI — TANPA Area Unggah Bukti) --}}
@if ($canVerify)
    <div class="modal fade spi-modal-scroll" id="modalVerifySpi" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
                <div class="modal-header bg-white border-bottom py-3 px-4">
                    <div>
                        <h5 class="modal-title fw-bold mb-0" style="font-size: 1.02rem; color: #0f172a;">Verifikasi Tindak Lanjut Audit SPI</h5>
                        <div class="small text-muted mt-1" id="verifySpiMeta"></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3 pb-3 border-bottom">
                        <div class="spi-modal-kicker">Judul Temuan</div>
                        <div class="spi-modal-finding-title mb-2" id="verifySpiJudul"></div>
                        <div class="spi-modal-kicker">Poin Rekomendasi SPI</div>
                        <div class="spi-modal-finding-rec" id="verifySpiRek"></div>
                    </div>

                    <div class="row g-4">
                        {{-- Kolom Kiri: Daftar Dokumen Bukti yang Sudah Diunggah Unit --}}
                        <div class="col-lg-6">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="fw-bold small text-dark">
                                    <i class="bi bi-folder2-open text-primary me-1"></i> Dokumen Bukti Unggahan Unit
                                </div>
                                <span class="badge bg-light text-secondary border" id="verifySpiDocsCount">0 file</span>
                            </div>
                            <div id="verifySpiDocsList" class="d-flex flex-column gap-2"></div>
                        </div>

                        {{-- Kolom Kanan: Kontrol Keputusan Verifikasi SPI --}}
                        <div class="col-lg-6">
                            <form id="formVerifySpi" method="POST">
                                @csrf
                                <div class="fw-bold small text-dark mb-2">
                                    <i class="bi bi-clipboard2-check text-success me-1"></i> Keputusan Verifikasi SPI
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold text-dark">Status Verifikasi <span class="text-danger">*</span></label>
                                    <select name="status_verifikasi" id="verifySpiStatus" class="form-select form-select-sm" required>
                                        <option value="terpenuhi">Terpenuhi</option>
                                        <option value="tidak_terpenuhi">Tidak Terpenuhi</option>
                                        <option value="revisi">Revisi (Minta Unit Perbaiki / Upload Ulang)</option>
                                        <option value="menunggu_verifikasi">Menunggu Verifikasi</option>
                                        <option value="belum_upload">Belum Upload</option>
                                    </select>
                                    <div class="form-text small">Pilih Terpenuhi, Tidak Terpenuhi, atau Revisi setelah memeriksa dokumen bukti unit di sebelah kiri.</div>
                                </div>

                                <div>
                                    <label class="form-label small fw-semibold text-dark">
                                        Catatan Revisi / Keterangan SPI <span class="text-danger d-none" id="verifyRevReq">*</span>
                                    </label>
                                    <textarea name="catatan_revisi" id="verifySpiCatatan" rows="4" class="form-control form-control-sm"
                                              placeholder="Wajib diisi jika memilih Revisi agar unit mengetahui bukti atau perbaikan apa yang diperlukan..."></textarea>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top py-2 px-4 d-flex justify-content-between align-items-center">
                    <form id="formSpiDeleteInline" method="POST" data-confirm="Hapus poin temuan Audit SPI ini beserta seluruh lampirannya?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger">
                            <i class="bi bi-trash me-1"></i> Hapus Temuan
                        </button>
                    </form>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" form="formVerifySpi" class="btn btn-sm btn-primary fw-semibold px-4">
                            <i class="bi bi-check-lg me-1"></i> Simpan Verifikasi
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    // === Modal Upload & Kelola Bukti Unit ===
    const replaceForm = document.getElementById('formSpiReplaceAtt');
    const replaceInput = document.getElementById('inputSpiReplaceFile');
    const deleteAttForm = document.getElementById('formSpiDeleteAtt');

    if (replaceInput && replaceForm) {
        replaceInput.addEventListener('change', function () {
            if (this.files && this.files.length > 0 && replaceForm.action) {
                replaceForm.submit();
            }
        });
    }

    document.querySelectorAll('.js-spi-upload').forEach(btn => {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.dataset.audit || '{}');
            const f = document.getElementById('formUploadSpi');
            if (!f) return;
            f.action = d.upload_url || '';
            document.getElementById('uploadSpiMeta').textContent = `${d.quarter} ${d.tahun} · ${d.unit_nama} · ${d.tanggal_audit_label || '-'}`;
            document.getElementById('uploadSpiJudul').textContent = d.judul_temuan || '-';
            document.getElementById('uploadSpiRek').textContent = d.rekomendasi || '-';

            const catWrap = document.getElementById('uploadSpiCatatanWrap');
            const catText = document.getElementById('uploadSpiCatatan');
            if (catWrap && catText) {
                if (d.catatan_revisi) {
                    catText.textContent = d.catatan_revisi;
                    catWrap.classList.remove('d-none');
                } else {
                    catText.textContent = '';
                    catWrap.classList.add('d-none');
                }
            }

            const existingWrap = document.getElementById('uploadSpiExistingWrap');
            const docsList = document.getElementById('uploadSpiDocsList');
            const atts = Array.isArray(d.attachments) ? d.attachments : [];
            if (existingWrap && docsList) {
                if (atts.length > 0) {
                    existingWrap.classList.remove('d-none');
                    docsList.innerHTML = atts.map(att => `
                        <div class="spi-verify-doc-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div class="d-flex align-items-center gap-2 text-truncate" style="max-width: 60%;">
                                <i class="bi ${att.is_pdf ? 'bi-file-earmark-pdf-fill text-danger' : 'bi-file-earmark-image-fill text-primary'} fs-5"></i>
                                <div class="text-truncate">
                                    <div class="fw-semibold text-dark small text-truncate" title="${escapeHtml(att.file_name)}">${escapeHtml(att.file_name)}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">${escapeHtml(att.file_size_label)} &middot; ${escapeHtml(att.uploaded_at)}</div>
                                </div>
                            </div>
                            <div class="d-inline-flex gap-1">
                                <a href="${escapeHtml(att.view_url)}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.74rem;" title="Lihat File">
                                    <i class="bi bi-eye me-1"></i>Lihat
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-warning py-0 px-2 js-trigger-spi-replace"
                                        data-url="${escapeHtml(att.replace_url)}" style="font-size: 0.74rem;" title="Ganti File">
                                    <i class="bi bi-arrow-repeat me-1"></i>Ganti File
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 js-trigger-spi-del-att"
                                        data-url="${escapeHtml(att.destroy_url)}" style="font-size: 0.74rem;" title="Hapus File">
                                    <i class="bi bi-trash me-1"></i>Hapus
                                </button>
                            </div>
                        </div>
                    `).join('');

                    docsList.querySelectorAll('.js-trigger-spi-replace').forEach(rBtn => {
                        rBtn.addEventListener('click', function () {
                            if (!replaceForm || !replaceInput) return;
                            replaceForm.action = this.dataset.url || '';
                            replaceInput.value = '';
                            replaceInput.click();
                        });
                    });
                    docsList.querySelectorAll('.js-trigger-spi-del-att').forEach(dBtn => {
                        dBtn.addEventListener('click', async function () {
                            if (!deleteAttForm) return;
                            if (!(await window.simutuConfirm('Hapus dokumen bukti ini?'))) return;
                            deleteAttForm.action = this.dataset.url || '';
                            deleteAttForm.submit();
                        });
                    });
                } else {
                    existingWrap.classList.add('d-none');
                    docsList.innerHTML = '';
                }
            }

            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalUploadSpi')).show();
        });
    });

    // === Modal Tambah Temuan SPI (Multi-Unit + Poin Terstruktur 1, 2, 3, ...) ===
    @if ($isOversight)
    const unitChks = Array.from(document.querySelectorAll('.js-spi-unit-chk'));
    const unitCountBadge = document.getElementById('createSpiUnitCount');
    const unitSearchInput = document.getElementById('createSpiUnitSearch');
    const pointsContainer = document.getElementById('spiPointsContainer');
    const btnAddPoint = document.getElementById('btnAddSpiPoint');
    const createSummaryHint = document.getElementById('spiCreateSummaryHint');
    const formCreateSpi = document.getElementById('formCreateSpi');

    function updateCreateCounts() {
        const uCount = unitChks.filter(c => c.checked).length;
        const pCount = pointsContainer ? pointsContainer.querySelectorAll('.spi-point-row').length : 1;
        if (unitCountBadge) unitCountBadge.textContent = `${uCount} unit dipilih`;
        if (createSummaryHint) {
            if (uCount > 0) {
                createSummaryHint.innerHTML = `Akan dibuat <strong>${uCount * pCount} poin rekomendasi terukur</strong> (${pCount} poin &times; ${uCount} unit) sehingga persentase ketercapaian terhitung otomatis.`;
            } else {
                createSummaryHint.textContent = 'Pilih minimal 1 unit target dan isi minimal 1 poin rekomendasi.';
            }
        }
    }

    function renumberSpiPoints() {
        if (!pointsContainer) return;
        const rows = Array.from(pointsContainer.querySelectorAll('.spi-point-row'));
        rows.forEach((row, idx) => {
            const badge = row.querySelector('.spi-point-num');
            if (badge) badge.textContent = String(idx + 1);
            const delBtn = row.querySelector('.js-remove-spi-point');
            if (delBtn) delBtn.disabled = rows.length <= 1;
        });
        updateCreateCounts();
    }

    unitChks.forEach(c => c.addEventListener('change', updateCreateCounts));

    if (unitSearchInput) {
        unitSearchInput.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            document.querySelectorAll('#createSpiUnitList .spi-unit-item').forEach(item => {
                const nm = item.dataset.unitName || '';
                item.classList.toggle('d-none', q !== '' && !nm.includes(q));
            });
        });
    }

    const btnSelAll = document.getElementById('btnSpiSelectAllUnits');
    const btnClearAll = document.getElementById('btnSpiClearUnits');
    if (btnSelAll) {
        btnSelAll.addEventListener('click', function () {
            document.querySelectorAll('#createSpiUnitList .spi-unit-item:not(.d-none) .js-spi-unit-chk').forEach(c => {
                c.checked = true;
            });
            updateCreateCounts();
        });
    }
    if (btnClearAll) {
        btnClearAll.addEventListener('click', function () {
            unitChks.forEach(c => { c.checked = false; });
            updateCreateCounts();
        });
    }

    if (btnAddPoint && pointsContainer) {
        btnAddPoint.addEventListener('click', function () {
            const row = document.createElement('div');
            row.className = 'd-flex align-items-start gap-2 spi-point-row';
            row.innerHTML = `
                <span class="spi-point-num">1</span>
                <textarea name="poin_rekomendasi[]" rows="2" class="form-control form-control-sm"
                          placeholder="Tuliskan poin rekomendasi perbaikan & bukti yang wajib diunggah unit..." required></textarea>
                <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2 js-remove-spi-point" title="Hapus poin">
                    <i class="bi bi-trash"></i>
                </button>
            `;
            row.querySelector('.js-remove-spi-point').addEventListener('click', function () {
                row.remove();
                renumberSpiPoints();
            });
            pointsContainer.appendChild(row);
            renumberSpiPoints();
            row.querySelector('textarea').focus();
        });
    }

    if (formCreateSpi) {
        formCreateSpi.addEventListener('submit', function (e) {
            const checkedUnits = unitChks.filter(c => c.checked).length;
            if (checkedUnits === 0) {
                e.preventDefault();
                if (typeof window.simutuNotify === 'function') {
                    window.simutuNotify('warning', 'Pilih minimal 1 unit target yang diaudit.', 'Periksa Isian');
                }
            }
        });
    }
    updateCreateCounts();

    // === Modal Edit Temuan SPI ===
    document.querySelectorAll('.js-spi-edit').forEach(btn => {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.dataset.audit || '{}');
            const f = document.getElementById('formEditSpi');
            if (!f) return;
            f.action = d.update_url || '';
            document.getElementById('editSpiTanggal').value = d.tanggal_audit || '';
            document.getElementById('editSpiQuarter').value = d.quarter || 'Q1';
            const unitSel = document.getElementById('editSpiUnit');
            if (unitSel) {
                unitSel.querySelectorAll('option[data-legacy-unit="1"]').forEach(opt => opt.remove());
                const uidStr = String(d.unit_id || '');
                if (uidStr && !Array.from(unitSel.options).some(opt => opt.value === uidStr)) {
                    const fallbackOpt = document.createElement('option');
                    fallbackOpt.value = uidStr;
                    fallbackOpt.textContent = (d.unit_nama || 'Unit Lama') + ' (Historis)';
                    fallbackOpt.setAttribute('data-legacy-unit', '1');
                    unitSel.appendChild(fallbackOpt);
                }
                unitSel.value = uidStr;
            }
            document.getElementById('editSpiJudul').value = d.judul_temuan || '';
            document.getElementById('editSpiRek').value = d.rekomendasi || '';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditSpi')).show();
        });
    });
    @endif

    // === Modal Verifikasi SPI (Dokumen Unit + Kontrol Verifikasi SPI berdampingan) ===
    @if ($canVerify)
    const verifyStatusSel = document.getElementById('verifySpiStatus');
    const verifyCatEl = document.getElementById('verifySpiCatatan');
    const verifyReqStar = document.getElementById('verifyRevReq');
    const verifyDocsList = document.getElementById('verifySpiDocsList');
    const verifyDocsCount = document.getElementById('verifySpiDocsCount');

    function syncVerifyReq() {
        if (!verifyStatusSel || !verifyCatEl) return;
        const isRev = verifyStatusSel.value === 'revisi';
        verifyCatEl.required = isRev;
        if (verifyReqStar) verifyReqStar.classList.toggle('d-none', !isRev);
    }
    if (verifyStatusSel) verifyStatusSel.addEventListener('change', syncVerifyReq);

    document.querySelectorAll('.js-spi-aksi').forEach(btn => {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.dataset.audit || '{}');
            const f = document.getElementById('formVerifySpi');
            if (!f) return;
            f.action = d.verify_url || '';
            const delForm = document.getElementById('formSpiDeleteInline');
            if (delForm) delForm.action = d.destroy_url || '';

            document.getElementById('verifySpiMeta').textContent = `${d.quarter} ${d.tahun} · ${d.unit_nama} · ${d.tanggal_audit_label || '-'}`;
            document.getElementById('verifySpiJudul').textContent = d.judul_temuan || '-';
            const rekEl = document.getElementById('verifySpiRek');
            if (rekEl) rekEl.textContent = d.rekomendasi || '-';

            // Render seluruh dokumen bukti unggahan unit berdampingan dengan kontrol verifikasi
            const atts = Array.isArray(d.attachments) ? d.attachments : [];
            if (verifyDocsCount) {
                verifyDocsCount.textContent = `${atts.length} file`;
            }
            if (verifyDocsList) {
                if (atts.length === 0) {
                    verifyDocsList.innerHTML = `
                        <div class="p-4 text-center rounded border bg-light text-muted small">
                            <i class="bi bi-file-earmark-x fs-4 d-block mb-1 text-secondary"></i>
                            Unit belum mengunggah dokumen bukti tindak lanjut untuk poin rekomendasi ini.
                        </div>
                    `;
                } else {
                    verifyDocsList.innerHTML = atts.map(att => `
                        <div class="spi-verify-doc-item">
                            <div class="d-flex align-items-start justify-content-between gap-2">
                                <div class="d-flex align-items-start gap-2 overflow-hidden">
                                    <i class="bi ${att.is_pdf ? 'bi-file-earmark-pdf-fill text-danger' : 'bi-file-earmark-image-fill text-primary'} fs-4 flex-shrink-0"></i>
                                    <div class="overflow-hidden">
                                        <div class="fw-semibold text-dark small text-truncate" title="${escapeHtml(att.file_name)}">${escapeHtml(att.file_name)}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">
                                            ${escapeHtml(att.file_size_label)} &middot; Diunggah oleh ${escapeHtml(att.uploader_name)} (${escapeHtml(att.uploaded_at)})
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-1 mt-2">
                                <a href="${escapeHtml(att.view_url)}" target="_blank" class="btn btn-sm btn-primary py-1 px-2 flex-grow-1 fw-semibold" style="font-size: 0.74rem;">
                                    <i class="bi bi-eye me-1"></i>Lihat
                                </a>
                                <a href="${escapeHtml(att.download_url)}" class="btn btn-sm btn-outline-secondary py-1 px-2 fw-semibold" style="font-size: 0.74rem;" title="Unduh File">
                                    <i class="bi bi-download"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-warning py-1 px-2 fw-semibold js-verify-replace-att"
                                        data-url="${escapeHtml(att.replace_url)}" style="font-size: 0.74rem;" title="Ganti File Bukti">
                                    <i class="bi bi-arrow-repeat me-1"></i>Ganti File
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2 fw-semibold js-verify-del-att"
                                        data-url="${escapeHtml(att.destroy_url)}" data-name="${escapeHtml(att.file_name)}" style="font-size: 0.74rem;" title="Hapus File Bukti">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                    `).join('');

                    verifyDocsList.querySelectorAll('.js-verify-replace-att').forEach(rBtn => {
                        rBtn.addEventListener('click', function () {
                            if (!replaceForm || !replaceInput) return;
                            replaceForm.action = this.dataset.url || '';
                            replaceInput.value = '';
                            replaceInput.click();
                        });
                    });
                    verifyDocsList.querySelectorAll('.js-verify-del-att').forEach(dBtn => {
                        dBtn.addEventListener('click', async function () {
                            if (!deleteAttForm) return;
                            const fname = this.dataset.name || 'dokumen bukti ini';
                            if (!(await window.simutuConfirm(`Hapus file "${fname}"?`))) return;
                            deleteAttForm.action = this.dataset.url || '';
                            deleteAttForm.submit();
                        });
                    });
                }
            }

            verifyStatusSel.value = d.status_verifikasi === 'belum_upload' || d.status_verifikasi === 'menunggu_verifikasi'
                ? 'terpenuhi'
                : d.status_verifikasi;
            verifyCatEl.value = d.catatan_revisi || '';
            syncVerifyReq();
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalVerifySpi')).show();
        });
    });
    @endif
});
</script>
@endpush
