@extends('layouts.app')

@section('title', 'Kelola Indikator & SPM Periode ' . $periode->tahun)
@section('subtitle', 'Atur indikator mutu dan SPM yang aktif untuk periode ' . $periode->nama_periode . ' tanpa mengubah histori tahun sebelumnya.')

@push('css')
<style>
    .kelola-tab-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        margin-bottom: 1rem;
    }
    .kelola-tab-link {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 0.55rem 1.05rem;
        border-radius: 8px;
        font-size: 0.88rem;
        font-weight: 600;
        text-decoration: none !important;
        background: #ffffff;
        color: #475569;
        border: 1px solid #cbd5e1;
        transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }
    .kelola-tab-link:hover {
        background: #f1f5f9;
        color: #0f172a;
        border-color: #94a3b8;
    }
    .kelola-tab-link.is-active {
        background: #007774;
        color: #ffffff;
        border-color: #007774;
    }
    .kelola-tab-link .kelola-tab-count {
        font-size: 0.74rem;
        font-weight: 700;
        padding: 0.15rem 0.5rem;
        border-radius: 999px;
        background: #f1f5f9;
        color: #334155;
    }
    .kelola-tab-link.is-active .kelola-tab-count {
        background: rgba(255, 255, 255, 0.22);
        color: #ffffff;
    }
    .kelola-main-card .card-body {
        padding-top: 1.25rem !important;
    }
    #tblKelolaInd thead th,
    #tblKelolaSpm thead th {
        white-space: nowrap !important;
        vertical-align: middle;
    }
</style>
@endpush

@section('content')
    <section class="section">
        {{-- Top Action & Summary Bar --}}
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <a href="{{ route('periode-mutu.index') }}" class="btn btn-link text-decoration-none px-0 text-muted fw-medium">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Manajemen Periode
            </a>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge {{ $periode->status === 'aktif' ? 'bg-success' : 'text-white' }} px-3 py-2 fw-semibold"
                      style="{{ $periode->status === 'aktif' ? '' : 'background-color: #dc2626;' }}">
                    Periode {{ $periode->tahun }}: {{ $periode->status === 'aktif' ? 'Aktif' : 'Non-Aktif' }}
                </span>
                <span class="badge bg-primary px-3 py-2">
                    {{ $indikatorAktifCount }} / {{ $indikators->count() }} Indikator Aktif
                </span>
                <span class="badge bg-info text-dark px-3 py-2">
                    {{ $spmAktifCount }} / {{ $spms->count() }} SPM Aktif
                </span>
            </div>
        </div>

        {{-- Bulk Carry-Over Card (terbuka otomatis jika periode kosong; terlipat default jika sudah ada data) --}}
        @if ($otherPeriodes->isNotEmpty())
            @php
                $isPeriodeKosong = ($indikatorAktifCount === 0 && $spmAktifCount === 0);
                $copyConfirmMsg = $isPeriodeKosong
                    ? "Salin seluruh indikator/SPM aktif dari periode sumber ke {$periode->nama_periode} ({$periode->tahun})?"
                    : "PERHATIAN: {$periode->nama_periode} ({$periode->tahun}) sudah memiliki {$indikatorAktifCount} Indikator Mutu dan {$spmAktifCount} SPM aktif. Aksi ini akan MENAMBAHKAN item aktif dari periode sumber ke daftar yang sudah ada saat ini. Yakin ingin melanjutkan?";
            @endphp
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body py-3">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div>
                            <h6 class="fw-bold mb-0">Salin dari Periode Sebelumnya (Bulk Carry-Over)</h6>
                            @if (!$isPeriodeKosong)
                                <div class="text-muted small mt-1">
                                    Periode {{ $periode->tahun }} sudah memiliki data terdaftar. Gunakan hanya jika perlu menambahkan item dari periode lain.
                                </div>
                            @endif
                        </div>

                        @if (!$isPeriodeKosong)
                            <button type="button"
                                class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1"
                                data-bs-toggle="collapse"
                                data-bs-target="#collapseBulkCopy"
                                aria-expanded="false"
                                aria-controls="collapseBulkCopy">
                                <i class="bi bi-copy"></i>
                                <span>Salin dari Periode Sebelumnya</span>
                            </button>
                        @endif
                    </div>

                    <div class="collapse {{ $isPeriodeKosong ? 'show' : '' }}" id="collapseBulkCopy">
                        <div class="pt-3 mt-3 border-top d-flex flex-wrap align-items-center justify-content-between gap-3">
                            <p class="text-muted small mb-0" style="max-width: 560px;">
                                Salin daftar Indikator Mutu dan/atau SPM aktif dari periode sumber ke
                                <strong>{{ $periode->nama_periode }} ({{ $periode->tahun }})</strong>.
                                Data dan histori periode sumber tidak akan berubah.
                            </p>

                            <form action="{{ route('periode-mutu.copy-indikator', $periode->id) }}" method="POST"
                                class="d-flex flex-wrap align-items-center gap-3"
                                data-confirm="{{ $copyConfirmMsg }}"
                                data-confirm-title="Konfirmasi Salin Massal"
                                data-confirm-ok="Ya, Salin Sekarang">
                                @csrf
                                <input type="hidden" name="target_periode_id" value="{{ $periode->id }}">

                                <div>
                                    <select name="source_periode_id" class="form-select form-select-sm" style="min-width: 220px;" required>
                                        @foreach ($otherPeriodes as $src)
                                            <option value="{{ $src->id }}">
                                                {{ $src->nama_periode }} ({{ $src->tahun }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" name="include_indikator" value="1" id="copyIndikator" checked>
                                    <label class="form-check-label small fw-medium" for="copyIndikator">Indikator Mutu</label>
                                </div>

                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" name="include_spm" value="1" id="copySpm" checked>
                                    <label class="form-check-label small fw-medium" for="copySpm">SPM</label>
                                </div>

                                <button type="submit" class="btn btn-primary btn-sm px-3">
                                    <i class="bi bi-copy me-1"></i> Salin Sekarang
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Navigasi Tab Terpisah: Indikator Mutu & SPM (bebas overlap .card-header-tabs Mazer) --}}
        <div class="kelola-tab-bar" role="tablist">
            <a class="kelola-tab-link {{ $activeTab === 'indikator' ? 'is-active' : '' }}"
                href="{{ route('periode-mutu.kelola-indikator', ['id' => $periode->id, 'tab' => 'indikator']) }}">
                <i class="bi bi-clipboard2-check"></i>
                <span>Indikator Mutu</span>
                <span class="kelola-tab-count">{{ $indikatorAktifCount }}/{{ $indikators->count() }}</span>
            </a>
            <a class="kelola-tab-link {{ $activeTab === 'spm' ? 'is-active' : '' }}"
                href="{{ route('periode-mutu.kelola-indikator', ['id' => $periode->id, 'tab' => 'spm']) }}">
                <i class="bi bi-list-check"></i>
                <span>SPM</span>
                <span class="kelola-tab-count">{{ $spmAktifCount }}/{{ $spms->count() }}</span>
            </a>
        </div>

        {{-- Card Daftar Checklist --}}
        <div class="card border-0 shadow-sm kelola-main-card">
            <div class="card-body">
                @if ($activeTab === 'indikator')
                    {{-- Filter Controls Indikator Mutu --}}
                    <div class="row g-2 align-items-end mb-3">
                        <div class="col-md-3">
                            <label class="form-label small text-muted mb-1">Filter Unit</label>
                            <select id="filterUnitInd" class="form-select form-select-sm">
                                <option value="">-- Semua Unit --</option>
                                @foreach ($units as $u)
                                    <option value="{{ $u->id }}">{{ $u->nama_unit }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted mb-1">Filter Kategori</label>
                            <select id="filterKategoriInd" class="form-select form-select-sm">
                                <option value="">-- Semua Kategori --</option>
                                @foreach ($kategoriList as $kat)
                                    <option value="{{ strtolower($kat) }}">{{ $kat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted mb-1">Cari Nama Indikator</label>
                            <input type="text" id="filterSearchInd" class="form-control form-control-sm" placeholder="Ketik kata kunci...">
                        </div>
                        <div class="col-md-3 d-flex gap-1 justify-content-md-end">
                            <button type="button" class="btn btn-outline-primary btn-sm" id="btnCheckVisibleInd">
                                Centang Terfilter
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="btnUncheckVisibleInd">
                                Lepas Terfilter
                            </button>
                        </div>
                    </div>

                    <form action="{{ route('periode-mutu.sync-indikator', $periode->id) }}" method="POST" id="formSyncInd">
                        @csrf
                        <input type="hidden" name="target_type" value="indikator">

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small text-muted">
                                Total dipilih untuk periode {{ $periode->tahun }}:
                                <strong id="selectedCountInd">{{ $indikatorAktifCount }}</strong> dari {{ $indikators->count() }} indikator
                            </span>
                            <button type="submit" class="btn btn-success btn-sm px-3">
                                <i class="bi bi-save me-1"></i> Simpan Aktivasi Indikator Mutu
                            </button>
                        </div>

                        <div class="table-responsive" style="max-height: 540px; overflow-y: auto;">
                            <table class="table table-sm table-hover align-middle mb-0" id="tblKelolaInd">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th class="text-center" style="width: 44px;">
                                            <input type="checkbox" class="form-check-input" id="masterCheckInd" title="Pilih semua yang tampil">
                                        </th>
                                        <th style="min-width: 320px;">NAMA INDIKATOR</th>
                                        <th class="text-nowrap">UNIT</th>
                                        <th class="text-nowrap">KATEGORI</th>
                                        <th class="text-center text-nowrap">TARGET</th>
                                        <th class="text-center text-nowrap" style="min-width: 130px;">STATUS DI {{ $periode->tahun }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($indikators as $ind)
                                        @php
                                            $isChecked = $ind->status_di_periode === 'aktif';
                                            $isAbsolutRow = \App\Models\tbl_indikator::isAbsolutRow($ind);
                                            $targetText = \App\Models\tbl_indikator::formatTargetRow($ind);
                                        @endphp
                                        <tr class="row-item-ind"
                                            data-unit="{{ $ind->unit_id }}"
                                            data-kategori="{{ strtolower($ind->kategori_indikator ?? '') }}"
                                            data-search="{{ strtolower($ind->nama_indikator . ' ' . ($ind->nama_unit ?? '')) }}">
                                            <td class="text-center">
                                                <input type="checkbox"
                                                    class="form-check-input item-check-ind"
                                                    name="selected_ids[]"
                                                    value="{{ $ind->id }}"
                                                    {{ $isChecked ? 'checked' : '' }}>
                                            </td>
                                            <td>
                                                <div class="fw-medium">{{ $ind->nama_indikator }}</div>
                                                @if ($ind->root_indikator_id)
                                                    <div class="d-inline-flex align-items-center gap-1 mt-1 text-muted"
                                                        title="Versi diperbarui (histori periode sebelumnya tetap utuh)"
                                                        style="font-size: 0.72rem;">
                                                        <i class="bi bi-arrow-return-right" style="font-size: 0.68rem;"></i>
                                                        <span>Versi diperbarui</span>
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="small">{{ $ind->nama_unit ?? '-' }}</td>
                                            <td class="small">{{ $ind->kategori_indikator ?? '-' }}</td>
                                            <td class="text-center small text-nowrap">
                                                <div class="fw-semibold">{{ $targetText }}</div>
                                                <div>
                                                    <span class="badge" style="background: {{ $isAbsolutRow ? '#f1f5f9' : '#f8fafc' }}; color: {{ $isAbsolutRow ? '#334155' : '#64748b' }}; border: 1px solid #cbd5e1; font-weight: 500; font-size: 0.66rem; padding: 0.12rem 0.4rem;">
                                                        {{ $isAbsolutRow ? 'Absolut' : '%' }}
                                                    </span>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                @if ($ind->status_di_periode === 'aktif')
                                                    <span class="badge bg-success">Aktif</span>
                                                @elseif ($ind->status_di_periode === 'non-aktif')
                                                    <span class="badge bg-danger">Non-Aktif</span>
                                                @else
                                                    <span class="badge bg-light text-muted border">Belum Terdaftar</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-4">Belum ada data master indikator.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </form>
                @else
                    {{-- Filter Controls SPM --}}
                    <div class="row g-2 align-items-end mb-3">
                        <div class="col-md-4">
                            <label class="form-label small text-muted mb-1">Filter Unit</label>
                            <select id="filterUnitSpm" class="form-select form-select-sm">
                                <option value="">-- Semua Unit --</option>
                                @foreach ($units as $u)
                                    <option value="{{ $u->id }}">{{ $u->nama_unit }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small text-muted mb-1">Cari Nama SPM</label>
                            <input type="text" id="filterSearchSpm" class="form-control form-control-sm" placeholder="Ketik kata kunci...">
                        </div>
                        <div class="col-md-4 d-flex gap-1 justify-content-md-end">
                            <button type="button" class="btn btn-outline-primary btn-sm" id="btnCheckVisibleSpm">
                                Centang Terfilter
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="btnUncheckVisibleSpm">
                                Lepas Terfilter
                            </button>
                        </div>
                    </div>

                    <form action="{{ route('periode-mutu.sync-indikator', $periode->id) }}" method="POST" id="formSyncSpm">
                        @csrf
                        <input type="hidden" name="target_type" value="spm">

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small text-muted">
                                Total dipilih untuk periode {{ $periode->tahun }}:
                                <strong id="selectedCountSpm">{{ $spmAktifCount }}</strong> dari {{ $spms->count() }} SPM
                            </span>
                            <button type="submit" class="btn btn-success btn-sm px-3">
                                <i class="bi bi-save me-1"></i> Simpan Aktivasi SPM
                            </button>
                        </div>

                        <div class="table-responsive" style="max-height: 540px; overflow-y: auto;">
                            <table class="table table-sm table-hover align-middle mb-0" id="tblKelolaSpm">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th class="text-center" style="width: 44px;">
                                            <input type="checkbox" class="form-check-input" id="masterCheckSpm" title="Pilih semua yang tampil">
                                        </th>
                                        <th style="min-width: 340px;">NAMA SPM</th>
                                        <th class="text-nowrap">UNIT</th>
                                        <th class="text-center text-nowrap">TARGET</th>
                                        <th class="text-center text-nowrap" style="min-width: 130px;">STATUS DI {{ $periode->tahun }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($spms as $spm)
                                        @php
                                            $isChecked = $spm->status_di_periode === 'aktif';
                                            $targetText = \App\Models\Spm::formatTargetRow($spm);
                                            $spmUnitIdsList = $spm->unit_ids ?? [$spm->unit_id];
                                            $spmUnitLabel = $spm->unit_label ?? ($spm->nama_unit ?? '-');
                                            $spmIsMulti = !empty($spm->is_multi_unit);
                                        @endphp
                                        <tr class="row-item-spm"
                                            data-unit="{{ $spm->unit_id }}"
                                            data-units=",{{ implode(',', $spmUnitIdsList) }},"
                                            data-search="{{ strtolower($spm->nama_spm . ' ' . $spmUnitLabel . ' ' . ($spm->sub_unit ?? '')) }}">
                                            <td class="text-center">
                                                <input type="checkbox"
                                                    class="form-check-input item-check-spm"
                                                    name="selected_ids[]"
                                                    value="{{ $spm->id }}"
                                                    {{ $isChecked ? 'checked' : '' }}>
                                            </td>
                                            <td>
                                                <div class="fw-medium">{{ $spm->nama_spm }}</div>
                                                @if ($spm->root_spm_id)
                                                    <div class="d-inline-flex align-items-center gap-1 mt-1 text-muted"
                                                        title="Versi diperbarui (histori periode sebelumnya tetap utuh)"
                                                        style="font-size: 0.72rem;">
                                                        <i class="bi bi-arrow-return-right" style="font-size: 0.68rem;"></i>
                                                        <span>Versi diperbarui</span>
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="small">
                                                @if ($spmIsMulti)
                                                    <div class="d-flex flex-wrap gap-1">
                                                        @foreach ($spm->units_list as $uRow)
                                                            <span class="badge bg-light text-dark border fw-normal" style="font-size:0.7rem;">
                                                                {{ $uRow['nama_unit'] }}
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <div>{{ $spmUnitLabel }}</div>
                                                @endif
                                                @if (!empty($spm->sub_unit))
                                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $spm->sub_unit }}</div>
                                                @endif
                                            </td>
                                            <td class="text-center small fw-semibold">{{ $targetText }}</td>
                                            <td class="text-center">
                                                @if ($spm->status_di_periode === 'aktif')
                                                    <span class="badge bg-success">Aktif</span>
                                                @elseif ($spm->status_di_periode === 'non-aktif')
                                                    <span class="badge bg-danger">Non-Aktif</span>
                                                @else
                                                    <span class="badge bg-light text-muted border">Belum Terdaftar</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">Belum ada data master SPM.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </section>
@endsection

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    function initChecklist(config) {
        const rows = Array.from(document.querySelectorAll(config.rowSelector));
        if (!rows.length) return;

        const unitEl = document.getElementById(config.unitId);
        const katEl = config.katId ? document.getElementById(config.katId) : null;
        const searchEl = document.getElementById(config.searchId);
        const masterCheck = document.getElementById(config.masterCheckId);
        const countEl = document.getElementById(config.countId);
        const btnCheck = document.getElementById(config.btnCheckId);
        const btnUncheck = document.getElementById(config.btnUncheckId);

        function updateCount() {
            const totalChecked = document.querySelectorAll(config.checkSelector + ':checked').length;
            if (countEl) countEl.textContent = totalChecked;
        }

        function applyFilters() {
            const uVal = unitEl ? unitEl.value : '';
            const kVal = katEl ? katEl.value.toLowerCase() : '';
            const qVal = searchEl ? searchEl.value.trim().toLowerCase() : '';

            rows.forEach(function (tr) {
                const matchUnit = !uVal
                    || (tr.dataset.units ? tr.dataset.units.includes(',' + uVal + ',') : tr.dataset.unit === uVal);
                const matchKat = !kVal || (tr.dataset.kategori || '').includes(kVal);
                const matchSearch = !qVal || (tr.dataset.search || '').includes(qVal);
                tr.style.display = (matchUnit && matchKat && matchSearch) ? '' : 'none';
            });
        }

        function setVisibleChecked(state) {
            rows.forEach(function (tr) {
                if (tr.style.display !== 'none') {
                    const cb = tr.querySelector(config.checkSelector);
                    if (cb) cb.checked = state;
                }
            });
            updateCount();
        }

        if (unitEl) unitEl.addEventListener('change', applyFilters);
        if (katEl) katEl.addEventListener('change', applyFilters);
        if (searchEl) searchEl.addEventListener('input', applyFilters);
        if (btnCheck) btnCheck.addEventListener('click', function () { setVisibleChecked(true); });
        if (btnUncheck) btnUncheck.addEventListener('click', function () { setVisibleChecked(false); });
        if (masterCheck) {
            masterCheck.addEventListener('change', function () {
                setVisibleChecked(masterCheck.checked);
            });
        }

        document.querySelectorAll(config.checkSelector).forEach(function (cb) {
            cb.addEventListener('change', updateCount);
        });
    }

    initChecklist({
        rowSelector: '.row-item-ind',
        checkSelector: '.item-check-ind',
        unitId: 'filterUnitInd',
        katId: 'filterKategoriInd',
        searchId: 'filterSearchInd',
        masterCheckId: 'masterCheckInd',
        countId: 'selectedCountInd',
        btnCheckId: 'btnCheckVisibleInd',
        btnUncheckId: 'btnUncheckVisibleInd'
    });

    initChecklist({
        rowSelector: '.row-item-spm',
        checkSelector: '.item-check-spm',
        unitId: 'filterUnitSpm',
        katId: null,
        searchId: 'filterSearchSpm',
        masterCheckId: 'masterCheckSpm',
        countId: 'selectedCountSpm',
        btnCheckId: 'btnCheckVisibleSpm',
        btnUncheckId: 'btnUncheckVisibleSpm'
    });
});
</script>
@endpush
