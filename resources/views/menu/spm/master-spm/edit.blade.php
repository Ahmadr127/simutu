@extends('layouts.app')

@section('title', 'Edit Data SPM')
@section('subtitle', 'Perbarui detail, cakupan unit, dan mode analisa Standar Pelayanan Minimal')

@section('content')
    @php
        $oldUnitIds = collect(old('unit_ids', $selectedUnitIds ?? [$spm->unit_id]))
            ->map(fn ($v) => (int) $v)
            ->filter()
            ->values()
            ->all();
        $lockedUnitIds = $lockedUnitIds ?? [];
        $currentModeAnalisa = old('mode_analisa', $spm->mode_analisa ?? 'gabungan');
        $isAdminMutu = auth()->user()->hasPermission('cap_indikator_semua_unit');
        $userUnitIds = auth()->user()->unitIds();
    @endphp

    <section>
        <div class="row">
            <div class="col-12">
                <div class="card shadow-sm border-0">
                    <div class="card-header">
                        <h4 class="card-title mb-0">Form Edit SPM</h4>
                    </div>

                    <div class="card-body">
                        @if (!empty($targetPeriode) && strtolower((string) ($targetPeriode->status ?? '')) !== 'aktif')
                            <div class="alert alert-info border-0 shadow-sm mb-3 d-flex align-items-center gap-2" style="border-radius: 10px;">
                                <i class="bi bi-calendar2-event-fill"></i>
                                <span>
                                    Anda sedang mengedit SPM untuk <strong>Periode {{ $targetPeriode->tahun }}</strong>.
                                    Perubahan unit, mode analisa, atau target akan membuat versi khusus periode {{ $targetPeriode->tahun }} tanpa memengaruhi histori periode yang sedang berjalan.
                                </span>
                            </div>
                        @endif

                        <form action="{{ route('master-spm.update', $spm->id) }}" method="POST" id="formEditSpm">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="target_periode_id" value="{{ old('target_periode_id', $targetPeriodeId ?? '') }}">

                            {{-- ================= NAMA SPM ================= --}}
                            <div class="row mb-3 align-items-center">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold mb-0">Nama SPM <span class="text-danger">*</span></label>
                                </div>
                                <div class="col-md-8">
                                    <input type="text" name="nama_spm"
                                        class="form-control @error('nama_spm') is-invalid @enderror"
                                        value="{{ old('nama_spm', $spm->nama_spm) }}" required>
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
                                    <div class="border rounded-3 p-3 bg-light bg-opacity-50 @error('unit_ids') border-danger @enderror">
                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                            <div class="input-group input-group-sm" style="max-width: 280px;">
                                                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                                                <input type="text" id="spmUnitSearch" class="form-control" placeholder="Cari unit...">
                                            </div>
                                            <span class="badge rounded-pill" id="spmUnitSelectedCount"
                                                style="background:#e0f2fe; color:#0369a1; font-weight:600; font-size:0.78rem;">
                                                {{ count($oldUnitIds) }} unit dipilih
                                            </span>
                                        </div>

                                        <div id="spmSelectedChips" class="d-flex flex-wrap gap-1 mb-2"></div>

                                        <div id="spmUnitList" class="row g-1 bg-white border rounded-2 p-2"
                                            style="max-height: 230px; overflow-y: auto;">
                                            @foreach ($units as $unit)
                                                @php
                                                    $uid = (int) $unit->id;
                                                    $checked = in_array($uid, $oldUnitIds, true);
                                                    $isLockedByData = in_array($uid, $lockedUnitIds, true);
                                                    $isOtherUnitForNonAdmin = !$isAdminMutu && !in_array($uid, $userUnitIds, true);
                                                    $disableUncheck = $checked && ($isLockedByData || $isOtherUnitForNonAdmin);
                                                @endphp
                                                <div class="col-12 col-sm-6 spm-unit-item" data-unit-name="{{ strtolower($unit->nama_unit) }}">
                                                    <label class="spm-unit-option d-flex align-items-center gap-2 px-2 py-1 rounded-2 mb-0"
                                                        style="cursor: {{ $disableUncheck ? 'not-allowed' : 'pointer' }};">
                                                        <input type="checkbox"
                                                            class="form-check-input m-0 flex-shrink-0 js-spm-unit-chk"
                                                            name="unit_ids[]"
                                                            value="{{ $uid }}"
                                                            data-label="{{ $unit->nama_unit }}"
                                                            {{ $checked ? 'checked' : '' }}
                                                            {{ $disableUncheck ? 'disabled' : '' }}>
                                                        @if ($disableUncheck)
                                                            <input type="hidden" name="unit_ids[]" value="{{ $uid }}">
                                                        @endif
                                                        <span class="small flex-grow-1">{{ $unit->nama_unit }}</span>
                                                        @if ($isLockedByData)
                                                            <span class="badge bg-light text-secondary border"
                                                                style="font-size: 0.66rem;"
                                                                title="Unit ini sudah memiliki data laporan/analisa sehingga tidak dapat dilepas">
                                                                <i class="bi bi-lock-fill me-1"></i>Ada Data
                                                            </span>
                                                        @endif
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>

                                        @if (!empty($lockedUnitIds))
                                            <div class="text-muted mt-2" style="font-size: 0.76rem;">
                                                <i class="bi bi-info-circle me-1"></i>
                                                Unit bertanda <strong>Ada Data</strong> sudah memiliki histori laporan/analisa sehingga tidak dapat dilepas agar data tidak yatim.
                                            </div>
                                        @endif
                                    </div>
                                    @error('unit_ids')
                                        <small class="text-danger d-block mt-1">{{ $message }}</small>
                                    @enderror
                                    @error('unit_ids.*')
                                        <small class="text-danger d-block mt-1">{{ $message }}</small>
                                    @enderror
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
                                                <input class="form-check-input mt-1 flex-shrink-0 js-mode-analisa-radio" type="radio"
                                                    name="mode_analisa" value="gabungan"
                                                    {{ $currentModeAnalisa !== 'per_unit' ? 'checked' : '' }}>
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
                                                <input class="form-check-input mt-1 flex-shrink-0 js-mode-analisa-radio" type="radio"
                                                    name="mode_analisa" value="per_unit"
                                                    {{ $currentModeAnalisa === 'per_unit' ? 'checked' : '' }}>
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

                                    @if (!empty($hasExistingAnalisa))
                                        <div id="modeAnalisaChangedNotice" class="alert alert-warning border-0 py-2 px-3 mt-2 mb-0 d-none"
                                            style="font-size: 0.8rem; border-radius: 8px;">
                                            <i class="bi bi-info-circle-fill me-1"></i>
                                            SPM ini sudah memiliki narasi analisa pada periode berjalan. Mengubah mode analisa tidak akan menghapus data analisa sebelumnya — histori tetap tersimpan aman di database.
                                        </div>
                                    @endif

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
                                        value="{{ old('sub_unit', $spm->sub_unit ?? '') }}"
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
                                        <option value="lebih_besar"
                                            {{ old('arah_target', $spm->arah_target) == 'lebih_besar' ? 'selected' : '' }}>
                                            Lebih Besar / Sama Dengan ( ≥ )
                                        </option>
                                        <option value="lebih_kecil"
                                            {{ old('arah_target', $spm->arah_target) == 'lebih_kecil' ? 'selected' : '' }}>
                                            Lebih Kecil / Sama Dengan ( ≤ )
                                        </option>
                                        <option value="range" {{ old('arah_target', $spm->arah_target) == 'range' ? 'selected' : '' }}>
                                            Range (Min - Max)
                                        </option>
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
                                            value="{{ old('target_spm', $spm->target_spm) }}">
                                        @error('target_spm')
                                            <small class="text-danger d-block mt-1">{{ $message }}</small>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            {{-- ================= TARGET RANGE ================= --}}
                            <div id="target_range">
                                <div class="row mb-3 align-items-center">
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold mb-0">Target Minimum <span class="text-danger">*</span></label>
                                    </div>
                                    <div class="col-md-8">
                                        <input type="number" step="0.01" name="target_min"
                                            class="form-control @error('target_min') is-invalid @enderror"
                                            value="{{ old('target_min', $spm->target_min) }}">
                                    </div>
                                </div>

                                <div class="row mb-3 align-items-center">
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold mb-0">Target Maksimum <span class="text-danger">*</span></label>
                                    </div>
                                    <div class="col-md-8">
                                        <input type="number" step="0.01" name="target_max"
                                            class="form-control @error('target_max') is-invalid @enderror"
                                            value="{{ old('target_max', $spm->target_max) }}">
                                    </div>
                                </div>
                            </div>

                            {{-- ================= KETERANGAN ================= --}}
                            <div class="row mb-3 align-items-start">
                                <div class="col-md-4 pt-md-2">
                                    <label class="form-label fw-semibold mb-0">Keterangan</label>
                                </div>
                                <div class="col-md-8">
                                    <textarea name="keterangan" rows="4" class="form-control @error('keterangan') is-invalid @enderror"
                                        placeholder="Masukkan deskripsi / definisi spm (opsional)">{{ old('keterangan', $spm->keterangan) }}</textarea>
                                    @error('keterangan')
                                        <small class="text-danger d-block mt-1">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>

                            {{-- ================= STATUS ================= --}}
                            <div class="row mb-4 align-items-center">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold mb-0">Status SPM <span class="text-danger">*</span></label>
                                </div>
                                <div class="col-md-8 d-flex gap-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="status_spm" id="edit_status_aktif" value="aktif"
                                            {{ old('status_spm', $spm->status_spm) == 'aktif' ? 'checked' : '' }}>
                                        <label class="form-check-label" for="edit_status_aktif">Aktif</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="status_spm" id="edit_status_nonaktif"
                                            value="non-aktif"
                                            {{ old('status_spm', $spm->status_spm) == 'non-aktif' ? 'checked' : '' }}>
                                        <label class="form-check-label" for="edit_status_nonaktif">Non-Aktif</label>
                                    </div>
                                </div>
                            </div>

                            {{-- ================= BUTTON ================= --}}
                            <div class="d-flex justify-content-end">
                                <a href="{{ route('master-spm.index', !empty($targetPeriodeId) ? ['periode_id' => $targetPeriodeId] : []) }}"
                                    class="btn btn-light-secondary me-2">
                                    Kembali
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-check-circle me-1"></i> Update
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
        const initialModeAnalisa = @json($spm->mode_analisa ?? 'gabungan');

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
                    chip.className = 'badge border fw-medium';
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
            syncModeChangeNotice();
        }

        function syncModeChangeNotice() {
            const notice = document.getElementById('modeAnalisaChangedNotice');
            if (!notice) return;
            const selected = document.querySelector('.js-mode-analisa-radio:checked');
            const val = selected ? selected.value : initialModeAnalisa;
            notice.classList.toggle('d-none', val === initialModeAnalisa);
        }

        document.addEventListener('DOMContentLoaded', function() {
            toggleTargetInput();
            document.getElementById('arah_target').addEventListener('change', toggleTargetInput);

            document.querySelectorAll('.js-spm-unit-chk').forEach(cb => {
                cb.addEventListener('change', syncMultiUnitUi);
            });
            document.querySelectorAll('.js-mode-analisa-radio').forEach(r => {
                r.addEventListener('change', syncModeChangeNotice);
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

            const form = document.getElementById('formEditSpm');
            if (form) {
                form.addEventListener('submit', function (e) {
                    const checkedCount = document.querySelectorAll('.js-spm-unit-chk:checked').length;
                    if (checkedCount === 0) {
                        e.preventDefault();
                        if (typeof window.simutuNotify === 'function') {
                            window.simutuNotify('warning', 'Pilih minimal 1 unit pelapor sebelum menyimpan.', 'Unit Wajib Dipilih');
                        } else {
                            alert('Pilih minimal 1 unit pelapor sebelum menyimpan.');
                        }
                    }
                });
            }
        });
    </script>
@endpush
