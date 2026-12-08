@extends('layouts.app')

@section('title', 'Budaya Keselamatan Pasien')
@section('subtitle', 'Analisis tren tahunan, drill-down sub-indikator, dan evaluasi Renstra Budaya Keselamatan')

@push('css')
<style>
    .bk-panel {
        background: #ffffff;
        border: 0;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
    }
    .bk-toolbar {
        padding: 1rem 1.25rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }
    .bk-preset-group {
        display: inline-flex;
        background: #f1f5f9;
        padding: 3px;
        border-radius: 8px;
        gap: 2px;
    }
    .bk-preset-group .btn {
        border: 0 !important;
        border-radius: 6px !important;
        font-size: 0.8rem;
        font-weight: 600;
        padding: 0.3rem 0.75rem;
        color: #475569;
        background: transparent;
        box-shadow: none !important;
    }
    .bk-preset-group .btn.is-active {
        background: #007774 !important;
        color: #ffffff !important;
    }
    .bk-custom-btn {
        font-size: 0.8rem;
        font-weight: 600;
        padding: 0.35rem 0.75rem;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
    }
    .bk-custom-btn.is-active {
        background: #007774;
        border-color: #007774;
        color: #ffffff;
    }
    .bk-avg-card {
        background: #ffffff;
        border: 0;
        border-radius: 12px;
        padding: 1rem 1.2rem;
        height: 100%;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
    }
    .bk-dim-tab {
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #334155;
        border-radius: 8px;
        padding: 0.45rem 0.85rem;
        font-size: 0.82rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .bk-dim-tab:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }
    .bk-dim-tab.is-active {
        background: #007774;
        border-color: #007774;
        color: #ffffff;
    }
    .bk-score-badge {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 6px;
        font-weight: 700;
        font-size: 0.82rem;
        font-variant-numeric: tabular-nums;
    }
    .bk-score-low  { background: #fef2f2; color: #b91c1c; }
    .bk-score-mid  { background: #fefce8; color: #a16207; }
    .bk-score-high { background: #ecfdf5; color: #047857; }
</style>
@endpush

@section('content')
@php
    $allYears = $initialData['all_years'] ?? [];
    $activeYears = $initialData['years'] ?? [];
@endphp

<section class="section">
    {{-- Filter Bar & Actions --}}
    <div class="bk-panel mb-4">
        <div class="bk-toolbar">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="bk-preset-group" role="group" aria-label="Preset Rentang Tahun">
                    <button type="button" class="btn {{ $activePreset === '3y' ? 'is-active' : '' }} js-bk-preset" data-preset="3y">3 Tahun Terakhir</button>
                    <button type="button" class="btn {{ $activePreset === '5y' ? 'is-active' : '' }} js-bk-preset" data-preset="5y">5 Tahun Terakhir</button>
                    <button type="button" class="btn {{ $activePreset === 'all' ? 'is-active' : '' }} js-bk-preset" data-preset="all">Semua Tahun</button>
                </div>

                <div class="dropdown">
                    <button class="btn btn-sm bk-custom-btn {{ $activePreset === 'custom' ? 'is-active' : '' }} dropdown-toggle d-inline-flex align-items-center gap-1"
                            type="button" id="bkCustomYearBtn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                        <i class="bi bi-calendar3"></i>
                        <span id="bkCustomYearLabel">Pilih Tahun</span>
                    </button>
                    <div class="dropdown-menu p-3 shadow-lg border-0" aria-labelledby="bkCustomYearBtn" style="min-width: 220px; border-radius: 10px; z-index: 1050;">
                        <div class="fw-bold small text-dark mb-2 pb-2 border-bottom">Pilih Tahun Survei (Renstra)</div>
                        @forelse ($allYears as $yr)
                            <div class="form-check mb-1">
                                <input class="form-check-input js-bk-year-cb" type="checkbox"
                                       value="{{ $yr }}" id="bkYr_{{ $yr }}"
                                       {{ in_array($yr, $activeYears, true) ? 'checked' : '' }} style="cursor: pointer;">
                                <label class="form-check-label small fw-semibold text-dark" for="bkYr_{{ $yr }}" style="cursor: pointer;">
                                    Tahun {{ $yr }}
                                </label>
                            </div>
                        @empty
                            <div class="small text-muted">Belum ada data survei.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <button type="button" id="btnBkExportPdf" class="btn btn-sm btn-danger px-3">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF (Renstra)
                </button>
                @if ($isAdmin)
                    <button type="button" class="btn btn-sm btn-outline-primary fw-semibold px-3"
                            data-bs-toggle="modal" data-bs-target="#modalMasterSubIndikator">
                        <i class="bi bi-sliders me-1"></i> Kelola Sub-Indikator
                    </button>
                    <a href="{{ route('budaya-keselamatan.create') }}" class="btn btn-sm btn-success fw-semibold px-3">
                        <i class="bi bi-plus-lg me-1"></i> Input Survei Tahunan
                    </a>
                @endif
            </div>
        </div>
    </div>

    <div id="bkContentWrap" style="transition: opacity 0.15s ease;">
        {{-- Empty State --}}
        <div id="bkEmptyState" class="bk-panel p-5 text-center {{ !empty($activeYears) ? 'd-none' : '' }}">
            <div class="d-flex flex-column align-items-center justify-content-center py-2">
                <div class="rounded-circle d-flex align-items-center justify-content-center mb-3"
                     style="width: 56px; height: 56px; background: #f1f5f9; color: #64748b;">
                    <i class="bi bi-people fs-4"></i>
                </div>
                <div class="fw-semibold text-dark mb-1">Belum ada data survei Budaya Keselamatan</div>
                <p class="text-muted small mb-3">Silakan pilih minimal satu tahun atau tambahkan data survei tahunan baru.</p>
                @if ($isAdmin)
                    <a href="{{ route('budaya-keselamatan.create') }}" class="btn btn-sm btn-success fw-semibold px-3">
                        <i class="bi bi-plus-lg me-1"></i> Input Survei Tahunan
                    </a>
                @endif
            </div>
        </div>

        <div id="bkMainSections" class="{{ empty($activeYears) ? 'd-none' : '' }}">
            {{-- Ringkasan Rata-rata per Tahun Terpilih --}}
            <div class="row g-3 mb-4" id="bkAverageCards"></div>

            {{-- Grafik Tren 5 Dimensi --}}
            <div class="bk-panel mb-4">
                <div class="px-4 py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h6 class="mb-0 fw-bold" style="color: #25396f;">Perbandingan Skor 5 Dimensi Budaya Keselamatan (%)</h6>
                        <div class="small text-muted">Klik batang grafik pada salah satu dimensi untuk membuka rincian sub-indikator di bawah.</div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-3 small fw-semibold text-secondary" id="bkChartLegend"></div>
                </div>
                <div class="p-4" style="height: 320px; position: relative;">
                    <canvas id="bkMainChart" style="cursor: pointer;"></canvas>
                </div>
            </div>

            {{-- Panel Drill-Down Sub-Indikator --}}
            <div class="bk-panel mb-4" id="bkDrilldownCard">
                <div class="px-4 py-3 border-bottom">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h6 class="mb-0 fw-bold" style="color: #25396f;">Drill-Down Sub-Indikator per Dimensi</h6>
                            <div class="small text-muted" id="bkDrilldownDesc">Pilih dimensi untuk melihat rincian sub-indikator dan fokus perbaikan.</div>
                        </div>
                        <span class="badge bg-light text-secondary border" style="font-size: 0.74rem;">
                            Skor &lt; 60% ditandai sebagai Fokus Perbaikan
                        </span>
                    </div>
                    <div class="d-flex flex-wrap gap-2" id="bkDimensiTabs"></div>
                </div>

                <div class="p-4">
                    <div class="row g-4 align-items-center">
                        <div class="col-12 col-lg-5">
                            <div style="height: 240px; position: relative;">
                                <canvas id="bkSubChart"></canvas>
                            </div>
                        </div>
                        <div class="col-12 col-lg-7">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0" id="bkSubTable">
                                    <thead class="table-light">
                                        <tr id="bkSubTableHead"></tr>
                                    </thead>
                                    <tbody id="bkSubTableBody"></tbody>
                                </table>
                            </div>
                            <div id="bkNaNote" class="small text-muted mt-2 d-none" style="font-size: 0.76rem;"></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Daftar Riwayat Survei Tahunan & Program Tindak Lanjut --}}
            <div class="bk-panel">
                <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold" style="color: #25396f;">Riwayat Survei Tahunan &amp; Program Tindak Lanjut</h6>
                    <span class="small text-muted">Survei dilaksanakan 1 kali per tahun</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="px-4" style="width: 90px;">Tahun</th>
                                <th style="width: 170px;">Pelaksanaan</th>
                                <th class="text-center" style="width: 110px;">Responden</th>
                                <th>Catatan &amp; Program Tindak Lanjut</th>
                                @if ($isAdmin)
                                    <th class="text-center px-4" style="width: 130px;">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($surveiList as $s)
                                <tr>
                                    <td class="px-4 fw-bold text-dark">
                                        {{ $s->tahun }}
                                        @if ($s->versi_kuesioner)
                                            <div><span class="badge bg-light text-secondary border mt-1" style="font-size: 0.68rem;">{{ $s->versi_kuesioner }}</span></div>
                                        @endif
                                    </td>
                                    <td class="text-muted small">{{ $s->bulan_pelaksanaan ?: '-' }}</td>
                                    <td class="text-center fw-semibold">{{ $s->jumlah_responden ? number_format($s->jumlah_responden, 0, ',', '.') : '-' }}</td>
                                    <td class="small text-dark" style="line-height: 1.55;">{{ $s->catatan_tindak_lanjut ?: '-' }}</td>
                                    @if ($isAdmin)
                                        <td class="text-center px-4 text-nowrap">
                                            <a href="{{ route('budaya-keselamatan.edit', $s) }}" class="btn btn-sm btn-warning text-white py-1 px-2" title="Edit Survei {{ $s->tahun }}">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                            <form action="{{ route('budaya-keselamatan.destroy', $s) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('Hapus seluruh data survei Budaya Keselamatan Tahun {{ $s->tahun }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger py-1 px-2" title="Hapus Survei {{ $s->tahun }}">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $isAdmin ? 5 : 4 }}" class="text-center text-muted py-4">Belum ada data survei tahunan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Hidden Form Export PDF Renstra --}}
    <form id="bkExportPdfForm" method="POST" action="{{ route('budaya-keselamatan.export.pdf') }}" target="_blank" class="d-none">
        @csrf
        <input type="hidden" name="years" id="bkPdfYears">
        <input type="hidden" name="preset" id="bkPdfPreset">
        <input type="hidden" name="chart_image" id="bkPdfChartImage">
    </form>

    @if ($isAdmin)
        {{-- Modal Master Sub-Indikator Budaya Keselamatan (Persiapan AHRQ 2.0) --}}
        <div class="modal fade" id="modalMasterSubIndikator" tabindex="-1" aria-labelledby="modalMasterSubIndikatorLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
                    <div class="modal-header bg-white border-bottom py-3 px-4">
                        <div>
                            <h5 class="modal-title fw-bold mb-0" id="modalMasterSubIndikatorLabel" style="font-size: 1.02rem; color: #0f172a;">
                                Kelola Master Sub-Indikator Budaya Keselamatan
                            </h5>
                            <div class="text-muted small">
                                Tambah, ubah nama, atau aktif/nonaktifkan sub-indikator per dimensi (mendukung penyesuaian instrumen AHRQ 2.0 tanpa menghapus data historis).
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body p-4">
                        {{-- Form Tambah Sub-Indikator Baru --}}
                        <form action="{{ route('budaya-keselamatan.sub-indikator.store') }}" method="POST"
                              class="p-3 rounded border mb-4" style="background: #f8fafc; border-color: #cbd5e1 !important;">
                            @csrf
                            <div class="fw-bold small text-dark mb-2">
                                <i class="bi bi-plus-circle text-success me-1"></i> Tambah Sub-Indikator Baru
                            </div>
                            <div class="row g-2 align-items-end">
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold text-secondary mb-1">Dimensi <span class="text-danger">*</span></label>
                                    <select name="dimensi_id" class="form-select form-select-sm" required>
                                        <option value="">-- Pilih Dimensi --</option>
                                        @foreach (($masterDimensiList ?? collect()) as $md)
                                            <option value="{{ $md->id }}">{{ $md->kode }} — {{ $md->nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label small fw-semibold text-secondary mb-1">Nama Sub-Indikator <span class="text-danger">*</span></label>
                                    <input type="text" name="nama" class="form-control form-control-sm" maxlength="200"
                                           placeholder="Contoh: Keterbukaan Komunikasi & Umpan Balik" required>
                                </div>
                                <div class="col-md-1">
                                    <label class="form-label small fw-semibold text-secondary mb-1">Urutan</label>
                                    <input type="number" name="urutan" class="form-control form-control-sm" min="0" max="999" placeholder="Auto">
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-sm btn-success w-100 fw-semibold">
                                        <i class="bi bi-plus-lg me-1"></i> Tambah
                                    </button>
                                </div>
                            </div>
                        </form>

                        {{-- Daftar Sub-Indikator per Dimensi --}}
                        @foreach (($masterDimensiList ?? collect()) as $md)
                            <div class="card border mb-3" style="border-radius: 10px; overflow: hidden;">
                                <div class="card-header bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                                    <span class="fw-bold small" style="color: #25396f;">
                                        {{ $md->kode }} &middot; {{ $md->nama }}
                                    </span>
                                    <span class="badge bg-white text-secondary border" style="font-size: 0.72rem;">
                                        {{ $md->subIndikator->where('is_aktif', true)->count() }} aktif / {{ $md->subIndikator->count() }} total
                                    </span>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-sm align-middle mb-0" style="font-size: 0.84rem;">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="px-3" style="width: 100px;">Kode</th>
                                                <th>Nama Sub-Indikator</th>
                                                <th class="text-center" style="width: 85px;">Urutan</th>
                                                <th class="text-center" style="width: 95px;">Status</th>
                                                <th class="text-end px-3" style="width: 210px;">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($md->subIndikator as $sub)
                                                @php $editFormId = 'formEditSub_' . $sub->id; @endphp
                                                <tr class="{{ $sub->is_aktif ? '' : 'table-light text-muted' }}">
                                                    <td class="px-3 fw-semibold">
                                                        {{ $sub->kode }}
                                                        <form id="{{ $editFormId }}" action="{{ route('budaya-keselamatan.sub-indikator.update', $sub) }}" method="POST" class="d-none">
                                                            @csrf
                                                            @method('PUT')
                                                        </form>
                                                    </td>
                                                    <td>
                                                        <input type="text" name="nama" value="{{ $sub->nama }}" maxlength="200" required
                                                               form="{{ $editFormId }}"
                                                               class="form-control form-control-sm {{ $sub->is_aktif ? '' : 'text-muted' }}">
                                                    </td>
                                                    <td class="text-center">
                                                        <input type="number" name="urutan" value="{{ $sub->urutan }}" min="0" max="999"
                                                               form="{{ $editFormId }}"
                                                               class="form-control form-control-sm text-center">
                                                    </td>
                                                    <td class="text-center">
                                                        @if ($sub->is_aktif)
                                                            <span class="badge rounded-pill" style="background: #dcfce7; color: #166534;">Aktif</span>
                                                        @else
                                                            <span class="badge rounded-pill" style="background: #f1f5f9; color: #64748b;">Nonaktif</span>
                                                        @endif
                                                    </td>
                                                    <td class="text-end px-3 text-nowrap">
                                                        <button type="submit" form="{{ $editFormId }}" class="btn btn-sm btn-outline-primary py-0 px-2" title="Simpan perubahan nama/urutan">
                                                            <i class="bi bi-save me-1"></i> Simpan
                                                        </button>
                                                        <form action="{{ route('budaya-keselamatan.sub-indikator.toggle', $sub) }}" method="POST" class="d-inline">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit"
                                                                    class="btn btn-sm {{ $sub->is_aktif ? 'btn-outline-danger' : 'btn-outline-success' }} py-0 px-2"
                                                                    title="{{ $sub->is_aktif ? 'Nonaktifkan sub-indikator' : 'Aktifkan kembali sub-indikator' }}">
                                                                {{ $sub->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                                            </button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="5" class="text-center text-muted py-3 small">Belum ada sub-indikator pada dimensi ini.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="modal-footer bg-light border-top py-2 px-4">
                        <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</section>
@endsection

@push('js')
@if ($isAdmin && session('open_sub_modal'))
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('modalMasterSubIndikator');
    if (modalEl && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
});
</script>
@endif
<script src="{{ asset('js/chart.umd.min.js') }}"></script>
<script>
    window.BudayaConfig = {
        dataUrl: @json(route('budaya-keselamatan.data')),
        initialData: @json($initialData),
        activePreset: @json($activePreset),
        focusDimensiId: @json($focusDimensiId),
    };
</script>
<script src="{{ asset('js/budaya-keselamatan.js') }}?v={{ file_exists(public_path('js/budaya-keselamatan.js')) ? filemtime(public_path('js/budaya-keselamatan.js')) : time() }}"></script>
@endpush
