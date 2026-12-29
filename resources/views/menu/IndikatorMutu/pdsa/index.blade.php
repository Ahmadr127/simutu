@extends('layouts.app')

@section('title', 'PDSA')
@section('subtitle', 'Siklus perbaikan mutu melalui tahapan Plan-Do-Study-Action')

@push('css')
<style>
    .btn-indigo {
        background-color: #3730a3;
        border-color: #3730a3;
        color: #ffffff;
    }
    .btn-indigo:hover,
    .btn-indigo:focus,
    .btn-indigo:active {
        background-color: #312e81;
        border-color: #312e81;
        color: #ffffff;
    }

    .badge-bukti-ada {
        background-color: #dcfce7;
        color: #166534;
        border: 1px solid #86efac;
        font-size: 0.74rem;
        border-radius: 5px;
        padding: 4px 8px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        text-decoration: none;
        font-weight: 600;
        white-space: nowrap;
        transition: background-color 0.15s ease;
    }
    .badge-bukti-ada:hover {
        background-color: #bbf7d0;
        color: #14532d;
    }
    .badge-bukti-belum {
        background-color: #f1f5f9;
        color: #64748b;
        border: 1px solid #e2e8f0;
        font-size: 0.74rem;
        border-radius: 5px;
        padding: 4px 8px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        text-decoration: none;
        font-weight: 600;
        white-space: nowrap;
        transition: background-color 0.15s ease;
    }
    .badge-bukti-belum:hover {
        background-color: #e2e8f0;
        color: #334155;
    }
</style>
@endpush

@section('content')
@php
    $statusConfig = [
        'assigned' => ['label' => 'Ditugaskan', 'style' => 'background-color: #fef3c7; color: #92400e; border: 1px solid #fde68a;'],
        'proses' => ['label' => 'Proses', 'style' => 'background-color: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd;'],
        'submitted' => ['label' => 'Sudah Isi', 'style' => 'background-color: #e0e7ff; color: #3730a3; border: 1px solid #c7d2fe;'],
        'revised' => ['label' => 'Revisi', 'style' => 'background-color: #fee2e2; color: #991b1b; border: 1px solid #fecaca;'],
        'approved' => ['label' => 'Disetujui', 'style' => 'background-color: #dcfce7; color: #166534; border: 1px solid #bbf7d0;'],
    ];
@endphp
    <section class="section">
        {{-- Filter & Actions Section --}}
        @php
            $isKomiteMutu = Auth::user()->isKomiteMutu();
            $activeTimeline = $filterTimeline ?? 'Tahun';
            $activeMonths = $selectedMonths ?? range(1, 12);
            $daftarBulanSingkat = [
                1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
                5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
                9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
            ];
            $customBulanLabel = 'Custom';
            if ($activeTimeline === 'custom' && !empty($activeMonths)) {
                $customBulanLabel = count($activeMonths) <= 2
                    ? implode(', ', array_map(fn ($m) => $daftarBulanSingkat[$m] ?? $m, $activeMonths))
                    : count($activeMonths) . ' Bln';
            }
            $unassignedCount = isset($unassignedItems) ? $unassignedItems->count() : 0;
            $unassignedTidakTercapaiCount = isset($unassignedItems)
                ? $unassignedItems->where('tercapai', false)->count()
                : 0;
        @endphp
        <div class="table-filter-section mb-4">
            <form method="GET" id="pdsaFilterForm">
                <input type="hidden" name="timeline" id="pdsaTimelineInput" value="{{ $activeTimeline }}">
                <input type="hidden" name="months" id="pdsaMonthsInput" value="{{ $activeTimeline === 'custom' ? implode(',', $activeMonths) : '' }}">

                <div class="row g-3 align-items-end">
                    @if ($isKomiteMutu)
                        <div class="col-md-3">
                            <label class="filter-label">Unit / Organisasi</label>
                            <select name="unit_id" class="form-select" onchange="this.form.submit()">
                                <option value="">-- Semua Unit --</option>
                                @foreach ($units as $unit)
                                    <option value="{{ $unit->id }}" {{ ($filterUnit ?? '') == $unit->id ? 'selected' : '' }}>
                                        {{ $unit->nama_unit }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="filter-label">Status Capaian</label>
                            <select name="status_capaian" class="form-select" onchange="this.form.submit()">
                                <option value="">-- Semua --</option>
                                <option value="tercapai" {{ ($filterStatusCapaian ?? '') == 'tercapai' ? 'selected' : '' }}>Tercapai</option>
                                <option value="tidak_tercapai" {{ ($filterStatusCapaian ?? '') == 'tidak_tercapai' ? 'selected' : '' }}>Tidak Tercapai</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="filter-label">Status PDSA</label>
                            <select name="status_pdsa" class="form-select" onchange="this.form.submit()">
                                <option value="all" {{ ($filterStatusPdsa ?? '') === '' ? 'selected' : '' }}>-- Semua Status PDSA --</option>
                                <option value="belum_ditugaskan" {{ ($filterStatusPdsa ?? '') === 'belum_ditugaskan' ? 'selected' : '' }}>Belum Ditugaskan</option>
                                <option value="belum_selesai" {{ ($filterStatusPdsa ?? '') === 'belum_selesai' ? 'selected' : '' }}>Belum Selesai / Proses Unit</option>
                                <option value="submitted" {{ ($filterStatusPdsa ?? '') === 'submitted' ? 'selected' : '' }}>Menunggu Review (Sudah Isi)</option>
                                <option value="approved" {{ ($filterStatusPdsa ?? '') === 'approved' ? 'selected' : '' }}>Disetujui (ACC)</option>
                            </select>
                        </div>
                    @else
                        @if (!empty($canSelectUnit) && !empty($units))
                            <div class="col-md-3">
                                <label class="filter-label">Unit / Organisasi</label>
                                <select name="unit_id" class="form-select" onchange="this.form.submit()">
                                    <option value="">-- Semua Unit Saya --</option>
                                    @foreach ($units as $unit)
                                        <option value="{{ $unit->id }}" {{ ($filterUnit ?? '') == $unit->id ? 'selected' : '' }}>
                                            {{ $unit->nama_unit }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="col-md-3">
                            <label class="filter-label">Status PDSA</label>
                            <select name="status_pdsa" class="form-select" onchange="this.form.submit()">
                                <option value="" {{ ($filterStatusPdsa ?? '') === '' ? 'selected' : '' }}>-- Semua Status PDSA --</option>
                                <option value="belum_selesai" {{ ($filterStatusPdsa ?? '') === 'belum_selesai' ? 'selected' : '' }}>Perlu Diisi / Revisi</option>
                                <option value="submitted" {{ ($filterStatusPdsa ?? '') === 'submitted' ? 'selected' : '' }}>Menunggu Review (Sudah Isi)</option>
                                <option value="approved" {{ ($filterStatusPdsa ?? '') === 'approved' ? 'selected' : '' }}>Disetujui (ACC)</option>
                            </select>
                        </div>
                    @endif

                    <div class="col-md-2">
                        <label class="filter-label">Bukti PDF</label>
                        <select name="status_bukti" class="form-select" onchange="this.form.submit()">
                            <option value="">-- Semua --</option>
                            <option value="sudah" {{ ($filterStatusBukti ?? '') == 'sudah' ? 'selected' : '' }}>Sudah Unggah</option>
                            <option value="belum" {{ ($filterStatusBukti ?? '') == 'belum' ? 'selected' : '' }}>Belum Unggah</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="filter-label">Tahun</label>
                        <select name="tahun" class="form-select" onchange="this.form.submit()">
                            <option value="all" {{ ($filterTahun ?? '') === '' ? 'selected' : '' }}>-- Semua Tahun --</option>
                            @foreach ($tahunList as $tahun)
                                <option value="{{ $tahun }}" {{ (string) ($filterTahun ?? '') === (string) $tahun ? 'selected' : '' }}>
                                    {{ $tahun }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Timeline Filter (Sama dengan Indikator Mutu: All | S1 | S2 | Q1..Q4 + Custom Bulan) --}}
                    <div class="col-12">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-1">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="small fw-semibold text-muted me-1">Timeline:</span>
                                <div class="btn-group btn-group-sm p-1 rounded border bg-white shadow-sm" role="group" aria-label="Filter Timeline PDSA">
                                    @foreach (['Tahun' => 'All', 'S1' => 'S1', 'S2' => 'S2', 'Q1' => 'Q1', 'Q2' => 'Q2', 'Q3' => 'Q3', 'Q4' => 'Q4'] as $qKey => $qLabel)
                                        <button type="button"
                                            class="btn btn-sm {{ $activeTimeline === $qKey ? 'btn-primary active' : 'btn-light' }} js-pdsa-timeline"
                                            data-timeline="{{ $qKey }}">
                                            {{ $qLabel }}
                                        </button>
                                    @endforeach
                                </div>

                                <div class="dropdown">
                                    <button class="btn btn-sm {{ $activeTimeline === 'custom' ? 'btn-primary text-white' : 'btn-light border' }} shadow-sm dropdown-toggle d-inline-flex align-items-center gap-1 px-2"
                                        type="button" id="pdsaCustomBulanBtn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                                        <i class="bi bi-calendar3 {{ $activeTimeline === 'custom' ? 'text-white' : 'text-primary' }}"></i>
                                        <span class="fw-semibold">{{ $customBulanLabel }}</span>
                                    </button>
                                    <div class="dropdown-menu p-3 shadow-lg border-0" aria-labelledby="pdsaCustomBulanBtn" style="min-width: 270px; font-size: 0.85rem; border-radius: 10px; z-index: 1050;">
                                        <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                            <span class="fw-bold text-dark"><i class="bi bi-calendar-check me-1 text-primary"></i>Pilih Bulan</span>
                                            <div class="d-flex gap-2 align-items-center">
                                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-primary fw-semibold" id="pdsaSelectAllMonths">Semua</button>
                                                <span class="text-muted">|</span>
                                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-danger fw-semibold" id="pdsaResetMonths">Reset</button>
                                            </div>
                                        </div>
                                        <div class="row g-2 mb-3">
                                            @foreach ($daftarBulanSingkat as $mNum => $mName)
                                                <div class="col-4">
                                                    <div class="form-check m-0 d-flex align-items-center">
                                                        <input class="form-check-input pdsa-month-cb mt-0 me-1" type="checkbox"
                                                            id="pdsaMonth_{{ $mNum }}" value="{{ $mNum }}"
                                                            {{ $activeTimeline === 'custom' && in_array($mNum, $activeMonths, true) ? 'checked' : '' }}>
                                                        <label class="form-check-label small fw-medium text-dark" for="pdsaMonth_{{ $mNum }}">{{ $mName }}</label>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                        <button type="button" class="btn btn-primary btn-sm w-100" id="pdsaApplyCustomMonths">
                                            Terapkan Bulan
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div id="table-legend-placeholder"></div>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        @if ($isKomiteMutu)
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    {{-- Integrated Actions for DataTable --}}
                    <div id="table-actions-content" class="d-none">
                        <div class="d-inline-flex align-items-center gap-2">
                            <a href="{{ route('pdsa.export.pdf', ['unit_id' => $filterUnit ?? '', 'tahun' => $filterTahun ?? '']) }}"
                                class="btn btn-danger shadow-sm btn-sm">
                                <i class="bi bi-file-earmark-pdf"></i> Download PDF
                            </a>
                            @if ($unassignedCount > 0)
                                <button type="button" class="btn btn-primary shadow-sm btn-sm"
                                    data-bs-toggle="modal" data-bs-target="#assignAllPdsaModal">
                                    <i class="bi bi-send-check me-1"></i> Tugaskan Semua ({{ $unassignedCount }})
                                </button>
                            @endif
                        </div>
                    </div>

                    <table class="table table-striped" id="table1" data-length-change="true" data-empty-text="Belum ada data PDSA untuk filter ini.">
                            <thead>
                                <tr>
                                    <th class="text-center">NO</th>
                                    <th>INDIKATOR</th>
                                    <th class="text-center">UNIT</th>
                                    <th class="text-center">TAHUN</th>
                                    <th class="text-center">QUARTER</th>
                                    <th class="text-center">TARGET</th>
                                    <th class="text-center">NILAI</th>
                                    <th class="text-center">STATUS</th>
                                    <th class="text-center">BUKTI PDF</th>
                                    <th class="text-center">AKSI</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($data as $i => $row)
                                    @php
                                        $attCount = (int) ($row->attachment_count ?? 0);
                                    @endphp
                                    <tr>
                                        <td class="text-center">{{ $i + 1 }}</td>
                                        <td>
                                            <span class="fw-semibold text-dark">{{ $row->nama_indikator }}</span>
                                            @if ($row->status_pdsa === 'revised' && !empty($row->catatan_revisi))
                                                <div class="small text-danger mt-1 fst-italic" title="{{ $row->catatan_revisi }}">
                                                    <i class="bi bi-exclamation-triangle me-1"></i>Revisi: {{ Str::limit($row->catatan_revisi, 70) }}
                                                </div>
                                            @elseif (!empty($row->catatan_mutu))
                                                <div class="small text-muted mt-1 fst-italic" title="{{ $row->catatan_mutu }}">
                                                    <i class="bi bi-chat-left-text me-1 text-primary"></i>Arahan: {{ Str::limit($row->catatan_mutu, 70) }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="text-center">{{ $row->nama_unit }}</td>
                                        <td class="text-center">{{ $row->tahun }}</td>
                                        <td class="text-center">{{ $row->quarter }}</td>
                                        <td class="text-center">
                                            @if ($row->arah_target === 'lebih_besar')
                                                ≥ {{ rtrim(rtrim(number_format($row->target_indikator, 2), '0'), '.') }}%
                                            @elseif ($row->arah_target === 'lebih_kecil')
                                                ≤ {{ rtrim(rtrim(number_format($row->target_indikator, 2), '0'), '.') }}%
                                            @elseif ($row->arah_target === 'range')
                                                {{ rtrim(rtrim(number_format($row->target_min, 2), '0'), '.') }}
                                                -
                                                {{ rtrim(rtrim(number_format($row->target_max, 2), '0'), '.') }}%
                                            @endif
                                        </td>

                                        <td class="text-center">
                                            @php
                                                $isTercapai = false;
                                                if ($row->arah_target === 'lebih_besar') {
                                                    $isTercapai = $row->nilai_quarter >= $row->target_indikator;
                                                } elseif ($row->arah_target === 'lebih_kecil') {
                                                    $isTercapai = $row->nilai_quarter <= $row->target_indikator;
                                                } elseif ($row->arah_target === 'range') {
                                                    $isTercapai = $row->nilai_quarter >= $row->target_min && $row->nilai_quarter <= $row->target_max;
                                                }
                                            @endphp
                                            <span class="fw-semibold">
                                                {{ rtrim(rtrim(number_format($row->nilai_quarter, 2), '0'), '.') }}%
                                            </span>
                                            <div class="mt-1">
                                                @if ($isTercapai)
                                                    <span class="badge" style="font-size: 0.68rem; padding: 2px 6px; border-radius: 4px; background-color: #dcfce7; color: #166534; border: 1px solid #bbf7d0;">Tercapai</span>
                                                @else
                                                    <span class="badge" style="font-size: 0.68rem; padding: 2px 6px; border-radius: 4px; background-color: #fee2e2; color: #991b1b; border: 1px solid #fecaca;">Tidak Tercapai</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            @if ($row->status_pdsa === null)
                                                <span class="text-muted small">-</span>
                                            @else
                                                @php
                                                    $stMutu = $statusConfig[$row->status_pdsa] ?? ['label' => ucfirst($row->status_pdsa), 'style' => 'background-color: #f1f5f9; color: #475569; border: 1px solid #e2e8f0;'];
                                                @endphp
                                                <span class="badge fw-semibold px-2 py-1" style="{{ $stMutu['style'] }} font-size: 0.75rem; border-radius: 4px;">
                                                    {{ $stMutu['label'] }}
                                                </span>
                                                @if ($row->deadline && in_array($row->status_pdsa, ['assigned', 'proses', 'revised']))
                                                    @php
                                                        $deadlineDate = \Carbon\Carbon::parse($row->deadline);
                                                        $isOverdue = now()->startOfDay()->gt($deadlineDate->startOfDay());
                                                        $diffDays = now()->startOfDay()->diffInDays($deadlineDate->startOfDay(), false);
                                                    @endphp
                                                    <div class="mt-1">
                                                        @if ($isOverdue)
                                                            <small class="text-danger fw-semibold d-block" style="font-size: 0.72rem;">
                                                                Terlambat {{ abs($diffDays) }} hr
                                                            </small>
                                                        @elseif ($diffDays === 0)
                                                            <small class="text-warning fw-semibold d-block" style="font-size: 0.72rem;">
                                                                Hari ini
                                                            </small>
                                                        @else
                                                            <small class="text-muted d-block" style="font-size: 0.72rem;">
                                                                Sisa {{ $diffDays }} hr
                                                            </small>
                                                        @endif
                                                    </div>
                                                @endif
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if ($row->pdsa_id === null)
                                                <span class="text-muted small">-</span>
                                            @elseif ($attCount > 0)
                                                <a href="{{ route('pdsa.show', $row->pdsa_id) }}#dokumen-bukti"
                                                   class="badge-bukti-ada"
                                                   title="Unit sudah mengunggah {{ $attCount }} file bukti perbaikan (PDF)">
                                                    <i class="bi bi-file-earmark-check-fill"></i> {{ $attCount }} PDF
                                                </a>
                                            @else
                                                <a href="{{ route('pdsa.show', $row->pdsa_id) }}#dokumen-bukti"
                                                   class="badge-bukti-belum"
                                                   title="Unit belum mengunggah dokumen bukti perbaikan">
                                                    <i class="bi bi-file-earmark-x"></i> Belum
                                                </a>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if ($row->pdsa_id === null)
                                                {{-- Mutu menugaskan PDSA via Modal --}}
                                                <button type="button" 
                                                    class="btn btn-primary btn-sm btn-assign-trigger"
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#assignPdsaModal"
                                                    data-indikator-id="{{ $row->indikator_id }}"
                                                    data-indikator-name="{{ $row->nama_indikator }}"
                                                    data-unit-id="{{ $row->unit_id }}"
                                                    data-unit-name="{{ $row->nama_unit }}"
                                                    data-tahun="{{ $row->tahun }}"
                                                    data-quarter="{{ $row->quarter }}"
                                                    title="Tugaskan PDSA">
                                                    <i class="bi bi-send me-1"></i> Tugaskan
                                                </button>
                                            @elseif ($row->status_pdsa === 'submitted')
                                                {{-- Unit Sudah Mengisi -> Siap di-review Mutu --}}
                                                <a href="{{ route('pdsa.show', $row->pdsa_id) }}" class="btn btn-indigo btn-sm shadow-sm"
                                                    title="Periksa dan Review Form PDSA">
                                                    <i class="bi bi-clipboard-check me-1"></i> Review
                                                </a>
                                            @else
                                                <a href="{{ route('pdsa.show', $row->pdsa_id) }}" class="btn btn-outline-secondary btn-sm"
                                                    title="Lihat Detail PDSA">
                                                    <i class="bi bi-eye me-1"></i> Detail
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                </div>
            </div>

        @else
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    {{-- Integrated Actions for DataTable --}}
                    <div id="table-actions-content" class="d-none">
                        <a href="{{ route('pdsa.export.pdf', ['unit_id' => request('unit_id'), 'tahun' => request('tahun')]) }}"
                            class="btn btn-danger shadow-sm btn-sm">
                            <i class="bi bi-file-earmark-pdf"></i> Download PDF
                        </a>
                    </div>

                    <table class="table table-striped" id="table1" data-length-change="true" data-empty-text="Belum ada data PDSA untuk filter ini.">
                            <thead>
                                <tr>
                                    <th class="text-center">NO</th>
                                    <th>INDIKATOR</th>
                                    @if (!empty($canSelectUnit))
                                        <th class="text-center">UNIT</th>
                                    @endif
                                    <th class="text-center">TAHUN</th>
                                    <th class="text-center">QUARTER</th>
                                    <th class="text-center">BATAS WAKTU</th>
                                    <th class="text-center">STATUS</th>
                                    <th class="text-center">BUKTI PDF</th>
                                    <th class="text-center">AKSI</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($pdsaList as $ind)
                                    @php
                                        $unitAttCount = (int) ($ind->attachment_count ?? 0);
                                        $unitBuktiUrl = $ind->status_pdsa === 'assigned'
                                            ? route('pdsa.submit.form', $ind->id) . '#dokumen-bukti'
                                            : ($ind->status_pdsa === 'approved'
                                                ? route('pdsa.show', $ind->id) . '#dokumen-bukti'
                                                : route('pdsa.edit', $ind->id) . '#dokumen-bukti');
                                    @endphp
                                    <tr>
                                        <td class="text-center">{{ $loop->iteration }}</td>
                                        <td>
                                            <span class="fw-semibold text-dark">{{ $ind->nama_indikator }}</span>
                                            @if ($ind->status_pdsa === 'revised' && !empty($ind->catatan_revisi))
                                                <div class="small text-danger mt-1 fst-italic" title="{{ $ind->catatan_revisi }}">
                                                    <i class="bi bi-exclamation-triangle me-1"></i>Revisi: {{ Str::limit($ind->catatan_revisi, 70) }}
                                                </div>
                                            @elseif (!empty($ind->catatan_mutu))
                                                <div class="small text-muted mt-1 fst-italic" title="{{ $ind->catatan_mutu }}">
                                                    <i class="bi bi-chat-left-text me-1 text-primary"></i>Arahan: {{ Str::limit($ind->catatan_mutu, 70) }}
                                                </div>
                                            @endif
                                        </td>
                                        @if (!empty($canSelectUnit))
                                            <td class="text-center">{{ $ind->nama_unit ?? '-' }}</td>
                                        @endif
                                        <td class="text-center">{{ $ind->tahun }}</td>
                                        <td class="text-center">{{ $ind->quarter }}</td>
                                        <td class="text-center">
                                            @if ($ind->deadline)
                                                @php
                                                    $deadline = \Carbon\Carbon::parse($ind->deadline);
                                                    $isOverdue = now()->startOfDay()->gt($deadline->startOfDay());
                                                    $diffDays = now()->startOfDay()->diffInDays($deadline->startOfDay(), false);
                                                @endphp
                                                <div class="fw-medium text-dark">{{ $deadline->format('d/m/Y') }}</div>
                                                @if (in_array($ind->status_pdsa, ['assigned', 'proses', 'revised']))
                                                    @if ($isOverdue)
                                                        <small class="text-danger fw-semibold d-block" style="font-size: 0.72rem;">
                                                            Terlambat {{ abs($diffDays) }} hr
                                                        </small>
                                                    @elseif ($diffDays === 0)
                                                        <small class="text-warning fw-semibold d-block" style="font-size: 0.72rem;">
                                                            Hari ini terakhir
                                                        </small>
                                                    @else
                                                        <small class="text-muted d-block" style="font-size: 0.72rem;">
                                                            Sisa {{ $diffDays }} hari
                                                        </small>
                                                    @endif
                                                @else
                                                    <small class="text-muted d-block" style="font-size: 0.72rem;">
                                                        Selesai
                                                    </small>
                                                @endif
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @php
                                                $st = $statusConfig[$ind->status_pdsa] ?? ['label' => ucfirst($ind->status_pdsa), 'style' => 'background-color: #f1f5f9; color: #475569; border: 1px solid #e2e8f0;'];
                                            @endphp
                                            <span class="badge fw-semibold px-2 py-1" style="{{ $st['style'] }} font-size: 0.78rem; border-radius: 4px;">
                                                {{ $st['label'] }}
                                            </span>
                                        </td>

                                        <td class="text-center">
                                            @if ($unitAttCount > 0)
                                                <a href="{{ $unitBuktiUrl }}" class="badge-bukti-ada" title="Lihat atau tambah dokumen bukti perbaikan">
                                                    <i class="bi bi-file-earmark-check-fill"></i> {{ $unitAttCount }} PDF
                                                </a>
                                            @else
                                                <a href="{{ $unitBuktiUrl }}" class="badge-bukti-belum" title="Klik untuk unggah dokumen bukti perbaikan">
                                                    <i class="bi bi-file-earmark-x"></i> Belum
                                                </a>
                                            @endif
                                        </td>

                                        <td class="text-center">
                                            @if ($ind->status_pdsa === 'assigned')
                                                <a href="{{ route('pdsa.submit.form', $ind->id) }}" class="btn btn-sm btn-primary" title="Isi Form PDSA">
                                                    <i class="bi bi-pencil me-1"></i> Isi
                                                </a>
                                            @elseif ($ind->status_pdsa === 'revised')
                                                <a href="{{ route('pdsa.edit', $ind->id) }}" class="btn btn-sm btn-primary" title="Perbaiki Revisi PDSA">
                                                    <i class="bi bi-pencil-square me-1"></i> Perbaiki
                                                </a>
                                            @else
                                                <a href="{{ route('pdsa.edit', $ind->id) }}" class="btn btn-sm btn-outline-secondary" title="Lihat / Edit Form">
                                                    <i class="bi bi-pencil-square me-1"></i> Edit
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                </div>
            </div>

        @endif

        {{-- Modal Tugaskan PDSA (Tim Mutu) --}}
        @if ($isKomiteMutu)
            <div class="modal fade" id="assignPdsaModal" tabindex="-1" aria-labelledby="assignPdsaModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow">
                        <div class="modal-header py-3" style="background-color: #00796b !important;">
                            <h5 class="modal-title text-white" id="assignPdsaModalLabel" style="color: #ffffff !important;">
                                <i class="bi bi-send me-2 text-white" style="color: #ffffff !important;"></i><span class="text-white" style="color: #ffffff !important;">Tugaskan Pengisian PDSA</span>
                            </h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close" style="filter: brightness(0) invert(1);"></button>
                        </div>
                        <form action="{{ route('pdsa.assign') }}" method="POST" id="assignPdsaForm">
                            @csrf
                            <input type="hidden" name="indikator_id" id="modalIndikatorId">
                            <input type="hidden" name="unit_id" id="modalUnitId">
                            <input type="hidden" name="tahun" id="modalTahun">
                            <input type="hidden" name="quarter" id="modalQuarter">

                            <div class="modal-body">
                                <div class="alert alert-light border mb-3">
                                    <div class="mb-2">
                                        <span class="text-muted small d-block">Indikator:</span>
                                        <span class="fw-bold text-dark" id="modalIndikatorName">-</span>
                                    </div>
                                    <div class="row">
                                        <div class="col-6">
                                            <span class="text-muted small d-block">Unit Kerja:</span>
                                            <span class="fw-semibold text-dark" id="modalUnitName">-</span>
                                        </div>
                                        <div class="col-6">
                                            <span class="text-muted small d-block">Periode:</span>
                                            <span class="fw-semibold text-dark" id="modalPeriode">-</span>
                                        </div>
                                    </div>
                                </div>

                                {{-- Dynamic Deadline Switch --}}
                                <div class="card bg-light border-0 mb-3">
                                    <div class="card-body p-3">
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" id="toggleDeadline" role="switch">
                                            <label class="form-check-label fw-semibold" for="toggleDeadline">
                                                Tentukan Batas Waktu Pengisian (Deadline)
                                            </label>
                                        </div>

                                        <div id="deadlineContainer" class="mt-3 d-none">
                                            <label class="form-label small fw-semibold text-secondary">Tanggal Batas Waktu:</label>
                                            <input type="date" name="deadline" id="deadlineInput" class="form-control" min="{{ date('Y-m-d') }}">
                                            <small class="text-muted mt-1 d-block" style="font-size: 0.8rem;">
                                                Unit kerja akan melihat tanggal batas waktu ini pada daftar tugas mereka.
                                            </small>
                                        </div>
                                    </div>
                                </div>

                                {{-- Catatan Arahan Mutu --}}
                                <div class="mb-2">
                                    <label class="form-label fw-semibold">
                                        Catatan / Arahan Mutu <span class="text-muted fw-normal">(Opsional)</span>
                                    </label>
                                    <textarea name="catatan_mutu" class="form-control" rows="3" placeholder="Contoh: Mohon fokus analisis pada keterlambatan respon triwulan ini..."></textarea>
                                </div>
                            </div>

                            <div class="modal-footer bg-light">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-send me-1"></i> Tugaskan Sekarang
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Modal Tugaskan Semua PDSA (Bulk Assign) --}}
            @if ($unassignedCount > 0)
                <div class="modal fade" id="assignAllPdsaModal" tabindex="-1" aria-labelledby="assignAllPdsaModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content border-0 shadow">
                            <div class="modal-header py-3" style="background-color: #00796b !important;">
                                <h5 class="modal-title text-white" id="assignAllPdsaModalLabel" style="color: #ffffff !important;">
                                    <i class="bi bi-send-check me-2 text-white"></i><span class="text-white">Tugaskan Semua PDSA</span>
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close" style="filter: brightness(0) invert(1);"></button>
                            </div>
                            <form action="{{ route('pdsa.assign.all') }}" method="POST" id="assignAllPdsaForm">
                                @csrf
                                <input type="hidden" name="items_json" value='@json($unassignedItems)'>

                                <div class="modal-body">
                                    <div class="alert alert-light border mb-3">
                                        <div class="fw-semibold text-dark mb-1">
                                            Ringkasan Penugasan Massal
                                        </div>
                                        <div class="small text-muted">
                                            Terdapat <strong class="text-dark">{{ $unassignedCount }} indikator</strong> belum ditugaskan sesuai filter aktif
                                            (<strong class="text-danger">{{ $unassignedTidakTercapaiCount }} tidak tercapai</strong>,
                                            <strong class="text-success">{{ $unassignedCount - $unassignedTidakTercapaiCount }} tercapai</strong>).
                                        </div>
                                    </div>

                                    @if ($unassignedTidakTercapaiCount > 0 && $unassignedTidakTercapaiCount < $unassignedCount)
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold small text-secondary">Cakupan Penugasan</label>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="assign_scope" id="scopeAll" value="all" checked>
                                                <label class="form-check-label small" for="scopeAll">
                                                    Semua yang tampil belum ditugaskan ({{ $unassignedCount }} indikator)
                                                </label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="assign_scope" id="scopeTidakTercapai" value="tidak_tercapai">
                                                <label class="form-check-label small" for="scopeTidakTercapai">
                                                    Hanya yang Tidak Tercapai ({{ $unassignedTidakTercapaiCount }} indikator)
                                                </label>
                                            </div>
                                        </div>
                                    @else
                                        <input type="hidden" name="assign_scope" value="all">
                                    @endif

                                    <div class="card bg-light border-0 mb-3">
                                        <div class="card-body p-3">
                                            <div class="form-check form-switch mb-0">
                                                <input class="form-check-input" type="checkbox" id="toggleBulkDeadline" role="switch">
                                                <label class="form-check-label fw-semibold" for="toggleBulkDeadline">
                                                    Tentukan Batas Waktu Pengisian (Deadline)
                                                </label>
                                            </div>
                                            <div id="bulkDeadlineContainer" class="mt-3 d-none">
                                                <label class="form-label small fw-semibold text-secondary">Tanggal Batas Waktu:</label>
                                                <input type="date" name="deadline" id="bulkDeadlineInput" class="form-control" min="{{ date('Y-m-d') }}" disabled>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mb-2">
                                        <label class="form-label fw-semibold">
                                            Catatan / Arahan Mutu <span class="text-muted fw-normal">(Opsional)</span>
                                        </label>
                                        <textarea name="catatan_mutu" class="form-control" rows="3" placeholder="Arahan umum untuk seluruh unit yang ditugaskan..."></textarea>
                                    </div>
                                </div>

                                <div class="modal-footer bg-light">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-send-check me-1"></i> Tugaskan Semua Sekarang
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endif
        @endif

    </section>
@endsection

@push('js')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Timeline filter buttons & Custom Bulan dropdown
        const filterForm = document.getElementById('pdsaFilterForm');
        const timelineInput = document.getElementById('pdsaTimelineInput');
        const monthsInput = document.getElementById('pdsaMonthsInput');

        document.querySelectorAll('.js-pdsa-timeline').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (!filterForm || !timelineInput) return;
                timelineInput.value = btn.getAttribute('data-timeline') || 'Tahun';
                if (monthsInput) monthsInput.value = '';
                filterForm.submit();
            });
        });

        const btnSelectAll = document.getElementById('pdsaSelectAllMonths');
        const btnReset = document.getElementById('pdsaResetMonths');
        const btnApply = document.getElementById('pdsaApplyCustomMonths');
        if (btnSelectAll) {
            btnSelectAll.addEventListener('click', function () {
                document.querySelectorAll('.pdsa-month-cb').forEach(cb => cb.checked = true);
            });
        }
        if (btnReset) {
            btnReset.addEventListener('click', function () {
                document.querySelectorAll('.pdsa-month-cb').forEach(cb => cb.checked = false);
            });
        }
        if (btnApply) {
            btnApply.addEventListener('click', function () {
                const picked = Array.from(document.querySelectorAll('.pdsa-month-cb:checked')).map(cb => cb.value);
                if (!picked.length || picked.length === 12) {
                    timelineInput.value = 'Tahun';
                    monthsInput.value = '';
                } else {
                    timelineInput.value = 'custom';
                    monthsInput.value = picked.join(',');
                }
                filterForm.submit();
            });
        }

        // Bulk deadline toggle
        const toggleBulk = document.getElementById('toggleBulkDeadline');
        const bulkContainer = document.getElementById('bulkDeadlineContainer');
        const bulkInput = document.getElementById('bulkDeadlineInput');
        if (toggleBulk && bulkContainer && bulkInput) {
            toggleBulk.addEventListener('change', function () {
                if (this.checked) {
                    bulkContainer.classList.remove('d-none');
                    bulkInput.disabled = false;
                    if (!bulkInput.value) {
                        const target = new Date();
                        target.setDate(target.getDate() + 7);
                        const y = target.getFullYear();
                        const m = String(target.getMonth() + 1).padStart(2, '0');
                        const d = String(target.getDate()).padStart(2, '0');
                        bulkInput.value = `${y}-${m}-${d}`;
                    }
                } else {
                    bulkContainer.classList.add('d-none');
                    bulkInput.disabled = true;
                    bulkInput.value = '';
                }
            });
        }

        const assignModal = document.getElementById('assignPdsaModal');
        if (assignModal) {
            assignModal.addEventListener('show.bs.modal', function (event) {
                const button = event.relatedTarget;
                if (!button) return;

                document.getElementById('modalIndikatorId').value = button.getAttribute('data-indikator-id');
                document.getElementById('modalUnitId').value = button.getAttribute('data-unit-id');
                document.getElementById('modalTahun').value = button.getAttribute('data-tahun');
                document.getElementById('modalQuarter').value = button.getAttribute('data-quarter');

                document.getElementById('modalIndikatorName').textContent = button.getAttribute('data-indikator-name');
                document.getElementById('modalUnitName').textContent = button.getAttribute('data-unit-name');
                document.getElementById('modalPeriode').textContent = button.getAttribute('data-quarter') + ' ' + button.getAttribute('data-tahun');

                const toggle = document.getElementById('toggleDeadline');
                const container = document.getElementById('deadlineContainer');
                const input = document.getElementById('deadlineInput');
                if (toggle && container && input) {
                    toggle.checked = false;
                    container.classList.add('d-none');
                    input.value = '';
                    input.disabled = true;
                }
            });

            const toggleDeadline = document.getElementById('toggleDeadline');
            const deadlineContainer = document.getElementById('deadlineContainer');
            const deadlineInput = document.getElementById('deadlineInput');

            if (toggleDeadline && deadlineContainer && deadlineInput) {
                toggleDeadline.addEventListener('change', function () {
                    if (this.checked) {
                        deadlineContainer.classList.remove('d-none');
                        deadlineInput.disabled = false;
                        if (!deadlineInput.value) {
                            const target = new Date();
                            target.setDate(target.getDate() + 7);
                            const y = target.getFullYear();
                            const m = String(target.getMonth() + 1).padStart(2, '0');
                            const d = String(target.getDate()).padStart(2, '0');
                            deadlineInput.value = `${y}-${m}-${d}`;
                        }
                    } else {
                        deadlineContainer.classList.add('d-none');
                        deadlineInput.disabled = true;
                        deadlineInput.value = '';
                    }
                });
            }
        }
    });
</script>
@endpush