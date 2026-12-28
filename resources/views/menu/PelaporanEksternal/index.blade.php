@extends('layouts.app')

@section('title', 'Pelaporan Eksternal')
@section('subtitle', 'Pemantauan ' . ($summary['total_master'] ?? 0) . ' pelaporan wajib rumah sakit (' . ($summary['bulanan_count'] ?? 0) . ' bulanan' . (($summary['triwulan_count'] ?? 0) > 0 ? ' & ' . $summary['triwulan_count'] . ' triwulan' : '') . '), ketepatan waktu, dan matriks riwayat tahunan')

@push('css')
<style>
    .pe-summary-card {
        background: #ffffff;
        border: 0;
        border-radius: 12px;
        padding: 1rem 1.2rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
        height: 100%;
    }
    .pe-summary-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #64748b;
    }
    .pe-summary-value {
        font-size: 1.5rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.15;
        font-variant-numeric: tabular-nums;
    }
    .pe-report-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 1rem 1.1rem;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
        cursor: pointer;
    }
    .pe-report-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 18px rgba(15, 23, 42, 0.07);
        border-color: #007774;
    }
    .pe-report-card.is-done {
        border-color: #a7f3d0;
        background: linear-gradient(180deg, #f0fdf4 0%, #ffffff 42%);
    }
    .pe-report-card.is-late {
        border-color: #fdba74;
        background: linear-gradient(180deg, #fff7ed 0%, #ffffff 42%);
    }
    .pe-report-card.is-overdue {
        border-color: #fecaca;
        background: linear-gradient(180deg, #fef2f2 0%, #ffffff 42%);
    }
    .pe-report-card.is-inactive-month {
        border-color: #e2e8f0;
        background: linear-gradient(180deg, #f8fafc 0%, #ffffff 45%);
    }
    .pe-month-dots {
        display: grid;
        grid-template-columns: repeat(12, 1fr);
        gap: 3px;
    }
    .pe-month-dots.is-triwulan {
        grid-template-columns: repeat(4, 1fr);
        gap: 6px;
    }
    .pe-m-dot {
        font-size: 0.64rem;
        font-weight: 700;
        text-align: center;
        padding: 3px 0;
        border-radius: 5px;
        background: #f1f5f9;
        color: #64748b;
        border: 1px solid #e2e8f0;
        font-variant-numeric: tabular-nums;
    }
    .pe-m-dot.is-filled {
        background: #059669;
        color: #ffffff;
        border-color: #047857;
    }
    .pe-m-dot.is-late {
        background: #ea580c;
        color: #ffffff;
        border-color: #c2410c;
    }
    .pe-m-dot.is-overdue {
        background: #fee2e2;
        color: #b91c1c;
        border-color: #fca5a5;
    }
    .pe-m-dot.is-selected {
        box-shadow: 0 0 0 2px #25396f;
    }
    .pe-matrix-table th {
        font-size: 0.82rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.25px;
        color: #475569;
        background: #f8fafc;
        white-space: nowrap;
        padding: 0.7rem 0.5rem;
    }
    .pe-matrix-table td {
        vertical-align: middle;
        font-size: 0.9rem;
        padding: 0.75rem 0.5rem;
    }
    .pe-matrix-table tfoot td {
        font-size: 0.9rem;
        padding: 0.78rem 0.5rem;
    }
    .pe-cell-badge {
        display: inline-block;
        padding: 4px 9px;
        border-radius: 6px;
        font-size: 0.78rem;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
    }
    .pe-cell-tepat { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
    .pe-cell-telat { background: #ffedd5; color: #9a3412; border: 1px solid #fdba74; }
    .pe-cell-overdue { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
    .pe-cell-belum { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
    .pe-cell-na    { background: #f8fafc; color: #94a3b8; border: 1px dashed #cbd5e1; }
    .pe-cell-tepat:hover { background: #bbf7d0; color: #14532d; }
    .pe-cell-telat:hover { background: #fed7aa; color: #7c2d12; }
    button.pe-cell-badge { cursor: pointer; transition: filter 0.14s ease, transform 0.12s ease; }
    button.pe-cell-badge:hover { filter: brightness(0.95); transform: translateY(-1px); }
</style>
@endpush

@section('content')
@php
    $namaBulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $bulanSingkat = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agt',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $bulanLabel = $namaBulan[$selectedBulan] ?? (string) $selectedBulan;
    $triwulanCards = collect($cards)->filter(fn ($c) => !empty($c['is_triwulan']));
    $isPpraMonth = $triwulanCards->contains(fn ($c) => !empty($c['is_scheduled_current']));
    $twSummaryHint = $triwulanCards->isEmpty()
        ? 'Seluruh laporan aktif bulanan'
        : ($isPpraMonth
            ? 'Termasuk jadwal triwulan bulan ini'
            : 'Tanpa jadwal triwulan bulan ini');
@endphp

<section class="section">
    @if (!empty($lockBanner) && !empty($isPeriodeLocked))
        <div class="alert d-flex align-items-center gap-2 mb-3 py-2 px-3 border-0 shadow-sm"
             style="border-radius: 10px; background: #fef2f2; color: #991b1b; border-left: 4px solid #dc2626 !important;">
            <i class="bi bi-lock-fill fs-5 flex-shrink-0"></i>
            <span class="small fw-semibold">{{ $lockBanner }}</span>
        </div>
    @endif

    {{-- Ringkasan 4 Kartu KPI: Total Wajib Lapor, Tepat Waktu, Terlambat, Belum Lapor --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="pe-summary-card">
                <div>
                    <div class="pe-summary-label">Total Wajib Lapor ({{ $bulanLabel }})</div>
                    <div class="d-flex align-items-baseline gap-2">
                        <div class="pe-summary-value" style="color: #25396f;">
                            {{ $summary['wajib_bulan'] }}
                        </div>
                        <span class="small fw-semibold text-muted">
                            {{ $summary['terlapor_bulan'] }} terlapor ({{ $summary['persen_bulan'] }}%)
                        </span>
                    </div>
                    <div class="small text-muted mt-1" style="font-size: 0.71rem;">
                        {{ $twSummaryHint }}
                    </div>
                </div>
                <i class="bi bi-clipboard2-data fs-2" style="color: #25396f;"></i>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="pe-summary-card">
                <div>
                    <div class="pe-summary-label">Tepat Waktu</div>
                    <div class="pe-summary-value" style="color: #059669;">
                        {{ $summary['tepat_waktu_bulan'] }}
                    </div>
                    <div class="small text-muted mt-1" style="font-size: 0.71rem;">
                        Bulan {{ $bulanLabel }} &middot; Tahunan: {{ $summary['total_tepat_tahun'] }}
                    </div>
                </div>
                <i class="bi bi-check-circle-fill fs-2" style="color: #059669;"></i>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="pe-summary-card">
                <div>
                    <div class="pe-summary-label">Terlambat</div>
                    <div class="pe-summary-value" style="color: #d97706;">
                        {{ $summary['terlambat_bulan'] }}
                    </div>
                    <div class="small text-muted mt-1" style="font-size: 0.71rem;">
                        Bulan {{ $bulanLabel }} &middot; Tahunan: {{ $summary['total_telat_tahun'] }}
                    </div>
                </div>
                <i class="bi bi-clock-history fs-2" style="color: #d97706;"></i>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="pe-summary-card">
                <div>
                    <div class="pe-summary-label">Belum Lapor</div>
                    <div class="pe-summary-value {{ $summary['belum_bulan'] > 0 ? 'text-danger' : 'text-success' }}">
                        {{ $summary['belum_bulan'] }}
                    </div>
                    <div class="small text-muted mt-1" style="font-size: 0.71rem;">
                        @if (($summary['overdue_belum_bulan'] ?? 0) > 0)
                            <span class="text-danger fw-semibold">{{ $summary['overdue_belum_bulan'] }} Tidak Lapor</span> &middot;
                        @endif
                        Akumulasi {{ $selectedTahun }}: {{ $summary['total_log_tahun'] }}/{{ $summary['target_tahun'] }}
                    </div>
                </div>
                <i class="bi bi-exclamation-triangle-fill fs-2" style="color: {{ $summary['belum_bulan'] > 0 ? '#dc2626' : '#059669' }};"></i>
            </div>
        </div>
    </div>

    {{-- Filter Bar Tahun, Bulan, & Export PDF --}}
    <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('pelaporan-eksternal.index') }}" class="row g-2 align-items-end justify-content-between">
                <div class="col-12 col-md-7 d-flex flex-wrap align-items-end gap-2">
                    <div>
                        <label class="form-label small fw-semibold text-secondary mb-1">Tahun</label>
                        <select name="tahun" class="form-select form-select-sm" style="width: 140px;" onchange="this.form.submit()">
                            @foreach ($tahunList as $th)
                                <option value="{{ $th }}" {{ (int) $selectedTahun === (int) $th ? 'selected' : '' }}>
                                    Tahun {{ $th }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold text-secondary mb-1">Bulan Pemantauan</label>
                        <select name="bulan" class="form-select form-select-sm" style="width: 185px;" onchange="this.form.submit()">
                            @foreach ($namaBulan as $mNum => $mName)
                                <option value="{{ $mNum }}" {{ (int) $selectedBulan === (int) $mNum ? 'selected' : '' }}>
                                    {{ $mNum }} — {{ $mName }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-12 col-md-5 d-flex flex-wrap justify-content-md-end align-items-center gap-2">
                    @if (!empty($canManageMaster))
                        <a href="{{ route('pelaporan-eksternal.master.index') }}"
                           class="btn btn-sm btn-outline-primary fw-semibold px-3">
                            <i class="bi bi-sliders me-1"></i> Kelola Master Laporan
                        </a>
                    @endif
                    <a href="{{ route('pelaporan-eksternal.export.pdf', ['tahun' => $selectedTahun, 'bulan' => $selectedBulan]) }}"
                       target="_blank" class="btn btn-sm btn-danger fw-semibold px-3">
                        <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF Riwayat {{ $selectedTahun }}
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Grid 12 Kartu Pelaporan Wajib (INM s.d. IKP) --}}
    <div class="row g-3 mb-4">
        @foreach ($cards as $c)
            @php
                $m = $c['master'];
                $isTriwulan = (bool) $c['is_triwulan'];
                $isSchedCur = (bool) $c['is_scheduled_current'];
                $log = $c['current_log'];
                $isDone = $log !== null;
                $isLate = $isDone && $c['current_timeliness'] === 'terlambat';
                $isOverdue = !$isDone && !empty($c['current_is_overdue']);
                $effDay = $c['effective_deadline_day'] ?? $m->deadline_tanggal;

                // Default bulan target di modal: untuk laporan triwulan di bulan non-jadwal pilih bulan jadwal terdekat
                $schedMonths = $m->scheduledMonths();
                $defaultModalBulan = $selectedBulan;
                if ($isTriwulan && !$isSchedCur && !empty($schedMonths)) {
                    $defaultModalBulan = $schedMonths[0];
                    foreach ($schedMonths as $tm) {
                        if ($tm <= $selectedBulan) {
                            $defaultModalBulan = $tm;
                        }
                    }
                }

                $cardPayload = [
                    'master_id' => $m->id,
                    'kode' => $m->kode,
                    'nama' => $m->displayNama(),
                    'siklus' => $isTriwulan ? 'triwulan' : 'bulanan',
                    'is_triwulan' => $isTriwulan,
                    'penanggung_jawab' => $m->penanggung_jawab ?? '',
                    'deadline_tanggal' => $m->deadline_tanggal,
                    'effective_deadline_day' => $effDay,
                    'default_bulan' => $defaultModalBulan,
                    'save_url' => route('pelaporan-eksternal.save', $m),
                    'has_log' => $isDone,
                    'tanggal_lapor' => $log?->tanggal_lapor?->format('Y-m-d') ?? now()->format('Y-m-d'),
                    'catatan' => $log?->catatan ?? '',
                    'file_name' => $log?->file_name ?? '',
                    'file_url' => $log ? route('pelaporan-eksternal.file', $log) : '',
                    'download_url' => $log ? route('pelaporan-eksternal.file', ['log' => $log->id, 'download' => 1]) : '',
                    'delete_url' => $log ? route('pelaporan-eksternal.destroy', $log) : '',
                    'can_modify' => (bool) ($c['current_can_modify'] ?? false),
                    'tw_slots' => $c['tw_slots'] ?? [],
                ];

                $cardStateClass = !$isSchedCur
                    ? 'is-inactive-month'
                    : ($isDone ? ($isLate ? 'is-late' : 'is-done') : ($isOverdue ? 'is-overdue' : ''));
            @endphp
            <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                <div class="pe-report-card {{ $cardStateClass }} js-open-pe-modal"
                     role="button" tabindex="0"
                     data-card='@json($cardPayload)'>
                    <div>
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <div>
                                <span class="badge bg-light text-secondary border me-1" style="font-size: 0.7rem; font-variant-numeric: tabular-nums;">{{ $loop->iteration }}</span>
                                <span class="fw-bold" style="font-size: 1.05rem; color: #25396f;">{{ $m->kode }}</span>
                                @if ($isTriwulan)
                                    <span class="badge ms-1" style="background: #eef2ff; color: #3730a3; font-size: 0.64rem;">Triwulan ({{ $c['annual_target'] }}x/thn)</span>
                                @endif
                            </div>
                            @if (!$isSchedCur)
                                <span class="badge rounded-pill px-2 py-1" style="background: #f1f5f9; color: #64748b; border: 1px solid #cbd5e1; font-size: 0.67rem;">
                                    Bukan Jadwal TW
                                </span>
                            @elseif ($isDone)
                                @if ($isLate)
                                    <span class="badge rounded-pill px-2 py-1" style="background: #ffedd5; color: #9a3412; border: 1px solid #fdba74; font-size: 0.68rem;">
                                        <i class="bi bi-clock-history me-1"></i>Terlambat
                                    </span>
                                @else
                                    <span class="badge rounded-pill px-2 py-1" style="background: #dcfce7; color: #166534; border: 1px solid #86efac; font-size: 0.68rem;">
                                        <i class="bi bi-check-circle-fill me-1"></i>Tepat Waktu
                                    </span>
                                @endif
                            @elseif ($isOverdue)
                                <span class="badge rounded-pill px-2 py-1" style="background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; font-size: 0.68rem;"
                                      title="Tidak melapor melewati batas tanggal {{ $effDay }} {{ $bulanLabel }}">
                                    <i class="bi bi-x-circle-fill me-1"></i>Tidak Lapor
                                </span>
                            @else
                                <span class="badge rounded-pill px-2 py-1" style="background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; font-size: 0.68rem;">
                                    Belum Lapor
                                </span>
                            @endif
                        </div>

                        <div class="small text-secondary mb-1" style="line-height: 1.32; min-height: 34px;">
                            {{ $m->displayNama() }}
                        </div>

                        <div class="small text-muted mb-2 text-truncate" style="font-size: 0.72rem;" title="Penanggung Jawab: {{ $m->penanggung_jawab ?: '-' }}">
                            <i class="bi bi-person-badge me-1 text-primary"></i>PIC: <strong class="text-dark">{{ $m->penanggung_jawab ?: '-' }}</strong>
                        </div>

                        {{-- Progres Tahunan X/12 (atau X/4 untuk PPRA) --}}
                        <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 0.76rem;">
                            <span class="text-muted fw-semibold">Progres {{ $selectedTahun }}</span>
                            <strong style="color: #007774;">{{ $c['annual_count'] }}/{{ $c['annual_target'] }} ({{ $c['annual_pct'] }}%)</strong>
                        </div>
                        <div class="progress mb-2" style="height: 6px; background: #e2e8f0; border-radius: 99px;">
                            <div class="progress-bar" style="width: {{ $c['annual_pct'] }}%; background: #059669; border-radius: 99px;"></div>
                        </div>

                        {{-- Mini Indikator Angka: 1..12 untuk Bulanan, 1..4 (TW 1-TW 4) khusus PPRA --}}
                        @if ($isTriwulan)
                            <div class="pe-month-dots is-triwulan mb-3">
                                @foreach ($c['tw_slots'] as $slotNum => $slotInfo)
                                    @php
                                        $sSt = $slotInfo['status'];
                                        $dotCls = $sSt === 'terlambat' ? 'is-late' : ($sSt === 'belum_terlambat' ? 'is-overdue' : ($sSt === 'tepat_waktu' ? 'is-filled' : ''));
                                        $isCur = (int) $slotInfo['bulan'] === (int) $selectedBulan;
                                        $dotTitle = $slotInfo['label'] . ': ' . ($sSt === 'tepat_waktu' ? 'Tepat Waktu' : ($sSt === 'terlambat' ? 'Terlambat' : ($sSt === 'belum_terlambat' ? 'Tidak Lapor (melewati batas tanggal)' : 'Belum Lapor')));
                                    @endphp
                                    <div class="pe-m-dot {{ $dotCls }} {{ $isCur ? 'is-selected' : '' }}" title="{{ $dotTitle }}">
                                        {{ $slotNum }}
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="pe-month-dots mb-3">
                                @for ($mIdx = 1; $mIdx <= 12; $mIdx++)
                                    @php
                                        $mCell = $c['months_map'][$mIdx] ?? ['status' => 'belum'];
                                        $mSt = $mCell['status'];
                                        $dotCls = $mSt === 'terlambat' ? 'is-late' : ($mSt === 'belum_terlambat' ? 'is-overdue' : ($mSt === 'tepat_waktu' ? 'is-filled' : ''));
                                        $isCur = $mIdx === (int) $selectedBulan;
                                        $dotTitle = 'Bulan ' . $mIdx . ' (' . $namaBulan[$mIdx] . '): ' . ($mSt === 'tepat_waktu' ? 'Tepat Waktu' : ($mSt === 'terlambat' ? 'Terlambat' : ($mSt === 'belum_terlambat' ? 'Tidak Lapor (melewati batas tanggal)' : 'Belum Lapor')));
                                    @endphp
                                    <div class="pe-m-dot {{ $dotCls }} {{ $isCur ? 'is-selected' : '' }}" title="{{ $dotTitle }}">
                                        {{ $mIdx }}
                                    </div>
                                @endfor
                            </div>
                        @endif
                    </div>

                    <div class="pt-2 border-top d-flex justify-content-between align-items-center gap-1">
                        @if (!$isSchedCur)
                            <div class="small text-muted" style="font-size: 0.72rem;">
                                Jadwal: Bln {{ implode(', ', $schedMonths) }} (Tgl {{ $m->deadline_tanggal }})
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 fw-semibold js-open-pe-modal"
                                    style="font-size: 0.72rem;" data-card='@json($cardPayload)' onclick="event.stopPropagation()">
                                <i class="bi bi-calendar3 me-1"></i>Kelola TW
                            </button>
                        @elseif ($isDone)
                            @php $canModCard = (bool) ($c['current_can_modify'] ?? false); @endphp
                            <div class="small text-muted text-truncate" style="font-size: 0.72rem;">
                                <i class="bi bi-calendar2-check {{ $isLate ? 'text-warning' : 'text-success' }} me-1"></i>{{ $log->tanggal_lapor?->format('d/m/Y') }}
                            </div>
                            <div class="d-inline-flex align-items-center gap-1 flex-shrink-0" onclick="event.stopPropagation()">
                                <a href="{{ route('pelaporan-eksternal.file', $log) }}" target="_blank"
                                   class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 0.74rem;" title="Lihat Bukti">
                                    <i class="bi bi-eye"></i>
                                </a>
                                @if ($canModCard)
                                    <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 js-open-pe-modal"
                                            style="font-size: 0.74rem;" data-card='@json($cardPayload)' title="Ganti File / Edit Bukti">
                                        <i class="bi bi-arrow-repeat"></i>
                                    </button>
                                    <form action="{{ route('pelaporan-eksternal.destroy', $log) }}" method="POST" class="d-inline"
                                          data-confirm="Hapus bukti pelaporan {{ $m->kode }} untuk {{ $bulanLabel }} {{ $selectedTahun }}? Status akan kembali ke Belum Lapor.">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="return_bulan" value="{{ $selectedBulan }}">
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size: 0.74rem;" title="Hapus Bukti">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @else
                                    <span class="badge bg-light text-secondary border py-1 px-2" style="font-size: 0.68rem;"
                                          title="Terkunci karena telah melewati batas tanggal pelaporan">
                                        <i class="bi bi-lock-fill"></i>
                                    </span>
                                @endif
                            </div>
                        @else
                            <div class="small text-muted" style="font-size: 0.72rem;">
                                @if ($effDay)
                                    Batas: Tgl {{ $effDay }} {{ $bulanSingkat[$selectedBulan] ?? '' }}
                                @else
                                    Bulan {{ $bulanLabel }}
                                @endif
                            </div>
                            @if (!empty($c['current_periode_locked']))
                                <span class="badge bg-light text-secondary border py-1 px-2" style="font-size: 0.68rem;"
                                      title="Periode atau bulan ini terkunci (Mode Baca Saja)">
                                    <i class="bi bi-lock-fill me-1"></i>Terkunci
                                </span>
                            @else
                                <button type="button" class="btn btn-sm btn-primary py-0 px-2 fw-semibold js-open-pe-modal"
                                        style="font-size: 0.74rem;" data-card='@json($cardPayload)' onclick="event.stopPropagation()">
                                    <i class="bi bi-upload me-1"></i>Upload Bukti
                                </button>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Tabel Matriks Riwayat Tahunan: 12 Laporan Wajib (Bulan 1 s.d. 12) --}}
    <div class="card shadow-sm border-0" style="border-radius: 12px; overflow: hidden;">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="mb-1 fw-bold" style="color: #25396f; font-size: 1.08rem;">
                    Matriks Riwayat Pelaporan Eksternal Tahun {{ $selectedTahun }} (Bulan 1 s.d. 12)
                </h5>
                <div class="text-muted" style="font-size: 0.88rem;">
                    Klik status <strong>Tepat</strong> atau <strong>Terlambat</strong> untuk melihat dokumen bukti, atau klik <strong>Belum</strong> / <strong>Tidak Lapor</strong> untuk langsung unggah bukti pada bulan tersebut.@if (!empty($summary['triwulan_summary'])) Jadwal triwulan: {{ $summary['triwulan_summary'] }}.@endif
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="pe-cell-badge pe-cell-tepat">Tepat</span>
                <span class="pe-cell-badge pe-cell-telat">Terlambat</span>
                <span class="pe-cell-badge pe-cell-overdue">Tidak Lapor</span>
                <span class="pe-cell-badge pe-cell-belum">Belum</span>
                <span class="pe-cell-badge pe-cell-na">&mdash; Non-TW</span>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 pe-matrix-table">
                <thead>
                    <tr>
                        <th class="text-center px-3" style="width: 44px;">No</th>
                        <th style="min-width: 215px;">Laporan Wajib</th>
                        <th style="min-width: 145px;">Penanggung Jawab</th>
                        <th class="text-center" style="width: 78px;">Batas</th>
                        @for ($mNum = 1; $mNum <= 12; $mNum++)
                            <th class="text-center {{ $mNum === (int) $selectedBulan ? 'table-primary' : '' }}"
                                style="min-width: 68px;" title="{{ $namaBulan[$mNum] }} {{ $selectedTahun }}">
                                {{ $mNum }}
                            </th>
                        @endfor
                        <th class="text-center px-3" style="width: 98px;">Progres</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($cards as $idx => $c)
                        @php
                            $m = $c['master'];
                            $schedMonthsRow = $m->scheduledMonths();
                            $rowCardPayload = [
                                'master_id' => $m->id,
                                'kode' => $m->kode,
                                'nama' => $m->displayNama(),
                                'siklus' => $c['is_triwulan'] ? 'triwulan' : 'bulanan',
                                'is_triwulan' => (bool) $c['is_triwulan'],
                                'penanggung_jawab' => $m->penanggung_jawab ?? '',
                                'deadline_tanggal' => $m->deadline_tanggal,
                                'default_bulan' => $selectedBulan,
                                'save_url' => route('pelaporan-eksternal.save', $m),
                                'has_log' => false,
                                'tanggal_lapor' => now()->format('Y-m-d'),
                                'catatan' => '',
                                'file_name' => '',
                                'file_url' => '',
                                'download_url' => '',
                                'delete_url' => '',
                                'can_modify' => true,
                                'tw_slots' => $c['tw_slots'] ?? [],
                            ];
                        @endphp
                        <tr>
                            <td class="text-center text-muted px-3 fw-semibold">{{ $idx + 1 }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-1">
                                    <span class="fw-bold text-dark" style="font-size: 0.96rem;">{{ $m->kode }}</span>
                                    @if ($c['is_triwulan'])
                                        <span class="badge" style="background: #eef2ff; color: #3730a3; font-size: 0.68rem;">TW</span>
                                    @endif
                                </div>
                                <div class="text-muted text-truncate" style="max-width: 245px; font-size: 0.82rem;" title="{{ $m->displayNama() }}">
                                    {{ $m->displayNama() }}
                                </div>
                            </td>
                            <td class="text-secondary" style="font-size: 0.88rem;">{{ $m->penanggung_jawab ?: '-' }}</td>
                            <td class="text-center text-muted text-nowrap" style="font-size: 0.84rem;">
                                Tgl {{ $m->deadline_tanggal }}
                            </td>
                            @for ($b = 1; $b <= 12; $b++)
                                @php
                                    $cell = $c['months_map'][$b] ?? ['log' => null, 'status' => 'belum', 'scheduled' => true];
                                    $bLog = $cell['log'];
                                    $bSt = $cell['status'];
                                    $twNum = $c['is_triwulan'] ? $m->quarterSlotForMonth($b) : null;
                                @endphp
                                <td class="text-center {{ $b === (int) $selectedBulan ? 'table-light' : '' }}">
                                    @if ($bSt === 'tidak_wajib')
                                        <span class="text-muted" style="opacity: 0.45;" title="Bukan jadwal triwulan {{ $m->kode }}">&mdash;</span>
                                    @elseif ($bLog)
                                        <a href="{{ route('pelaporan-eksternal.file', $bLog) }}" target="_blank"
                                           class="pe-cell-badge {{ $bSt === 'terlambat' ? 'pe-cell-telat' : 'pe-cell-tepat' }}"
                                           title="{{ $m->kode }} ({{ $twNum ? 'TW ' . $twNum . ' — ' : '' }}{{ $namaBulan[$b] }} {{ $selectedTahun }}) — Lapor: {{ $bLog->tanggal_lapor?->format('d/m/Y') }} ({{ $bSt === 'terlambat' ? 'Terlambat' : 'Tepat Waktu' }})">
                                            {{ $bSt === 'terlambat' ? 'Terlambat' : 'Tepat' }}
                                        </a>
                                    @elseif ($bSt === 'belum_terlambat')
                                        <button type="button"
                                                class="pe-cell-badge pe-cell-overdue js-open-pe-cell"
                                                data-bulan="{{ $b }}"
                                                data-card='@json($rowCardPayload)'
                                                title="Tidak melapor — melewati batas tanggal {{ $m->effectiveDeadlineDay($selectedTahun, $b) }} {{ $namaBulan[$b] }} {{ $selectedTahun }}. Klik untuk unggah bukti.">
                                            Tidak Lapor
                                        </button>
                                    @else
                                        <button type="button"
                                                class="pe-cell-badge pe-cell-belum js-open-pe-cell"
                                                data-bulan="{{ $b }}"
                                                data-card='@json($rowCardPayload)'
                                                title="Belum lapor ({{ $twNum ? 'TW ' . $twNum . ' — ' : '' }}{{ $namaBulan[$b] }} {{ $selectedTahun }}). Klik untuk unggah bukti.">
                                            Belum
                                        </button>
                                    @endif
                                </td>
                            @endfor
                            <td class="text-center px-3 fw-bold" style="color: #007774; font-size: 0.94rem;">
                                {{ $c['annual_count'] }}/{{ $c['annual_target'] }}
                                <div class="text-muted fw-normal" style="font-size: 0.78rem;">{{ $c['annual_pct'] }}%</div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="table-light">
                    <tr class="fw-bold">
                        <td colspan="4" class="px-3 text-dark">TOTAL LAPORAN PER BULAN</td>
                        @for ($b = 1; $b <= 12; $b++)
                            @php
                                $mTot = (int) ($monthlyTotals[$b] ?? 0);
                                $mTar = (int) ($monthlyTargets[$b] ?? 0);
                            @endphp
                            <td class="text-center {{ $mTar > 0 && $mTot >= $mTar ? 'text-success' : 'text-dark' }}">
                                {{ $mTot }}/{{ $mTar }}
                            </td>
                        @endfor
                        <td class="text-center px-3" style="color: #007774;">
                            {{ $summary['total_log_tahun'] }}/{{ $summary['target_tahun'] }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</section>

{{-- Modal Upload / Edit Bukti Pelaporan Eksternal --}}
<div class="modal fade" id="modalUploadEksternal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="formPeUpload" method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
            @csrf
            <input type="hidden" name="tahun" value="{{ $selectedTahun }}">
            <input type="hidden" name="bulan" id="peBulanHidden" value="{{ $selectedBulan }}">
            <input type="hidden" name="return_bulan" value="{{ $selectedBulan }}">
            <div class="modal-header bg-white border-bottom py-3 px-4">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="peModalTitle" style="font-size: 1.02rem; color: #0f172a;">
                        Upload Bukti Pelaporan Eksternal
                    </h5>
                    <div class="small text-muted" id="peModalSub"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                {{-- Pilih Periode Triwulan (dinamis untuk semua laporan bersiklus triwulan) --}}
                <div class="mb-3 d-none" id="peTwSelectWrap">
                    <label class="form-label small fw-semibold text-dark">
                        <span id="peTwSelectLabel">Periode Triwulan</span> <span class="text-danger">*</span>
                    </label>
                    <select id="peTwSelect" class="form-select form-select-sm"></select>
                    <div class="form-text small" id="peTwSelectHint"></div>
                </div>

                <div class="alert alert-warning py-2 px-3 small mb-3 d-none" id="peLockedNotice">
                    <i class="bi bi-lock-fill me-1"></i>
                    <strong>Terkunci (Melewati Batas Tanggal):</strong> Penggantian dan penghapusan bukti pelaporan tidak tersedia untuk akun Unit setelah melewati tanggal batas. Hubungi Tim Mutu atau Administrator jika diperlukan revisi.
                </div>

                <div class="p-2 px-3 rounded border mb-3 d-none" id="peExistingFileBox" style="background: #f0fdf4; border-color: #bbf7d0 !important;">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <div class="small text-truncate">
                            <span class="text-success fw-semibold d-block" style="font-size: 0.72rem;" id="peExistingLabel">Bukti Tersimpan:</span>
                            <a href="#" id="peExistingFileLink" target="_blank" class="fw-semibold text-dark text-decoration-none"></a>
                        </div>
                        <div class="d-inline-flex gap-1 flex-shrink-0">
                            <a href="#" id="peExistingViewBtn" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2" title="Lihat Bukti">
                                <i class="bi bi-eye me-1"></i>Lihat
                            </a>
                            <a href="#" id="peExistingDownload" class="btn btn-sm btn-outline-success py-0 px-2" title="Unduh">
                                <i class="bi bi-download"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-dark">Tanggal Lapor (Otomatis Sistem)</label>
                        <input type="date" id="peTanggalLapor" class="form-control form-control-sm bg-light text-dark fw-semibold" readonly tabindex="-1">
                        <div class="form-text small" id="peDeadlineHint"></div>
                        <div class="mt-1 d-none" id="peLateLockNotice">
                            <span class="badge rounded-pill px-2 py-1" style="background: #ffedd5; color: #9a3412; border: 1px solid #fdba74; font-size: 0.68rem;">
                                <i class="bi bi-clock-history me-1"></i>Melewati batas tanggal &mdash; tercatat Terlambat
                            </span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-dark">Penanggung Jawab (PIC)</label>
                        <input type="text" name="penanggung_jawab" id="pePic" maxlength="120"
                               class="form-control form-control-sm" placeholder="Contoh: Komite Mutu">
                    </div>
                </div>

                <div class="mb-3" id="peFileInputWrap">
                    <label class="form-label small fw-semibold text-dark">
                        <span id="peFileInputLabel">Bukti Screenshot / Foto atau PDF</span> <span class="text-danger" id="peFileReqStar">*</span>
                    </label>
                    <input type="file" name="file_bukti" id="peFileInput" class="form-control form-control-sm"
                           accept="application/pdf,image/jpeg,image/png,.pdf,.jpg,.jpeg,.png">
                    <div class="form-text small" id="peFileHelp">
                        Format JPG, PNG, atau PDF (maks. 5 MB). Disimpan privat di server.
                    </div>
                </div>

                <div class="mb-1">
                    <label class="form-label small fw-semibold text-dark">Catatan (Opsional)</label>
                    <textarea name="catatan" id="peCatatan" rows="2" class="form-control form-control-sm"
                              placeholder="Nomor registrasi, keterangan portal Kemenkes, dll."></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light border-top py-2 px-4 d-flex justify-content-between">
                <div>
                    <button type="button" id="peBtnDelete" class="btn btn-sm btn-outline-danger d-none">
                        <i class="bi bi-trash me-1"></i> Hapus Bukti
                    </button>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" id="peBtnSave" class="btn btn-sm btn-primary fw-semibold px-4">
                        <i class="bi bi-save me-1"></i> <span id="peBtnSaveText">Simpan Bukti</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<form id="formPeDelete" method="POST" class="d-none">
    @csrf
    @method('DELETE')
    <input type="hidden" name="return_bulan" value="{{ $selectedBulan }}">
</form>
@endsection

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const namaBulanMap = @json($namaBulan);
    const selectedBulan = @json((int) $selectedBulan);
    const tahunVal = @json((int) $selectedTahun);
    const todayIso = @json(now()->format('Y-m-d'));
    const modalEl = document.getElementById('modalUploadEksternal');
    const form = document.getElementById('formPeUpload');
    const delForm = document.getElementById('formPeDelete');
    const delBtn = document.getElementById('peBtnDelete');
    const bulanHidden = document.getElementById('peBulanHidden');
    const twWrap = document.getElementById('peTwSelectWrap');
    const twSelect = document.getElementById('peTwSelect');

    let activeCardData = null;

    function daysInMonth(year, month) {
        return new Date(year, month, 0).getDate();
    }

    function applyModalPeriodState(data, bulanNum, slotOverride) {
        const bName = namaBulanMap[bulanNum] || String(bulanNum);
        const effDay = data.deadline_tanggal
            ? Math.min(Number(data.deadline_tanggal), daysInMonth(tahunVal, bulanNum))
            : null;

        const hasLog = slotOverride ? !!slotOverride.has_log : !!data.has_log;
        const canModify = slotOverride ? (slotOverride.can_modify !== false) : (data.can_modify !== false);
        const isLockedExisting = hasLog && !canModify;
        const tglLapor = slotOverride ? (slotOverride.tanggal_lapor || todayIso) : (data.tanggal_lapor || todayIso);
        const catatan = slotOverride ? (slotOverride.catatan || '') : (data.catatan || '');
        const fileName = slotOverride ? (slotOverride.file_name || '') : (data.file_name || '');
        const fileUrl = slotOverride ? (slotOverride.file_url || '') : (data.file_url || '');
        const dlUrl = slotOverride ? (slotOverride.download_url || '') : (data.download_url || '');
        const deleteUrl = slotOverride ? (slotOverride.delete_url || '') : (data.delete_url || '');

        if (bulanHidden) bulanHidden.value = String(bulanNum);
        document.getElementById('peModalTitle').textContent = isLockedExisting
            ? `Detail Bukti ${data.kode}`
            : `${hasLog ? 'Ganti / Edit' : 'Upload'} Bukti ${data.kode}`;
        document.getElementById('peModalSub').textContent = `${data.nama} · Bulan ${bulanNum} (${bName}) ${tahunVal}`;
        document.getElementById('peTanggalLapor').value = tglLapor;

        const catatanEl = document.getElementById('peCatatan');
        const picEl = document.getElementById('pePic');
        if (catatanEl) {
            catatanEl.value = catatan;
            catatanEl.readOnly = isLockedExisting;
        }
        if (picEl) {
            picEl.readOnly = isLockedExisting;
        }

        const lockedNotice = document.getElementById('peLockedNotice');
        if (lockedNotice) lockedNotice.classList.toggle('d-none', !isLockedExisting);

        const dlHint = document.getElementById('peDeadlineHint');
        const lateNotice = document.getElementById('peLateLockNotice');
        if (dlHint) {
            dlHint.textContent = effDay
                ? `Batas tepat waktu: Tgl ${effDay} ${bName} ${tahunVal} · Terkunci sesuai waktu sistem`
                : 'Terkunci sesuai waktu unggah sistem';
        }
        if (lateNotice) {
            let isLateDate = false;
            if (effDay && tglLapor) {
                const pad2 = (n) => String(n).padStart(2, '0');
                const deadlineIso = `${tahunVal}-${pad2(bulanNum)}-${pad2(effDay)}`;
                isLateDate = tglLapor > deadlineIso;
            }
            lateNotice.classList.toggle('d-none', !isLateDate);
        }

        const fileWrap = document.getElementById('peFileInputWrap');
        const fileLabel = document.getElementById('peFileInputLabel');
        const fileInp = document.getElementById('peFileInput');
        const reqStar = document.getElementById('peFileReqStar');
        const fileHelp = document.getElementById('peFileHelp');
        const existingBox = document.getElementById('peExistingFileBox');
        const existingLbl = document.getElementById('peExistingLabel');
        const saveBtn = document.getElementById('peBtnSave');
        const saveBtnText = document.getElementById('peBtnSaveText');

        if (fileWrap) fileWrap.classList.toggle('d-none', isLockedExisting);
        if (fileLabel) {
            fileLabel.textContent = hasLog ? 'Ganti File Bukti (PDF / JPG / PNG)' : 'Bukti Screenshot / Foto atau PDF';
        }
        if (fileInp) {
            fileInp.value = '';
            fileInp.required = !hasLog && !isLockedExisting;
            fileInp.disabled = isLockedExisting;
        }
        if (reqStar) reqStar.classList.toggle('d-none', hasLog || isLockedExisting);
        if (fileHelp) {
            fileHelp.textContent = hasLog
                ? 'Pilih file baru untuk mengganti bukti yang tersimpan (file lama akan dihapus otomatis dari server). Kosongkan jika hanya mengubah catatan.'
                : 'Format JPG, PNG, atau PDF (maks. 5 MB). Disimpan privat di server.';
        }
        if (saveBtn) saveBtn.classList.toggle('d-none', isLockedExisting);
        if (saveBtnText) saveBtnText.textContent = hasLog ? 'Simpan Perubahan' : 'Simpan Bukti';

        if (existingBox) {
            existingBox.classList.toggle('d-none', !hasLog);
            if (hasLog) {
                if (existingLbl) existingLbl.textContent = `Bukti Tersimpan (Bulan ${bulanNum} — ${bName} ${tahunVal}):`;
                const lnk = document.getElementById('peExistingFileLink');
                const viewBtn = document.getElementById('peExistingViewBtn');
                const dl = document.getElementById('peExistingDownload');
                if (lnk) { lnk.href = fileUrl; lnk.textContent = fileName || 'Lihat Bukti'; }
                if (viewBtn) viewBtn.href = fileUrl;
                if (dl) dl.href = dlUrl;
            }
        }

        if (delBtn) {
            delBtn.classList.toggle('d-none', !hasLog || isLockedExisting);
            delBtn.onclick = async function () {
                if (!(await window.simutuConfirm(`Hapus bukti pelaporan ${data.kode} untuk ${bName} ${tahunVal}? Status akan kembali ke Belum Lapor.`))) return;
                if (delForm && deleteUrl) {
                    delForm.action = deleteUrl;
                    delForm.submit();
                }
            };
        }
    }

    function findTwSlotByMonth(data, bulanNum) {
        const slots = data && data.tw_slots ? Object.values(data.tw_slots) : [];
        return slots.find(s => Number(s.bulan) === Number(bulanNum)) || null;
    }

    function openPeModal(data, overrideBulan = null) {
        if (!form || !modalEl) return;
        activeCardData = data;
        form.action = data.save_url || '';
        document.getElementById('pePic').value = data.penanggung_jawab || '';

        if (data.is_triwulan && twWrap && twSelect) {
            twWrap.classList.remove('d-none');
            const slotsArr = data.tw_slots ? Object.values(data.tw_slots) : [];
            const twLbl = document.getElementById('peTwSelectLabel');
            const twHint = document.getElementById('peTwSelectHint');
            if (twLbl) twLbl.textContent = `Periode Triwulan ${data.kode}`;
            if (twHint) {
                const dlTxt = data.deadline_tanggal ? ` dengan batas tanggal ${data.deadline_tanggal} pada bulan jadwal` : '';
                twHint.textContent = `${data.kode} dilaporkan ${slotsArr.length} kali per tahun${dlTxt}.`;
            }
            if (slotsArr.length > 0) {
                twSelect.innerHTML = slotsArr.map(s =>
                    `<option value="${s.bulan}">TW ${s.slot} — Bulan ${s.bulan} (${namaBulanMap[s.bulan] || s.bulan})</option>`
                ).join('');
            }
            const targetBulan = Number(overrideBulan || data.default_bulan || (slotsArr[0]?.bulan ?? 1));
            twSelect.value = String(targetBulan);
            const slotObj = findTwSlotByMonth(data, targetBulan);
            applyModalPeriodState(data, targetBulan, slotObj);
        } else {
            if (twWrap) twWrap.classList.add('d-none');
            const targetBulan = Number(overrideBulan || selectedBulan);
            applyModalPeriodState(data, targetBulan, null);
        }

        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }

    if (twSelect) {
        twSelect.addEventListener('change', function () {
            if (!activeCardData || !activeCardData.is_triwulan) return;
            const chosenBulan = Number(this.value || 1);
            const slotObj = findTwSlotByMonth(activeCardData, chosenBulan);
            applyModalPeriodState(activeCardData, chosenBulan, slotObj);
        });
    }

    document.querySelectorAll('.js-open-pe-modal').forEach(el => {
        el.addEventListener('click', function () {
            const data = JSON.parse(this.dataset.card || '{}');
            openPeModal(data);
        });
        el.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                const data = JSON.parse(this.dataset.card || '{}');
                openPeModal(data);
            }
        });
    });

    document.querySelectorAll('.js-open-pe-cell').forEach(el => {
        el.addEventListener('click', function () {
            const data = JSON.parse(this.dataset.card || '{}');
            const targetBulan = Number(this.dataset.bulan || selectedBulan);
            openPeModal(data, targetBulan);
        });
    });
});
</script>
@endpush
