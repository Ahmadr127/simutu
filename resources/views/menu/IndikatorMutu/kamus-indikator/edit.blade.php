@extends('layouts.app')

@section('title', 'Edit Profil Indikator')
@section('subtitle', 'Lengkapi atau perbarui narasi dan metodologi pengukuran profil indikator mutu')

@push('css')
<style>
    .profil-target-group {
        display: flex;
        flex-wrap: nowrap;
        align-items: stretch;
        width: 100%;
        max-width: 460px;
        margin-bottom: 0 !important;
    }
    .profil-target-group .form-select,
    .profil-target-group .form-control,
    .profil-target-group .input-group-text {
        height: 38px;
        min-height: 38px;
        padding-top: 0.375rem !important;
        padding-bottom: 0.375rem !important;
        margin-bottom: 0 !important;
        font-size: 1rem !important;
        line-height: 1.5 !important;
        border: 1px solid #dce7f1;
        box-sizing: border-box;
    }
    .profil-target-group .form-select {
        flex: 0 0 auto;
        width: 158px;
        max-width: 158px;
        padding-left: 0.75rem !important;
        padding-right: 2rem !important;
        background-color: #f8fafc;
        color: #1e293b;
        font-weight: 600;
    }
    .profil-target-group input.form-control {
        flex: 1 1 auto;
        width: 1% !important;
        min-width: 80px;
        padding-left: 0.75rem !important;
        padding-right: 0.75rem !important;
        border-radius: 0 !important;
        color: #607080;
    }
    .profil-target-group .input-group-text {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding-left: 0.75rem !important;
        padding-right: 0.75rem !important;
        background-color: #f8fafc;
        color: #475569;
        font-weight: 600;
        white-space: nowrap;
        border-radius: 0 !important;
    }
    .profil-target-group > :first-child {
        border-top-left-radius: 0.25rem !important;
        border-bottom-left-radius: 0.25rem !important;
        border-top-right-radius: 0 !important;
        border-bottom-right-radius: 0 !important;
    }
    .profil-target-group > :last-child {
        border-top-right-radius: 0.25rem !important;
        border-bottom-right-radius: 0.25rem !important;
        border-top-left-radius: 0 !important;
        border-bottom-left-radius: 0 !important;
    }
    .profil-target-group > :not(:first-child) {
        margin-left: -1px;
    }
    .profil-target-group .form-select:focus,
    .profil-target-group .form-control:focus {
        position: relative;
        z-index: 3;
        border-color: #007774;
        box-shadow: 0 0 0 0.16rem rgba(0, 119, 116, 0.16);
    }
    .profil-target-group .form-select:disabled,
    .profil-target-group .form-control:disabled {
        background-color: #e9ecef;
        opacity: 1;
    }
</style>
@endpush

@php
    $dimensiSelected = array_map(
        'strval',
        (array) old(
            'dimensi_mutu_id',
            !empty($data->dimensi_mutu_id)
                ? array_values(array_filter(array_map('trim', explode(',', (string) $data->dimensi_mutu_id))))
                : []
        )
    );
    $kategoriSelected = (array) old(
        'kategori_indikator',
        !empty($data->kategori_indikator)
            ? array_values(array_filter(array_map('trim', explode(',', (string) $data->kategori_indikator))))
            : []
    );
    $selectedKategoriImprs = old('kategori_id', $data->kategori_id ?? '');
    $selectedJenisIndikator = old('jenis_indikator_id', $data->jenis_indikator_id ?? '');
    $selectedPeriodePengumpulan = old('periode_pengumpulan_data_id', $data->periode_pengumpulan_data_id ?? '');
    $selectedPeriodeAnalisis = old('periode_analisis_data_id', $data->periode_analisis_data_id ?? '');
    $selectedPenyajianData = old('penyajian_data_id', $data->penyajian_data_id ?? '');
    $isAbsolut = \App\Models\tbl_indikator::isAbsolutRow($data);
    $isInmProfil = \App\Models\tbl_kamus_indikator::isInmKategori($data->kategori_indikator ?? '');
    $canEditTarget = !$isInmProfil || !empty($isAdminMutu);
    $selectedArahTarget = old('arah_target', $data->arah_target ?: ($isAbsolut ? 'lebih_kecil' : 'lebih_besar'));
    if ($isAbsolut && $selectedArahTarget === 'range') {
        $selectedArahTarget = 'lebih_kecil';
    }
    $targetIndikatorVal = old('target_indikator', $data->target_indikator !== null ? \App\Models\tbl_indikator::formatNumberClean($data->target_indikator) : '');
    $targetMinVal = old('target_min', $data->target_min !== null ? \App\Models\tbl_indikator::formatNumberClean($data->target_min) : '');
    $targetMaxVal = old('target_max', $data->target_max !== null ? \App\Models\tbl_indikator::formatNumberClean($data->target_max) : '');
    $targetPreviewInitial = \App\Models\tbl_indikator::formatTargetRow($data);
@endphp

@section('content')
    <section id="basic-vertical-layouts">
        @if ($errors->any())
            <div class="alert alert-danger border-0 shadow-sm mb-4" style="border-radius: 10px;">
                <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Terdapat kesalahan pada input:</div>
                <ul class="mb-0 ps-3 small">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div>
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <h5 class="card-title mb-0 fw-bold text-dark">Form Lengkapi / Edit Profil Indikator Mutu</h5>
                        @if (!$isInmProfil && !empty($profilLengkap))
                            @if (!empty($data->profil_verified_at))
                                @php
                                    $editVerAt = \Carbon\Carbon::parse($data->profil_verified_at)->timezone('Asia/Jakarta')->format('d/m/Y H:i');
                                @endphp
                                <span class="badge" style="background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; font-weight: 600; font-size: 0.72rem;"
                                      title="Diverifikasi oleh {{ $data->profil_verifier_name ?? 'Manager' }} pada {{ $editVerAt }} WIB">
                                    <i class="bi bi-patch-check-fill me-1"></i>Terverifikasi Manager ({{ $data->profil_verifier_name ?? 'Manager' }}, {{ $editVerAt }})
                                </span>
                            @elseif (empty($unitHasValidator))
                                <span class="badge" style="background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; font-weight: 500; font-size: 0.72rem;">
                                    Tanpa Verifikasi Manager
                                </span>
                            @else
                                <span class="badge" style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a; font-weight: 500; font-size: 0.72rem;">
                                    Belum Diverifikasi Manager
                                </span>
                            @endif
                        @endif
                    </div>
                    <small class="text-muted">Perubahan dapat disimpan bertahap hingga seluruh elemen profil lengkap.</small>
                </div>
                <div class="d-flex align-items-center flex-wrap gap-2">
                    @if (!empty($canVerifyProfil) && !empty($profilLengkap))
                        <form action="{{ route('kamus-indikator.verify-profil', $data->indikator_id) }}" method="POST"
                              class="d-inline"
                              data-confirm="Verifikasi Profil Indikator ini sebagai Manager?"
                              data-confirm-title="Verifikasi Profil Indikator"
                              data-confirm-ok="Ya, Verifikasi">
                            @csrf
                            @if (!empty($targetPeriodeId))
                                <input type="hidden" name="periode_id" value="{{ $targetPeriodeId }}">
                            @endif
                            <button type="submit" class="btn btn-success btn-sm fw-semibold">
                                <i class="bi bi-patch-check-fill me-1"></i>{{ !empty($data->profil_verified_at) ? 'Verifikasi Ulang Profil' : 'Verifikasi Profil' }}
                            </button>
                        </form>
                    @endif
                    <a href="{{ route('export.profile', $data->id) }}" target="_blank" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-file-earmark-pdf me-1"></i> Pratinjau PDF Profil
                    </a>
                </div>
            </div>

            <div class="card-body pt-4">
                @if (!empty($targetPeriode) && strtolower((string) ($targetPeriode->status ?? '')) !== 'aktif')
                    <div class="alert alert-info border-0 shadow-sm mb-4 d-flex align-items-center gap-2" style="border-radius: 10px;">
                        <i class="bi bi-calendar2-event-fill"></i>
                        <span>
                            Anda sedang melengkapi profil indikator untuk <strong>Periode {{ $targetPeriode->tahun }}</strong>.
                            Perubahan tersimpan khusus untuk periode {{ $targetPeriode->tahun }} dan tidak mengubah profil periode berjalan.
                        </span>
                    </div>
                @endif
                <form action="{{ route('kamus-indikator.update', $data->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="target_periode_id" value="{{ old('target_periode_id', $targetPeriodeId ?? '') }}">

                    <div class="row mb-3 align-items-center">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold mb-0">Judul Indikator</label>
                        </div>
                        <div class="col-md-9">
                            <input type="text" class="form-control bg-light" value="{{ $data->nama_indikator }}" readonly>
                            <input type="hidden" name="indikator_id" value="{{ $data->indikator_id }}">
                        </div>
                    </div>

                    <div class="row mb-3 align-items-center">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold mb-0">Unit</label>
                        </div>
                        <div class="col-md-9">
                            <input type="text" class="form-control bg-light" value="{{ $data->nama_unit ?? '-' }}" readonly>
                        </div>
                    </div>

                    @if (!empty($data->nama_spk_mou))
                        <div class="row mb-3 align-items-center">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold mb-0">Nama SPK / MoU / Mitra</label>
                            </div>
                            <div class="col-md-9">
                                <input type="text" class="form-control bg-light" value="{{ $data->nama_spk_mou }}" readonly>
                            </div>
                        </div>
                    @endif

                    {{-- KATEGORI INDIKATOR --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">
                                Kategori Indikator @if ($isAdminMutu)<span class="text-danger">*</span>@endif
                            </label>
                        </div>
                        <div class="col-md-9">
                            @if ($isAdminMutu)
                                <div class="d-flex flex-wrap gap-2">
                                    @foreach (['Prioritas Unit', 'Nasional', 'Prioritas RS', 'Mutu Kontrak Klinis', 'Mutu Kontrak Manajemen', 'Mutu Unit'] as $kategori)
                                        @php $katId = 'kategori_' . strtolower(str_replace(' ', '_', $kategori)); @endphp
                                        <input type="checkbox"
                                            class="btn-check kategori-indikator"
                                            name="kategori_indikator[]"
                                            id="{{ $katId }}"
                                            value="{{ $kategori }}"
                                            {{ in_array($kategori, $kategoriSelected, true) ? 'checked' : '' }}>
                                        <label class="btn btn-outline-primary btn-sm px-3" for="{{ $katId }}">
                                            {{ $kategori }}
                                        </label>
                                    @endforeach
                                </div>
                            @else
                                <div class="d-flex flex-wrap gap-1 mb-1">
                                    @forelse ($kategoriSelected as $kat)
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">{{ $kat }}</span>
                                    @empty
                                        <span class="text-muted">-</span>
                                    @endforelse
                                </div>
                                <small class="text-muted">Kategori indikator dikelola oleh Tim Mutu pada Master Indikator.</small>
                            @endif
                        </div>
                    </div>

                    @if ($isAdminMutu)
                        <div id="kategoriImprsWrapper" class="row mb-3 align-items-center d-none">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold mb-0">Kategori IMP-RS <span class="text-danger">*</span></label>
                            </div>
                            <div class="col-md-9">
                                <select name="kategori_id" id="kategori_id_select" class="form-select">
                                    <option value="">-- Pilih Kategori IMP-RS --</option>
                                    @foreach ($kategoriImprs as $item)
                                        <option value="{{ $item->id }}"
                                            {{ (string) $selectedKategoriImprs === (string) $item->id ? 'selected' : '' }}>
                                            {{ $item->nama_kategori_imprs }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    @endif

                    <hr class="my-4">

                    {{-- 1. Dasar Pemikiran --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Dasar Pemikiran</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="dasar_pemikiran" class="form-control" rows="3">{{ old('dasar_pemikiran', $data->dasar_pemikiran) }}</textarea>
                        </div>
                    </div>

                    {{-- 2. Dimensi Mutu --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Dimensi Mutu</label>
                        </div>
                        <div class="col-md-9">
                            <div class="d-flex flex-wrap gap-3">
                                @foreach ($dimensi as $d)
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox"
                                            name="dimensi_mutu_id[]"
                                            value="{{ $d->id }}"
                                            id="dimensi_{{ $d->id }}"
                                            {{ in_array((string) $d->id, $dimensiSelected, true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="dimensi_{{ $d->id }}">
                                            {{ $d->nama_dimensi_mutu }}
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- 3. Tujuan --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Tujuan</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="tujuan" class="form-control" rows="3">{{ old('tujuan', $data->tujuan) }}</textarea>
                        </div>
                    </div>

                    {{-- 4. Definisi Operasional --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Definisi Operasional</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="definisi_operasional" class="form-control" rows="3">{{ old('definisi_operasional', $data->definisi_operasional) }}</textarea>
                        </div>
                    </div>

                    {{-- 5. Jenis Indikator --}}
                    <div class="row mb-3 align-items-center">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold mb-0">Jenis Indikator</label>
                        </div>
                        <div class="col-md-9 d-flex flex-wrap gap-2">
                            @foreach ($jenisIndikator as $item)
                                @php $jId = 'jenis_' . $item->id; @endphp
                                <input type="radio" class="btn-check" name="jenis_indikator_id" id="{{ $jId }}"
                                    value="{{ $item->id }}"
                                    {{ (string) $selectedJenisIndikator === (string) $item->id ? 'checked' : '' }}>
                                <label class="btn btn-outline-primary btn-sm px-3" for="{{ $jId }}">
                                    {{ $item->nama_jenis_indikator }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- 6. Satuan Pengukuran --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Satuan Pengukuran</label>
                        </div>
                        <div class="col-md-9">
                            @php
                                $satuanMaster = \App\Models\tbl_indikator::satuanLabelFor($data);
                            @endphp
                            <input type="text" name="satuan_pengukuran" class="form-control bg-light"
                                value="{{ $satuanMaster }}" readonly>
                            <small class="text-muted d-block mt-1">
                                Mengikuti Tipe Pengukuran di Master Indikator.
                            </small>
                        </div>
                    </div>

                    {{-- 7. Numerator --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Numerator (Pembilang)</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="numerator" class="form-control" rows="2">{{ old('numerator', $data->numerator) }}</textarea>
                        </div>
                    </div>

                    {{-- 8. Denominator --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Denominator (Penyebut)</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="denominator" class="form-control" rows="2">{{ old('denominator', $data->denominator) }}</textarea>
                        </div>
                    </div>

                    {{-- 9. Target Pencapaian (Terstruktur 1 Bar Utuh & Tersinkron ke Master Indikator) --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">
                                Target Pencapaian @if ($canEditTarget)<span class="text-danger">*</span>@endif
                            </label>
                        </div>
                        <div class="col-md-9">
                            <div class="input-group profil-target-group">
                                <select name="arah_target" id="profilArahTarget" class="form-select" {{ $canEditTarget ? 'required' : 'disabled' }}>
                                    <option value="lebih_besar" {{ $selectedArahTarget === 'lebih_besar' ? 'selected' : '' }}>≥ Minimal</option>
                                    <option value="lebih_kecil" {{ $selectedArahTarget === 'lebih_kecil' ? 'selected' : '' }}>≤ Maksimal</option>
                                    @if (!$isAbsolut)
                                        <option value="range" {{ $selectedArahTarget === 'range' ? 'selected' : '' }}>Rentang</option>
                                    @endif
                                </select>

                                <input type="number" step="0.01" min="0" name="target_indikator" id="profilTargetIndikator"
                                    class="form-control {{ $selectedArahTarget === 'range' ? 'd-none' : '' }}"
                                    value="{{ $targetIndikatorVal }}"
                                    placeholder="Angka target..."
                                    {{ $canEditTarget ? ($selectedArahTarget === 'range' ? 'disabled' : 'required') : 'disabled' }}>

                                @if (!$isAbsolut)
                                    <input type="number" step="0.01" min="0" name="target_min" id="profilTargetMin"
                                        class="form-control {{ $selectedArahTarget === 'range' ? '' : 'd-none' }}"
                                        value="{{ $targetMinVal }}"
                                        placeholder="Min"
                                        {{ $canEditTarget ? ($selectedArahTarget === 'range' ? 'required' : 'disabled') : 'disabled' }}>
                                    <span class="input-group-text {{ $selectedArahTarget === 'range' ? '' : 'd-none' }}" id="profilTargetRangeSep">s/d</span>
                                    <input type="number" step="0.01" min="0" name="target_max" id="profilTargetMax"
                                        class="form-control {{ $selectedArahTarget === 'range' ? '' : 'd-none' }}"
                                        value="{{ $targetMaxVal }}"
                                        placeholder="Max"
                                        {{ $canEditTarget ? ($selectedArahTarget === 'range' ? 'required' : 'disabled') : 'disabled' }}>
                                @endif

                                <span class="input-group-text">{{ $isAbsolut ? 'Absolut' : '%' }}</span>
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                <span class="badge" id="profilTargetPreview"
                                    style="background: #e6f4f3; color: #007774; border: 1px solid #99f6e4; font-size: 0.8rem; font-weight: 600;">
                                    Pratinjau Target: {{ $targetPreviewInitial }}
                                </span>
                                <small class="text-muted">
                                    @if ($canEditTarget)
                                        Nilai target langsung tersinkron ke Master Indikator &amp; perhitungan capaian (masukkan angka murni tanpa simbol %).
                                    @else
                                        Target Indikator Nasional Mutu (INM) dikunci khusus Tim Mutu.
                                    @endif
                                </small>
                            </div>
                            <input type="hidden" name="target_pencapaian" id="profilTargetPencapaianHidden" value="{{ old('target_pencapaian', $data->target_pencapaian) }}">
                        </div>
                    </div>

                    {{-- 10. Kriteria Inklusi --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Kriteria Inklusi</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="kriteria_inklusi" class="form-control" rows="2">{{ old('kriteria_inklusi', $data->kriteria_inklusi) }}</textarea>
                        </div>
                    </div>

                    {{-- 11. Kriteria Eksklusi --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Kriteria Eksklusi</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="kriteria_eksklusi" class="form-control" rows="2">{{ old('kriteria_eksklusi', $data->kriteria_eksklusi) }}</textarea>
                        </div>
                    </div>

                    {{-- 12. Formula --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Formula</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="formula" class="form-control" rows="2">{{ old('formula', $data->formula) }}</textarea>
                        </div>
                    </div>

                    {{-- 13. Metode Pengumpulan Data --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Metode Pengumpulan Data</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="metode_pengumpulan_data" class="form-control" rows="2">{{ old('metode_pengumpulan_data', $data->metode_pengumpulan_data) }}</textarea>
                        </div>
                    </div>

                    {{-- 14. Sumber Data --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Sumber Data</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="sumber_data" class="form-control" rows="2">{{ old('sumber_data', $data->sumber_data) }}</textarea>
                        </div>
                    </div>

                    {{-- 15. Instrumen Pengambilan Data --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Instrumen Pengambilan Data</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="instrumen_pengambilan_data" class="form-control" rows="2">{{ old('instrumen_pengambilan_data', $data->instrumen_pengambilan_data) }}</textarea>
                        </div>
                    </div>

                    {{-- 16. Populasi --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Populasi</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="populasi" class="form-control" rows="2">{{ old('populasi', $data->populasi) }}</textarea>
                        </div>
                    </div>

                    {{-- 17. Sampel --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Sampel</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="sampel" class="form-control" rows="2">{{ old('sampel', $data->sampel) }}</textarea>
                        </div>
                    </div>

                    {{-- 18. Periode Pengumpulan Data --}}
                    <div class="row mb-3 align-items-center">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold mb-0">Periode Pengumpulan Data</label>
                        </div>
                        <div class="col-md-9 d-flex flex-wrap gap-2">
                            @foreach ($periodePengumpulan as $item)
                                @php $pId = 'pengumpulan_' . $item->id; @endphp
                                <input type="radio" class="btn-check" name="periode_pengumpulan_data_id"
                                    id="{{ $pId }}" value="{{ $item->id }}"
                                    {{ (string) $selectedPeriodePengumpulan === (string) $item->id ? 'checked' : '' }}>
                                <label class="btn btn-outline-primary btn-sm px-3" for="{{ $pId }}">
                                    {{ $item->nama_periode_pengumpulan_data }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- 19. Periode Analisis & Pelaporan Data --}}
                    <div class="row mb-3 align-items-center">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold mb-0">Periode Analisis &amp; Pelaporan Data</label>
                        </div>
                        <div class="col-md-9 d-flex flex-wrap gap-2">
                            @foreach ($periodeAnalisis as $item)
                                @php $aId = 'analisis_' . $item->id; @endphp
                                <input type="radio" class="btn-check" name="periode_analisis_data_id"
                                    id="{{ $aId }}" value="{{ $item->id }}"
                                    {{ (string) $selectedPeriodeAnalisis === (string) $item->id ? 'checked' : '' }}>
                                <label class="btn btn-outline-primary btn-sm px-3" for="{{ $aId }}">
                                    {{ $item->nama_periode_analisis_data }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- 20. Penyajian Data --}}
                    <div class="row mb-3 align-items-center">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold mb-0">Penyajian Data</label>
                        </div>
                        <div class="col-md-9 d-flex flex-wrap gap-2">
                            @foreach ($penyajianData as $item)
                                @php $sId = 'penyajian_' . $item->id; @endphp
                                <input type="radio" class="btn-check" name="penyajian_data_id"
                                    id="{{ $sId }}" value="{{ $item->id }}"
                                    {{ (string) $selectedPenyajianData === (string) $item->id ? 'checked' : '' }}>
                                <label class="btn btn-outline-primary btn-sm px-3" for="{{ $sId }}">
                                    {{ $item->nama_penyajian_data }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- 21. Penanggung Jawab --}}
                    <div class="row mb-4 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Penanggung Jawab</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="penanggung_jawab" class="form-control" rows="1"
                                placeholder="Isi penanggung jawab...">{{ old('penanggung_jawab', $data->penanggung_jawab) }}</textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('master-indikator.index', !empty($targetPeriodeId) ? ['periode_id' => $targetPeriodeId] : []) }}" class="btn btn-light-secondary">Kembali</a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check-circle me-1"></i> Simpan Profil
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection

@push('js')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const isAbsolut = @json($isAbsolut);
            const canEditTarget = @json($canEditTarget);
            const arahSelect = document.getElementById('profilArahTarget');
            const singleInput = document.getElementById('profilTargetIndikator');
            const minInput = document.getElementById('profilTargetMin');
            const rangeSep = document.getElementById('profilTargetRangeSep');
            const maxInput = document.getElementById('profilTargetMax');
            const previewBadge = document.getElementById('profilTargetPreview');
            const hiddenText = document.getElementById('profilTargetPencapaianHidden');

            function cleanNumStr(raw) {
                if (raw === null || raw === undefined || String(raw).trim() === '') return '';
                const n = Number(raw);
                if (!Number.isFinite(n)) return '';
                if (Math.abs(n - Math.round(n)) < 0.00001) return String(Math.round(n));
                return n.toFixed(2).replace(/0+$/, '').replace(/\.$/, '');
            }

            function syncTargetUi() {
                if (!arahSelect) return;
                const arah = arahSelect.value;
                const isRange = !isAbsolut && arah === 'range';

                if (singleInput) singleInput.classList.toggle('d-none', isRange);
                if (minInput) minInput.classList.toggle('d-none', !isRange);
                if (rangeSep) rangeSep.classList.toggle('d-none', !isRange);
                if (maxInput) maxInput.classList.toggle('d-none', !isRange);

                if (canEditTarget) {
                    if (singleInput) {
                        singleInput.disabled = isRange;
                        singleInput.required = !isRange;
                    }
                    if (minInput) {
                        minInput.disabled = !isRange;
                        minInput.required = isRange;
                    }
                    if (maxInput) {
                        maxInput.disabled = !isRange;
                        maxInput.required = isRange;
                    }
                }

                let formatted = '-';
                if (isRange) {
                    const mn = cleanNumStr(minInput ? minInput.value : '');
                    const mx = cleanNumStr(maxInput ? maxInput.value : '');
                    if (mn !== '' && mx !== '') {
                        formatted = isAbsolut ? `${mn} - ${mx}` : `${mn}% - ${mx}%`;
                    }
                } else {
                    const v = cleanNumStr(singleInput ? singleInput.value : '');
                    if (v !== '') {
                        if (isAbsolut && Math.abs(Number(v)) < 0.00001) {
                            formatted = '0';
                        } else {
                            const sym = arah === 'lebih_kecil' ? '≤' : '≥';
                            formatted = isAbsolut ? `${sym} ${v}` : `${sym} ${v}%`;
                        }
                    }
                }

                if (previewBadge) {
                    previewBadge.textContent = 'Pratinjau Target: ' + formatted;
                }
                if (hiddenText && formatted !== '-') {
                    hiddenText.value = formatted;
                }
            }

            if (arahSelect) {
                arahSelect.addEventListener('change', syncTargetUi);
                if (singleInput) singleInput.addEventListener('input', syncTargetUi);
                if (minInput) minInput.addEventListener('input', syncTargetUi);
                if (maxInput) maxInput.addEventListener('input', syncTargetUi);
                syncTargetUi();
            }

            @if ($isAdminMutu)
            const indikatorCheckbox = document.querySelectorAll('.kategori-indikator');
            const kategoriWrapper = document.getElementById('kategoriImprsWrapper');
            const imprsSelect = document.getElementById('kategori_id_select');

            function toggleKategori() {
                let isPrioritasRS = false;
                indikatorCheckbox.forEach(cb => {
                    if (cb.checked && cb.value === 'Prioritas RS') {
                        isPrioritasRS = true;
                    }
                });
                if (kategoriWrapper) {
                    kategoriWrapper.classList.toggle('d-none', !isPrioritasRS);
                }
                if (imprsSelect) {
                    if (isPrioritasRS) {
                        imprsSelect.setAttribute('required', 'required');
                    } else {
                        imprsSelect.removeAttribute('required');
                    }
                }
            }

            indikatorCheckbox.forEach(cb => {
                cb.addEventListener('change', toggleKategori);
            });

            toggleKategori();
            @endif
        });
    </script>
@endpush
