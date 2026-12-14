@extends('layouts.app')

@section('title', 'Manajemen Risiko')
@section('subtitle', 'Pemantauan Risk Register RS, Unit, PPI, K3, dan pengelolaan Usulan Risk Register')

@push('css')
<style>
    .mr-tabs {
        border: none !important;
        gap: 8px;
        margin-bottom: 1.15rem;
    }
    .mr-tabs .nav-link {
        font-weight: 600;
        color: #475569;
        border: none !important;
        box-shadow: none !important;
        background: #ffffff;
        border-radius: 8px !important;
        padding: 0.6rem 1.1rem;
        transition: background-color 0.15s ease, color 0.15s ease;
    }
    .mr-tabs .nav-link:hover {
        background: #f1f5f9;
        color: #0f172a;
    }
    .mr-tabs .nav-link.active {
        color: #ffffff !important;
        background: #007774 !important;
    }
    .mr-summary-card {
        background: #ffffff;
        border: none;
        border-radius: 12px;
        padding: 1rem 1.15rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
        height: 100%;
    }
    .mr-summary-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #64748b;
    }
    .mr-summary-value {
        font-size: 1.45rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.15;
        font-variant-numeric: tabular-nums;
    }
    .mr-table th {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: #475569;
        background: #f8fafc;
        white-space: nowrap;
    }
    .mr-table td {
        vertical-align: top;
        font-size: 0.86rem;
    }
    .mr-cat-pill {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 5px;
        font-size: 0.7rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .mr-cat-tingkat_rs   { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .mr-cat-tingkat_unit { background: #f0f9ff; color: #0369a1; border: 1px solid #bae6fd; }
    .mr-cat-ppi          { background: #fefce8; color: #a16207; border: 1px solid #fde047; }
    .mr-cat-k3           { background: #fff1f2; color: #be123c; border: 1px solid #fecdd3; }

    .mr-status-select {
        font-size: 0.78rem;
        font-weight: 600;
        border-radius: 7px;
        padding: 0.28rem 1.85rem 0.28rem 0.55rem;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }
    .mr-status-select.is-none {
        background-color: #f8fafc;
        border-color: #cbd5e1;
        color: #475569;
    }
    .mr-status-select.is-ok {
        background-color: #ecfdf5;
        border-color: #86efac;
        color: #047857;
    }
    .mr-status-select.is-alert {
        background-color: #fef2f2;
        border-color: #fca5a5;
        color: #b91c1c;
    }
    .mr-doc-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 7px;
        border-radius: 5px;
        font-size: 0.72rem;
        font-weight: 600;
        text-decoration: none;
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #e2e8f0;
    }
    .mr-doc-chip:hover {
        background: #e2e8f0;
        color: #0f172a;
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
    $bulanLabel = $namaBulan[$selectedBulan] ?? (string) $selectedBulan;
    $user = Auth::user();
@endphp

<section class="section">
    {{-- Navigasi Tab Utama: Pemantauan Risk Register & Usulan Risk Register --}}
    <ul class="nav nav-tabs mr-tabs" role="tablist">
        <li class="nav-item" role="presentation">
            <a class="nav-link {{ $activeTab === 'pemantauan' ? 'active' : '' }}"
               href="{{ route('manajemen-risiko.index', array_filter(['kategori' => $selectedKategori, 'unit_id' => $selectedUnitId, 'tahun' => $selectedTahun, 'bulan' => $selectedBulan])) }}">
                <i class="bi bi-shield-check me-1"></i> Pemantauan Risk Register
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link {{ $activeTab === 'usulan' ? 'active' : '' }}"
               href="{{ route('manajemen-risiko.index', ['tab' => 'usulan']) }}">
                <i class="bi bi-lightbulb me-1"></i> Usulan Risk Register
                @if (($summary['usulan_pending'] ?? 0) > 0)
                    <span class="badge rounded-pill ms-1" style="background: #fef3c7; color: #92400e; font-size: 0.7rem;">
                        {{ $summary['usulan_pending'] }}
                    </span>
                @endif
            </a>
        </li>
    </ul>

    @if ($activeTab === 'usulan')
        @include('menu.ManajemenRisiko.partials._tab_usulan')
    @else
        @if (!empty($lockBanner) && !empty($isPeriodeLocked))
            <div class="alert d-flex align-items-center gap-2 mb-3 py-2 px-3 border-0 shadow-sm"
                 style="border-radius: 10px; background: #fef2f2; color: #991b1b; border-left: 4px solid #dc2626 !important;">
                <i class="bi bi-lock-fill fs-5 flex-shrink-0"></i>
                <span class="small fw-semibold">{{ $lockBanner }}</span>
            </div>
        @endif

        {{-- Ringkasan 4 Kartu KPI Bulan Terpilih --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="mr-summary-card">
                    <div>
                        <div class="mr-summary-label">Risiko Aktif ({{ $selectedTahun }})</div>
                        <div class="mr-summary-value" style="color: #1d4ed8;">{{ $summary['total_risiko'] }}</div>
                    </div>
                    <i class="bi bi-clipboard2-pulse fs-3" style="color: #1d4ed8;"></i>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="mr-summary-card">
                    <div>
                        <div class="mr-summary-label">Terpantau ({{ $bulanLabel }})</div>
                        <div class="mr-summary-value" style="color: #007774;" id="mrStatTerpantau">
                            {{ $summary['terpantau'] }}<span class="fs-6 fw-normal text-muted">/{{ $summary['total_risiko'] }}</span>
                        </div>
                    </div>
                    <i class="bi bi-check2-circle fs-3" style="color: #007774;"></i>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="mr-summary-card">
                    <div>
                        <div class="mr-summary-label">Tidak Ada Kejadian</div>
                        <div class="mr-summary-value" style="color: #059669;" id="mrStatTidakAda">{{ $summary['tidak_ada_kejadian'] }}</div>
                    </div>
                    <i class="bi bi-shield-fill-check fs-3" style="color: #059669;"></i>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="mr-summary-card">
                    <div>
                        <div class="mr-summary-label">Ada Kejadian</div>
                        <div class="mr-summary-value" style="color: #dc2626;" id="mrStatAda">{{ $summary['ada_kejadian'] }}</div>
                    </div>
                    <i class="bi bi-exclamation-triangle-fill fs-3" style="color: #dc2626;"></i>
                </div>
            </div>
        </div>

        {{-- Filter Bar Gaya Pengisian Indikator Mutu & Daftar IKP --}}
        <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
            <div class="card-body py-3">
                <form method="GET" action="{{ route('manajemen-risiko.index') }}" class="row g-2 align-items-end">
                    <div class="col-12 col-md-4 col-lg-3">
                        <label class="form-label small fw-semibold text-secondary mb-1">Jenis Risk Register</label>
                        <select name="kategori" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">-- Semua Jenis Risk Register --</option>
                            @foreach ($kategoriLabels as $kKey => $kLabel)
                                <option value="{{ $kKey }}" {{ $selectedKategori === $kKey ? 'selected' : '' }}>
                                    {{ $kLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-4 col-lg-3">
                        <label class="form-label small fw-semibold text-secondary mb-1">Unit Kerja</label>
                        <select name="unit_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">-- Semua Unit --</option>
                            @foreach ($units as $u)
                                <option value="{{ $u->id }}" {{ (string) $selectedUnitId === (string) $u->id ? 'selected' : '' }}>
                                    {{ $u->nama_unit }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6 col-md-2 col-lg-2">
                        <label class="form-label small fw-semibold text-secondary mb-1">Tahun</label>
                        <select name="tahun" class="form-select form-select-sm" onchange="this.form.submit()">
                            @foreach ($tahunList as $th)
                                <option value="{{ $th }}" {{ (int) $selectedTahun === (int) $th ? 'selected' : '' }}>
                                    Tahun {{ $th }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6 col-md-2 col-lg-2">
                        <label class="form-label small fw-semibold text-secondary mb-1">Bulan Pemantauan</label>
                        <select name="bulan" class="form-select form-select-sm" onchange="this.form.submit()">
                            @foreach ($namaBulan as $mNum => $mName)
                                <option value="{{ $mNum }}" {{ (int) $selectedBulan === (int) $mNum ? 'selected' : '' }}>
                                    {{ $mName }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-12 col-lg-2">
                        <label class="form-label small fw-semibold text-secondary mb-1">Cari Risiko</label>
                        <input type="text" name="q" value="{{ $searchQuery }}" class="form-control form-control-sm"
                               placeholder="Kata kunci...">
                    </div>

                    <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top mt-2">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <button type="submit" class="btn btn-sm btn-primary px-3">
                                <i class="bi bi-search me-1"></i> Filter
                            </button>
                            <a href="{{ route('manajemen-risiko.index') }}" class="btn btn-sm btn-outline-secondary px-3">
                                <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                            </a>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            {{-- Dropdown Export PDF Semester (6 Bulan) --}}
                            <div class="dropdown">
                                <button class="btn btn-sm btn-danger dropdown-toggle px-3 fw-semibold" type="button"
                                        data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF Semester
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                    <li>
                                        <a class="dropdown-item small fw-semibold" target="_blank"
                                           href="{{ route('manajemen-risiko.export.pdf', array_filter(['semester' => 'S1', 'tahun' => $selectedTahun, 'kategori' => $selectedKategori, 'unit_id' => $selectedUnitId])) }}">
                                            <i class="bi bi-calendar-range me-2 text-danger"></i> Semester 1 (Jan–Jun {{ $selectedTahun }})
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item small fw-semibold" target="_blank"
                                           href="{{ route('manajemen-risiko.export.pdf', array_filter(['semester' => 'S2', 'tahun' => $selectedTahun, 'kategori' => $selectedKategori, 'unit_id' => $selectedUnitId])) }}">
                                            <i class="bi bi-calendar-range me-2 text-danger"></i> Semester 2 (Jul–Des {{ $selectedTahun }})
                                        </a>
                                    </li>
                                </ul>
                            </div>

                            @if (auth()->user()->hasPermission('master_risk_register'))
                                <a href="{{ route('manajemen-risiko.master.index', array_filter(['tahun' => $selectedTahun, 'kategori' => $selectedKategori, 'unit_id' => $selectedUnitId])) }}"
                                   class="btn btn-sm btn-outline-primary fw-semibold px-3">
                                    <i class="bi bi-sliders me-1"></i> Kelola Master
                                </a>
                            @endif
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- Tabel Pemantauan Risk Register --}}
        <div class="card shadow-sm border-0" style="border-radius: 12px; overflow: hidden;">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 mr-table">
                        <thead>
                            <tr>
                                <th class="text-center px-3" style="width: 48px;">No</th>
                                <th style="width: 170px;">Unit &amp; Kategori</th>
                                <th style="min-width: 240px;">Risiko</th>
                                <th style="min-width: 240px;">Upaya Mitigasi</th>
                                <th style="width: 215px;">Evaluasi ({{ $bulanLabel }})</th>
                                <th class="text-center px-3" style="width: 155px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($risks as $idx => $risk)
                                @php
                                    $mon = $risk->monitorings->firstWhere('bulan', $selectedBulan);
                                    $curStatus = $mon?->status_kejadian ?? '';
                                    $selClass = $curStatus === 'ada_kejadian'
                                        ? 'is-alert'
                                        : ($curStatus === 'tidak_ada_kejadian' ? 'is-ok' : 'is-none');
                                    $canEditRow = ($isTimMutu || ($risk->unit_id && $user->hasUnit((int) $risk->unit_id))) && empty($isPeriodeLocked);
                                    $mitigasiDocs = $risk->attachments->where('jenis_dokumen', 'mitigasi');
                                    $allDocs = $risk->attachments;
                                    $riskPayload = [
                                        'id' => $risk->id,
                                        'kategori' => $risk->kategori,
                                        'kategori_label' => $risk->kategoriLabel(),
                                        'tahun' => $risk->tahun,
                                        'unit_id' => $risk->unit_id,
                                        'unit_nama' => $risk->unit?->nama_unit ?? 'Tingkat Rumah Sakit',
                                        'pernyataan_risiko' => $risk->pernyataan_risiko,
                                        'upaya_mitigasi' => $risk->upaya_mitigasi,
                                        'keterangan_kendala' => $risk->keterangan_kendala ?? '',
                                        'status_aktif' => $risk->status_aktif ? 1 : 0,
                                        'monitoring' => [
                                            'status_kejadian' => $curStatus ?: 'tidak_ada_kejadian',
                                            'evaluasi' => $mon?->evaluasi ?? '',
                                            'kronologis' => $mon?->kronologis ?? '',
                                            'redesign_mitigasi' => $mon?->redesign_mitigasi ?? '',
                                            'kendala_bulan' => $mon?->kendala_bulan ?? '',
                                            'rencana_tindak_lanjut' => $mon?->rencana_tindak_lanjut ?? '',
                                        ],
                                        'attachments' => $allDocs->map(fn ($a) => [
                                            'id' => $a->id,
                                            'file_name' => $a->file_name,
                                            'jenis_dokumen' => $a->jenis_dokumen,
                                            'jenis_label' => $a->jenisLabel(),
                                            'size' => $a->formattedSize(),
                                            'view_url' => route('manajemen-risiko.attachment.view', $a),
                                            'download_url' => route('manajemen-risiko.attachment.view', ['attachment' => $a->id, 'download' => 1]),
                                            'delete_url' => route('manajemen-risiko.attachment.destroy', $a),
                                        ])->values()->all(),
                                        'update_url' => route('manajemen-risiko.register.update', $risk),
                                        'monitoring_url' => route('manajemen-risiko.register.monitoring.save', $risk),
                                    ];
                                @endphp
                                <tr class="{{ $risk->status_aktif ? '' : 'table-light text-muted' }}">
                                    <td class="text-center text-muted px-3">{{ $idx + 1 }}</td>
                                    <td>
                                        <span class="mr-cat-pill mr-cat-{{ $risk->kategori }} mb-1">
                                            {{ $risk->kategoriLabel() }}
                                        </span>
                                        <div class="fw-semibold text-dark small mt-1">
                                            {{ $risk->unit?->nama_unit ?? 'Tingkat RS' }}
                                        </div>
                                        @if (!$risk->status_aktif)
                                            <span class="badge bg-secondary mt-1" style="font-size: 0.66rem;">Nonaktif</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="text-dark fw-semibold" style="line-height: 1.5;">
                                            {!! nl2br(e($risk->pernyataan_risiko)) !!}
                                        </div>
                                        @if ($risk->keterangan_kendala)
                                            <div class="mt-2 px-2 py-1 rounded small" style="background: #fffbeb; border: 1px solid #fde68a; color: #92400e; font-size: 0.76rem;">
                                                <i class="bi bi-info-circle me-1"></i>
                                                <strong>Kendala:</strong> {{ $risk->keterangan_kendala }}
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="text-dark" style="line-height: 1.5;">
                                            {!! nl2br(e($risk->upaya_mitigasi)) !!}
                                        </div>
                                        @if ($allDocs->isNotEmpty())
                                            <div class="d-flex flex-wrap align-items-center gap-1 mt-2">
                                                @foreach ($allDocs->take(2) as $doc)
                                                    <a href="{{ route('manajemen-risiko.attachment.view', $doc) }}" target="_blank"
                                                       class="mr-doc-chip" title="Lihat {{ $doc->file_name }}">
                                                        <i class="bi bi-file-earmark-check text-success"></i>
                                                        {{ Str::limit($doc->file_name, 20) }}
                                                    </a>
                                                @endforeach
                                                @if ($allDocs->count() > 2)
                                                    <span class="mr-doc-chip">+{{ $allDocs->count() - 2 }} file</span>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($canEditRow)
                                            <select class="form-select form-select-sm mr-status-select {{ $selClass }} js-mr-quick-status"
                                                    data-url="{{ route('manajemen-risiko.register.toggle-status', $risk) }}"
                                                    data-tahun="{{ $selectedTahun }}"
                                                    data-bulan="{{ $selectedBulan }}"
                                                    data-risk='@json($riskPayload)'>
                                                <option value="" {{ $curStatus === '' ? 'selected' : '' }} disabled>-- Pilih Status --</option>
                                                <option value="tidak_ada_kejadian" {{ $curStatus === 'tidak_ada_kejadian' ? 'selected' : '' }}>
                                                    Tidak Ada Kejadian
                                                </option>
                                                <option value="ada_kejadian" {{ $curStatus === 'ada_kejadian' ? 'selected' : '' }}>
                                                    Ada Kejadian
                                                </option>
                                            </select>
                                        @else
                                            <span class="badge {{ $curStatus === 'ada_kejadian' ? 'bg-danger' : ($curStatus === 'tidak_ada_kejadian' ? 'bg-success' : 'bg-secondary') }}">
                                                {{ $mon ? $mon->statusLabel() : 'Belum Dipantau' }}
                                            </span>
                                        @endif

                                        @php
                                            $dispKron = $mon ? ($mon->kronologis ?: ($mon->status_kejadian === 'ada_kejadian' ? $mon->evaluasi : null)) : null;
                                            $dispRedesign = $mon ? ($mon->redesign_mitigasi ?: ($mon->status_kejadian === 'ada_kejadian' ? $mon->rencana_tindak_lanjut : null)) : null;
                                            $dispKendala = $mon ? $mon->kendala_bulan : null;
                                        @endphp
                                        @if ($dispKron || $dispRedesign || $dispKendala)
                                            <div class="small text-muted mt-1" style="font-size: 0.75rem; line-height: 1.4;">
                                                @if ($dispKron)
                                                    <div><strong>Kronologis:</strong> {{ Str::limit($dispKron, 65) }}</div>
                                                @endif
                                                @if ($dispRedesign)
                                                    <div><strong>Redesign:</strong> {{ Str::limit($dispRedesign, 65) }}</div>
                                                @endif
                                                @if ($dispKendala)
                                                    <div style="color: #92400e;"><strong>Kendala:</strong> {{ Str::limit($dispKendala, 55) }}</div>
                                                @endif
                                            </div>
                                        @elseif ($mon && $mon->status_kejadian === 'tidak_ada_kejadian')
                                            <div class="small text-muted mt-1" style="font-size: 0.74rem;">-</div>
                                        @endif
                                    </td>
                                    <td class="text-center px-3 text-nowrap">
                                        <div class="d-inline-flex gap-1">
                                            <a href="{{ route('manajemen-risiko.register.monitoring.show', array_filter(['riskRegister' => $risk->id, 'tahun' => $selectedTahun, 'bulan' => $selectedBulan, 'kategori' => $selectedKategori, 'unit_id' => $selectedUnitId])) }}"
                                               class="btn btn-sm {{ $canEditRow ? 'btn-primary' : 'btn-outline-primary' }} py-1 px-2"
                                               title="{{ $canEditRow ? 'Pemantauan, Redesign Mitigasi &amp; Bukti' : 'Lihat Pemantauan &amp; Bukti' }}">
                                                <i class="bi {{ $canEditRow ? 'bi-clipboard2-check' : 'bi-eye' }}"></i>
                                            </a>
                                            <a href="{{ route('manajemen-risiko.export.pdf', ['risk_id' => $risk->id, 'tahun' => $selectedTahun, 'semester' => $defaultSemester]) }}"
                                               target="_blank" class="btn btn-sm btn-danger py-1 px-2" title="Cetak PDF ({{ $defaultSemester }} {{ $selectedTahun }})">
                                                <i class="bi bi-file-earmark-pdf"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5">
                                        <div class="d-flex flex-column align-items-center justify-content-center py-2">
                                            <div class="rounded-circle d-flex align-items-center justify-content-center mb-3"
                                                 style="width: 56px; height: 56px; background: #f1f5f9; color: #64748b;">
                                                <i class="bi bi-clipboard2-pulse fs-4"></i>
                                            </div>
                                            <div class="fw-semibold text-dark mb-1">Belum ada data Risk Register aktif untuk filter ini</div>
                                            <p class="text-muted small mb-3">
                                                Ubah filter kategori / unit di atas atau kelola daftar profil risiko pada halaman Master Risk Register.
                                            </p>
                                            @if (auth()->user()->hasPermission('master_risk_register'))
                                                <a href="{{ route('manajemen-risiko.master.index', ['tahun' => $selectedTahun]) }}"
                                                   class="btn btn-sm btn-outline-primary fw-semibold px-3">
                                                    <i class="bi bi-sliders me-1"></i> Kelola Master Risk Register
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</section>

@include('menu.ManajemenRisiko.partials._modals')
@endsection

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = @json(csrf_token());

    // 1. Toggle cepat Status Kejadian bulan terpilih (AJAX untuk Tidak Ada Kejadian; Modal wajib untuk Ada Kejadian)
    const modalAdaEl = document.getElementById('modalAdaKejadian');
    const formAdaEl = document.getElementById('formAdaKejadian');
    let activeAdaSelect = null;
    let activeAdaPrevVal = '';
    let isSubmittingAda = false;

    async function saveQuickStatus(sel, statusVal) {
        const url = sel.dataset.url;
        const tahun = sel.dataset.tahun;
        const bulan = sel.dataset.bulan;
        if (!url || !statusVal) return false;

        sel.disabled = true;
        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ tahun: Number(tahun), bulan: Number(bulan), status_kejadian: statusVal }),
            });
            if (!res.ok) throw new Error('Gagal menyimpan status');
            sel.value = statusVal;
            sel.dataset.prevVal = statusVal;
            sel.classList.remove('is-none', 'is-ok', 'is-alert');
            sel.classList.add(statusVal === 'ada_kejadian' ? 'is-alert' : 'is-ok');
            if (typeof window.simutuNotify === 'function') {
                window.simutuNotify('success', 'Status pemantauan bulan ini berhasil diperbarui.');
            }
            return true;
        } catch (err) {
            if (typeof window.simutuNotify === 'function') {
                window.simutuNotify('error', 'Gagal memperbarui status pemantauan. Silakan coba lagi.');
            } else {
                alert('Gagal memperbarui status pemantauan. Silakan coba lagi.');
            }
            return false;
        } finally {
            sel.disabled = false;
        }
    }

    if (formAdaEl) {
        formAdaEl.addEventListener('submit', function () {
            isSubmittingAda = true;
        });
    }

    if (modalAdaEl) {
        modalAdaEl.addEventListener('hidden.bs.modal', function () {
            if (!isSubmittingAda && activeAdaSelect) {
                const targetSel = activeAdaSelect;
                const prevVal = activeAdaPrevVal;

                // Kembalikan persis ke status sebelumnya (tanpa menulis apa pun ke DB)
                targetSel.value = prevVal;
                targetSel.classList.remove('is-none', 'is-ok', 'is-alert');
                if (prevVal === 'ada_kejadian') {
                    targetSel.classList.add('is-alert');
                } else if (prevVal === 'tidak_ada_kejadian') {
                    targetSel.classList.add('is-ok');
                } else {
                    targetSel.classList.add('is-none');
                }
            }
            activeAdaSelect = null;
            activeAdaPrevVal = '';
            isSubmittingAda = false;
        });
    }

    document.querySelectorAll('.js-mr-quick-status').forEach(sel => {
        sel.dataset.prevVal = sel.value || '';

        sel.addEventListener('change', async function () {
            const val = this.value;
            const prevVal = this.dataset.prevVal || '';
            if (!val) return;

            // Jika dipilih Ada Kejadian: JANGAN simpan dulu, buka Modal Khusus 4 Isian
            // Status baru tersimpan sebagai Ada Kejadian setelah tombol Simpan diklik.
            if (val === 'ada_kejadian') {
                const riskData = JSON.parse(this.dataset.risk || '{}');
                if (formAdaEl && modalAdaEl && riskData.monitoring_url) {
                    activeAdaSelect = this;
                    activeAdaPrevVal = prevVal;
                    isSubmittingAda = false;

                    formAdaEl.action = riskData.monitoring_url;
                    const setText = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v ?? ''; };
                    const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v ?? ''; };
                    setText('akSubtitle', `${riskData.kategori_label || ''} · ${riskData.unit_nama || ''}`);
                    setText('akPernyataan', riskData.pernyataan_risiko || '-');
                    setVal('akKronologis', riskData.monitoring?.kronologis || riskData.monitoring?.evaluasi || '');
                    setVal('akRedesign', riskData.monitoring?.redesign_mitigasi || riskData.monitoring?.rencana_tindak_lanjut || '');
                    setVal('akKendala', riskData.monitoring?.kendala_bulan || '');
                    const fileInp = document.getElementById('akLampiran');
                    if (fileInp) fileInp.value = '';
                    bootstrap.Modal.getOrCreateInstance(modalAdaEl).show();
                }
                return;
            }

            await saveQuickStatus(this, val);
        });
    });

    // 2. Toggle visibilitas field Unit pada modal Tambah & Edit Risk Register
    function bindKategoriUnitToggle(katSelId, unitWrapId, unitSelId) {
        const katSel = document.getElementById(katSelId);
        const unitWrap = document.getElementById(unitWrapId);
        const unitSel = document.getElementById(unitSelId);
        if (!katSel || !unitWrap) return;

        function sync() {
            const isRs = katSel.value === 'tingkat_rs';
            const reqStar = unitWrap.querySelector('.js-unit-req-star');
            if (reqStar) reqStar.classList.toggle('d-none', katSel.value !== 'tingkat_unit');
            if (unitSel && isRs) {
                unitSel.required = false;
            } else if (unitSel && katSel.value === 'tingkat_unit') {
                unitSel.required = true;
            } else if (unitSel) {
                unitSel.required = false;
            }
        }
        katSel.addEventListener('change', sync);
        sync();
    }
    bindKategoriUnitToggle('createKategori', 'createUnitWrap', 'createUnitId');
    bindKategoriUnitToggle('editKategori', 'editUnitWrap', 'editUnitId');

    // 3. Buka Modal Edit Risk Register
    document.querySelectorAll('.js-open-edit').forEach(btn => {
        btn.addEventListener('click', function () {
            const data = JSON.parse(this.dataset.risk || '{}');
            const form = document.getElementById('formEditRisk');
            if (!form) return;

            form.action = data.update_url || '';
            const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v ?? ''; };
            setVal('editKategori', data.kategori);
            setVal('editTahun', data.tahun);
            setVal('editUnitId', data.unit_id || '');
            setVal('editPernyataan', data.pernyataan_risiko);
            setVal('editMitigasi', data.upaya_mitigasi);
            setVal('editKendala', data.keterangan_kendala);
            setVal('editStatusAktif', String(data.status_aktif ?? 1));

            const katEl = document.getElementById('editKategori');
            if (katEl) katEl.dispatchEvent(new Event('change'));

            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditRisk')).show();
        });
    });

    // 4. Buka Modal Review Usulan (Khusus Tim Mutu)
    document.querySelectorAll('.js-open-review-usulan').forEach(btn => {
        btn.addEventListener('click', function () {
            const data = JSON.parse(this.dataset.proposal || '{}');
            const form = document.getElementById('formReviewUsulan');
            if (!form) return;

            form.action = data.status_url || '';
            const setText = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v ?? ''; };
            const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v ?? ''; };

            setText('reviewUsulanJudul', data.judul_risiko || '-');
            setText('reviewUsulanMeta', `Tahun ${data.tahun_usulan} · ${data.unit_nama || '-'}`);
            setText('reviewUsulanUraian', data.uraian_usulan || '-');
            setVal('reviewStatusUsulan', data.status_usulan || 'diajukan');
            setVal('reviewCatatanMutu', data.catatan_mutu || '');

            const promoWrap = document.getElementById('reviewPromoteWrap');
            const statusSel = document.getElementById('reviewStatusUsulan');
            const promoCb = document.getElementById('reviewPromoteCb');
            if (promoCb) promoCb.checked = false;
            const syncPromo = () => {
                if (promoWrap && statusSel) {
                    promoWrap.classList.toggle('d-none', statusSel.value !== 'diterima');
                }
            };
            if (statusSel) {
                statusSel.onchange = syncPromo;
                syncPromo();
            }

            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalReviewUsulan')).show();
        });
    });
});
</script>
@endpush
