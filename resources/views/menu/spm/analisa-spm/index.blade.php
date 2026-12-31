@extends('layouts.app')

@section('title', 'Analisa SPM')
@section('subtitle', 'Visualisasi capaian dan analisis tindak lanjut Standar Pelayanan Minimal')

@php
    if (!function_exists('formatAnalisaSpmVal')) {
        function formatAnalisaSpmVal($nilai) {
            if ($nilai === null) return '-';
            $v = (float) $nilai;
            return (floor($v) == $v) ? number_format($v, 0, ',', '.') : number_format($v, 2, ',', '.');
        }
    }
@endphp

@section('content')
    <section class="section">
        @if (!empty($isPeriodeLocked) && !empty($lockBanner))
            <div class="alert d-flex align-items-center gap-2 mb-3 py-2 px-3 border-0 shadow-sm"
                 style="border-radius: 10px; background: #fef2f2; color: #991b1b; border-left: 4px solid #dc2626 !important;">
                <i class="bi bi-lock-fill fs-5 flex-shrink-0"></i>
                <span class="small fw-semibold">{{ $lockBanner }}</span>
            </div>
        @endif

        {{-- Filter & Legend Section --}}
        <div class="table-filter-section mb-4">
            <div class="row align-items-end">
                <div class="col">
                    <form method="GET" class="row g-3 align-items-end">
                        @php
                            $isAdminMutu = auth()->user()->hasPermission('cap_indikator_semua_unit');
                            $canSelectUnit = $isAdminMutu || auth()->user()->hasMultipleUnits();
                        @endphp
                        @if ($canSelectUnit)
                            <div class="col-md-3">
                                <label class="filter-label">Unit</label>
                                <select name="unit_id" class="form-select" onchange="this.form.submit()">
                                    <option value="">{{ $isAdminMutu ? '-- Semua Unit --' : '-- Semua Unit Saya --' }}</option>
                                    @foreach ($units as $u)
                                        <option value="{{ $u->id }}"
                                            {{ $selectedUnitId == $u->id ? 'selected' : '' }}>
                                            {{ $u->nama_unit }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="col-md-2">
                            <label class="filter-label">Tahun</label>
                            <select name="tahun" class="form-select" onchange="this.form.submit()">
                                @foreach ($tahunAktif as $t)
                                    <option value="{{ $t }}" {{ $tahunDipilih == $t ? 'selected' : '' }}>
                                        {{ $t }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="filter-label">Bulan</label>
                            <select name="bulan" class="form-select" onchange="this.form.submit()">
                                @for ($b = 1; $b <= 12; $b++)
                                    <option value="{{ $b }}" {{ $bulanDipilih == $b ? 'selected' : '' }}>
                                        {{ \Carbon\Carbon::create()->month($b)->translatedFormat('F') }}
                                    </option>
                                @endfor
                            </select>
                        </div>
                    </form>
                </div>
                <div class="col-auto pb-2">
                    <div id="table-legend-placeholder"></div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-12 col-lg-12">
            <div class="row flex-wrap flex-xl-nowrap mb-4">
                <div class="col-12 col-xl table-column-grow px-2" style="min-width: 0;">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <div>
                                <table class="table align-top" id="table1" data-empty-text="Belum ada data analisa SPM.">
                                    <thead>
                                        <tr>
                                            <th class="text-center">NO</th>
                                            <th class="text-center">AKSI</th>
                                            <th style="min-width: 310px;">SPM</th>
                                            <th class="text-center" style="min-width: 150px;">UNIT</th>
                                            <th style="min-width: 220px;">ANALISA</th>
                                            <th style="min-width: 220px;">RENCANA</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($spms as $i => $ind)
                                            @php
                                                $meta = $analisaData[$ind->id] ?? ['mode' => 'gabungan', 'analisa' => '-', 'tindak_lanjut' => '-', 'can_edit' => false, 'rekap' => []];
                                                $rekap = $meta['rekap'] ?? [];
                                                $isMultiUnit = !empty($ind->is_multi_unit);
                                                $usesPerUnit = ($meta['mode'] ?? 'gabungan') === 'per_unit';
                                                $kelengkapan = $rekap['kelengkapan_status'] ?? 'kosong';
                                                $filledCount = (int) ($rekap['filled_units_count'] ?? 0);
                                                $totalUnitsCount = (int) ($rekap['total_units_count'] ?? 1);
                                                $missingNames = $rekap['missing_unit_names'] ?? [];
                                                $nilaiGab = $rekap['nilai_gabungan'] ?? null;
                                                $hasAnyData = !empty($rekap['has_any_data']);
                                                $tercapaiGab = $rekap['tercapai'] ?? null;
                                                $unitLabelJs = addslashes($ind->unit_label ?? ($ind->nama_unit ?? '-'));
                                            @endphp
                                            <tr data-id="{{ $ind->id }}"
                                                onclick="loadChart({{ $ind->id }}, '{{ addslashes($ind->nama_spm) }}', '{{ $unitLabelJs }}', 'SPM', '{{ $ind->unit_id }}')"
                                                style="cursor: pointer;">
                                                <td class="text-center">{{ $i + 1 }}</td>
                                                <td class="text-center text-nowrap" onclick="event.stopPropagation()">
                                                    @if (!$usesPerUnit)
                                                        @if (!empty($meta['can_edit']))
                                                            <button type="button" class="btn btn-sm btn-warning"
                                                                title="Isi / Edit Analisa"
                                                                onclick="openModal({{ $ind->id }}, '{{ addslashes($ind->nama_spm) }}', @json(($meta['analisa'] ?? '-') !== '-' ? $meta['analisa'] : ''), @json(($meta['tindak_lanjut'] ?? '-') !== '-' ? $meta['tindak_lanjut'] : ''), '{{ $meta['target_unit_id'] ?? $ind->unit_id }}', '{{ $unitLabelJs }}')">
                                                                <i class="bi bi-pencil"></i>
                                                            </button>
                                                        @else
                                                            <span class="btn btn-sm btn-outline-secondary disabled" title="Periode terkunci / Mode Baca Saja">
                                                                <i class="bi bi-lock-fill"></i>
                                                            </span>
                                                        @endif
                                                    @endif
                                                    <button type="button" class="btn btn-sm btn-info"
                                                        title="Lihat Grafik Tren"
                                                        onclick="loadChart({{ $ind->id }}, '{{ addslashes($ind->nama_spm) }}', '{{ $unitLabelJs }}', 'SPM', '{{ $ind->unit_id }}')">
                                                        <i class="bi bi-bar-chart"></i>
                                                    </button>
                                                </td>
                                                <td class="fw-semibold">
                                                    <div>{{ $ind->nama_spm }}</div>

                                                    {{-- Capaian gabungan + kelengkapan unit --}}
                                                    <div class="d-flex flex-wrap align-items-center gap-1 mt-1 fw-normal" onclick="event.stopPropagation()">
                                                        <span class="badge bg-light text-dark border" style="font-size: 0.7rem;">
                                                            Target: {{ \App\Models\Spm::formatTargetRow($ind) }}
                                                        </span>
                                                        @if ($hasAnyData)
                                                            @if ((float) ($rekap['total_den'] ?? 0) == 0.0)
                                                                <span class="badge bg-secondary" style="font-size: 0.7rem;">Capaian: N/A</span>
                                                            @else
                                                                <span class="badge bg-{{ $tercapaiGab ? 'success' : 'danger' }}" style="font-size: 0.7rem;">
                                                                    Capaian: {{ formatAnalisaSpmVal($nilaiGab) }}%
                                                                </span>
                                                            @endif
                                                        @else
                                                            <span class="badge bg-light text-muted border" style="font-size: 0.7rem;">Belum Diisi</span>
                                                        @endif

                                                        @if ($isMultiUnit)
                                                            @if ($kelengkapan === 'lengkap')
                                                                <span class="badge rounded-pill" style="background:#dcfce7; color:#166534; font-size:0.68rem;">
                                                                    <i class="bi bi-check-circle-fill me-1"></i>{{ $filledCount }}/{{ $totalUnitsCount }} Unit
                                                                </span>
                                                            @elseif ($kelengkapan === 'parsial')
                                                                <span class="badge rounded-pill" style="background:#fef3c7; color:#92400e; font-size:0.68rem;"
                                                                    title="Belum mengisi: {{ implode(', ', $missingNames) }}">
                                                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $filledCount }}/{{ $totalUnitsCount }} Unit · Parsial
                                                                </span>
                                                            @else
                                                                <span class="badge rounded-pill bg-light text-muted border" style="font-size:0.68rem;">
                                                                    <i class="bi bi-dash-circle me-1"></i>0/{{ $totalUnitsCount }} Unit
                                                                </span>
                                                            @endif

                                                            @if ($usesPerUnit)
                                                                <span class="badge rounded-pill" style="background:#ede9fe; color:#5b21b6; font-size:0.68rem;">
                                                                    <i class="bi bi-card-list me-1"></i>Analisa Per Unit
                                                                </span>
                                                            @else
                                                                <span class="badge rounded-pill" style="background:#e0f2fe; color:#0369a1; font-size:0.68rem;">
                                                                    <i class="bi bi-diagram-2 me-1"></i>Analisa Gabungan
                                                                </span>
                                                                <button type="button"
                                                                    class="btn btn-xs btn-outline-secondary py-0 px-2"
                                                                    style="font-size: 0.68rem; line-height: 1.45;"
                                                                    data-bs-toggle="collapse"
                                                                    data-bs-target="#analisa-rincian-{{ $ind->id }}">
                                                                    <i class="bi bi-list-ul me-1"></i>Rincian Unit
                                                                </button>
                                                            @endif
                                                        @endif
                                                    </div>

                                                    @if ($isMultiUnit && !$usesPerUnit && !empty($rekap['breakdown']))
                                                        <div class="collapse mt-2" id="analisa-rincian-{{ $ind->id }}" onclick="event.stopPropagation()">
                                                            <div class="border rounded-2 bg-white p-2 fw-normal" style="font-size: 0.74rem;">
                                                                @foreach ($rekap['breakdown'] as $bu)
                                                                    <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
                                                                        <span class="fw-medium">{{ $bu['nama_unit'] }}</span>
                                                                        <span>
                                                                            @if (!$bu['sudah_isi'])
                                                                                <span class="text-muted">Belum Isi</span>
                                                                            @elseif ((float) $bu['total_den'] == 0.0)
                                                                                <span class="badge bg-secondary">N/A</span>
                                                                            @else
                                                                                <span class="fw-semibold">{{ formatAnalisaSpmVal($bu['nilai']) }}%</span>
                                                                                <span class="text-muted">({{ (float)$bu['total_num'] }}/{{ (float)$bu['total_den'] }})</span>
                                                                            @endif
                                                                        </span>
                                                                    </div>
                                                                @endforeach
                                                            </div>
                                                        </div>
                                                    @endif
                                                </td>

                                                <td class="text-center">
                                                    @if ($isMultiUnit)
                                                        <div class="d-flex flex-wrap justify-content-center gap-1">
                                                            @foreach ($ind->units_list as $uItem)
                                                                <span class="badge bg-light text-dark border fw-normal" style="font-size:0.72rem;">
                                                                    {{ $uItem['nama_unit'] }}
                                                                </span>
                                                            @endforeach
                                                        </div>
                                                    @else
                                                        <div>{{ $ind->unit_label ?? ($ind->nama_unit ?? '-') }}</div>
                                                    @endif
                                                    @if (!empty($ind->sub_unit))
                                                        <div class="text-muted mt-1" style="font-size: 0.76rem;">
                                                            {{ $ind->sub_unit }}
                                                        </div>
                                                    @endif
                                                </td>

                                                @if ($usesPerUnit)
                                                    <td onclick="event.stopPropagation()">
                                                        <div class="d-flex flex-column gap-2">
                                                            @foreach ($meta['per_unit_items'] as $uAna)
                                                                @php $cap = $uAna['capaian']; @endphp
                                                                <div class="border rounded-2 p-2 bg-light bg-opacity-50">
                                                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-1 pb-1 border-bottom">
                                                                        <div class="d-flex align-items-center flex-wrap gap-1">
                                                                            <span class="fw-semibold small text-dark">{{ $uAna['nama_unit'] }}</span>
                                                                            @if (!$cap['sudah_isi'])
                                                                                <span class="badge bg-light text-muted border" style="font-size:0.65rem;">Belum Isi</span>
                                                                            @elseif ((float) $cap['total_den'] == 0.0)
                                                                                <span class="badge bg-secondary" style="font-size:0.65rem;">N/A</span>
                                                                            @else
                                                                                <span class="badge bg-{{ $cap['tercapai'] ? 'success' : 'danger' }}" style="font-size:0.65rem;">
                                                                                    {{ formatAnalisaSpmVal($cap['nilai']) }}%
                                                                                </span>
                                                                            @endif
                                                                        </div>
                                                                        @if (!empty($uAna['can_edit']))
                                                                            <button type="button" class="btn btn-xs btn-warning py-0 px-2"
                                                                                style="font-size:0.7rem;"
                                                                                title="Edit Analisa {{ $uAna['nama_unit'] }}"
                                                                                onclick="openModal({{ $ind->id }}, '{{ addslashes($ind->nama_spm) }}', @json($uAna['analisa'] !== '-' ? $uAna['analisa'] : ''), @json($uAna['tindak_lanjut'] !== '-' ? $uAna['tindak_lanjut'] : ''), '{{ $uAna['unit_id'] }}', '{{ addslashes($uAna['nama_unit']) }}')">
                                                                                <i class="bi bi-pencil me-1"></i>Edit
                                                                            </button>
                                                                        @else
                                                                            <span class="badge bg-light text-secondary border" style="font-size:0.65rem;" title="Mode Lihat Saja">
                                                                                <i class="bi {{ !empty($isPeriodeLocked) ? 'bi-lock-fill' : 'bi-eye' }} me-1"></i>{{ !empty($isPeriodeLocked) ? 'Terkunci' : 'Lihat Saja' }}
                                                                            </span>
                                                                        @endif
                                                                    </div>
                                                                    <div class="small text-dark" style="white-space: pre-line;">{{ $uAna['analisa'] }}</div>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    </td>
                                                    <td onclick="event.stopPropagation()">
                                                        <div class="d-flex flex-column gap-2">
                                                            @foreach ($meta['per_unit_items'] as $uAna)
                                                                <div class="border rounded-2 p-2 bg-light bg-opacity-50">
                                                                    <div class="fw-semibold small text-muted mb-1 pb-1 border-bottom">
                                                                        {{ $uAna['nama_unit'] }}
                                                                    </div>
                                                                    <div class="small text-dark" style="white-space: pre-line;">{{ $uAna['tindak_lanjut'] }}</div>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    </td>
                                                @else
                                                    <td class="small" style="white-space: pre-line;">
                                                        {{ $meta['analisa'] ?? '-' }}
                                                    </td>
                                                    <td class="small" style="white-space: pre-line;">
                                                        {{ $meta['tindak_lanjut'] ?? '-' }}
                                                    </td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-xl-5 px-2">
                    <div class="card shadow-sm border-0">
                        <div class="card-header pb-0">
                            <div class="d-flex justify-content-center align-items-center text-center">
                                <div>
                                    <h5 class="mb-1" id="chart-title">Nama SPM</h5>
                                    <small class="text-muted" id="chart-subtitle">
                                        Nama Unit
                                    </small>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center">
                                <div class="chart-legend">
                                    <span class="legend-item">
                                        <span class="legend-dot realisasi"></span> Pencapaian
                                    </span>
                                    <span class="legend-item ms-3">
                                        <span class="legend-dot standar"></span> Standar
                                    </span>
                                </div>

                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-sm btn-danger" id="line-chart-btn" title="Line Chart">
                                        <i class="bi bi-graph-up"></i>
                                    </button>
                                    <button class="btn btn-sm btn-info" id="bar-chart-btn" title="Bar Chart">
                                        <i class="bi bi-bar-chart"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="card-body">
                            <div class="analyst-chart border-0 shadow-sm rounded-3 mb-2">
                                <canvas id="indicatorChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Modal buat input analisa dan RTL --}}
    <div class="modal fade" id="analysisModal" tabindex="-1" aria-labelledby="analysisModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-0" id="analysisModalLabel">Input Analisa dan Rencana Tindak Lanjut</h5>
                        <small class="text-primary fw-semibold d-none" id="analysisModalUnitBadge"></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="analysisForm">
                        @csrf
                        <input type="hidden" id="spm_id">

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Analisa</label>
                            <textarea class="form-control" id="analisa" rows="5"></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tindak Lanjut</label>
                            <textarea class="form-control" id="tindak_lanjut" rows="5"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" onclick="saveAnalysis()">Simpan</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script src="{{ asset('js/chart.umd.min.js') }}?v=4.4.1"></script>
    <script>
        const firstSpm = @json($firstSpm ?? null);
        const csrfToken = "{{ csrf_token() }}";
        const analisaStoreUrl = "{{ route('analisa-spm.store') }}";
    </script>
    <script src="{{ asset('style/assets/js/pages/analisa-chart.js') }}?v=2"></script>
@endpush

@push('css')
    <style>
        .legend-box {
            width: 20px;
            height: 20px;
            border: 1px solid #f0f2f4;
        }

        .chart-table {
            font-size: 11px;
            margin-bottom: 0;
        }

        .analyst-chart {
            height: 300px;
        }

        .chart-table th,
        .chart-table td {
            padding: 2px 4px;
            white-space: nowrap;
        }

        .chart-table tr {
            line-height: 1.2;
        }

        .chart-legend {
            font-size: 12px;
            display: flex;
            align-items: center;
        }

        .legend-item {
            display: flex;
            align-items: center;
        }

        .legend-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 5px;
        }

        .legend-dot.realisiasi,
        .legend-dot.realisasi {
            background-color: #fd7e14;
        }

        .legend-dot.standar {
            background-color: #2c7be5;
        }
    </style>
@endpush
