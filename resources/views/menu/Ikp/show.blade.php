@extends('layouts.app')

@section('title', 'Detail Laporan IKP')
@section('subtitle', 'Rincian data pasien, kronologis kejadian, grading risiko, dan hasil investigasi')

@push('css')
<style>
    .ikp-back-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: #475569;
        font-size: 0.88rem;
        font-weight: 600;
        text-decoration: none;
        padding: 0.35rem 0;
        transition: color 0.15s ease;
    }
    .ikp-back-link:hover {
        color: #007774;
    }

    .ikp-card {
        border: 0;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
        background: #ffffff;
    }

    /* Hero Summary Card */
    .ikp-hero-body {
        padding: 1.35rem 1.5rem;
        display: flex;
        flex-wrap: wrap;
        align-items: stretch;
        justify-content: space-between;
        gap: 1.25rem;
    }
    .ikp-hero-main {
        flex: 1 1 420px;
        min-width: 0;
    }
    .ikp-hero-title {
        font-size: 1.25rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.38;
        margin: 0 0 0.45rem;
    }
    .ikp-hero-sub {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.45rem 1.1rem;
        font-size: 0.84rem;
        color: #64748b;
    }
    .ikp-hero-sub span {
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    /* Compact Grade Score Tile */
    .ikp-grade-tile {
        flex: 0 0 auto;
        min-width: 240px;
        max-width: 310px;
        border-radius: 10px;
        padding: 0.9rem 1.1rem;
        display: flex;
        align-items: center;
        gap: 0.9rem;
    }
    .ikp-grade-tile-biru   { background: #eff6ff; color: #1e40af; }
    .ikp-grade-tile-hijau  { background: #f0fdf4; color: #166534; }
    .ikp-grade-tile-kuning { background: #fefce8; color: #854d0e; }
    .ikp-grade-tile-merah  { background: #fef2f2; color: #991b1b; }
    .ikp-grade-tile-none   { background: #f1f5f9; color: #475569; }

    .ikp-score-circle {
        width: 48px;
        height: 48px;
        border-radius: 10px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        color: #ffffff;
        font-weight: 700;
        line-height: 1;
    }
    .ikp-score-circle small {
        font-size: 0.62rem;
        font-weight: 600;
        opacity: 0.9;
        margin-bottom: 2px;
        text-transform: uppercase;
    }
    .ikp-score-circle span {
        font-size: 1.15rem;
    }
    .ikp-score-bg-biru   { background: #2563eb; }
    .ikp-score-bg-hijau  { background: #16a34a; }
    .ikp-score-bg-kuning { background: #d97706; }
    .ikp-score-bg-merah  { background: #dc2626; }
    .ikp-score-bg-none   { background: #64748b; }

    .ikp-grade-info-title {
        font-size: 0.92rem;
        font-weight: 700;
        line-height: 1.3;
    }
    .ikp-grade-info-formula {
        font-size: 0.78rem;
        opacity: 0.85;
        margin-top: 2px;
    }

    .ikp-tindak-lanjut-bar {
        padding: 0.7rem 1.5rem;
        background: #f8fafc;
        border-top: 1px solid #f1f5f9;
        font-size: 0.83rem;
        color: #475569;
        display: flex;
        align-items: flex-start;
        gap: 8px;
    }
    .ikp-tindak-lanjut-bar i {
        color: #007774;
        margin-top: 2px;
        flex-shrink: 0;
    }

    /* Key Metadata Strip */
    .ikp-meta-strip {
        border-top: 1px solid #f1f5f9;
        display: grid;
        grid-template-columns: repeat(4, 1fr);
    }
    .ikp-meta-cell {
        padding: 0.9rem 1.5rem;
        border-right: 1px solid #f1f5f9;
    }
    .ikp-meta-cell:last-child {
        border-right: 0;
    }
    .ikp-meta-label {
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.35px;
        color: #64748b;
        margin-bottom: 0.25rem;
    }
    .ikp-meta-val {
        font-size: 0.9rem;
        color: #0f172a;
        font-weight: 500;
        line-height: 1.5;
    }

    /* Badges / Pills */
    .ikp-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 0.24rem 0.65rem;
        border-radius: 6px;
        font-size: 0.76rem;
        font-weight: 600;
        line-height: 1.3;
    }
    .ikp-pill-teal {
        background: #e6f4f3;
        color: #007774;
    }
    .ikp-pill-slate {
        background: #f1f5f9;
        color: #334155;
    }

    /* Konsisten dengan .ikp-tabs pada form create/edit */
    .ikp-tabs {
        border: none !important;
        gap: 8px;
        margin-bottom: 1rem;
    }
    .ikp-tabs .nav-link {
        font-weight: 600;
        color: #475569;
        border: none !important;
        box-shadow: none !important;
        background: #ffffff;
        border-radius: 8px !important;
        padding: 0.6rem 1.05rem;
        transition: background-color 0.15s ease, color 0.15s ease;
    }
    .ikp-tabs .nav-link::before,
    .ikp-tabs .nav-link::after {
        display: none !important;
        content: none !important;
    }
    .ikp-tabs .nav-link:hover {
        background: #f1f5f9;
        color: #0f172a;
    }
    .ikp-tabs .nav-link.active {
        color: #ffffff !important;
        background: #007774 !important;
    }
    .ikp-tabs .nav-link.ikp-tab-locked,
    .ikp-tabs .nav-link:disabled {
        color: #94a3b8 !important;
        background: #f8fafc !important;
        border: 1px dashed #cbd5e1 !important;
        opacity: 0.8;
        cursor: not-allowed !important;
    }
    .ikp-tab-locked-wrap {
        display: inline-flex;
        align-items: center;
        cursor: not-allowed;
    }
    .ikp-tab-locked-wrap .nav-link:disabled {
        pointer-events: none;
    }
    .tooltip {
        pointer-events: none !important;
    }
    .ikp-field-label {
        font-weight: 600;
        color: #1e293b;
        font-size: 0.88rem;
        margin-bottom: 0.35rem;
        display: block;
    }

    /* Section Header & Row-Divided Detail List */
    .ikp-section-header {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 0.9rem 1.4rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .ikp-section-title {
        font-size: 0.98rem;
        font-weight: 700;
        color: #25396f;
        margin: 0;
    }
    .ikp-detail-list {
        padding: 0.35rem 1.4rem;
    }
    .ikp-detail-row {
        display: flex;
        flex-wrap: wrap;
        padding: 0.8rem 0;
        border-bottom: 1px solid #f1f5f9;
        align-items: baseline;
    }
    .ikp-detail-row:last-child {
        border-bottom: 0;
    }
    .ikp-detail-label {
        width: 28%;
        padding-right: 1rem;
        font-weight: 600;
        color: #475569;
        font-size: 0.88rem;
        line-height: 1.55;
    }
    .ikp-detail-val {
        width: 72%;
        color: #0f172a;
        font-size: 0.9rem;
        line-height: 1.6;
        word-break: break-word;
    }
    .ikp-detail-text {
        line-height: 1.7;
        text-align: justify;
        color: #0f172a;
    }
    .ikp-chip {
        display: inline-block;
        background: #f1f5f9;
        color: #334155;
        font-size: 0.82rem;
        font-weight: 500;
        padding: 0.24rem 0.6rem;
        border-radius: 6px;
        line-height: 1.4;
    }
    .ikp-sub-block {
        margin-bottom: 0.7rem;
    }
    .ikp-sub-block:last-child {
        margin-bottom: 0;
    }
    .ikp-sub-label {
        font-size: 0.82rem;
        font-weight: 600;
        color: #64748b;
        margin-bottom: 0.15rem;
    }

    @media (max-width: 991.98px) {
        .ikp-meta-strip {
            grid-template-columns: repeat(2, 1fr);
        }
        .ikp-meta-cell {
            border-bottom: 1px solid #f1f5f9;
        }
        .ikp-grade-tile {
            max-width: 100%;
            width: 100%;
        }
    }
    @media (max-width: 767.98px) {
        .ikp-hero-body,
        .ikp-tindak-lanjut-bar,
        .ikp-section-header {
            padding-left: 1rem;
            padding-right: 1rem;
        }
        .ikp-meta-cell {
            padding: 0.8rem 1rem;
            border-right: 0;
        }
        .ikp-meta-strip {
            grid-template-columns: 1fr;
        }
        .ikp-detail-list {
            padding: 0.25rem 1rem;
        }
        .ikp-detail-label,
        .ikp-detail-val {
            width: 100%;
            padding-right: 0;
        }
        .ikp-detail-label {
            margin-bottom: 0.25rem;
        }
    }

    /* Skala tipografi sedang & nyaman dibaca untuk Detail & Tab Tindak Lanjut IKP */
    .ikp-show-page {
        font-size: 13.5px;
        line-height: 1.5;
    }
    .ikp-show-page .ikp-back-link {
        font-size: 13px;
    }
    .ikp-show-page .ikp-hero-title {
        font-size: 18px;
    }
    .ikp-show-page .ikp-hero-sub {
        font-size: 12.8px;
    }
    .ikp-show-page .ikp-grade-info-title {
        font-size: 14px;
    }
    .ikp-show-page .ikp-grade-info-formula,
    .ikp-show-page .ikp-tindak-lanjut-bar {
        font-size: 12.8px;
    }
    .ikp-show-page .ikp-meta-label {
        font-size: 11.5px;
    }
    .ikp-show-page .ikp-meta-val {
        font-size: 13.5px;
    }
    .ikp-show-page .ikp-tabs .nav-link {
        font-size: 13px;
        padding: 0.58rem 1.05rem;
    }
    .ikp-show-page .ikp-section-title,
    .ikp-show-page h5 {
        font-size: 15.5px;
    }
    .ikp-show-page .ikp-detail-label {
        font-size: 13px;
    }
    .ikp-show-page .ikp-detail-val {
        font-size: 13.5px;
    }
    .ikp-show-page .ikp-sub-label,
    .ikp-show-page .ikp-chip {
        font-size: 12.5px;
    }
    .ikp-show-page .ikp-pill {
        font-size: 12px;
    }
    .ikp-show-page .ikp-field-label,
    .ikp-show-page .form-label {
        font-size: 13.5px !important;
        margin-bottom: 0.35rem;
    }
    .ikp-show-page .form-control,
    .ikp-show-page .form-select,
    .ikp-show-page .form-control-sm,
    .ikp-show-page .form-select-sm {
        font-size: 13.5px !important;
        padding: 0.44rem 0.72rem;
        line-height: 1.45;
    }
    .ikp-show-page .form-select,
    .ikp-show-page .form-select-sm {
        padding-right: 2.1rem;
    }
    .ikp-show-page .form-check-input {
        width: 1.05em;
        height: 1.05em;
    }
    .ikp-show-page .form-check-label {
        font-size: 13px !important;
    }
    .ikp-show-page .form-text,
    .ikp-show-page .small,
    .ikp-show-page small {
        font-size: 12px !important;
        line-height: 1.45;
    }
    .ikp-show-page .btn {
        font-size: 13px;
    }
    .ikp-show-page .btn-sm {
        font-size: 12.5px;
        padding: 0.38rem 0.75rem;
    }
    .ikp-show-page table th {
        font-size: 12px !important;
    }
    .ikp-show-page table td {
        font-size: 13px !important;
    }
    .ikp-show-page .badge {
        font-size: 11.5px !important;
    }
</style>
@endpush

@section('content')
@php
    $gradeKey = $ikp->grade_risiko ?? 'none';
    $gradeLabel = $ikp->resolvedGradeLabel('Belum Digraded');
    $statusKey = $ikp->status_laporan ?? 'draft';
    $statusLabel = $statusLabels[$statusKey] ?? ucfirst($statusKey);
    $umurStr = sprintf('%d Tahun %d Bulan %d Hari', $ikp->umur_tahun, $ikp->umur_bulan, $ikp->umur_hari);
    $umurRingkas = collect([
        $ikp->umur_tahun ? $ikp->umur_tahun . ' Thn' : null,
        $ikp->umur_bulan ? $ikp->umur_bulan . ' Bln' : null,
        $ikp->umur_hari ? $ikp->umur_hari . ' Hr' : null,
    ])->filter()->implode(' ') ?: '0 Hr';
@endphp

<section class="section ikp-show-page">
    {{-- Action Bar --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <a href="{{ route('ikp.index') }}" class="ikp-back-link">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Daftar</span>
        </a>

        <div class="d-flex flex-wrap gap-2">
            @if (!empty($canJustCulture) || $isTimMutu)
                <div class="btn-group">
                    <a href="{{ route('ikp.pdf', $ikp) }}" target="_blank" class="btn btn-sm btn-primary">
                        <i class="bi bi-file-earmark-pdf me-1"></i> Cetak PDF
                    </a>
                    <button type="button" class="btn btn-sm btn-primary dropdown-toggle dropdown-toggle-split"
                            data-bs-toggle="dropdown" aria-expanded="false" title="Opsi Cetak PDF">
                        <span class="visually-hidden">Opsi Cetak</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                        <li>
                            <a class="dropdown-item small fw-semibold" href="{{ route('ikp.pdf', $ikp) }}" target="_blank">
                                <i class="bi bi-file-earmark-pdf me-2 text-primary"></i> Cetak PDF Laporan (Standar)
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item small fw-semibold" href="{{ route('ikp.pdf', ['ikp' => $ikp->id, 'include_just_culture' => 1]) }}" target="_blank">
                                <i class="bi bi-lock-fill me-2 text-warning"></i> Cetak PDF Laporan + Just Culture
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <a class="dropdown-item small fw-semibold" href="{{ route('ikp.just-culture.pdf', $ikp) }}" target="_blank">
                                <i class="bi bi-diagram-3 me-2 text-danger"></i> Export PDF Formulir Just Culture
                            </a>
                        </li>
                    </ul>
                </div>
            @else
                <a href="{{ route('ikp.pdf', $ikp) }}" target="_blank" class="btn btn-sm btn-primary">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Cetak PDF
                </a>
            @endif
            @if ($bisaUbah && empty($isPeriodeLocked))
                <a href="{{ route('ikp.edit', $ikp) }}" class="btn btn-sm btn-warning text-white">
                    <i class="bi bi-pencil-square me-1"></i> {{ $isTimMutu ? 'Edit / Investigasi' : 'Edit Laporan' }}
                </a>
            @endif
            @if ($bisaHapus && empty($isPeriodeLocked))
                <form action="{{ route('ikp.destroy', $ikp) }}" method="POST" class="d-inline"
                      data-confirm="Hapus laporan IKP ini secara permanen?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-danger">
                        <i class="bi bi-trash me-1"></i> Hapus
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- HERO RINGKASAN LAPORAN --}}
    @if (!empty($lockBanner) && !empty($isPeriodeLocked))
        <div class="alert d-flex align-items-center gap-2 mb-3 py-2 px-3 border-0 shadow-sm"
             style="border-radius: 10px; background: #fef2f2; color: #991b1b; border-left: 4px solid #dc2626 !important;">
            <i class="bi bi-lock-fill fs-5 flex-shrink-0"></i>
            <span class="small fw-semibold">{{ $lockBanner }}</span>
        </div>
    @endif

    <div class="card ikp-card mb-4">
        <div class="ikp-hero-body">
            <div class="ikp-hero-main">
                @php $rtMeta = $ikp->responseTimeMeta(); @endphp

                <h4 class="ikp-hero-title">{{ $ikp->insiden ?: 'Laporan Insiden Keselamatan Pasien' }}</h4>

                <div class="ikp-hero-sub">
                    <span>
                        <i class="bi bi-calendar-event"></i>
                        {{ $ikp->tgl_waktu_insiden ? $ikp->tgl_waktu_insiden->format('d M Y, H:i') . ' WIB' : '-' }}
                    </span>
                    @if ($ikp->tempatInsiden)
                        <span>
                            <i class="bi bi-geo-alt"></i>
                            {{ $ikp->tempatInsiden->nama }}{{ $ikp->tempat_insiden_detail ? ' (' . $ikp->tempat_insiden_detail . ')' : '' }}
                        </span>
                    @endif
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                    @if ($ikp->isLaporAwalBelumInvestigasi())
                        <span class="ikp-pill" style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a;"
                              title="Laporan awal dari staf; Hasil Investigasi &amp; Analisa Sederhana menunggu dilengkapi Koordinator / Manager unit">
                            <i class="bi bi-hourglass-split"></i> Lapor Awal — Menunggu Investigasi Unit
                        </span>
                    @endif
                    @if ($ikp->response_time_category)
                        <span class="ikp-pill" style="{{ $rtMeta['badge_style'] }}" title="{{ $rtMeta['title'] }}">
                            <i class="bi bi-clock"></i> Respon Time: {{ $rtMeta['label'] }}
                        </span>
                    @endif
                    @if ($ikp->jenisInsiden)
                        <span class="ikp-pill ikp-pill-slate">{{ $ikp->jenisInsiden->nama }}</span>
                    @endif
                    @if ($ikp->spesialisasi)
                        <span class="ikp-pill ikp-pill-slate">{{ $ikp->spesialisasi->nama }}</span>
                    @endif
                    @if ($ikp->skp_kode)
                        <span class="ikp-pill" style="background: #eef2ff; color: #3730a3; border: 1px solid #c7d2fe;">
                            <i class="bi bi-check2-square"></i> {{ $ikp->skp_kode === 'NON_SKP' ? 'Non-SKP' : $ikp->skp_kode }}
                        </span>
                    @endif
                </div>
            </div>

            @php
                $gHex = $ikp->resolvedGradeHex('#64748b');
                $gText = $ikp->resolvedGradeTextColor('#64748b');
                $gSoftBg = $ikp->resolvedGradeSoftBg(0.11, '#64748b');
                $gSoftBorder = $ikp->resolvedGradeSoftBorder(0.38, '#64748b');
            @endphp
            <div class="ikp-grade-tile" style="background: {{ $gSoftBg }}; border-color: {{ $gSoftBorder }};">
                <div class="ikp-score-circle" style="background: {{ $gHex }}; color: {{ $gText }};">
                    <small>Skor</small>
                    <span>{{ $ikp->skor_risiko ?? '-' }}</span>
                </div>
                <div>
                    <div class="ikp-grade-info-title">Pita Risiko {{ $gradeLabel }}</div>
                    <div class="ikp-grade-info-formula">
                        Dampak {{ $ikp->dampak?->skor ?? '-' }} &times; Probabilitas {{ $ikp->probabilitas?->skor ?? '-' }}
                    </div>
                </div>
            </div>
        </div>

        @if ($ikp->gradeRisiko?->tindak_lanjut)
            <div class="ikp-tindak-lanjut-bar">
                <i class="bi bi-info-circle-fill"></i>
                <span><strong>Rekomendasi Tindak Lanjut Grade:</strong> {{ $ikp->gradeRisiko->tindak_lanjut }}</span>
            </div>
        @endif

        <div class="ikp-meta-strip">
            <div class="ikp-meta-cell">
                <div class="ikp-meta-label">Unit Pelapor</div>
                <div class="ikp-meta-val fw-semibold">{{ $ikp->unit?->nama_unit ?? '-' }}</div>
            </div>
            <div class="ikp-meta-cell">
                <div class="ikp-meta-label">Status</div>
                <div class="ikp-meta-val fw-semibold" style="color: #007774;">{{ $statusLabel }}</div>
            </div>
            <div class="ikp-meta-cell">
                <div class="ikp-meta-label">Profil Pasien</div>
                <div class="ikp-meta-val">
                    {{ $ikp->jenisKelamin?->nama ?? '-' }} &middot; {{ $umurRingkas }}
                </div>
            </div>
            <div class="ikp-meta-cell">
                <div class="ikp-meta-label">Tanggal Dilaporkan</div>
                @php
                    $dilaporkanAt = $ikp->waktu_submit ?? $ikp->created_at;
                @endphp
                <div class="ikp-meta-val">
                    {{ $dilaporkanAt ? $dilaporkanAt->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB' : '-' }}
                </div>
            </div>
        </div>
    </div>

    {{-- NAVIGASI 6 TAB (5 TAB UNTUK UNIT, TANPA JUST CULTURE) --}}
    @php
        $attCount = $ikp->attachments?->count() ?? 0;
        $kunciTabLanjutan = $ikp->isLaporAwalBelumInvestigasi();
        $hasTabDData = filled($ikp->skp_kode) || filled($ikp->rekomendasi_mutu) || filled($ikp->tindak_lanjut_mutu);
        $hasTabEData = filled($ikp->just_culture_kategori) || filled($ikp->just_culture_kesimpulan) || !empty($ikp->just_culture_data);
        $hasTabFData = $attCount > 0 || $ikp->status_laporan === \App\Models\Ikp\Ikp::STATUS_DITUGASKAN;

        $lockTabD = $kunciTabLanjutan && !$hasTabDData;
        $lockTabE = $kunciTabLanjutan && !$hasTabEData;
        $lockTabF = $kunciTabLanjutan && !$hasTabFData;
        $lockedTabTooltip = 'Lengkapi Bagian C (Hasil Investigasi & Analisa) terlebih dahulu';
    @endphp
    <ul class="nav nav-tabs ikp-tabs border-bottom-0" id="ikpShowTabNav" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="show-tab-a-btn" data-bs-toggle="tab" data-bs-target="#bagian-a" type="button" role="tab">
                <i class="bi bi-person-vcard me-1"></i> Data Pasien
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="show-tab-b-btn" data-bs-toggle="tab" data-bs-target="#bagian-b" type="button" role="tab">
                <i class="bi bi-exclamation-octagon me-1"></i> Rincian Kejadian
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="show-tab-c-btn" data-bs-toggle="tab" data-bs-target="#bagian-c" type="button" role="tab">
                <i class="bi bi-clipboard2-check me-1"></i> Hasil Investigasi &amp; Analisa
            </button>
        </li>
        <li class="nav-item" role="presentation">
            @if ($lockTabD)
                <span class="ikp-tab-locked-wrap" tabindex="0" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-container="body" title="{{ $lockedTabTooltip }}">
                    <button class="nav-link ikp-tab-locked" id="show-tab-d-btn" data-locked-target="#bagian-d" type="button" role="tab" disabled aria-disabled="true">
                        <i class="bi bi-lock-fill me-1"></i> Rekomendasi &amp; Tindak Lanjut
                    </button>
                </span>
            @else
                <button class="nav-link" id="show-tab-d-btn" data-bs-toggle="tab" data-bs-target="#bagian-d" type="button" role="tab">
                    <i class="bi bi-journal-check me-1"></i> Rekomendasi &amp; Tindak Lanjut
                </button>
            @endif
        </li>
        @if (!empty($canJustCulture) || $isTimMutu)
            <li class="nav-item" role="presentation">
                @if ($lockTabE)
                    <span class="ikp-tab-locked-wrap" tabindex="0" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-container="body" title="{{ $lockedTabTooltip }}">
                        <button class="nav-link ikp-tab-locked" id="show-tab-e-btn" data-locked-target="#bagian-e" type="button" role="tab" disabled aria-disabled="true">
                            <i class="bi bi-lock-fill me-1"></i> Just Culture
                        </button>
                    </span>
                @else
                    <button class="nav-link" id="show-tab-e-btn" data-bs-toggle="tab" data-bs-target="#bagian-e" type="button" role="tab">
                        <i class="bi bi-diagram-3 me-1"></i> Just Culture
                    </button>
                @endif
            </li>
        @endif
        <li class="nav-item" role="presentation">
            @if ($lockTabF)
                <span class="ikp-tab-locked-wrap" tabindex="0" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-container="body" title="{{ $lockedTabTooltip }}">
                    <button class="nav-link ikp-tab-locked" id="show-tab-f-btn" data-locked-target="#bagian-f" type="button" role="tab" disabled aria-disabled="true">
                        <i class="bi bi-lock-fill me-1"></i> Bukti Tindak Lanjut
                    </button>
                </span>
            @else
                <button class="nav-link" id="show-tab-f-btn" data-bs-toggle="tab" data-bs-target="#bagian-f" type="button" role="tab">
                    <i class="bi bi-paperclip me-1"></i> Bukti Tindak Lanjut
                    @if ($attCount > 0)
                        <span class="badge rounded-pill bg-light text-dark ms-1" style="font-size: 0.7rem;">{{ $attCount }}</span>
                    @endif
                </button>
            @endif
        </li>
    </ul>

    <div class="tab-content" id="ikpShowTabContent">
        {{-- TAB 1: BAGIAN A — DATA PASIEN --}}
        <div class="tab-pane fade show active" id="bagian-a" role="tabpanel">
            <div class="card ikp-card mb-4">
                <div class="ikp-section-header">
                    <h5 class="ikp-section-title">A. Data Pasien</h5>
                </div>
                <div class="ikp-detail-list">
                    @if (filled($ikp->nama_pasien))
                        <div class="ikp-detail-row">
                            <div class="ikp-detail-label">Nama Pasien</div>
                            <div class="ikp-detail-val fw-semibold">{{ $ikp->nama_pasien }}</div>
                        </div>
                    @endif
                    <div class="ikp-detail-row">
                        <div class="ikp-detail-label">No. RM</div>
                        <div class="ikp-detail-val">{{ $ikp->no_rm ?: '-' }}</div>
                    </div>
                    <div class="ikp-detail-row">
                        <div class="ikp-detail-label">Ruang</div>
                        <div class="ikp-detail-val">{{ $ikp->ruang ?: '-' }}</div>
                    </div>
                    <div class="ikp-detail-row">
                        <div class="ikp-detail-label">Umur Pasien</div>
                        <div class="ikp-detail-val">
                            <span>{{ $umurStr }}</span>
                            @if ($ikp->kelompokUmurLabel())
                                <span class="badge ms-2" style="background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; font-weight: 600; font-size: 0.74rem;">
                                    {{ $ikp->kelompokUmurLabel() }}
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="ikp-detail-row">
                        <div class="ikp-detail-label">Penanggung Biaya Pasien</div>
                        <div class="ikp-detail-val">{{ $ikp->penanggungBiaya?->nama ?? '-' }}</div>
                    </div>
                    <div class="ikp-detail-row">
                        <div class="ikp-detail-label">Jenis Kelamin</div>
                        <div class="ikp-detail-val">{{ $ikp->jenisKelamin?->nama ?? '-' }}</div>
                    </div>
                    <div class="ikp-detail-row">
                        <div class="ikp-detail-label">Tanggal Masuk RS / Pelayanan</div>
                        <div class="ikp-detail-val">{{ $ikp->tgl_pelayanan ? $ikp->tgl_pelayanan->format('d/m/Y') : '-' }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 2: BAGIAN B — RINCIAN KEJADIAN --}}
        <div class="tab-pane fade" id="bagian-b" role="tabpanel">
            <div class="card ikp-card mb-4">
                <div class="ikp-section-header">
                    <h5 class="ikp-section-title">B. Rincian Kejadian</h5>
        </div>
        <div class="ikp-detail-list">
            <div class="ikp-detail-row">
                <div class="ikp-detail-label">1. Tanggal dan Waktu Insiden</div>
                <div class="ikp-detail-val fw-semibold">
                    {{ $ikp->tgl_waktu_insiden ? $ikp->tgl_waktu_insiden->format('d/m/Y H:i') . ' WIB' : '-' }}
                </div>
            </div>

            <div class="ikp-detail-row">
                <div class="ikp-detail-label">2. Insiden</div>
                <div class="ikp-detail-val fw-semibold">{{ $ikp->insiden ?: '-' }}</div>
            </div>

            <div class="ikp-detail-row">
                <div class="ikp-detail-label">3. Kronologis Insiden</div>
                <div class="ikp-detail-val">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div class="ikp-detail-text flex-grow-1">
                            {!! $ikp->kronologis ? nl2br(e($ikp->kronologis)) : '<span class="text-muted">-</span>' !!}
                        </div>
                        @if (!empty($ikp->kronologis))
                            <button type="button" id="btnCopyKronologi"
                                    class="btn btn-outline-secondary btn-sm flex-shrink-0 d-inline-flex align-items-center gap-1"
                                    style="font-size: 0.76rem; padding: 0.22rem 0.6rem;">
                                <i class="bi bi-clipboard"></i>
                                <span>Salin Kronologi</span>
                            </button>
                            <textarea id="ikpKronologisRaw" class="d-none" aria-hidden="true">{{ $ikp->kronologis }}</textarea>
                        @endif
                    </div>
                </div>
            </div>

            <div class="ikp-detail-row">
                <div class="ikp-detail-label">4. Jenis Insiden</div>
                <div class="ikp-detail-val">{{ $ikp->jenisInsiden?->nama ?? '-' }}</div>
            </div>

            <div class="ikp-detail-row">
                <div class="ikp-detail-label">5. Spesialisasi Pasien</div>
                <div class="ikp-detail-val">{{ $ikp->spesialisasi?->nama ?? '-' }}</div>
            </div>

            <div class="ikp-detail-row">
                <div class="ikp-detail-label">6. Dampak terhadap Pasien</div>
                <div class="ikp-detail-val">
                    {{ $ikp->dampak ? $ikp->dampak->kategori . ' (Skor ' . $ikp->dampak->skor . ')' : '-' }}
                    @if ($ikp->dampak?->definisi)
                        <div class="small text-muted mt-1">{{ $ikp->dampak->definisi }}</div>
                    @endif
                </div>
            </div>

            <div class="ikp-detail-row">
                <div class="ikp-detail-label">7. Probabilitas</div>
                <div class="ikp-detail-val">
                    {{ $ikp->probabilitas ? $ikp->probabilitas->kategori . ' (Skor ' . $ikp->probabilitas->skor . ')' : '-' }}
                </div>
            </div>

            <div class="ikp-detail-row">
                <div class="ikp-detail-label">8. Pelapor Pertama</div>
                <div class="ikp-detail-val">{{ $ikp->pelaporPertama?->nama ?? '-' }}</div>
            </div>

            <div class="ikp-detail-row">
                <div class="ikp-detail-label">9. Insiden Menyangkut Pasien</div>
                <div class="ikp-detail-val">{{ $ikp->kategoriPasien?->nama ?? '-' }}</div>
            </div>

            <div class="ikp-detail-row">
                <div class="ikp-detail-label">10. Tempat Insiden</div>
                <div class="ikp-detail-val">
                    {{ $ikp->tempatInsiden?->nama ?? '-' }}
                    @if ($ikp->tempat_insiden_detail)
                        <span class="text-muted">({{ $ikp->tempat_insiden_detail }})</span>
                    @endif
                </div>
            </div>

            <div class="ikp-detail-row">
                <div class="ikp-detail-label">11. Unit / Departemen Terkait</div>
                <div class="ikp-detail-val">
                    @if ($ikp->unitTerkait->isNotEmpty())
                        <div class="d-flex flex-wrap gap-1">
                            @foreach ($ikp->unitTerkait as $ut)
                                <span class="ikp-chip">{{ $ut->nama }}</span>
                            @endforeach
                        </div>
                    @else
                        <span class="text-muted">-</span>
                    @endif
                </div>
            </div>

            <div class="ikp-detail-row">
                <div class="ikp-detail-label">12. Tindak Lanjut Segera & Hasilnya</div>
                <div class="ikp-detail-val ikp-detail-text">
                    {!! $ikp->tindak_lanjut_segera ? nl2br(e($ikp->tindak_lanjut_segera)) : '<span class="text-muted">-</span>' !!}
                </div>
            </div>

            <div class="ikp-detail-row">
                <div class="ikp-detail-label">13. Tindak Lanjut Dilakukan Oleh</div>
                <div class="ikp-detail-val">
                    <div>{{ $ikp->tindakLanjutOleh?->nama ?? '-' }}</div>
                    @if (!empty($ikp->tindak_lanjut_oleh_detail))
                        <div class="small text-muted mt-1">
                            <strong>Terdiri dari:</strong> {!! nl2br(e($ikp->tindak_lanjut_oleh_detail)) !!}
                        </div>
                    @endif
                </div>
            </div>

            <div class="ikp-detail-row">
                <div class="ikp-detail-label">14. Kejadian Sama di Pelayanan Lain?</div>
                <div class="ikp-detail-val">{{ $ikp->insidenSamaPelayananLain?->nama ?? '-' }}</div>
            </div>
        </div>
            </div>
        </div>

        {{-- TAB 3: BAGIAN C — HASIL INVESTIGASI & ANALISA --}}
        <div class="tab-pane fade" id="bagian-c" role="tabpanel">
            <div class="card ikp-card mb-4">
        @php
            $hasInvestigasi = $ikp->tipe_insiden_kode || $ikp->masalah || $ikp->penyebab_langsung
                || $ikp->akar_masalah || $ikp->rekomendasi || $ikp->tipeHarm->isNotEmpty();
            $bagianCKosong = !$hasInvestigasi || $ikp->isLaporAwalBelumInvestigasi();
            $bisaLengkapiInvestigasi = empty($isPeriodeLocked)
                && \App\Services\Ikp\IkpAksesService::bisaUbah(Auth::user(), $ikp)
                && \App\Services\Ikp\IkpAksesService::bisaInvestigasi(Auth::user());
        @endphp

        <div class="ikp-section-header">
            <h5 class="ikp-section-title">C. Hasil Investigasi dan Analisa</h5>
            @if (!$bagianCKosong && $bisaLengkapiInvestigasi)
                <a href="{{ route('ikp.edit', $ikp) }}#bagian-c" class="btn btn-sm btn-primary">
                    <i class="bi bi-pencil-square me-1"></i> Edit Investigasi
                </a>
            @endif
        </div>

        @if ($bagianCKosong)
            <div class="card-body">
                <div class="text-center py-5 px-3">
                    <i class="bi bi-hourglass-split fs-2 text-muted d-block mb-2"></i>
                    <div class="fw-semibold text-dark mb-1">
                        Hasil investigasi dan analisa belum dilengkapi oleh Koordinator / Manager Unit.
                    </div>
                    <div class="small text-muted {{ $bisaLengkapiInvestigasi ? 'mb-3' : 'mb-0' }}">
                        Tab Rekomendasi &amp; Tindak Lanjut, Just Culture, dan Bukti Tindak Lanjut akan terbuka setelah Bagian C dilengkapi.
                    </div>
                    @if ($bisaLengkapiInvestigasi)
                        <a href="{{ route('ikp.edit', $ikp) }}#bagian-c" class="btn btn-sm btn-primary px-3">
                            <i class="bi bi-search me-1"></i> Lengkapi Investigasi
                        </a>
                    @endif
                </div>
            </div>
        @else
            <div class="ikp-detail-list">
                <div class="ikp-detail-row">
                    <div class="ikp-detail-label">1. Tipe & Sub Tipe Insiden</div>
                    <div class="ikp-detail-val">
                        <div class="fw-semibold">{{ $ikp->tipeInsiden?->nama ?? '-' }}</div>
                        @if ($ikp->subTipeInsiden)
                            <div class="text-muted small mt-1">{{ $ikp->subTipeInsiden->nama }}</div>
                        @endif
                    </div>
                </div>

                <div class="ikp-detail-row">
                    <div class="ikp-detail-label">2. Tipe Harm & ICD-10</div>
                    <div class="ikp-detail-val">
                        @if ($ikp->tipeHarm->isNotEmpty())
                            <div class="d-flex flex-wrap gap-1 mb-2">
                                @foreach ($ikp->tipeHarm as $th)
                                    <span class="ikp-chip">{{ $th->nama }}</span>
                                @endforeach
                            </div>
                        @else
                            <span class="text-muted">-</span>
                        @endif

                        @if ($ikp->cedera_icd10_kode || $ikp->cedera_icd10_deskripsi)
                            <div class="small mt-1"><span class="text-secondary fw-semibold">Cedera (ICD-10):</span> {{ trim(($ikp->cedera_icd10_kode ?? '') . ' - ' . ($ikp->cedera_icd10_deskripsi ?? ''), ' -') }}</div>
                        @endif
                        @if ($ikp->kausa_cedera_icd10_kode || $ikp->kausa_cedera_icd10_deskripsi)
                            <div class="small mt-1"><span class="text-secondary fw-semibold">Kausa Cedera (ICD-10):</span> {{ trim(($ikp->kausa_cedera_icd10_kode ?? '') . ' - ' . ($ikp->kausa_cedera_icd10_deskripsi ?? ''), ' -') }}</div>
                        @endif
                        @if ($ikp->diagnosa_patofisiologi_kode || $ikp->diagnosa_patofisiologi_deskripsi)
                            <div class="small mt-1"><span class="text-secondary fw-semibold">Diagnosa Patofisiologi (ICD-10):</span> {{ trim(($ikp->diagnosa_patofisiologi_kode ?? '') . ' - ' . ($ikp->diagnosa_patofisiologi_deskripsi ?? ''), ' -') }}</div>
                        @endif
                        @if ($ikp->derajatHarm)
                            <div class="small mt-1"><span class="text-secondary fw-semibold">Derajat Harm:</span> {{ $ikp->derajatHarm->nama }}</div>
                        @endif
                    </div>
                </div>

                <div class="ikp-detail-row">
                    <div class="ikp-detail-label">3. Masalah</div>
                    <div class="ikp-detail-val ikp-detail-text">
                        {!! $ikp->masalah ? nl2br(e($ikp->masalah)) : '<span class="text-muted">-</span>' !!}
                    </div>
                </div>

                <div class="ikp-detail-row">
                    <div class="ikp-detail-label">4. Penyebab Insiden</div>
                    <div class="ikp-detail-val">
                        <div class="ikp-sub-block">
                            <div class="ikp-sub-label">A. Penyebab Langsung (Proximate Cause)</div>
                            <div class="ikp-detail-text">{!! $ikp->penyebab_langsung ? nl2br(e($ikp->penyebab_langsung)) : '<span class="text-muted">-</span>' !!}</div>
                        </div>
                        <div class="ikp-sub-block">
                            <div class="ikp-sub-label">B. Akar Masalah (Root Cause)</div>
                            <div class="ikp-detail-text">{!! $ikp->akar_masalah ? nl2br(e($ikp->akar_masalah)) : '<span class="text-muted">-</span>' !!}</div>
                        </div>
                        @if ($ikp->rootCauseKategori || $ikp->rootCauseSub)
                            <div class="small text-muted">
                                Kategori: <strong class="text-dark">{{ $ikp->rootCauseKategori?->nama ?? '-' }}</strong>
                                @if ($ikp->rootCauseSub)
                                    &rarr; {{ $ikp->rootCauseSub->nama }}
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                <div class="ikp-detail-row">
                    <div class="ikp-detail-label">5. Orang yang Terlibat</div>
                    <div class="ikp-detail-val">
                        {{ $ikp->orangTerlibat?->nama ?? '-' }}
                        @if ($ikp->orangTerlibatJenis)
                            <span class="text-muted">&mdash; {{ $ikp->orangTerlibatJenis->nama }}</span>
                        @endif
                    </div>
                </div>

                <div class="ikp-detail-row">
                    <div class="ikp-detail-label">6. Proses / Fase Pelayanan</div>
                    <div class="ikp-detail-val">
                        {{ collect([$ikp->prosesLevel1?->nama, $ikp->prosesLevel2?->nama, $ikp->prosesLevel3?->nama])->filter()->implode(' -> ') ?: '-' }}
                    </div>
                </div>

                <div class="ikp-detail-row">
                    <div class="ikp-detail-label">7. Faktor Kontributor</div>
                    <div class="ikp-detail-val">
                        @if (!empty($faktorTree))
                            <div class="d-flex flex-column gap-2">
                                @foreach ($faktorTree as $f1)
                                    <div>
                                        <div class="fw-semibold">{{ $f1['nama'] }}</div>
                                        @foreach ($f1['children'] as $f2)
                                            <div class="ps-3">
                                                {{ preg_replace('/^([0-9]+\.|[a-zA-Z]+\.)\s+/u', '', trim($f2['nama'])) }}
                                                @foreach ($f2['children'] as $f3)
                                                    <div class="ps-3 text-muted small">
                                                        {{ preg_replace('/^([0-9]+\.|[a-zA-Z]+\.)\s+/u', '', trim($f3['nama'])) }}
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </div>
                </div>

                <div class="ikp-detail-row">
                    <div class="ikp-detail-label">8. Faktor Mitigasi</div>
                    <div class="ikp-detail-val">
                        @foreach ($checklists['mitigasi'] as $subLabel => $items)
                            <div class="ikp-sub-block">
                                <span class="ikp-sub-label d-inline me-1">{{ $subLabel }}:</span>
                                <span>{{ !empty($items) ? implode(', ', $items) : '-' }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="ikp-detail-row">
                    <div class="ikp-detail-label">9. Cara Mendeteksi Insiden</div>
                    <div class="ikp-detail-val">{{ $ikp->caraDeteksi?->nama ?? '-' }}</div>
                </div>

                <div class="ikp-detail-row">
                    <div class="ikp-detail-label">10. Dampak pada Fasyankes</div>
                    <div class="ikp-detail-val">{{ $ikp->dampakFasyankes?->nama ?? '-' }}</div>
                </div>

                <div class="ikp-detail-row">
                    <div class="ikp-detail-label">11. Rekomendasi</div>
                    <div class="ikp-detail-val ikp-detail-text">
                        {!! $ikp->rekomendasi ? nl2br(e($ikp->rekomendasi)) : '<span class="text-muted">-</span>' !!}
                    </div>
                </div>

                <div class="ikp-detail-row">
                    <div class="ikp-detail-label">12. Tindakan yang Akan Dilakukan</div>
                    <div class="ikp-detail-val ikp-detail-text">
                        {!! $ikp->tindakan_akan_dilakukan ? nl2br(e($ikp->tindakan_akan_dilakukan)) : '<span class="text-muted">-</span>' !!}
                    </div>
                </div>

                <div class="ikp-detail-row">
                    <div class="ikp-detail-label">13. Tindakan Perbaikan</div>
                    <div class="ikp-detail-val">
                        @foreach ($checklists['perbaikan'] as $subLabel => $items)
                            <div class="ikp-sub-block">
                                <span class="ikp-sub-label d-inline me-1">{{ $subLabel }}:</span>
                                <span>{{ !empty($items) ? implode(', ', $items) : '-' }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="ikp-detail-row">
                    <div class="ikp-detail-label">14. Tindakan Mengurangi Risiko</div>
                    <div class="ikp-detail-val">
                        @foreach ($checklists['risiko'] as $subLabel => $items)
                            <div class="ikp-sub-block">
                                <span class="ikp-sub-label d-inline me-1">{{ $subLabel }}:</span>
                                <span>{{ !empty($items) ? implode(', ', $items) : '-' }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="ikp-detail-row">
                    <div class="ikp-detail-label">15. Pembelajaran</div>
                    <div class="ikp-detail-val ikp-detail-text">
                        {!! $ikp->pembelajaran ? nl2br(e($ikp->pembelajaran)) : '<span class="text-muted">-</span>' !!}
                    </div>
                </div>

                <div class="ikp-detail-row">
                    <div class="ikp-detail-label">16. Safety Alert</div>
                    <div class="ikp-detail-val ikp-detail-text">
                        {!! $ikp->safety_alert ? nl2br(e($ikp->safety_alert)) : '<span class="text-muted">-</span>' !!}
                    </div>
                </div>
            </div>
        @endif
            </div>
        </div>

        {{-- TAB 4: REKOMENDASI & TINDAK LANJUT (TIM MUTU / READ-ONLY UNIT) --}}
        <div class="tab-pane fade" id="bagian-d" role="tabpanel">
            <div class="card ikp-card mb-4">
                <div class="card-body p-4">
                    @include('menu.Ikp.partials._tab_rekomendasi', ['standaloneForm' => true])
                </div>
            </div>
        </div>

        @if (!empty($canJustCulture) || $isTimMutu)
            {{-- TAB 5: JUST CULTURE (TIM MUTU & MANAGER UNIT BINAAN) --}}
            <div class="tab-pane fade" id="bagian-e" role="tabpanel">
                <div class="card ikp-card mb-4">
                    <div class="card-body p-4">
                        @include('menu.Ikp.partials._tab_just_culture', ['standaloneForm' => true])
                    </div>
                </div>
            </div>
        @endif

        {{-- TAB 6: BUKTI TINDAK LANJUT (UNIT & TIM MUTU) --}}
        <div class="tab-pane fade" id="bagian-f" role="tabpanel">
            <div class="card ikp-card mb-4">
                <div class="card-body p-4">
                    @include('menu.Ikp.partials._attachments_upload', ['standaloneForm' => true])
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const nav = document.getElementById('ikpShowTabNav');
    if (!nav || !window.bootstrap) return;

    // Aktifkan tooltip Bootstrap pada tab yang terkunci
    nav.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
        if (window.bootstrap && window.bootstrap.Tooltip) {
            bootstrap.Tooltip.getOrCreateInstance(el, {
                container: 'body',
                trigger: 'hover focus',
                offset: [0, 8],
            });
        }
    });

    const hashAliasMap = {
        '#rekomendasi': '#bagian-d',
        '#just-culture': '#bagian-e',
        '#bukti': '#bagian-f',
    };

    function activateByHash(rawHash) {
        if (!rawHash) return;
        const hash = hashAliasMap[rawHash.toLowerCase()] || rawHash;
        const btn = nav.querySelector(`.nav-link[data-bs-target="${hash}"]:not(:disabled)`);
        if (btn) {
            bootstrap.Tab.getOrCreateInstance(btn).show();
            return;
        }
        // Jika hash menunjuk tab lanjutan yang sedang terkunci, arahkan ke Tab C
        const lockedBtn = nav.querySelector(`.nav-link[data-locked-target="${hash}"]`);
        if (lockedBtn) {
            const tabCBtn = document.getElementById('show-tab-c-btn');
            if (tabCBtn) {
                bootstrap.Tab.getOrCreateInstance(tabCBtn).show();
                if (history.replaceState) {
                    history.replaceState(null, '', '#bagian-c');
                }
            }
        }
    }

    if (window.location.hash) {
        activateByHash(window.location.hash);
    }

    nav.querySelectorAll('.nav-link[data-bs-toggle="tab"]').forEach(btn => {
        btn.addEventListener('shown.bs.tab', function () {
            const target = this.getAttribute('data-bs-target');
            if (target && history.replaceState) {
                history.replaceState(null, '', target);
            }
        });
    });

    // Salin Kronologi (Clipboard API + fallback textarea/execCommand untuk intranet HTTP non-HTTPS)
    const btnCopyKron = document.getElementById('btnCopyKronologi');
    const rawKronEl = document.getElementById('ikpKronologisRaw');
    if (btnCopyKron && rawKronEl) {
        let copyResetTimer = null;

        function fallbackCopyText(text) {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.top = '-9999px';
            ta.style.left = '-9999px';
            document.body.appendChild(ta);
            ta.focus();
            ta.select();
            let ok = false;
            try {
                ok = document.execCommand('copy');
            } catch (_) {
                ok = false;
            }
            document.body.removeChild(ta);
            return ok;
        }

        function showCopiedState() {
            clearTimeout(copyResetTimer);
            btnCopyKron.classList.remove('btn-outline-secondary');
            btnCopyKron.classList.add('btn-success');
            btnCopyKron.innerHTML = '<i class="bi bi-check2"></i><span>Tersalin</span>';
            copyResetTimer = setTimeout(function () {
                btnCopyKron.classList.remove('btn-success');
                btnCopyKron.classList.add('btn-outline-secondary');
                btnCopyKron.innerHTML = '<i class="bi bi-clipboard"></i><span>Salin Kronologi</span>';
            }, 2000);
        }

        btnCopyKron.addEventListener('click', function () {
            const plainText = rawKronEl.value || '';
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(plainText).then(showCopiedState).catch(function () {
                    if (fallbackCopyText(plainText)) showCopiedState();
                });
            } else {
                if (fallbackCopyText(plainText)) showCopiedState();
            }
        });
    }
});
</script>
@endpush
