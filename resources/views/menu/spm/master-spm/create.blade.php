@extends('layouts.app')

@section('title', 'Tambah Data SPM')
@section('subtitle', 'Tambahkan indikator Standar Pelayanan Minimal baru (mendukung 1 unit maupun multi-unit gabungan)')

@section('content')
    @php
        $oldUnitIds = collect(old('unit_ids', old('unit_id') ? [old('unit_id')] : []))
            ->map(fn ($v) => (int) $v)
            ->filter()
            ->values()
            ->all();
        $oldModeAnalisa = old('mode_analisa', 'gabungan');
    @endphp

    <section id="basic-vertical-layouts">
        <div class="row match-height">
            <div class="col-12">
                <div class="card shadow-sm border-0">
                    <div class="card-header">
                        <h4 class="card-title mb-0">Form Tambah SPM</h4>
                    </div>

                    <div class="card-body">
                        <form action="{{ route('master-spm.store') }}" method="POST" id="formCreateSpm">
                            @csrf

                            {{-- ================= NAMA SPM ================= --}}
                            <div class="row mb-3 align-items-center">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold mb-0">Nama SPM <span class="text-danger">*</span></label>
                                </div>
                                <div class="col-md-8">
                                    <input type="text" name="nama_spm"
                                        class="form-control @error('nama_spm') is-invalid @enderror"
                                        value="{{ old('nama_spm') }}" required>
                                    @error('nama_spm')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>

                            {{-- ================= UNIT (MULTI-SELECT) ================= --}}
                            <div class="row mb-3 align-items-start">
                                <div class="col-md-4 pt-md-2">
                                    <label class="form-label fw-semibold mb-0">Unit Pelapor <span class="text-danger">*</span></label>
                                    <div class="text-muted small mt-1">
                                        Pilih 1 unit untuk SPM reguler, atau lebih dari 1 unit untuk SPM Multi-Unit dengan data gabungan.
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    @if ($units)
                                        <div class="border rounded-3 p-3 bg-light bg-opacity-50 @error('unit_ids') border-danger @enderror">
                                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                                <div class="input-group input-group-sm" style="max-width: 280px;">
                                                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                                                    <input type="text" id="spmUnitSearch" class="form-control" placeholder="Cari unit...">
                                                </div>
                                                <span class="badge rounded-pill" id="spmUnitSelectedCount"
                                                    style="background:#e0f2fe; color:#0369a1; font-weight:600; font-size:0.78rem;">
                                                    0 unit dipilih
                                                </span>
                                            </div>

                                            <div id="spmSelectedChips" class="d-flex flex-wrap gap-1 mb-2"></div>

                                            <div id="spmUnitList" class="row g-1 bg-white border rounded-2 p-2"
                                                style="max-height: 230px; overflow-y: auto;">
                                                @foreach ($units as $unit)
                                                    @php $checked = in_array((int) $unit->id, $oldUnitIds, true); @endphp
                                                    <div class="col-12 col-sm-6 spm-unit-item" data-unit-name="{{ strtolower($unit->nama_unit) }}">
                                                        <label class="spm-unit-option d-flex align-items-center gap-2 px-2 py-1 rounded-2 mb-0"
                                                            style="cursor: pointer;">
                                                            <input type="checkbox"
                                                                class="form-check-input m-0 flex-shrink-0 js-spm-unit-chk"
                                                                name="unit_ids[]"
                                                                value="{{ $unit->id }}"
                                                                data-label="{{ $unit->nama_unit }}"
                                                                {{ $checked ? 'checked' : '' }}>
                                                            <span class="small">{{ $unit->nama_unit }}</span>
                                                        </label>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                        @error('unit_ids')
                                            <small class="text-danger d-block mt-1">{{ $message }}</small>
                                        @enderror
                                        @error('unit_ids.*')
                                            <small class="text-danger d-block mt-1">{{ $message }}</small>
                                        @enderror
                                    @else
                                        <input type="text" class="form-control" value="{{ $unitUser->nama_unit }}" readonly>
                                        <input type="hidden" name="unit_ids[]" value="{{ $unitUser->id }}">
                                    @endif
                                </div>
                            </div>

                            {{-- ================= MODE ANALISA BULANAN (DINAMIS SAAT MULTI-UNIT) ================= --}}
                            <div class="row mb-3 align-items-start" id="modeAnalisaWrapper" style="display: none;">
                                <div class="col-md-4 pt-md-2">
                                    <label class="form-label fw-semibold mb-0">Mode Analisa Bulanan <span class="text-danger">*</span></label>
                                    <div class="text-muted small mt-1">
                                        Berlaku khusus untuk SPM Multi-Unit.
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <div class="row g-2">
                                        <div class="col-md-6">
                                            <label class="d-flex align-items-start gap-2 border rounded-3 p-3 h-100 bg-white spm-mode-card" style="cursor:pointer;">
                                                <input class="form-check-input mt-1 flex-shrink-0" type="radio"
                                                    name="mode_analisa" value="gabungan"
                                                    {{ $oldModeAnalisa !== 'per_unit' ? 'checked' : '' }}>
                                                <span>
                                                    <span class="d-block fw-semibold small text-dark">
                                                        <i class="bi bi-diagram-2 me-1 text-primary"></i>Analisa Gabungan
                                                    </span>
                                                    <span class="d-block text-muted" style="font-size: 0.78rem;">
                                                        1 Analisa Gabungan untuk seluruh unit
                                                    </span>
                                                </span>
                                            </label>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="d-flex align-items-start gap-2 border rounded-3 p-3 h-100 bg-white spm-mode-card" style="cursor:pointer;">
                                                <input class="form-check-input mt-1 flex-shrink-0" type="radio"
                                                    name="mode_analisa" value="per_unit"
                                                    {{ $oldModeAnalisa === 'per_unit' ? 'checked' : '' }}>
                                                <span>
                                                    <span class="d-block fw-semibold small text-dark">
                                                        <i class="bi bi-card-list me-1 text-primary"></i>Analisa Per Unit
                                                    </span>
                                                    <span class="d-block text-muted" style="font-size: 0.78rem;">
                                                        Analisa terpisah per masing-masing unit
                                                    </span>
                                                </span>
                                            </label>
                                        </div>
                                    </div>
                                    @error('mode_analisa')
                                        <small class="text-danger d-block mt-1">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>

                            {{-- ================= SUB UNIT (OPSIONAL / FREE TEXT) ================= --}}
                            <div class="row mb-3 align-items-start">
                                <div class="col-md-4 pt-md-2">
                                    <label class="form-label fw-semibold mb-0">Sub Unit</label>
                                </div>
                                <div class="col-md-8">
                                    <input type="text" name="sub_unit" maxlength="150"
                                        class="form-control @error('sub_unit') is-invalid @enderror"
                                        value="{{ old('sub_unit') }}"
                                        placeholder="Contoh: Kesehatan Lingkungan, CSSD, Laundry (opsional)">
                                    <small class="text-muted">Opsional — hanya sebagai keterangan tambahan, tidak memengaruhi hak akses unit.</small>
                                    @error('sub_unit')
                                        <small class="text-danger d-block mt-1">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>

                            {{-- ================= Kriteria Pencapaian ================= --}}
                            <div class="row mb-3 align-items-center">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold mb-0">Kriteria Pencapaian <span class="text-danger">*</span></label>
                                </div>
                                <div class="col-md-8">
                                    <select name="arah_target" id="arah_target"
                                        class="form-select @error('arah_target') is-invalid @enderror" required>
                                        <option value="lebih_besar" {{ old('arah_target') === 'lebih_besar' ? 'selected' : '' }}>Lebih Besar / Sama Dengan ( ≥ )</option>
                                        <option value="lebih_kecil" {{ old('arah_target') === 'lebih_kecil' ? 'selected' : '' }}>Lebih Kecil / Sama Dengan ( ≤ )</option>
                                        <option value="range" {{ old('arah_target') === 'range' ? 'selected' : '' }}>Range (Min - Max)</option>
                                    </select>
                                </div>
                            </div>

                            {{-- ================= TARGET SINGLE ================= --}}
                            <div id="target_single">
                                <div class="row mb-3 align-items-center">
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold mb-0">Target SPM <span class="text-danger">*</span></label>
                                    </div>
                                    <div class="col-md-8">
                                        <input type="number" step="0.01" name="target_spm"
                                            class="form-control @error('target_spm') is-invalid @enderror"
                                            value="{{ old('target_spm') }}" placeholder="Masukkan Target (%)">
                                        @error('target_spm')
                                            <small class="text-danger d-block mt-1">{{ $message }}</small>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            {{-- ================= TARGET RANGE ================= --}}
                            <div id="target_range" style="display: none;">
                                <div class="row mb-3 align-items-center">
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold mb-0">Target Minimum <span class="text-danger">*</span></label>
                                    </div>
                                    <div class="col-md-8">
                                        <input type="number" step="0.01" name="target_min"
                                            class="form-control @error('target_min') is-invalid @enderror"
                                            value="{{ old('target_min') }}">
                                    </div>
                                </div>

                                <div class="row mb-3 align-items-center">
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold mb-0">Target Maksimum <span class="text-danger">*</span></label>
                                    </div>
                                    <div class="col-md-8">
                                        <input type="number" step="0.01" name="target_max"
                                            class="form-control @error('target_max') is-invalid @enderror"
                                            value="{{ old('target_max') }}">
                                    </div>
                                </div>
                            </div>

                            {{-- ================= KETERANGAN ================= --}}
                            <div class="row mb-3 align-items-start">
                                <div class="col-md-4 pt-md-2">
                                    <label class="form-label fw-semibold mb-0">Keterangan</label>
                                </div>
                                <div class="col-md-8">
                                    <textarea name="keterangan" rows="2"
                                        class="form-control @error('keterangan') is-invalid @enderror"
                                        placeholder="Masukkan deskripsi / definisi spm (opsional)">{{ old('keterangan') }}</textarea>
                                    @error('keterangan')
                                        <small class="text-danger d-block mt-1">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>

                            {{-- ================= STATUS SPM ================= --}}
                            <div class="row mb-4 align-items-center">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold mb-0">Status SPM <span class="text-danger">*</span></label>
                                </div>
                                <div class="col-md-8 d-flex gap-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="status_spm" id="status_aktif" value="aktif"
                                            {{ old('status_spm', 'aktif') === 'aktif' ? 'checked' : '' }}>
                                        <label class="form-check-label" for="status_aktif">Aktif</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="status_spm"
                                            value="non-aktif" id="status_nonaktif"
                                            {{ old('status_spm') === 'non-aktif' ? 'checked' : '' }}>
                                        <label class="form-check-label" for="status_nonaktif">Non-Aktif</label>
                                    </div>
                                </div>
                            </div>

                            {{-- ================= BUTTON ================= --}}
                            <div class="d-flex justify-content-end">
                                <a href="{{ route('master-spm.index') }}" class="btn btn-light-secondary me-2">
                                    Kembali
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-check-circle me-1"></i> Simpan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('css')
    <style>
        .spm-unit-option:hover {
            background-color: #f1f5f9;
        }
        .spm-mode-card:has(input:checked) {
            border-color: #0d6efd !important;
            background-color: #f0f7ff !important;
        }
    </style>
@endpush

@push('js')
    <script>
        function toggleTargetInput() {
            const arah = document.getElementById('arah_target').value;
            const single = document.getElementById('target_single');
            const range = document.getElementById('target_range');

            const targetSingle = document.querySelector('input[name="target_spm"]');
            const targetMin = document.querySelector('input[name="target_min"]');
            const targetMax = document.querySelector('input[name="target_max"]');

            if (arah === 'range') {
                single.style.display = 'none';
                range.style.display = 'block';
                targetSingle.removeAttribute('required');
                targetMin.setAttribute('required', true);
                targetMax.setAttribute('required', true);
            } else {
                single.style.display = 'block';
                range.style.display = 'none';
                targetSingle.setAttribute('required', true);
                targetMin.removeAttribute('required');
                targetMax.removeAttribute('required');
            }
        }

        function syncMultiUnitUi() {
            const checkboxes = Array.from(document.querySelectorAll('.js-spm-unit-chk'));
            const checked = checkboxes.filter(cb => cb.checked);
            const countBadge = document.getElementById('spmUnitSelectedCount');
            const chipsBox = document.getElementById('spmSelectedChips');
            const modeWrapper = document.getElementById('modeAnalisaWrapper');

            if (countBadge) {
                countBadge.textContent = `${checked.length} unit dipilih`;
            }

            if (chipsBox) {
                chipsBox.innerHTML = '';
                checked.forEach(cb => {
                    const chip = document.createElement('span');
                    chip.className = 'badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 fw-medium';
                    chip.style.fontSize = '0.74rem';
                    chip.style.backgroundColor = '#e0f2fe';
                    chip.style.color = '#0369a1';
                    chip.textContent = cb.dataset.label || '';
                    chipsBox.appendChild(chip);
                });
            }

            if (modeWrapper) {
                modeWrapper.style.display = checked.length > 1 ? '' : 'none';
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            toggleTargetInput();
            document.getElementById('arah_target').addEventListener('change', toggleTargetInput);

            document.querySelectorAll('.js-spm-unit-chk').forEach(cb => {
                cb.addEventListener('change', syncMultiUnitUi);
            });
            syncMultiUnitUi();

            const searchInput = document.getElementById('spmUnitSearch');
            if (searchInput) {
                searchInput.addEventListener('input', function () {
                    const q = this.value.trim().toLowerCase();
                    document.querySelectorAll('.spm-unit-item').forEach(el => {
                        const name = el.dataset.unitName || '';
                        el.style.display = (!q || name.includes(q)) ? '' : 'none';
                    });
                });
            }

            const form = document.getElementById('formCreateSpm');
            if (form) {
                form.addEventListener('submit', function (e) {
                    const checkboxes = document.querySelectorAll('.js-spm-unit-chk');
                    if (checkboxes.length > 0) {
                        const checkedCount = document.querySelectorAll('.js-spm-unit-chk:checked').length;
                        if (checkedCount === 0) {
                            e.preventDefault();
                            if (typeof window.simutuNotify === 'function') {
                                window.simutuNotify('warning', 'Pilih minimal 1 unit pelapor sebelum menyimpan.', 'Unit Wajib Dipilih');
                            } else {
                                alert('Pilih minimal 1 unit pelapor sebelum menyimpan.');
                            }
                        }
                    }
                });
            }
        });
    </script>
@endpush
