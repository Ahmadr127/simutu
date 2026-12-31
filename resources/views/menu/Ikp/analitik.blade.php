@extends('layouts.app')

@section('title', 'Analisis dan Grafik IKP')
@section('subtitle', 'Rekap visual Insiden Keselamatan Pasien untuk evaluasi triwulan dan manajemen')

@push('css')
<style>
    .ikp-panel {
        background: #ffffff;
        border: 0;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
    }
    .ikp-filter-toolbar {
        padding: 1rem 1.25rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }
    .ikp-filter-subbar {
        padding: 0.75rem 1.25rem;
        border-top: 1px solid #f1f5f9;
        background: #fafbfc;
        border-radius: 0 0 12px 12px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }
    .ikp-preset-group {
        display: inline-flex;
        background: #f1f5f9;
        padding: 3px;
        border-radius: 8px;
        gap: 2px;
    }
    .ikp-preset-group .btn {
        border: 0 !important;
        border-radius: 6px !important;
        font-size: 0.8rem;
        font-weight: 600;
        padding: 0.28rem 0.7rem;
        color: #475569;
        background: transparent;
        box-shadow: none !important;
    }
    .ikp-preset-group .btn:hover {
        color: #0f172a;
        background: rgba(255, 255, 255, 0.7);
    }
    .ikp-preset-group .btn.is-active {
        background: #007774 !important;
        color: #ffffff !important;
    }
    .ikp-custom-btn {
        font-size: 0.8rem;
        font-weight: 600;
        padding: 0.34rem 0.75rem;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
    }
    .ikp-custom-btn:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }
    .ikp-custom-btn.is-active {
        background: #007774;
        border-color: #007774;
        color: #ffffff;
    }
    .ikp-stat-card {
        background: #ffffff;
        border: 0;
        border-radius: 12px;
        padding: 1.05rem 1.25rem;
        height: 100%;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
    }
    .ikp-stat-clickable {
        cursor: pointer;
        border: 1px solid transparent;
        transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
    }
    .ikp-stat-clickable:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 18px rgba(5, 150, 105, 0.12);
        border-color: #a7f3d0;
    }
    .ikp-stat-label {
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.35px;
        color: #64748b;
        margin-bottom: 0.3rem;
    }
    .ikp-stat-value {
        font-size: 1.6rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.15;
        font-variant-numeric: tabular-nums;
    }
    .ikp-stat-sub {
        font-size: 0.78rem;
        color: #64748b;
        margin-top: 0.3rem;
    }
    .ikp-stat-icon {
        width: 42px;
        height: 42px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 1.15rem;
    }
    .ikp-chart-card {
        background: #ffffff;
        border: 0;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .ikp-chart-header {
        padding: 0.95rem 1.25rem;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .ikp-chart-title {
        font-size: 0.94rem;
        font-weight: 700;
        color: #25396f;
        margin: 0;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    .ikp-chart-subtitle {
        font-size: 0.76rem;
        color: #64748b;
        font-weight: 500;
    }
    .ikp-chart-body {
        padding: 1.1rem 1.25rem 1rem;
        flex: 1 1 auto;
        position: relative;
    }
    .ikp-periode-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #e6f4f3;
        color: #007774;
        font-size: 0.78rem;
        font-weight: 600;
        padding: 0.3rem 0.75rem;
        border-radius: 999px;
    }
</style>
@endpush

@section('content')
@php
    $bulanSingkat = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agt',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];
    $selMonths = $selectedMonths ?? [];
    $summary = $initialData['summary'] ?? ['total'=>0,'tepat_waktu'=>0,'persen_tepat_waktu'=>0,'lt_24h'=>0,'risiko_tinggi'=>0,'unit_terlibat'=>0];
@endphp

<section class="section">
    {{-- Panel Filter 2 Baris Rapi --}}
    <div class="ikp-panel mb-4">
        {{-- Baris 1: Tahun, Preset Periode, Custom Bulan, & Tombol Aksi --}}
        <div class="ikp-filter-toolbar">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <select id="analitikTahun" class="form-select form-select-sm" style="width: 132px; font-weight: 600;">
                    <option value="">Semua Tahun</option>
                    @foreach ($tahunList as $th)
                        <option value="{{ $th }}" {{ (string) $selectedTahun === (string) $th ? 'selected' : '' }}>
                            Tahun {{ $th }}
                        </option>
                    @endforeach
                </select>

                <div class="ikp-preset-group" role="group" aria-label="Preset Kuartal">
                    <button type="button" class="btn is-active js-analitik-preset" data-preset="all" data-months="">Semua</button>
                    <button type="button" class="btn js-analitik-preset" data-preset="q1" data-months="1,2,3">Q1</button>
                    <button type="button" class="btn js-analitik-preset" data-preset="q2" data-months="4,5,6">Q2</button>
                    <button type="button" class="btn js-analitik-preset" data-preset="q3" data-months="7,8,9">Q3</button>
                    <button type="button" class="btn js-analitik-preset" data-preset="q4" data-months="10,11,12">Q4</button>
                </div>

                <div class="dropdown">
                    <button class="btn btn-sm ikp-custom-btn dropdown-toggle d-inline-flex align-items-center gap-1"
                            type="button" id="analitikCustomBulanBtn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                        <i class="bi bi-calendar3"></i>
                        <span id="analitikCustomLabel">Custom Bulan</span>
                    </button>
                    <div class="dropdown-menu p-3 shadow-lg border-0" aria-labelledby="analitikCustomBulanBtn" style="min-width: 265px; border-radius: 10px; z-index: 1050;">
                        <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                            <span class="fw-bold small text-dark">Pilih Bulan</span>
                            <div class="d-flex gap-2 align-items-center">
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-primary fw-semibold" id="btnAnalitikSelectAll" style="font-size: 0.76rem;">Semua</button>
                                <span class="text-muted" style="font-size: 0.72rem;">|</span>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-danger fw-semibold" id="btnAnalitikResetMonths" style="font-size: 0.76rem;">Reset</button>
                            </div>
                        </div>
                        <div class="row g-2">
                            @foreach ($bulanSingkat as $mNum => $mLbl)
                                <div class="col-4">
                                    <div class="form-check m-0 d-flex align-items-center">
                                        <input class="form-check-input mt-0 me-1 js-analitik-month-cb" type="checkbox"
                                               value="{{ $mNum }}" id="analitikM_{{ $mNum }}"
                                               {{ in_array($mNum, $selMonths, true) ? 'checked' : '' }} style="cursor: pointer;">
                                        <label class="form-check-label small text-dark" for="analitikM_{{ $mNum }}" style="cursor: pointer;">{{ $mLbl }}</label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <button type="button" id="btnAnalitikResetAll" class="btn btn-sm btn-reset-soft px-3">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                </button>
                <a href="{{ route('ikp.index') }}" class="btn btn-sm btn-primary px-3 text-nowrap">
                    <i class="bi bi-list-ul me-1"></i> Daftar Insiden
                </a>
            </div>
        </div>

        {{-- Baris 2: Filter Unit & Info Periode Aktif --}}
        <div class="ikp-filter-subbar">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="small fw-semibold text-secondary text-nowrap">Unit Terkait:</span>
                    <select id="analitikUnitTerkait" class="form-select form-select-sm" style="min-width: 190px;">
                        <option value="">Semua Unit Terkait</option>
                        @foreach ($unitTerkaitList as $ut)
                            <option value="{{ $ut->kode }}" {{ request('unit_terkait') === $ut->kode ? 'selected' : '' }}>
                                {{ $ut->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if ($canSelectUnit ?? $isTimMutu)
                    <div class="d-flex align-items-center gap-2 ms-md-2">
                        <span class="small fw-semibold text-secondary text-nowrap">Unit Pelapor:</span>
                        <select id="analitikUnitPelapor" class="form-select form-select-sm" style="min-width: 175px;">
                            <option value="">{{ $isTimMutu ? 'Semua Unit Pelapor' : 'Semua Unit Saya' }}</option>
                            @foreach ($units as $u)
                                <option value="{{ $u->id }}" {{ (string) request('unit_id') === (string) $u->id ? 'selected' : '' }}>
                                    {{ $u->nama_unit }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>

            <span class="ikp-periode-pill">
                <i class="bi bi-calendar-check"></i>
                <span id="statPeriodeLabel">{{ $initialData['periode_label'] }}</span>
            </span>
        </div>
    </div>

    {{-- Konten Analitik --}}
    <div id="ikpAnalitikContent" style="transition: opacity 0.15s ease;">
        {{-- Ringkasan Kartu KPI (4 kartu untuk Tim Mutu, 3 kartu untuk Unit) --}}
        @php
            $kpiColClass = $isTimMutu ? 'col-6 col-lg-3' : 'col-12 col-md-4';
        @endphp
        <div class="row g-3 mb-4">
            <div class="{{ $kpiColClass }}">
                <div class="ikp-stat-card">
                    <div>
                        <div class="ikp-stat-label">Total Insiden</div>
                        <div class="ikp-stat-value" id="statTotalInsiden">{{ $summary['total'] }}</div>
                        <div class="ikp-stat-sub">Laporan terverifikasi</div>
                    </div>
                    <div class="ikp-stat-icon" style="background: #f1f5f9; color: #25396f;">
                        <i class="bi bi-file-earmark-medical"></i>
                    </div>
                </div>
            </div>
            <div class="{{ $kpiColClass }}">
                <div class="ikp-stat-card">
                    <div>
                        <div class="ikp-stat-label">Respon Time &le; 2x24 Jam</div>
                        <div class="ikp-stat-value" style="color: #007774;" id="statRtPersen">{{ $summary['persen_tepat_waktu'] }}%</div>
                        <div class="ikp-stat-sub" id="statRtRatio">{{ $summary['tepat_waktu'] }}/{{ $summary['total'] }} tepat waktu</div>
                    </div>
                    <div class="ikp-stat-icon" style="background: #e6f4f3; color: #007774;">
                        <i class="bi bi-clock-history"></i>
                    </div>
                </div>
            </div>
            @if ($isTimMutu)
                <div class="{{ $kpiColClass }}">
                    <div class="ikp-stat-card ikp-stat-clickable"
                         id="cardKandidatChampion"
                         role="button" tabindex="0"
                         data-bs-toggle="modal" data-bs-target="#modalChampionLeaderboard"
                         title="Klik untuk melihat Leaderboard Kandidat Champion">
                        <div>
                            <div class="ikp-stat-label">Kandidat Champion</div>
                            <div class="ikp-stat-value" style="color: #059669;" id="statRtLt24">{{ $summary['lt_24h'] }}</div>
                            <div class="ikp-stat-sub d-inline-flex align-items-center gap-1" style="color: #059669; font-weight: 600;">
                                <span>Lihat leaderboard</span>
                                <i class="bi bi-chevron-right" style="font-size: 0.7rem;"></i>
                            </div>
                        </div>
                        <div class="ikp-stat-icon" style="background: #ecfdf5; color: #059669;">
                            <i class="bi bi-award"></i>
                        </div>
                    </div>
                </div>
            @endif
            <div class="{{ $kpiColClass }}">
                <div class="ikp-stat-card">
                    <div>
                        <div class="ikp-stat-label">Risiko Tinggi</div>
                        <div class="ikp-stat-value" style="color: #dc2626;" id="statRisikoTinggi">{{ $summary['risiko_tinggi'] }}</div>
                        <div class="ikp-stat-sub" id="statRisikoTinggiSub">{{ $summary['risiko_tinggi_label'] ?? 'Grade Risiko Tinggi' }}</div>
                    </div>
                    <div class="ikp-stat-icon" style="background: #fef2f2; color: #dc2626;">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- Empty State --}}
        <div id="ikpAnalitikEmpty" class="ikp-panel {{ $summary['total'] > 0 ? 'd-none' : '' }}">
            <div class="py-5 text-center">
                <div class="d-flex flex-column align-items-center justify-content-center py-2">
                    <div class="rounded-circle d-flex align-items-center justify-content-center mb-3"
                         style="width: 56px; height: 56px; background: #f1f5f9; color: #64748b;">
                        <i class="bi bi-bar-chart fs-4"></i>
                    </div>
                    <div class="fw-semibold text-dark mb-1">Belum ada data insiden pada periode ini</div>
                    <p class="text-muted small mb-3">
                        Tidak ditemukan laporan Insiden Keselamatan Pasien untuk kombinasi filter yang dipilih.
                    </p>
                    <button type="button" class="btn btn-sm btn-reset-soft px-3" id="btnAnalitikEmptyReset">
                        <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Filter
                    </button>
                </div>
            </div>
        </div>

        {{-- 5 Grafik Batang (2 + 2 + 1 Lebar Penuh) --}}
        <div id="ikpAnalitikCharts" class="{{ $summary['total'] === 0 ? 'd-none' : '' }}">
            {{-- Baris 1: Jenis Insiden & Pita Risiko --}}
            <div class="row g-3 mb-3">
                <div class="col-12 col-lg-6">
                    <div class="ikp-chart-card">
                        <div class="ikp-chart-header">
                            <h6 class="ikp-chart-title">
                                <i class="bi bi-bar-chart-fill" style="color: #007774;"></i>
                                <span>Jenis Insiden</span>
                            </h6>
                            <span class="ikp-chart-subtitle" id="chartJenisSubtitle">{{ $summary['jenis_insiden_label'] ?? 'Distribusi Jenis Insiden' }}</span>
                        </div>
                        <div class="ikp-chart-body" style="height: 265px;">
                            <canvas id="chartIkpJenis"></canvas>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-6">
                    <div class="ikp-chart-card">
                        <div class="ikp-chart-header">
                            <h6 class="ikp-chart-title">
                                <i class="bi bi-shield-exclamation" style="color: #dc2626;"></i>
                                <span>Pita Risiko</span>
                            </h6>
                            <span class="ikp-chart-subtitle">Distribusi Grade Risiko</span>
                        </div>
                        <div class="ikp-chart-body" style="height: 265px;">
                            <canvas id="chartIkpPita"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Baris 2: Respon Time & SKP --}}
            <div class="row g-3 mb-3">
                <div class="col-12 col-lg-6">
                    <div class="ikp-chart-card">
                        <div class="ikp-chart-header">
                            <h6 class="ikp-chart-title">
                                <i class="bi bi-stopwatch" style="color: #2563eb;"></i>
                                <span>Respon Time Pelaporan</span>
                            </h6>
                            <span class="ikp-chart-subtitle">SLA 2&times;24 Jam</span>
                        </div>
                        <div class="ikp-chart-body" style="height: 265px;">
                            <canvas id="chartIkpResponTime"></canvas>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-6">
                    <div class="ikp-chart-card">
                        <div class="ikp-chart-header">
                            <h6 class="ikp-chart-title">
                                <i class="bi bi-check2-square" style="color: #25396f;"></i>
                                <span>Sasaran Keselamatan Pasien (SKP)</span>
                            </h6>
                            <span class="ikp-chart-subtitle">SKP 1 &ndash; 6</span>
                        </div>
                        <div class="ikp-chart-body" style="height: 265px;">
                            <canvas id="chartIkpSkp"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Baris 3: Lokasi Insiden / Unit Terkait (Full Width Horizontal Bar) --}}
            <div class="row g-3">
                <div class="col-12">
                    <div class="ikp-chart-card">
                        <div class="ikp-chart-header">
                            <h6 class="ikp-chart-title">
                                <i class="bi bi-building" style="color: #007774;"></i>
                                <span>Lokasi Insiden / Unit Terkait</span>
                            </h6>
                            <span class="ikp-chart-subtitle">Urut dari jumlah kasus terbanyak</span>
                        </div>
                        <div class="ikp-chart-body" id="chartIkpLokasiWrap" style="min-height: 240px;">
                            <canvas id="chartIkpLokasi"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

@if ($isTimMutu)
{{-- Modal Leaderboard Kandidat Champion (khusus Tim Mutu) --}}
<div class="modal fade" id="modalChampionLeaderboard" tabindex="-1" aria-labelledby="modalChampionLeaderboardLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
            <div class="modal-header bg-white border-bottom py-3 px-4">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle d-flex align-items-center justify-content-center"
                         style="width: 38px; height: 38px; background: #ecfdf5; color: #059669;">
                        <i class="bi bi-trophy-fill fs-5"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="modalChampionLeaderboardLabel" style="font-size: 1.02rem; color: #0f172a;">
                            Leaderboard Kandidat Champion
                        </h5>
                        <div class="text-muted" style="font-size: 0.78rem;">
                            <span id="champModalPeriode">{{ $initialData['periode_label'] }}</span>
                            &middot; Urut jumlah laporan &le; 1&times;24 jam terbanyak, tie-breaker respon tercepat
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body p-4">
                <ul class="nav nav-tabs mb-3" id="champTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-semibold" id="tabChampUnitBtn" data-bs-toggle="tab" data-bs-target="#tabChampUnit" type="button" role="tab">
                            Per Unit Pelapor
                            <span class="badge bg-light text-dark border ms-1" id="champUnitCount">0</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-semibold" id="tabChampUserBtn" data-bs-toggle="tab" data-bs-target="#tabChampUser" type="button" role="tab">
                            Per Pelapor (Individu)
                            <span class="badge bg-light text-dark border ms-1" id="champUserCount">0</span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tabChampUnit" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" style="font-size: 0.86rem;">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center" style="width: 72px;">RANK</th>
                                        <th>UNIT PELAPOR</th>
                                        <th class="text-center" style="width: 145px;">&le; 1&times;24 JAM</th>
                                        <th class="text-center" style="width: 135px;">RASIO</th>
                                        <th class="text-end" style="width: 130px;">RATA-RATA</th>
                                    </tr>
                                </thead>
                                <tbody id="champUnitBody">
                                    <tr><td colspan="5" class="text-center text-muted py-4">Memuat data...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="tabChampUser" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" style="font-size: 0.86rem;">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center" style="width: 72px;">RANK</th>
                                        <th>PELAPOR</th>
                                        <th>UNIT</th>
                                        <th class="text-center" style="width: 130px;">&le; 1&times;24 JAM</th>
                                        <th class="text-end" style="width: 120px;">RATA-RATA</th>
                                    </tr>
                                </thead>
                                <tbody id="champUserBody">
                                    <tr><td colspan="5" class="text-center text-muted py-4">Memuat data...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light border-top py-2 px-4">
                <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@push('js')
<script src="{{ asset('js/chart.umd.min.js') }}"></script>
<script>
    window.IkpAnalitikConfig = {
        dataUrl: @json(route('ikp.analitik.data')),
        defaultYear: @json($selectedTahun),
        initialData: @json($initialData),
    };
</script>
<script src="{{ asset('js/ikp-analitik.js') }}?v={{ file_exists(public_path('js/ikp-analitik.js')) ? filemtime(public_path('js/ikp-analitik.js')) : time() }}"></script>
@endpush
