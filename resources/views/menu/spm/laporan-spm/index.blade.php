@extends('layouts.app')

@php
    use Carbon\Carbon;

    $isAdminMutu = auth()->user()->hasPermission('cap_indikator_semua_unit');
    $canSelectUnit = $isAdminMutu || auth()->user()->hasMultipleUnits();

    if (!function_exists('formatSPM')) {
        function formatSPM($nilai)
        {
            if ($nilai === null) {
                return '-';
            }
            $nilai = (float) $nilai;
            return (floor($nilai) == $nilai) ? number_format($nilai, 0, ',', '.') : number_format($nilai, 2, ',', '.');
        }
    }

    if (!function_exists('formatNumberSimple')) {
        function formatNumberSimple($value) {
            if ($value === null) return '-';
            $v = (float)$value;
            return (floor($v) == $v) ? number_format($v, 0, ',', '.') : rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',');
        }
    }

    $periodeMulai = Carbon::parse($periode->tanggal_mulai);
    $periodeSelesai = Carbon::parse($periode->tanggal_selesai);
    $tahunAktif = !empty($tahunAktif) ? $tahunAktif : range($periodeMulai->year, $periodeSelesai->year);
@endphp

@section('title', 'Laporan SPM')
@section('subtitle', 'Halaman pengisian data capaian Standar Pelayanan Minimal (SPM) harian')

@section('content')
    <section class="section">
        @if (!empty($isPeriodeLocked) && !empty($lockBanner))
            <div class="alert d-flex align-items-center gap-2 mb-3 py-2 px-3 border-0 shadow-sm"
                 style="border-radius: 10px; background: #fef2f2; color: #991b1b; border-left: 4px solid #dc2626 !important;">
                <i class="bi bi-lock-fill fs-5 flex-shrink-0"></i>
                <span class="small fw-semibold">{{ $lockBanner }}</span>
            </div>
        @endif

        {{-- Filter Section --}}
        <div class="table-filter-section mb-4">
            <div class="row align-items-end">
                <div class="col">
                    <form id="filterForm" method="GET" action="{{ url()->current() }}"
                        class="row g-3 align-items-end">
                        @if ($canSelectUnit)
                            <div class="col-md-3">
                                <label class="filter-label">Unit</label>
                                <select name="unit_id" class="form-select" onchange="filterForm.submit()">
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
                        <div class="col-md-3">
                            <label class="filter-label">Tahun</label>
                            <select name="tahun" class="form-select" onchange="filterForm.submit()">
                                @foreach ($tahunAktif as $t)
                                    <option value="{{ $t }}"
                                        {{ $tahun == $t ? 'selected' : '' }}>
                                        {{ $t }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="filter-label">Bulan</label>
                            @php
                                $tahunDipilih = $tahun;
                                $effectiveStart = $effectiveStart ?? $periodeMulai;
                                $bulanMulai = $tahunDipilih == $effectiveStart->year ? $effectiveStart->month : 1;
                                $bulanSelesai = $tahunDipilih == $periodeSelesai->year ? $periodeSelesai->month : 12;
                            @endphp
                            <select name="bulan" class="form-select" onchange="filterForm.submit()">
                                @for ($b = $bulanMulai; $b <= $bulanSelesai; $b++)
                                    <option value="{{ $b }}"
                                        {{ $bulan == $b ? 'selected' : '' }}>
                                        {{ Carbon::create()->month($b)->translatedFormat('F') }}
                                    </option>
                                @endfor
                            </select>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-12 col-lg-12">
            <div class="row flex-wrap flex-xl-nowrap mb-4">

                {{-- ================================================ --}}
                {{-- TABEL DATA SPM                                   --}}
                {{-- ================================================ --}}
                <div class="col-12 col-xl table-column-grow px-2" style="min-width: 0;">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">

                            <div>
                                <table class="table" id="table1">
                                    <thead>
                                        <tr>
                                            <th class="text-center">NO</th>
                                            <th class="text-center">AKSI</th>
                                            <th style="min-width: 350px;">SPM</th>
                                            @if ($canSelectUnit)
                                                <th class="text-center">UNIT</th>
                                            @endif
                                            <th class="text-center">TARGET</th>
                                            <th class="text-center">PENGUMPUL</th>
                                            <th class="text-center">STATUS NILAI</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($spms as $spm)
                                            @php
                                                $rekap = $rekapGabungan[$spm->id] ?? null;
                                                $hasAnyData = !empty($rekap['has_any_data']);
                                                $nilaiRekap = $rekap['nilai_gabungan'] ?? null;
                                                $nilaiDenom = $rekap['total_den'] ?? 0;
                                                $tercapai = $rekap['tercapai'] ?? null;
                                                $isMultiUnit = !empty($spm->is_multi_unit);
                                                $filledCount = (int) ($rekap['filled_units_count'] ?? 0);
                                                $totalUnitsCount = (int) ($rekap['total_units_count'] ?? 1);
                                                $kelengkapanStatus = $rekap['kelengkapan_status'] ?? 'kosong';
                                                $missingNames = $rekap['missing_unit_names'] ?? [];
                                                $breakdown = $rekap['breakdown'] ?? [];
                                                $defaultCalUnitId = (int) ($spm->default_calendar_unit_id ?? $spm->unit_id);
                                                $isSelected = (int) $selectedSpmId === (int) $spm->id;
                                            @endphp

                                            <tr onclick="loadCalendar({{ $spm->id }}, {{ $defaultCalUnitId }})"
                                                class="{{ $isSelected ? 'table-active' : '' }}"
                                                style="cursor: pointer;"
                                                data-spm-id="{{ $spm->id }}"
                                                data-default-unit-id="{{ $defaultCalUnitId }}"
                                                data-spm-name="{{ $spm->nama_spm }}">
                                                <td class="text-center">{{ $loop->iteration }}</td>
                                                <td class="text-center" onclick="event.stopPropagation()">
                                                    <a href="javascript:void(0)" onclick="loadCalendar({{ $spm->id }}, {{ $defaultCalUnitId }}); event.stopPropagation();"
                                                        title="Lihat Kalender" class="text-decoration-none">
                                                        <i class="{{ $isSelected ? 'bi bi-calendar-check-fill text-primary' : 'bi bi-calendar-check text-primary' }}" style="font-size: 1.25rem;"></i>
                                                    </a>
                                                </td>
                                                <td class="fw-semibold">
                                                    <div>{{ $spm->nama_spm }}</div>

                                                    @if ($isMultiUnit)
                                                        <div class="d-flex flex-wrap align-items-center gap-1 mt-1" onclick="event.stopPropagation()">
                                                            <span class="badge rounded-pill"
                                                                style="background:#e0f2fe; color:#0369a1; font-weight:600; font-size:0.68rem;">
                                                                <i class="bi bi-diagram-2 me-1"></i>Gabungan ({{ $totalUnitsCount }} Unit)
                                                            </span>

                                                            @if ($kelengkapanStatus === 'lengkap')
                                                                <span class="badge rounded-pill"
                                                                    style="background:#dcfce7; color:#166534; font-weight:600; font-size:0.68rem;">
                                                                    <i class="bi bi-check-circle-fill me-1"></i>{{ $filledCount }}/{{ $totalUnitsCount }} Unit
                                                                </span>
                                                            @elseif ($kelengkapanStatus === 'parsial')
                                                                <span class="badge rounded-pill"
                                                                    style="background:#fef3c7; color:#92400e; font-weight:600; font-size:0.68rem;"
                                                                    title="Belum mengisi: {{ implode(', ', $missingNames) }}">
                                                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $filledCount }}/{{ $totalUnitsCount }} Unit — Parsial
                                                                </span>
                                                            @else
                                                                <span class="badge rounded-pill bg-light text-muted border"
                                                                    style="font-weight:600; font-size:0.68rem;">
                                                                    <i class="bi bi-dash-circle me-1"></i>0/{{ $totalUnitsCount }} Unit
                                                                </span>
                                                            @endif

                                                            <button type="button"
                                                                class="btn btn-xs btn-outline-secondary py-0 px-2"
                                                                style="font-size: 0.7rem; line-height: 1.45;"
                                                                data-bs-toggle="collapse"
                                                                data-bs-target="#rincian-spm-{{ $spm->id }}"
                                                                aria-expanded="false">
                                                                <i class="bi bi-list-ul me-1"></i>Rincian Unit
                                                            </button>
                                                        </div>

                                                        <div class="collapse mt-2" id="rincian-spm-{{ $spm->id }}" onclick="event.stopPropagation()">
                                                            <div class="border rounded-2 bg-white p-2 shadow-sm fw-normal" style="font-size: 0.76rem;">
                                                                <div class="d-flex justify-content-between align-items-center mb-1 pb-1 border-bottom">
                                                                    <span class="fw-semibold text-dark">
                                                                        <i class="bi bi-bar-chart-steps me-1 text-primary"></i>Kontribusi Per Unit (Read-Only Mitra)
                                                                    </span>
                                                                    <span class="text-muted" style="font-size: 0.7rem;">
                                                                        Total: {{ formatNumberSimple($rekap['total_num'] ?? 0) }} / {{ formatNumberSimple($rekap['total_den'] ?? 0) }}
                                                                    </span>
                                                                </div>
                                                                <div class="table-responsive">
                                                                    <table class="table table-sm table-borderless align-middle mb-0" style="font-size: 0.74rem;">
                                                                        <thead>
                                                                            <tr class="text-muted border-bottom">
                                                                                <th>Unit</th>
                                                                                <th class="text-center">N / D</th>
                                                                                <th class="text-center">Capaian</th>
                                                                                <th class="text-center">Status</th>
                                                                                <th class="text-end">Kalender</th>
                                                                            </tr>
                                                                        </thead>
                                                                        <tbody>
                                                                            @foreach ($breakdown as $bUnit)
                                                                                <tr class="border-bottom">
                                                                                    <td class="fw-medium">
                                                                                        {{ $bUnit['nama_unit'] }}
                                                                                        @if ($bUnit['can_edit'])
                                                                                            <span class="badge ms-1" style="background:#e0f2fe; color:#0369a1; font-size:0.64rem;">Unit Anda</span>
                                                                                        @else
                                                                                            <span class="badge bg-light text-secondary border ms-1" style="font-size:0.64rem;"><i class="bi bi-eye me-1"></i>Mitra</span>
                                                                                        @endif
                                                                                    </td>
                                                                                    <td class="text-center text-nowrap">
                                                                                        @if ($bUnit['sudah_isi'])
                                                                                            {{ formatNumberSimple($bUnit['total_num']) }} / {{ formatNumberSimple($bUnit['total_den']) }}
                                                                                        @else
                                                                                            <span class="text-muted">-</span>
                                                                                        @endif
                                                                                    </td>
                                                                                    <td class="text-center fw-semibold text-nowrap">
                                                                                        @if (!$bUnit['sudah_isi'])
                                                                                            <span class="text-muted">-</span>
                                                                                        @elseif ((float) $bUnit['total_den'] == 0.0)
                                                                                            <span class="text-muted">N/A</span>
                                                                                        @else
                                                                                            {{ formatSPM($bUnit['nilai']) }}%
                                                                                        @endif
                                                                                    </td>
                                                                                    <td class="text-center text-nowrap">
                                                                                        @if (!$bUnit['sudah_isi'])
                                                                                            <span class="badge bg-light text-muted border" style="font-size:0.66rem;">Belum Isi</span>
                                                                                        @elseif ((float) $bUnit['total_den'] == 0.0)
                                                                                            <span class="badge bg-secondary" style="font-size:0.66rem;">N/A</span>
                                                                                        @elseif ($bUnit['tercapai'])
                                                                                            <span class="badge bg-success" style="font-size:0.66rem;">Tercapai</span>
                                                                                        @else
                                                                                            <span class="badge bg-danger" style="font-size:0.66rem;">Tidak Tercapai</span>
                                                                                        @endif
                                                                                    </td>
                                                                                    <td class="text-end">
                                                                                        <button type="button"
                                                                                            class="btn btn-xs {{ $bUnit['can_edit'] ? 'btn-outline-primary' : 'btn-outline-secondary' }} py-0 px-2"
                                                                                            style="font-size:0.68rem;"
                                                                                            onclick="loadCalendar({{ $spm->id }}, {{ $bUnit['unit_id'] }})">
                                                                                            <i class="bi {{ $bUnit['can_edit'] ? 'bi-pencil-square' : 'bi-eye' }} me-1"></i>{{ $bUnit['can_edit'] ? 'Isi' : 'Lihat' }}
                                                                                        </button>
                                                                                    </td>
                                                                                </tr>
                                                                            @endforeach
                                                                        </tbody>
                                                                    </table>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endif

                                                    @if (!$canSelectUnit && !empty($spm->sub_unit))
                                                        <div class="fw-normal text-muted mt-1" style="font-size: 0.76rem;">
                                                            {{ $spm->sub_unit }}
                                                        </div>
                                                    @endif
                                                </td>

                                                @if ($canSelectUnit)
                                                    <td class="text-center">
                                                        @if ($isMultiUnit)
                                                            <div class="d-flex flex-wrap justify-content-center gap-1">
                                                                @foreach ($spm->units_list as $uItem)
                                                                    <span class="badge bg-light text-dark border fw-normal" style="font-size:0.72rem;">
                                                                        {{ $uItem['nama_unit'] }}
                                                                    </span>
                                                                @endforeach
                                                            </div>
                                                        @else
                                                            <div>{{ $spm->unit_label }}</div>
                                                        @endif
                                                        @if (!empty($spm->sub_unit))
                                                            <div class="text-muted mt-1" style="font-size: 0.76rem;">
                                                                {{ $spm->sub_unit }}
                                                            </div>
                                                        @endif
                                                    </td>
                                                @endif

                                                {{-- Target --}}
                                                <td class="text-center text-nowrap">
                                                    {{ \App\Models\Spm::formatTargetRow($spm) }}
                                                </td>

                                                {{-- PENGUMPUL (GABUNGAN TERTIMBANG) --}}
                                                <td class="text-center text-nowrap">
                                                    @if (!$hasAnyData)
                                                        <span>-</span>
                                                    @elseif ((float) $nilaiDenom == 0.0)
                                                        <span>N/A</span>
                                                    @else
                                                        <span class="fw-semibold">
                                                            {{ formatSPM($nilaiRekap) }}%
                                                        </span>
                                                        @if ($isMultiUnit)
                                                            <div class="text-muted" style="font-size: 0.68rem;">
                                                                {{ formatNumberSimple($rekap['total_num']) }}/{{ formatNumberSimple($rekap['total_den']) }}
                                                            </div>
                                                        @endif
                                                    @endif
                                                </td>

                                                {{-- STATUS NILAI --}}
                                                <td class="text-center text-nowrap">
                                                    @if (!$hasAnyData)
                                                        <span class="badge bg-warning bg-opacity-75 text-dark">Belum Mengisi</span>
                                                    @elseif ((float) $nilaiDenom == 0.0)
                                                        <span class="badge bg-secondary">N/A</span>
                                                    @else
                                                        <span class="badge bg-{{ $tercapai ? 'success' : 'danger' }} bg-opacity-75">
                                                            {{ $tercapai ? 'Tercapai' : 'Tidak Tercapai' }}
                                                        </span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                        </div>
                    </div>
                </div>

                <div id="calendar-container" class="col-12 col-xl-auto calendar-column-fixed px-2">
                    @include('menu.spm.partials._kalender', [
                        'isAnalisPage' => true,
                        'noWrapper' => true
                    ])
                </div>

            </div>
        </div>

        @include('menu.spm.partials._modal_detail', ['isAnalisPage' => true])

        <div class="modal fade" id="modalInputData" tabindex="-1">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content" style="border-radius:14px;">
                    <div class="modal-header border-0">
                        <div>
                            <h5 class="modal-title text-success fw-semibold">+ Tambah Data Laporan</h5>
                            <small class="text-muted modal_dynamic_name">{{ $selectedSpm->nama_spm ?? '' }}</small>
                            <div class="small text-primary fw-semibold mt-1" id="modal_input_unit_badge">
                                <i class="bi bi-building me-1"></i><span>{{ $calendarUnitName ?? '-' }}</span>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <form id="formInputData" method="POST" enctype="multipart/form-data"
                        action="{{ route('laporan-spm.store') }}">
                        @csrf
                        <div class="modal-body">
                            <input type="hidden" name="spm_id" id="modal_spm_id"
                                value="{{ $selectedSpmId }}">
                            <input type="hidden" name="unit_id" id="modal_unit_id" value="{{ $calendarUnitId }}">
                            <input type="hidden" name="bulan" value="{{ $bulan }}">
                            <input type="hidden" name="tahun" value="{{ $tahun }}">
                            <input type="hidden" name="kategori_spm" value="{{ request('kategori_spm') }}">
                            <input type="hidden" name="tanggal_laporan" id="tanggal_laporan">

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Tanggal Laporan</label>
                                <input type="text" id="tanggal_input_view" class="form-control" readonly>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">
                                    Numerator <span class="text-danger">*</span>
                                </label>
                                <input type="number" name="numerator" class="form-control" required step="any">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">
                                    Denominator <span class="text-danger">*</span>
                                </label>
                                <input type="number" name="denominator" class="form-control" required step="any">
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">
                                    Unggah File
                                </label>
                                <input type="file" name="file_laporan" class="form-control">
                            </div>
                        </div>

                        <div class="modal-footer border-0">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                            @if (empty($isPeriodeLocked))
                                <button type="submit" class="btn btn-success">
                                    <i class="bi bi-check-circle"></i> Simpan
                                </button>
                            @else
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                    <i class="bi bi-lock-fill me-1"></i>Terkunci (Baca Saja)
                                </span>
                            @endif
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="modal fade" id="modalEditData" tabindex="-1">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content" style="border-radius:14px;">
                    <div class="modal-header border-0">
                        <div>
                            <h5 class="modal-title text-warning fw-semibold">
                                <i class="bi bi-pencil"></i> Edit Laporan
                            </h5>
                            <small class="text-muted modal_dynamic_name">{{ $selectedSpm->nama_spm ?? '' }}</small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <form id="formEditData" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">
                                    Numerator <span class="text-danger">*</span>
                                </label>
                                <input type="number" name="numerator" id="edit_numerator" class="form-control" required
                                    step="any">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">
                                    Denominator <span class="text-danger">*</span>
                                </label>
                                <input type="number" name="denominator" id="edit_denominator" class="form-control"
                                    required step="any">
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Ganti File (Opsional)</label>
                                <input type="file" name="file_laporan" class="form-control">
                            </div>
                        </div>

                        <div class="modal-footer border-0">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                            @if (empty($isPeriodeLocked))
                                <button type="submit" class="btn btn-warning">
                                    <i class="bi bi-save"></i> Simpan Perubahan
                                </button>
                            @else
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                    <i class="bi bi-lock-fill me-1"></i>Terkunci (Baca Saja)
                                </span>
                            @endif
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </section>
@endsection

@push('js')
    <script>
        let currentDataId = null;
        let currentTanggal = null;
        let currentCalendarUnitId = {{ (int) ($calendarUnitId ?? 0) }};

        function handleDateClick(tanggalLaporan, sudahIsi, dataId, isReadOnly = false) {
            currentTanggal = tanggalLaporan;
            currentDataId = dataId;

            if (sudahIsi) {
                loadDetailData(dataId);
            } else {
                if (isReadOnly) {
                    if (typeof window.simutuNotify === 'function') {
                        window.simutuNotify('info', 'Mode Lihat Saja — Anda hanya dapat mengisi data pada unit Anda sendiri.', 'Akses Read-Only');
                    }
                    return;
                }
                openInputModal(tanggalLaporan);
            }
        }

        function openInputModal(tanggalLaporan) {
            document.getElementById('formInputData').reset();

            const calSection = document.getElementById('kalenderSection');
            if (calSection) {
                const activeSpmId = calSection.dataset.spmId;
                const activeUnitId = calSection.dataset.calendarUnitId;
                const activeUnitName = calSection.dataset.calendarUnitName;
                if (activeSpmId) document.getElementById('modal_spm_id').value = activeSpmId;
                if (activeUnitId) document.getElementById('modal_unit_id').value = activeUnitId;
                const badgeSpan = document.querySelector('#modal_input_unit_badge span');
                if (badgeSpan && activeUnitName) badgeSpan.textContent = activeUnitName;
            }

            document.getElementById('tanggal_laporan').value = tanggalLaporan;

            const tgl = new Date(tanggalLaporan);
            document.getElementById('tanggal_input_view').value = tgl.toLocaleDateString('id-ID', {
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            });

            new bootstrap.Modal(document.getElementById('modalInputData')).show();
        }

        function loadDetailData(dataId) {
            fetch(`/laporan-spm/${dataId}/detail`)
                .then(response => {
                    if (!response.ok) throw new Error('Forbidden or not found');
                    return response.json();
                })
                .then(data => {
                    const unitEl = document.getElementById('detail_unit_name');
                    if (unitEl) unitEl.textContent = data.nama_unit || '-';

                    const tglIsi = new Date(data.tanggal_pengisian);
                    document.getElementById('detail_tanggal_pengisian').textContent =
                        tglIsi.toLocaleDateString('id-ID', {
                            day: 'numeric',
                            month: 'long',
                            year: 'numeric'
                        });

                    const tgl = new Date(data.tanggal_laporan);
                    document.getElementById('detail_tanggal').textContent =
                        tgl.toLocaleDateString('id-ID', {
                            day: 'numeric',
                            month: 'long',
                            year: 'numeric'
                        });

                    const formatNum = (val) => {
                        if (val === null || val === undefined) return '-';
                        let n = parseFloat(val);
                        return Number.isInteger(n) ? n.toString() : parseFloat(n.toFixed(2)).toString();
                    };

                    document.getElementById('detail_numerator').textContent = formatNum(data.numerator);
                    document.getElementById('detail_denominator').textContent = formatNum(data.denominator);

                    let nilaiText = '-';
                    if (data.nilai === null || parseFloat(data.denominator) === 0) {
                        nilaiText = 'N/A';
                    } else {
                        nilaiText = formatNum(data.nilai) + '%';
                    }
                    document.getElementById('detail_nilai').textContent = nilaiText;

                    const badgePencapaian = document.getElementById('detail_pencapaian');
                    if (data.pencapaian === 'tercapai') {
                        badgePencapaian.className = 'badge bg-success';
                        badgePencapaian.textContent = 'Tercapai';
                    } else if (data.pencapaian === 'N/A') {
                        badgePencapaian.className = 'badge bg-secondary';
                        badgePencapaian.textContent = 'N/A';
                    } else {
                        badgePencapaian.className = 'badge bg-danger';
                        badgePencapaian.textContent = 'Tidak Tercapai';
                    }

                    const fileLink = document.getElementById('detail_file_link');
                    const fileEmpty = document.getElementById('detail_file_empty');
                    if (data.file_laporan) {
                        fileLink.href = `/storage/${data.file_laporan}`;
                        fileLink.classList.remove('d-none');
                        if (fileEmpty) fileEmpty.classList.add('d-none');
                    } else {
                        fileLink.classList.add('d-none');
                        if (fileEmpty) fileEmpty.classList.remove('d-none');
                    }

                    const editBtn = document.getElementById('btnEditDetailSpm');
                    const roBadge = document.getElementById('detailReadOnlyBadge');
                    if (editBtn) {
                        editBtn.classList.toggle('d-none', Boolean(data.read_only));
                    }
                    if (roBadge) {
                        roBadge.classList.toggle('d-none', !Boolean(data.read_only));
                    }

                    new bootstrap.Modal(document.getElementById('modalDetailData')).show();
                })
                .catch(error => {
                    console.error('Error:', error);
                    if (typeof window.simutuNotify === 'function') {
                        window.simutuNotify('error', 'Gagal memuat detail data laporan SPM. Silakan coba lagi.', 'Gagal Memuat Data');
                    }
                });
        }

        function openEditModal() {
            fetch(`/laporan-spm/${currentDataId}/detail`)
                .then(res => res.json())
                .then(data => {
                    if (data.read_only) {
                        if (typeof window.simutuNotify === 'function') {
                            window.simutuNotify('warning', 'Data unit mitra bersifat Lihat Saja dan tidak dapat diedit.', 'Akses Read-Only');
                        }
                        return;
                    }

                    document.getElementById('edit_numerator').value = data.numerator;
                    document.getElementById('edit_denominator').value = data.denominator;

                    const form = document.getElementById('formEditData');
                    form.action = `/laporan-spm/${data.id}`;

                    bootstrap.Modal.getInstance(
                        document.getElementById('modalDetailData')
                    ).hide();

                    new bootstrap.Modal(
                        document.getElementById('modalEditData')
                    ).show();
                });
        }

        // AJAX Calendar Loader (mendukung perpindahan unit pada SPM Multi-Unit)
        function loadCalendar(id, calendarUnitId) {
            const container = document.getElementById('calendar-container');
            container.style.opacity = '0.5';

            const bulan = document.querySelector('select[name="bulan"]').value;
            const tahun = document.querySelector('select[name="tahun"]').value;

            const url = new URL(window.location.href);
            url.searchParams.set('spm_id', id);
            url.searchParams.set('bulan', bulan);
            url.searchParams.set('tahun', tahun);
            if (calendarUnitId) {
                url.searchParams.set('calendar_unit_id', calendarUnitId);
            }

            fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.text())
            .then(html => {
                container.innerHTML = html;
                container.style.opacity = '1';

                const calSection = document.getElementById('kalenderSection');
                if (calSection) {
                    const resolvedUnitId = calSection.dataset.calendarUnitId || calendarUnitId || '';
                    const resolvedUnitName = calSection.dataset.calendarUnitName || '-';
                    currentCalendarUnitId = parseInt(resolvedUnitId, 10) || 0;
                    const modalSpmId = document.getElementById('modal_spm_id');
                    const modalUnitId = document.getElementById('modal_unit_id');
                    if (modalSpmId) modalSpmId.value = id || '';
                    if (modalUnitId) modalUnitId.value = resolvedUnitId;
                    const badgeSpan = document.querySelector('#modal_input_unit_badge span');
                    if (badgeSpan) badgeSpan.textContent = resolvedUnitName;
                }

                window.history.pushState({}, '', url);

                document.querySelectorAll('tr[data-spm-id]').forEach(tr => {
                    tr.classList.remove('table-active');
                    const icon = tr.querySelector('i.bi-calendar-check-fill');
                    if (icon) {
                        icon.classList.replace('bi-calendar-check-fill', 'bi-calendar-check');
                    }
                });

                const selectedRow = document.querySelector(`tr[data-spm-id="${id}"]`);
                if (selectedRow) {
                    selectedRow.classList.add('table-active');
                    const icon = selectedRow.querySelector('i.bi-calendar-check');
                    if (icon) {
                        icon.classList.replace('bi-calendar-check', 'bi-calendar-check-fill');
                    }

                    const namaSpm = selectedRow.dataset.spmName || '';
                    document.querySelectorAll('.modal_dynamic_name').forEach(el => {
                        el.textContent = namaSpm;
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                container.style.opacity = '1';
                window.location.href = url.href;
            });
        }
    </script>
@endpush
