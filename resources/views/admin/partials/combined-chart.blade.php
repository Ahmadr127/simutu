{{-- 
    Combined Dashboard Chart Partial
    - Extracted CSS: public/style/dashboard/css/combined-chart.css
    - Extracted JS:  public/style/dashboard/js/combined-chart.js
--}}

@push('css')
    <link rel="stylesheet" href="{{ asset('style/dashboard/css/combined-chart.css') }}?v={{ filemtime(public_path('style/dashboard/css/combined-chart.css')) }}">
@endpush

<div class="row {{ !empty($canViewAllUnits) ? 'mt-4' : 'mt-0' }}">
    <div class="col-12">
        <div class="p-4 border-bottom">
            @php
                $isAllUnits = !empty($canViewAllUnits);
                $activeType = $defaultType ?? 'imn';
                $chartTitleMap = [
                    'imn'               => 'Indikator Nasional Mutu (INM)',
                    'imprs'             => 'Indikator Mutu Prioritas RS (IMPRS)',
                    'unit'              => 'Indikator Mutu Prioritas Unit',
                    'kontrak_klinis'    => 'Indikator Mutu Kontrak Klinis',
                    'kontrak_manajemen' => 'Indikator Mutu Kontrak Manajemen',
                    'mutu_unit'         => 'Indikator Mutu Unit',
                    'spm'               => 'Standar Pelayanan Minimal (SPM)',
                ];
                $initialChartTitle = ($chartTitleMap[$activeType] ?? 'Indikator Nasional Mutu (INM)') . ' — Tahun ' . $tahunAktif;
                $showUnitCounts = !$isAllUnits && is_array($categoryCounts ?? null);
                $catOptions = [
                    'imn'               => 'Nasional (INM)',
                    'imprs'             => 'Prioritas RS',
                    'unit'              => 'Prioritas Unit',
                    'kontrak_klinis'    => 'Mutu Kontrak Klinis',
                    'kontrak_manajemen' => 'Mutu Kontrak Manajemen',
                    'mutu_unit'         => 'Mutu Unit',
                    'spm'               => 'SPM',
                ];
                $showUnitFilter = $isAllUnits || (isset($units) && count($units) > 1);
            @endphp
            {{-- ── Header Title Row ── --}}
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="d-flex align-items-center">
                    <i class="bi bi-bar-chart-line-fill me-2 text-primary"></i>
                    <h4 class="mb-0 fw-bold" id="multiChartTitle" style="line-height:1;">{{ $initialChartTitle }}</h4>
                </div>
            </div>

            {{-- ── Control Bar Row ── --}}
            <div class="chart-controls d-flex justify-content-between align-items-center flex-wrap gap-2">
                
                {{-- Left: Filter Group --}}
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    {{-- Pencarian Indikator --}}
                    <div class="search-container my-0">
                        <div class="input-group input-group-sm mb-0" style="width: 138px;">
                            <span class="input-group-text border-end-0 bg-transparent text-muted">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text" id="indicatorSearch" class="form-control border-start-0" placeholder="Cari indikator...">
                        </div>
                    </div>

                    {{-- Filter Jenis --}}
                    <select id="jenisFilter" class="form-select form-select-sm filter-select fw-semibold text-primary" style="width: {{ $showUnitCounts ? '215px' : '170px' }};">
                        @foreach($catOptions as $catKey => $catLabel)
                            <option value="{{ $catKey }}" {{ $activeType === $catKey ? 'selected' : '' }}>
                                {{ $catLabel }}@if($showUnitCounts) ({{ (int) ($categoryCounts[$catKey] ?? 0) }})@endif
                            </option>
                        @endforeach
                    </select>

                    {{-- Filter Unit (Admin/Tim Mutu atau User Multi-Unit) --}}
                    @if($showUnitFilter)
                    <select id="unitFilter" name="unit_id" class="form-select form-select-sm filter-select fw-semibold text-dark" style="width: 155px;">
                        <option value="">{{ $isAllUnits ? 'Semua Unit' : 'Semua Unit Saya' }}</option>
                        @foreach($units as $u)
                            <option value="{{ $u->id }}">{{ $u->nama_unit }}</option>
                        @endforeach
                    </select>
                    @endif

                    {{-- Filter Tahun --}}
                    <select id="tahunFilter" class="form-select form-select-sm filter-select" style="width: 82px;">
                        @foreach($daftarTahun as $t)
                            <option value="{{ $t }}" {{ $t == $tahunAktif ? 'selected' : '' }}>{{ $t }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Right: Actions Group --}}
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    {{-- Filter Quarter --}}
                    @php $activeQ = $defaultQuarter ?? 'Tahun'; @endphp
                    <div class="btn-group btn-group-sm p-1 rounded border shadow-sm" role="group" aria-label="Filter Kuartal">
                        @foreach (['Tahun' => 'All', 'S1' => 'S1', 'S2' => 'S2', 'Q1' => 'Q1', 'Q2' => 'Q2', 'Q3' => 'Q3', 'Q4' => 'Q4'] as $qKey => $qLabel)
                            <button class="btn btn-sm {{ $activeQ === $qKey ? 'btn-primary active' : 'btn-light' }} btn-quarter" data-q="{{ $qKey }}" aria-pressed="{{ $activeQ === $qKey ? 'true' : 'false' }}">{{ $qLabel }}</button>
                        @endforeach
                    </div>

                    {{-- Filter Custom Bulan (Model A) --}}
                    <div class="dropdown" id="dropdownBulanWrapper">
                        <button class="btn btn-sm btn-light border shadow-sm dropdown-toggle d-flex align-items-center gap-1 px-2" type="button" id="dropdownCustomBulan" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" title="Pilih Bulan Tertentu">
                            <i class="bi bi-calendar3 text-primary"></i>
                            <span id="labelCustomBulan" class="fw-semibold">Custom</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end p-3 shadow-lg border-0" aria-labelledby="dropdownCustomBulan" style="min-width: 270px; font-size: 0.85rem; border-radius: 10px; z-index: 1050;">
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                <span class="fw-bold text-dark"><i class="bi bi-calendar-check me-1 text-primary"></i>Pilih Bulan</span>
                                <div class="d-flex gap-2 align-items-center">
                                    <button type="button" class="btn btn-xs btn-link p-0 text-decoration-none text-primary fw-semibold" id="btnSelectAllMonths">Semua</button>
                                    <span class="text-muted" style="font-size: 0.75rem;">|</span>
                                    <button type="button" class="btn btn-xs btn-link p-0 text-decoration-none text-danger fw-semibold" id="btnResetMonths">Reset</button>
                                </div>
                            </div>
                            <div class="row g-2 pt-1" id="monthCheckboxContainer">
                                @php
                                    $daftarBulanSingkat = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
                                @endphp
                                @foreach($daftarBulanSingkat as $idx => $mName)
                                    <div class="col-4">
                                        <div class="form-check m-0 d-flex align-items-center">
                                            <input class="form-check-input month-checkbox mt-0 me-1" type="checkbox" id="mCheck_{{ $idx }}" value="{{ $idx }}" style="cursor: pointer;">
                                            <label class="form-check-label user-select-none small fw-medium text-dark" for="mCheck_{{ $idx }}" style="cursor: pointer;">{{ $mName }}</label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- Tipe Tampilan (Grafik Garis / Batang / Tabel) --}}
                    <div class="btn-group btn-group-sm rounded border overflow-hidden shadow-sm" role="group" aria-label="Mode Tampilan">
                        <button id="btnLine" class="btn btn-brand-standar active" onclick="gantiTipeChart('line')" title="Grafik Garis" aria-label="Tampilkan grafik garis" aria-pressed="true">
                            <i class="bi bi-graph-up"></i>
                        </button>
                        <button id="btnBar" class="btn btn-light border-start" onclick="gantiTipeChart('bar')" title="Grafik Batang" aria-label="Tampilkan grafik batang" aria-pressed="false">
                            <i class="bi bi-bar-chart"></i>
                        </button>
                        <button id="btnTable" class="btn btn-light border-start" onclick="gantiTipeChart('table')" title="Tampilan Tabel Capaian" aria-label="Tampilkan tabel capaian" aria-pressed="false">
                            <i class="bi bi-table"></i>
                        </button>
                    </div>

                    {{-- Export PDF --}}
                    <button class="btn btn-sm btn-brand-pencapaian px-2 shadow-sm text-nowrap" onclick="downloadSemuaPDF(event)" aria-label="Download Laporan PDF">
                        <i class="bi bi-file-earmark-pdf-fill me-1"></i> Export PDF
                    </button>
                </div>
            </div>
        </div>    </div>

        {{-- ── Chart Grid Container ── --}}
        <div id="chartGridWrapper" class="rounded-bottom border border-top-0 shadow-sm min-vh-50">
            <div id="chartGrid">
                <div class="chart-grid-loader col-12">
                    <div class="spinner-border spinner-border-sm text-primary me-2"></div>
                    Menyiapkan dashboard...
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Hidden Form for PDF Export --}}
<form id="exportPdfForm" method="POST" action="{{ route('export.pdf.chart') }}" target="_blank" style="display:none;">
    @csrf
    <input type="hidden" name="chart_image">
    <input type="hidden" name="judul">
    <input type="hidden" name="indicator_id">
    <input type="hidden" name="tahun">
    <input type="hidden" name="is_batch">
    <input type="hidden" name="batch">
    <input type="hidden" name="include_pdsa" id="inputIncludePdsa">
    <input type="hidden" name="selected_months" id="inputSelectedMonths">
</form>

{{-- Hidden Form for Table PDF Export --}}
<form id="exportTablePdfForm" method="POST" action="{{ route('export.pdf.capaian-table') }}" target="_blank" style="display:none;">
    @csrf
    <input type="hidden" name="title">
    <input type="hidden" name="tahun">
    <input type="hidden" name="unit_name">
    <input type="hidden" name="months">
    <input type="hidden" name="rows">
</form>

{{-- Progress Overlay for Batch Export --}}
<div id="batchExportOverlay" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(255,255,255,0.8); z-index:9999; flex-direction:column; align-items:center; justify-content:center;">
    <div class="spinner-border text-primary mb-3" role="status"></div>
    <div class="h5 fw-bold text-primary mb-1">Menyiapkan Laporan PDF...</div>
    <div id="batchExportProgress" class="text-muted">Memproses indikator 0 / 0</div>
</div>

@push('js')
    {{-- Dependensi Chart.js (Local) --}}
    <script src="{{ asset('js/chart.umd.min.js') }}"></script>
    
    {{-- Config Passing --}}
    @php
        $unitHasZeroIndicators = empty($canViewAllUnits)
            && isset($unitDashboard)
            && ((int) ($unitDashboard['total_all_categories'] ?? 0) === 0);
    @endphp
    <script>
        window.DashboardChartConfig = {
            chartUrl: "{{ route('dashboard.chart-data') }}",
            exportUrl: "{{ route('export.pdf.chart') }}",
            kpiStatsUrl: "{{ !empty($canViewAllUnits) ? route('dashboard.kpi-stats') : '' }}",
            defaultQuarter: "{{ $defaultQuarter ?? 'Tahun' }}",
            defaultType: "{{ $defaultType ?? 'imn' }}",
            initialMonth: {{ isset($selectedBulanParam) && $selectedBulanParam ? (int) $selectedBulanParam : 'null' }},
            emptyMessage: @json($unitHasZeroIndicators ? 'Unit Anda belum memiliki indikator mutu aktif pada periode ini.' : '')
        };
    </script>

    {{-- Dashboard Logic --}}
    <script src="{{ asset('style/dashboard/js/combined-chart.js') }}?v={{ filemtime(public_path('style/dashboard/js/combined-chart.js')) }}"></script>
@endpush