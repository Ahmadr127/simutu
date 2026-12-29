@extends('layouts.app')

@section('title', 'Laporan Lengkap Audit SPI')
@section('subtitle', 'Repositori privat dokumen Laporan Lengkap Hasil Audit SPI (Khusus SPI, Direktur, dan Administrator)')

@push('css')
<style>
    .spi-card {
        background: #ffffff;
        border: 1px solid #e9eef5;
        border-radius: 14px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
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
    .spi-confidential-bar {
        background: linear-gradient(90deg, #fef2f2 0%, #fff7ed 100%);
        border: 1px solid #fecaca;
        border-radius: 12px;
        padding: 0.75rem 1rem;
        color: #991b1b;
    }
    .spi-rep-table thead th {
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
    .spi-rep-table tbody td {
        padding: 0.9rem;
        vertical-align: middle;
        font-size: 0.86rem;
        border-bottom: 1px solid #f1f5f9;
        color: #1e293b;
    }
    .spi-rep-table tbody tr:last-child td {
        border-bottom: 0;
    }
    .spi-rep-table tbody tr:hover td {
        background: #f8fafc;
    }
    .spi-q-pill {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 0.73rem;
        font-weight: 700;
        background: #eef2ff;
        color: #25396f;
        border: 1px solid #c7d2fe;
    }
    .spi-q-pill.is-tahunan {
        background: #e6f4f3;
        color: #007774;
        border-color: #99f6e4;
    }
    .spi-badge-soft-danger {
        background-color: #fef2f2;
        color: #dc2626;
        border: 1px solid #fecaca;
        font-weight: 600;
    }
</style>
@endpush

@section('content')
<section class="section">
    {{-- Tab Navigasi Atas --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="spi-nav-tabs">
            <a href="{{ route('audit-spi.index', ['tahun' => $selectedTahun]) }}" class="spi-nav-tab">
                <i class="bi bi-list-check"></i>
                <span>Temuan &amp; Tindak Lanjut</span>
            </a>
            <a href="{{ route('audit-spi.reports.index', ['tahun' => $selectedTahun]) }}" class="spi-nav-tab is-active">
                <i class="bi bi-shield-lock-fill text-danger"></i>
                <span>Laporan Lengkap Audit SPI</span>
                <span class="badge rounded-pill spi-badge-soft-danger" style="font-size: 0.68rem;">
                    {{ $totalTahunIni }}
                </span>
            </a>
        </div>

        @if ($canManage)
            <button type="button" class="btn btn-sm btn-success fw-semibold px-3"
                    data-bs-toggle="modal" data-bs-target="#modalUploadSpiReport">
                <i class="bi bi-file-earmark-arrow-up me-1"></i> Unggah Laporan Lengkap (PDF)
            </button>
        @endif
    </div>

    {{-- Banner Kerahasiaan --}}
    <div class="spi-confidential-bar d-flex align-items-center gap-2 mb-3">
        <i class="bi bi-shield-lock-fill fs-5 flex-shrink-0"></i>
        <div class="small">
            <strong>Dokumen Rahasia &amp; Terbatas:</strong> Halaman dan dokumen PDF Laporan Lengkap Audit SPI ini hanya dapat diakses oleh <strong>SPI</strong>, <strong>Direktur</strong>, dan <strong>Administrator</strong>.
            {{ $canManage ? 'Anda memiliki hak penuh untuk mengunggah, melihat preview, mengunduh, dan menghapus dokumen.' : 'Anda memiliki akses untuk melihat preview inline dan mengunduh dokumen laporan lengkap.' }}
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="spi-card mb-3">
        <div class="p-3">
            <form method="GET" action="{{ route('audit-spi.reports.index') }}" class="row g-2 align-items-end">
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-secondary mb-1">Tahun</label>
                    <select name="tahun" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach ($tahunList as $th)
                            <option value="{{ $th }}" {{ (int) $selectedTahun === (int) $th ? 'selected' : '' }}>
                                Tahun {{ $th }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Periode Laporan</label>
                    <select name="quarter" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Periode (Q1–Q4 &amp; Tahunan)</option>
                        @foreach ($quarters as $qk)
                            <option value="{{ $qk }}" {{ $selectedQuarter === $qk ? 'selected' : '' }}>
                                {{ $quarterLabels[$qk] ?? $qk }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-7">
                    <label class="form-label small fw-semibold text-secondary mb-1">Cari Judul / Ringkasan / Nama File</label>
                    <div class="d-flex gap-1">
                        <input type="text" name="q" value="{{ $searchQuery }}" class="form-control form-control-sm" placeholder="Kata kunci laporan lengkap...">
                        <button type="submit" class="btn btn-sm btn-primary px-3 flex-shrink-0">
                            <i class="bi bi-search"></i>
                        </button>
                        <a href="{{ route('audit-spi.reports.index') }}" class="btn btn-sm btn-reset-soft px-2 flex-shrink-0" title="Reset filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Tabel Daftar Laporan Lengkap Audit SPI --}}
    <div class="spi-card" style="overflow: hidden;">
        <div class="px-4 py-3 border-bottom bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <h6 class="mb-0 fw-bold" style="color: #0f172a; font-size: 0.95rem;">
                    Daftar Laporan Lengkap Audit SPI Tahun {{ $selectedTahun }}
                </h6>
                <span class="badge rounded-pill bg-light text-secondary border fw-semibold" style="font-size: 0.72rem;">
                    {{ $reports->count() }} Dokumen
                </span>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table spi-rep-table mb-0">
                <thead>
                    <tr>
                        <th class="text-center ps-3" style="width: 48px;">No</th>
                        <th style="width: 135px;">Periode</th>
                        <th style="min-width: 280px;">Judul Laporan &amp; Ringkasan Eksekutif</th>
                        <th style="width: 220px;">Berkas PDF</th>
                        <th style="width: 175px;">Diunggah Oleh</th>
                        <th class="text-center pe-3" style="width: 195px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reports as $idx => $rep)
                        <tr>
                            <td class="text-center text-muted ps-3 fw-semibold">{{ $idx + 1 }}</td>
                            <td class="text-nowrap">
                                <span class="spi-q-pill {{ $rep->quarter === 'Tahunan' ? 'is-tahunan' : '' }}">
                                    {{ $rep->quarter }} &middot; {{ $rep->tahun }}
                                </span>
                            </td>
                            <td>
                                <div class="fw-bold text-dark" style="font-size: 0.91rem; line-height: 1.35;">{{ $rep->judul_laporan }}</div>
                                @if ($rep->ringkasan)
                                    <div class="small text-secondary mt-1" style="line-height: 1.45;">
                                        {{ $rep->ringkasan }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-file-earmark-pdf-fill text-danger fs-5 flex-shrink-0"></i>
                                    <div class="overflow-hidden">
                                        <div class="small fw-semibold text-dark text-truncate" style="max-width: 180px;" title="{{ $rep->file_name }}">
                                            {{ $rep->file_name }}
                                        </div>
                                        <div class="text-muted" style="font-size: 0.72rem;">
                                            {{ $rep->formattedSize() }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="small fw-semibold text-dark">{{ $rep->uploader?->name ?? 'SPI' }}</div>
                                <div class="text-muted" style="font-size: 0.72rem; font-variant-numeric: tabular-nums;">
                                    {{ $rep->created_at?->format('d/m/Y H:i') ?? '-' }}
                                </div>
                            </td>
                            <td class="text-center pe-3 text-nowrap">
                                <div class="d-inline-flex gap-1">
                                    <button type="button"
                                            class="btn btn-sm btn-primary py-1 px-2 fw-semibold js-preview-spi-report"
                                            data-title="{{ $rep->judul_laporan }}"
                                            data-meta="{{ $rep->quarterLabel() }} {{ $rep->tahun }} · {{ $rep->file_name }} ({{ $rep->formattedSize() }})"
                                            data-url="{{ route('audit-spi.reports.file', $rep) }}"
                                            data-download="{{ route('audit-spi.reports.file', ['report' => $rep->id, 'download' => 1]) }}"
                                            title="Preview Inline PDF">
                                        <i class="bi bi-eye me-1"></i>Preview
                                    </button>
                                    <a href="{{ route('audit-spi.reports.file', ['report' => $rep->id, 'download' => 1]) }}"
                                       class="btn btn-sm btn-outline-secondary py-1 px-2" title="Unduh PDF">
                                        <i class="bi bi-download"></i>
                                    </a>
                                    @if ($canManage)
                                        <form action="{{ route('audit-spi.reports.destroy', $rep) }}" method="POST" class="d-inline"
                                              data-confirm="Hapus Laporan Lengkap Audit SPI ini secara permanen?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" title="Hapus Laporan">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <div class="d-flex flex-column align-items-center justify-content-center py-2">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center mb-3"
                                         style="width: 56px; height: 56px; background: #fef2f2; color: #dc2626;">
                                        <i class="bi bi-file-earmark-lock2 fs-4"></i>
                                    </div>
                                    <div class="fw-semibold text-dark mb-1">Belum ada Laporan Lengkap Audit SPI pada periode ini</div>
                                    <p class="text-muted small mb-0">
                                        {{ $canManage ? 'Klik "Unggah Laporan Lengkap (PDF)" untuk menyimpan dokumen hasil audit lengkap (maks. 20 MB) secara rahasia.' : 'Belum terdapat dokumen laporan lengkap yang diunggah oleh SPI.' }}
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

{{-- Modal Upload Laporan Lengkap (Khusus SPI & Administrator) --}}
@if ($canManage)
    <div class="modal fade" id="modalUploadSpiReport" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form action="{{ route('audit-spi.reports.store') }}" method="POST" enctype="multipart/form-data"
                  class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
                @csrf
                <div class="modal-header bg-white border-bottom py-3 px-4">
                    <div>
                        <h5 class="modal-title fw-bold mb-0" style="font-size: 1.02rem; color: #0f172a;">
                            Unggah Laporan Lengkap Audit SPI (Rahasia)
                        </h5>
                        <div class="small text-muted">Dokumen PDF tersimpan privat dan hanya dapat dibuka oleh SPI, Direktur, dan Administrator.</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-dark">Tahun <span class="text-danger">*</span></label>
                            <input type="number" name="tahun" class="form-control form-control-sm"
                                   value="{{ $selectedTahun }}" min="2020" max="2100" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold text-dark">Periode Laporan <span class="text-danger">*</span></label>
                            <select name="quarter" class="form-select form-select-sm" required>
                                @foreach ($quarters as $qk)
                                    <option value="{{ $qk }}" {{ ($selectedQuarter ?: 'Q' . (int) ceil(now()->month / 3)) === $qk ? 'selected' : '' }}>
                                        {{ $quarterLabels[$qk] ?? $qk }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark">Judul Laporan Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="judul_laporan" maxlength="255" class="form-control form-control-sm"
                                   placeholder="Contoh: Laporan Lengkap Hasil Audit Internal Operasional & Keuangan Triwulan IV 2026" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark">Ringkasan Eksekutif (Opsional)</label>
                            <textarea name="ringkasan" rows="3" class="form-control form-control-sm"
                                      placeholder="Poin sorotan utama hasil audit untuk Direktur..."></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark">File PDF Laporan Lengkap <span class="text-danger">*</span></label>
                            <input type="file" name="file_laporan" class="form-control form-control-sm" accept="application/pdf,.pdf" required>
                            <div class="form-text small">Khusus format PDF, ukuran maksimal 20 MB (mendukung laporan lengkap 10–35+ halaman).</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top py-2 px-4">
                    <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-success fw-semibold px-4">
                        <i class="bi bi-upload me-1"></i> Unggah Laporan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif

{{-- Modal Preview Inline PDF Laporan Lengkap --}}
<div class="modal fade" id="modalPreviewSpiReport" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
            <div class="modal-header bg-white border-bottom py-2 px-4">
                <div class="overflow-hidden">
                    <h6 class="modal-title fw-bold mb-0 text-truncate" id="previewSpiReportTitle">Preview Laporan Lengkap</h6>
                    <div class="small text-muted text-truncate" id="previewSpiReportMeta"></div>
                </div>
                <div class="d-flex align-items-center gap-2 ms-3 flex-shrink-0">
                    <a href="#" target="_blank" id="previewSpiReportNewTab" class="btn btn-sm btn-outline-primary py-1 px-2">
                        <i class="bi bi-box-arrow-up-right me-1"></i>Tab Baru
                    </a>
                    <a href="#" id="previewSpiReportDownload" class="btn btn-sm btn-success py-1 px-2">
                        <i class="bi bi-download me-1"></i>Unduh
                    </a>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
            </div>
            <div class="modal-body p-0" style="height: 78vh; background: #334155;">
                <iframe id="previewSpiReportFrame" src="about:blank" style="width: 100%; height: 100%; border: 0;" title="Preview PDF Laporan Lengkap Audit SPI"></iframe>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const previewModalEl = document.getElementById('modalPreviewSpiReport');
    const previewFrame = document.getElementById('previewSpiReportFrame');

    document.querySelectorAll('.js-preview-spi-report').forEach(btn => {
        btn.addEventListener('click', function () {
            const url = this.dataset.url || '';
            const dl = this.dataset.download || url;
            document.getElementById('previewSpiReportTitle').textContent = this.dataset.title || 'Preview Laporan Lengkap';
            document.getElementById('previewSpiReportMeta').textContent = this.dataset.meta || '';
            document.getElementById('previewSpiReportNewTab').href = url;
            document.getElementById('previewSpiReportDownload').href = dl;
            if (previewFrame) previewFrame.src = url;
            bootstrap.Modal.getOrCreateInstance(previewModalEl).show();
        });
    });

    if (previewModalEl && previewFrame) {
        previewModalEl.addEventListener('hidden.bs.modal', function () {
            previewFrame.src = 'about:blank';
        });
    }
});
</script>
@endpush
