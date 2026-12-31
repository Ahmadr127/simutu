@extends('layouts.app')

@section('title', 'Insiden Keselamatan Pasien (IKP)')
@section('subtitle', 'Pelaporan, investigasi, grading risiko, dan tindak lanjut insiden keselamatan pasien')

@push('css')
<style>
    .ikp-summary-card {
        background: #ffffff;
        border: none;
        border-radius: 12px;
        padding: 1rem 1.15rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
    }
    .ikp-summary-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #64748b;
    }
    .ikp-summary-value {
        font-size: 1.45rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.15;
    }
    .grade-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border-radius: 6px;
        font-size: 0.76rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .grade-biru { background: #dbeafe; color: #1d4ed8; border: 1px solid #93c5fd; }
    .grade-hijau { background: #dcfce7; color: #15803d; border: 1px solid #86efac; }
    .grade-kuning { background: #fef9c3; color: #a16207; border: 1px solid #fde047; }
    .grade-merah { background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; }
    .grade-none { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }

    .grade-swatch {
        display: inline-block;
        width: 48px;
        height: 18px;
        border-radius: 5px;
        vertical-align: middle;
    }
    .grade-swatch-biru { background-color: #2563eb; }
    .grade-swatch-hijau { background-color: #16a34a; }
    .grade-swatch-kuning { background-color: #eab308; }
    .grade-swatch-merah { background-color: #dc2626; }
    .grade-swatch-none { background-color: #cbd5e1; }

    .status-pill {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 5px;
        font-size: 0.74rem;
        font-weight: 600;
        white-space: nowrap;
    }
    .status-draft { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
    .status-dilaporkan { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
    .status-investigasi { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
    .status-ditugaskan { background: #f5f3ff; color: #6d28d9; border: 1px solid #c4b5fd; font-weight: 700; }
    .status-selesai { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
    .ikp-row-ditugaskan td { background-color: #faf5ff !important; }
    .ikp-pagination-wrap .pagination { margin-bottom: 0; }

    .ikp-table th {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: #475569;
        background: #f8fafc;
        white-space: nowrap;
    }
    .ikp-table td {
        vertical-align: middle;
        font-size: 0.88rem;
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
    $user = Auth::user();
    $hasActiveFilter = request()->hasAny(['q', 'tahun', 'bulan', 'jenis_insiden', 'grade_risiko', 'unit_terkait', 'unit_id', 'status_laporan', 'respon_time', 'skp'])
        && collect(request()->only(['q', 'tahun', 'bulan', 'jenis_insiden', 'grade_risiko', 'unit_terkait', 'unit_id', 'status_laporan', 'respon_time', 'skp']))
            ->filter(fn ($v) => $v !== null && $v !== '')
            ->isNotEmpty();
    $gradeTooltips = $gradeList->mapWithKeys(fn ($g) => [
        $g->grade => "Grade {$g->label} (Skor {$g->skor_min}-{$g->skor_max})" . ($g->tindak_lanjut ? " — {$g->tindak_lanjut}" : ''),
    ]);
@endphp

<section class="section">
    @if (!empty($lockBanner) && !empty($isPeriodeLocked))
        <div class="alert d-flex align-items-center gap-2 mb-3 py-2 px-3 border-0 shadow-sm"
             style="border-radius: 10px; background: #fef2f2; color: #991b1b; border-left: 4px solid #dc2626 !important;">
            <i class="bi bi-lock-fill fs-5 flex-shrink-0"></i>
            <span class="small fw-semibold">{{ $lockBanner }}</span>
        </div>
    @endif

    {{-- Ringkasan Grade Risiko --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-lg">
            <div class="ikp-summary-card">
                <div>
                    <div class="ikp-summary-label">Total Laporan</div>
                    <div class="ikp-summary-value">{{ $ringkasanGrade['total'] }}</div>
                </div>
                <i class="bi bi-clipboard2-pulse fs-3" style="color: #007774;"></i>
            </div>
        </div>
        @foreach ($gradeList as $g)
            @php
                $gHex = $g->hexColor('#64748b');
                $gText = $g->contrastTextColor();
                $gCount = (int) ($ringkasanGrade[$g->grade] ?? 0);
                $gTooltip = "Pita Risiko {$g->label}" . ($g->tindak_lanjut ? ': ' . $g->tindak_lanjut : '');
            @endphp
            <div class="col-6 col-md-4 col-lg">
                <div class="ikp-summary-card" title="{{ $gTooltip }}">
                    <div>
                        <div class="ikp-summary-label">{{ $g->label }}</div>
                        <div class="ikp-summary-value" style="color: {{ $gHex }};">{{ $gCount }}</div>
                    </div>
                    <span class="grade-pill"
                          style="background-color: {{ $gHex }}; color: {{ $gText }};"
                          title="{{ $gTooltip }}">{{ $g->shortCode() }}</span>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Filter & Pencarian --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('ikp.index') }}" class="row g-3 align-items-end">
                {{-- Baris 1 (4 + 2 + 2 + 2 + 2 = 12) --}}
                <div class="col-12 col-md-6 col-lg-4">
                    <label class="form-label small fw-semibold text-secondary mb-1">Pencarian</label>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm"
                        placeholder="Cari insiden, kronologis, lokasi...">
                </div>

                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label small fw-semibold text-secondary mb-1">Tahun</label>
                    <select name="tahun" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="all" {{ ($selectedTahun ?? null) === null ? 'selected' : '' }}>Semua Tahun</option>
                        @foreach ($tahunList as $th)
                            <option value="{{ $th }}" {{ (string) ($selectedTahun ?? '') === (string) $th ? 'selected' : '' }}>
                                {{ $th }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label small fw-semibold text-secondary mb-1">Periode Bulan</label>
                    @php
                        $selMonths = $selectedMonths ?? [];
                        $bulanSingkat = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agt',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];
                        $activePreset = match (true) {
                            empty($selMonths) => 'all',
                            $selMonths === [1,2,3] => 'q1',
                            $selMonths === [4,5,6] => 'q2',
                            $selMonths === [7,8,9] => 'q3',
                            $selMonths === [10,11,12] => 'q4',
                            default => 'custom',
                        };
                        $customBtnLabel = match ($activePreset) {
                            'all' => 'Semua Bulan',
                            'q1' => 'Q1 (Jan–Mar)',
                            'q2' => 'Q2 (Apr–Jun)',
                            'q3' => 'Q3 (Jul–Sep)',
                            'q4' => 'Q4 (Okt–Des)',
                            default => count($selMonths) <= 3
                                ? implode(', ', array_map(fn($m) => $bulanSingkat[$m], $selMonths))
                                : count($selMonths) . ' Bulan Dipilih',
                        };
                    @endphp
                    <div class="dropdown w-100">
                        <button class="btn btn-sm btn-outline-secondary w-100 d-flex justify-content-between align-items-center text-truncate bg-white text-dark"
                                type="button" id="ikpListBulanBtn" data-bs-toggle="dropdown" data-bs-auto-close="outside"
                                aria-expanded="false" style="border-color: #ced4da;">
                            <span class="text-truncate" id="ikpListBulanLabel">{{ $customBtnLabel }}</span>
                            <i class="bi bi-calendar3 ms-1 text-primary"></i>
                        </button>
                        <div class="dropdown-menu p-3 shadow-lg border-0" aria-labelledby="ikpListBulanBtn" style="min-width: 280px; border-radius: 10px; z-index: 1050;">
                            <div class="d-flex flex-wrap gap-1 mb-2 pb-2 border-bottom">
                                <button type="button" class="btn btn-xs px-2 py-1 {{ $activePreset === 'all' ? 'btn-primary' : 'btn-light border' }} js-ikp-preset" data-months="">Semua</button>
                                <button type="button" class="btn btn-xs px-2 py-1 {{ $activePreset === 'q1' ? 'btn-primary' : 'btn-light border' }} js-ikp-preset" data-months="1,2,3">Q1</button>
                                <button type="button" class="btn btn-xs px-2 py-1 {{ $activePreset === 'q2' ? 'btn-primary' : 'btn-light border' }} js-ikp-preset" data-months="4,5,6">Q2</button>
                                <button type="button" class="btn btn-xs px-2 py-1 {{ $activePreset === 'q3' ? 'btn-primary' : 'btn-light border' }} js-ikp-preset" data-months="7,8,9">Q3</button>
                                <button type="button" class="btn btn-xs px-2 py-1 {{ $activePreset === 'q4' ? 'btn-primary' : 'btn-light border' }} js-ikp-preset" data-months="10,11,12">Q4</button>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-bold text-dark">Custom Bulan</span>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-danger" id="btnIkpListResetMonths" style="font-size: 0.76rem;">Reset</button>
                            </div>
                            <div class="row g-2 mb-3">
                                @foreach ($bulanSingkat as $mNum => $mLbl)
                                    <div class="col-4">
                                        <div class="form-check m-0 d-flex align-items-center">
                                            <input class="form-check-input mt-0 me-1 js-ikp-month-cb" type="checkbox"
                                                   name="bulan[]" value="{{ $mNum }}" id="ikpListM_{{ $mNum }}"
                                                   {{ in_array($mNum, $selMonths, true) ? 'checked' : '' }} style="cursor: pointer;">
                                            <label class="form-check-label small text-dark" for="ikpListM_{{ $mNum }}" style="cursor: pointer;">{{ $mLbl }}</label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <button type="submit" class="btn btn-sm btn-primary w-100 fw-semibold">Terapkan Periode</button>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-md-6 col-lg-2">
                    <label class="form-label small fw-semibold text-secondary mb-1">Jenis Insiden</label>
                    <select name="jenis_insiden" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Jenis</option>
                        @foreach ($jenisInsidenList as $ji)
                            <option value="{{ $ji->kode }}" {{ request('jenis_insiden') === $ji->kode ? 'selected' : '' }}>
                                {{ $jenisSingkat[$ji->kode] ?? $ji->nama }} - {{ Str::limit($ji->nama, 28) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-6 col-lg-2">
                    <label class="form-label small fw-semibold text-secondary mb-1">Pita Risiko</label>
                    <select name="grade_risiko" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Grade</option>
                        @foreach ($gradeList as $g)
                            <option value="{{ $g->grade }}" {{ request('grade_risiko') === $g->grade ? 'selected' : '' }}>
                                {{ $g->label }} ({{ $g->skor_min }}-{{ $g->skor_max }})
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Baris 2: Unit Terkait, Unit Pelapor (Tim Mutu), Respon Time, SKP, Status --}}
                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Unit Terkait</label>
                    <select name="unit_terkait" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Unit Terkait</option>
                        @foreach ($unitTerkaitList as $ut)
                            <option value="{{ $ut->kode }}" {{ request('unit_terkait') === $ut->kode ? 'selected' : '' }}>
                                {{ $ut->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if ($isTimMutu || ($canSelectUnit ?? auth()->user()->hasMultipleUnits()))
                    <div class="col-6 col-md-4 col-lg-3">
                        <label class="form-label small fw-semibold text-secondary mb-1">Unit Pelapor</label>
                        <select name="unit_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">{{ $isTimMutu ? 'Semua Unit Pelapor' : 'Semua Unit Saya' }}</option>
                            @foreach ($units as $u)
                                <option value="{{ $u->id }}" {{ (string) request('unit_id') === (string) $u->id ? 'selected' : '' }}>
                                    {{ $u->nama_unit }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="col-6 col-md-4 col-lg-2">
                    <label class="form-label small fw-semibold text-secondary mb-1">Respon Time</label>
                    <select name="respon_time" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Respon Time</option>
                        <option value="tepat_waktu" {{ request('respon_time') === 'tepat_waktu' ? 'selected' : '' }}>Tepat Waktu (&le; 2x24 Jam)</option>
                        <option value="lt_24h" {{ request('respon_time') === 'lt_24h' ? 'selected' : '' }}>&le; 1x24 Jam{{ $isTimMutu ? ' (Champion)' : '' }}</option>
                        <option value="24_48h" {{ request('respon_time') === '24_48h' ? 'selected' : '' }}>1–2x24 Jam</option>
                        <option value="gt_48h" {{ request('respon_time') === 'gt_48h' ? 'selected' : '' }}>&gt; 2x24 Jam (Terlambat)</option>
                    </select>
                </div>

                <div class="col-6 col-md-4 col-lg-2">
                    <label class="form-label small fw-semibold text-secondary mb-1">Jenis SKP</label>
                    <select name="skp" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua SKP</option>
                        @foreach (($skpList ?? []) as $skpNum => $skpNama)
                            <option value="{{ $skpNum }}" {{ (string) request('skp') === (string) $skpNum ? 'selected' : '' }}>
                                SKP {{ $skpNum }} - {{ Str::limit($skpNama, 26) }}
                            </option>
                        @endforeach
                        <option value="NON_SKP" {{ request('skp') === 'NON_SKP' ? 'selected' : '' }}>Lainnya / Non-SKP</option>
                    </select>
                </div>

                <div class="col-6 col-md-4 col-lg-2">
                    <label class="form-label small fw-semibold text-secondary mb-1">Status</label>
                    <select name="status_laporan" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        @foreach ($statusLabels as $key => $label)
                            <option value="{{ $key }}" {{ request('status_laporan') === $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-1">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <button type="submit" class="btn btn-sm btn-primary px-3">
                            <i class="bi bi-search me-1"></i> Filter
                        </button>
                        <a href="{{ route('ikp.index') }}" class="btn btn-sm btn-reset-soft px-3" title="Kosongkan semua filter">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                        </a>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <a href="{{ route('ikp.export.rekap-pdf', request()->query()) }}"
                           target="_blank"
                           class="btn btn-sm btn-outline-danger fw-semibold px-3"
                           title="Cetak PDF Rekap IKP sesuai filter aktif">
                            <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF Rekap
                        </a>
                        <a href="{{ route('ikp.create') }}" class="btn btn-sm btn-success fw-semibold px-3">
                            <i class="bi bi-plus-lg me-1"></i> Buat Laporan IKP
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Tabel Daftar Laporan IKP --}}
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 ikp-table">
                    <thead>
                        <tr>
                            <th class="text-center px-3" style="width: 50px;">No</th>
                            <th>Waktu Insiden</th>
                            <th>Insiden & Lokasi</th>
                            <th>Jenis Insiden</th>
                            <th>Unit Terkait</th>
                            <th class="text-center">Pita Risiko</th>
                            <th class="text-center">Status</th>
                            <th class="text-center px-3" style="width: 175px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($laporan as $idx => $item)
                            @php
                                $gradeKey = $item->grade_risiko ?? 'none';
                                $gradeLabel = $item->gradeRisiko?->label ?? '-';
                                $jenisKode = $item->jenis_insiden_kode;
                                $jenisShort = $jenisSingkat[$jenisKode] ?? ($item->jenisInsiden?->nama ?? '-');
                                $statusKey = $item->status_laporan ?? 'draft';
                                $bisaUbah = \App\Services\Ikp\IkpAksesService::bisaUbah($user, $item);
                                $bisaHapus = \App\Services\Ikp\IkpAksesService::bisaHapus($user, $item);
                            @endphp
                            <tr class="{{ $statusKey === 'ditugaskan' ? 'ikp-row-ditugaskan' : '' }}">
                                <td class="text-center text-muted px-3">
                                    {{ $laporan->firstItem() + $idx }}
                                </td>
                                @php
                                    $rtMeta = $item->responseTimeMeta();
                                @endphp
                                <td class="text-nowrap">
                                    <div class="fw-semibold text-dark">
                                        {{ $item->tgl_waktu_insiden ? $item->tgl_waktu_insiden->format('d/m/Y') : '-' }}
                                    </div>
                                    <small class="text-muted d-block">
                                        {{ $item->tgl_waktu_insiden ? $item->tgl_waktu_insiden->format('H:i') . ' WIB' : '' }}
                                    </small>
                                    @if ($item->response_time_category)
                                        <span class="badge mt-1" style="{{ $rtMeta['badge_style'] }} font-size: 0.68rem; font-weight: 600;"
                                              title="{{ $rtMeta['title'] }}">
                                            <i class="bi bi-clock me-1"></i>{{ $rtMeta['short'] }}
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('ikp.show', $item) }}" class="fw-semibold text-dark text-decoration-none d-block">
                                        {{ Str::limit($item->insiden, 70) }}
                                    </a>
                                    <div class="d-flex flex-wrap align-items-center gap-2 small text-muted mt-1" style="font-size: 0.78rem;">
                                        <span>
                                            <i class="bi bi-geo-alt me-1"></i>{{ $item->tempat_insiden_detail ?: '-' }}
                                        </span>
                                        @if (($isTimMutu || ($canSelectUnit ?? false)) && $item->unit)
                                            <span class="text-secondary">|</span>
                                            <span>
                                                <i class="bi bi-building me-1"></i>Pelapor: <strong class="fw-semibold text-dark">{{ $item->unit->nama_unit }}</strong>
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border fw-semibold"
                                          title="{{ $item->jenisInsiden?->nama }}">
                                        {{ $jenisShort }}
                                    </span>
                                </td>
                                <td>
                                    @if ($item->unitTerkait->isNotEmpty())
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach ($item->unitTerkait->take(2) as $ut)
                                                <span class="badge bg-light text-secondary border" style="font-size: 0.72rem; font-weight: 500;">
                                                    {{ $ut->nama }}
                                                </span>
                                            @endforeach
                                            @if ($item->unitTerkait->count() > 2)
                                                <span class="badge bg-light text-secondary border" style="font-size: 0.72rem;">
                                                    +{{ $item->unitTerkait->count() - 2 }}
                                                </span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @php
                                        $gradeModel = $item->gradeRisiko ?? ($gradesByKey[$gradeKey] ?? null);
                                        $snapLabel = $item->resolvedGradeLabel('Belum Digraded');
                                        $gradeHex = $item->resolvedGradeHex('#cbd5e1');
                                    @endphp
                                    <span class="grade-swatch"
                                          style="background-color: {{ $gradeHex }};"
                                          title="Pita Risiko {{ $snapLabel }}{{ $gradeModel?->tindak_lanjut ? ' — ' . $gradeModel->tindak_lanjut : '' }}"
                                          aria-label="Pita Risiko {{ $snapLabel }}"></span>
                                </td>
                                <td class="text-center">
                                    <span class="status-pill status-{{ $statusKey }}">
                                        {{ $statusLabels[$statusKey] ?? ucfirst($statusKey) }}
                                    </span>
                                    @if ($item->isLaporAwalBelumInvestigasi())
                                        <div class="mt-1">
                                            <span class="badge rounded-pill"
                                                  style="background:#fef3c7;color:#92400e;border:1px solid #fcd34d;font-size:.66rem;font-weight:600;"
                                                  title="Lapor awal oleh unit — menunggu investigasi Bagian C oleh Koordinator/Manager">
                                                Lapor Awal
                                            </span>
                                        </div>
                                    @endif
                                </td>
                                <td class="text-center px-3 text-nowrap">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('ikp.show', $item) }}" class="btn btn-sm btn-primary py-1 px-2" title="Lihat Detail">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        @if ($bisaUbah)
                                            <a href="{{ route('ikp.edit', $item) }}" class="btn btn-sm btn-warning text-white py-1 px-2" title="Edit / Investigasi">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                        @endif
                                        <a href="{{ route('ikp.pdf', $item) }}" target="_blank" class="btn btn-sm btn-danger py-1 px-2" title="Cetak PDF">
                                            <i class="bi bi-file-earmark-pdf"></i>
                                        </a>
                                        @if ($bisaHapus)
                                            <form action="{{ route('ikp.destroy', $item) }}" method="POST" class="d-inline"
                                                  data-confirm="Hapus laporan IKP ini secara permanen?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-secondary py-1 px-2" title="Hapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <div class="d-flex flex-column align-items-center justify-content-center py-2">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center mb-3"
                                             style="width: 56px; height: 56px; background: #f1f5f9; color: #64748b;">
                                            <i class="bi {{ $hasActiveFilter ? 'bi-search' : 'bi-clipboard2-pulse' }} fs-4"></i>
                                        </div>
                                        @if ($hasActiveFilter)
                                            <div class="fw-semibold text-dark mb-1">Data tidak ditemukan</div>
                                            <p class="text-muted small mb-3">
                                                Tidak ada laporan Insiden Keselamatan Pasien yang sesuai dengan filter yang dipilih.
                                            </p>
                                            <a href="{{ route('ikp.index') }}" class="btn btn-sm btn-reset-soft px-3">
                                                <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Filter
                                            </a>
                                        @else
                                            <div class="fw-semibold text-dark mb-1">Belum ada laporan IKP</div>
                                            <p class="text-muted small mb-3">
                                                Laporan Insiden Keselamatan Pasien yang ditambahkan akan tampil di daftar ini.
                                            </p>
                                            <a href="{{ route('ikp.create') }}" class="btn btn-sm btn-success fw-semibold px-3">
                                                <i class="bi bi-plus-lg me-1"></i> Buat Laporan IKP
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($laporan->hasPages())
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-3 border-top">
                    <small class="text-muted">
                        Menampilkan {{ $laporan->firstItem() }}–{{ $laporan->lastItem() }} dari {{ $laporan->total() }} laporan
                    </small>
                    <div class="ikp-pagination-wrap">
                        {{ $laporan->links('pagination::bootstrap-4') }}
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>
@endsection

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('form[action="{{ route('ikp.index') }}"]');
    if (!form) return;

    const checkboxes = form.querySelectorAll('.js-ikp-month-cb');
    const presetBtns = form.querySelectorAll('.js-ikp-preset');
    const resetBtn = document.getElementById('btnIkpListResetMonths');

    presetBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const raw = this.getAttribute('data-months') || '';
            const picked = raw ? raw.split(',') : [];
            checkboxes.forEach(cb => {
                cb.checked = picked.includes(cb.value);
            });
            form.submit();
        });
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            checkboxes.forEach(cb => { cb.checked = false; });
        });
    }
});
</script>
@endpush
