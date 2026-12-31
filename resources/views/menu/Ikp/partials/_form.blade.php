@push('css')
<style>
    .ikp-back-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 0.42rem 0.9rem;
        border-radius: 8px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        color: #334155;
        font-size: 0.84rem;
        font-weight: 600;
        text-decoration: none;
        transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }
    .ikp-back-btn:hover {
        background: #f1f5f9;
        color: #0f172a;
        border-color: #94a3b8;
    }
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
        padding: 0.6rem 1.1rem;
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
    .ikp-tabs .nav-link:focus,
    .ikp-tabs .nav-link:focus-visible,
    .ikp-tabs .nav-link:active,
    .ikp-tabs .nav-link.active,
    .ikp-tabs .nav-link.active:focus,
    .ikp-tabs .nav-link.active:focus-visible {
        outline: none !important;
        box-shadow: none !important;
        border: none !important;
    }
    .ikp-tabs .nav-link.active {
        color: #ffffff !important;
        background: #007774 !important;
    }
    .ikp-card-tab {
        border: none;
        border-radius: 12px;
    }
    .ikp-field-label {
        font-weight: 600;
        color: #1e293b;
        font-size: 0.88rem;
        margin-bottom: 0.35rem;
    }
    .ikp-checkbox-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
        gap: 6px 14px;
        padding: 10px 12px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #fafbfc;
    }
    .ikp-risk-panel {
        border-radius: 10px;
        padding: 0.9rem 1.1rem;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        transition: background-color 0.2s ease, border-color 0.2s ease;
    }
    .ikp-risk-badge {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 6px;
        font-weight: 700;
        font-size: 0.84rem;
    }
    .icd-lookup-wrap {
        position: relative;
    }
    .icd-dropdown {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        z-index: 1050;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.12);
        max-height: 240px;
        overflow-y: auto;
        display: none;
    }
    .icd-dropdown-item {
        padding: 7px 12px;
        cursor: pointer;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.84rem;
    }
    .icd-dropdown-item:hover {
        background: #f0fdfa;
    }
    .faktor-group-box {
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 10px 12px;
        background: #ffffff;
        margin-bottom: 8px;
    }
    .faktor-group-title {
        font-size: 0.78rem;
        font-weight: 700;
        color: #007774;
        margin-bottom: 6px;
        text-transform: uppercase;
    }
    .checklist-card {
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 10px 12px;
        background: #fafbfc;
        height: 100%;
    }
    .checklist-card-title {
        font-size: 0.82rem;
        font-weight: 700;
        color: #25396f;
        margin-bottom: 8px;
    }

    /* Hilangkan ikon tanda seru di dalam kotak input/select; pindahkan ke atas editbox (di label) */
    #ikpForm .form-control.is-invalid,
    #ikpForm textarea.form-control.is-invalid {
        background-image: none !important;
        padding-right: 0.75rem !important;
        border-color: #dc2626 !important;
        box-shadow: 0 0 0 0.14rem rgba(220, 38, 38, 0.14);
    }
    #ikpForm .form-select.is-invalid {
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23343a40' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m2 5 6 6 6-6'/%3e%3c/svg%3e") !important;
        background-position: right 0.75rem center !important;
        background-size: 16px 12px !important;
        padding-right: 2.25rem !important;
        border-color: #dc2626 !important;
        box-shadow: 0 0 0 0.14rem rgba(220, 38, 38, 0.14);
    }
    #ikpForm .ikp-checkbox-grid.is-invalid,
    #ikpForm .ikp-checkbox-grid.border-danger,
    #ikpForm .ikp-radio-wrap.is-invalid {
        border: 1px solid #dc2626 !important;
        box-shadow: 0 0 0 0.14rem rgba(220, 38, 38, 0.12);
        border-radius: 8px;
    }
    .ikp-top-err-icon {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        color: #dc2626;
        font-size: 0.8rem;
        font-weight: 600;
        margin-left: 6px;
        vertical-align: middle;
    }
    .ikp-client-msg {
        color: #dc2626;
        font-size: 12px;
        margin-top: 0.25rem;
    }

    /* Skala tipografi sedang & nyaman dibaca untuk Form IKP */
    #ikpForm {
        font-size: 13.5px;
        line-height: 1.5;
    }
    #ikpForm .ikp-back-btn {
        font-size: 13px;
        padding: 0.45rem 0.9rem;
    }
    #ikpForm .ikp-tabs .nav-link {
        font-size: 13px;
        padding: 0.58rem 1.05rem;
    }
    #ikpForm h5 {
        font-size: 16px;
    }
    #ikpForm h6 {
        font-size: 14.5px;
    }
    #ikpForm .ikp-field-label,
    #ikpForm .form-label {
        font-size: 13.5px !important;
        margin-bottom: 0.35rem;
    }
    #ikpForm .form-control,
    #ikpForm .form-select,
    #ikpForm .form-control-sm,
    #ikpForm .form-select-sm,
    #ikpForm .input-group-text {
        font-size: 13.5px !important;
        padding: 0.44rem 0.72rem;
        line-height: 1.45;
    }
    #ikpForm .form-select,
    #ikpForm .form-select-sm {
        padding-right: 2.1rem;
    }
    #ikpForm .form-check {
        padding-left: 1.6em;
        margin-bottom: 0.25rem;
    }
    #ikpForm .form-check-input {
        width: 1.05em;
        height: 1.05em;
        margin-top: 0.22em;
        margin-left: 0;
        float: none;
    }
    #ikpForm .form-check > .form-check-input {
        float: left;
        margin-left: -1.6em;
    }
    #ikpForm .form-check-label {
        font-size: 13px !important;
        line-height: 1.45;
    }
    #ikpForm .ikp-checkbox-grid {
        grid-template-columns: repeat(auto-fill, minmax(235px, 1fr));
        gap: 6px 14px;
        padding: 10px 12px;
    }
    #ikpForm .form-text,
    #ikpForm .small,
    #ikpForm small {
        font-size: 12px !important;
        line-height: 1.45;
    }
    #ikpForm .invalid-feedback,
    #ikpForm .ikp-top-err-icon {
        font-size: 12px !important;
    }
    #ikpForm .faktor-group-title {
        font-size: 12.5px;
    }
    #ikpForm .checklist-card-title {
        font-size: 13.5px;
    }
    #ikpForm .icd-dropdown-item {
        font-size: 13px;
        padding: 7px 12px;
    }
    #ikpForm .ikp-risk-badge {
        font-size: 13px;
        padding: 4px 12px;
    }
    #ikpForm .btn {
        font-size: 13px;
    }
    #ikpForm .btn-sm {
        font-size: 12.5px;
        padding: 0.38rem 0.75rem;
    }
    #ikpForm table th {
        font-size: 12px !important;
    }
    #ikpForm table td {
        font-size: 13px !important;
    }
    #ikpForm .badge {
        font-size: 11.5px !important;
    }
</style>
@endpush

@php
    $selUnitTerkait = old('unit_terkait', $selectedPivots['unit_terkait'] ?? []);
    $selTipeHarm = old('tipe_harm', $selectedPivots['tipe_harm'] ?? []);
    $selFaktorL1 = old('faktor_kontributor', $selectedPivots['faktor_kontributor'] ?? []);
    $selFaktorL2 = old('faktor_sub', $selectedPivots['faktor_sub'] ?? []);
    $selFaktorL3 = old('faktor_subsub', $selectedPivots['faktor_subsub'] ?? []);

    $tglPelayananVal = old('tgl_pelayanan', $ikp->tgl_pelayanan ? $ikp->tgl_pelayanan->format('Y-m-d') : '');
    $tglWaktuVal = old('tgl_waktu_insiden', $ikp->tgl_waktu_insiden ? $ikp->tgl_waktu_insiden->format('Y-m-d\TH:i') : '');
    $tglInsidenDateVal = '';
    $waktuInsidenTimeVal = '';
    if (is_string($tglWaktuVal) && preg_match('/^(\d{4}-\d{2}-\d{2})[T ](\d{2}:\d{2})/', $tglWaktuVal, $mTgl)) {
        $tglInsidenDateVal = $mTgl[1];
        $waktuInsidenTimeVal = $mTgl[2];
    }
    $statusVal = old('status_laporan', $ikp->status_laporan ?: 'dilaporkan');
    $bisaInvestigasi = $bisaInvestigasi ?? \App\Services\Ikp\IkpAksesService::bisaInvestigasi(Auth::user());
@endphp

{{-- Tombol Kembali & Indikator Auto-Save --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <a href="{{ route('ikp.index') }}" class="ikp-back-btn">
        <i class="bi bi-arrow-left"></i> Kembali ke Daftar IKP
    </a>
    @if ($mode === 'create')
        <div class="d-flex align-items-center gap-2 small text-muted" id="ikpAutosaveBar">
            <span id="ikpAutosaveStatus" class="d-inline-flex align-items-center gap-1">
                @if (!empty($autosaveSavedAt))
                    <i class="bi bi-cloud-check text-success"></i>
                    <span>Tersimpan otomatis pukul {{ $autosaveSavedAt }}</span>
                @else
                    <i class="bi bi-cloud-check text-secondary"></i>
                    <span>Auto-save aktif</span>
                @endif
            </span>
            <button type="button" id="btnClearAutosave"
                    class="btn btn-link btn-sm p-0 text-decoration-none text-danger {{ empty($autosavePayload) ? 'd-none' : '' }}"
                    style="font-size: 0.78rem;">
                Bersihkan isian
            </button>
        </div>
    @endif
</div>

{{-- Header Status & Unit Pelapor (Khusus Tim Mutu; untuk Unit otomatis terisi di backend) --}}
@if ($isTimMutu)
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body py-3">
            <div class="row g-3 align-items-start">
                <div class="col-md-6">
                    <label class="ikp-field-label">Status Laporan <span class="text-danger">*</span></label>
                    @php
                        $activeStatusVal = ($statusVal === 'draft' || !$statusVal) ? 'dilaporkan' : $statusVal;
                    @endphp
                    <select name="status_laporan" id="status_laporan" class="form-select form-select-sm">
                        @foreach ($statusLabels as $k => $lbl)
                            @continue($k === 'draft')
                            <option value="{{ $k }}" {{ $activeStatusVal === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                    <div class="form-text small">Pilih <strong>Selesai</strong> hanya jika kolom wajib Hasil Investigasi sudah lengkap.</div>
                </div>
                <div class="col-md-6">
                    <label class="ikp-field-label">Unit Pelapor</label>
                    <select name="unit_id" class="form-select form-select-sm">
                        @foreach ($units as $u)
                            <option value="{{ $u->id }}" {{ (string) old('unit_id', $ikp->unit_id ?? Auth::user()->unit_id) === (string) $u->id ? 'selected' : '' }}>
                                {{ $u->nama_unit }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>
@elseif (Auth::user()->hasMultipleUnits())
    @php
        $myUnitIds = Auth::user()->unitIds();
        $myUnits = $units->filter(fn ($u) => in_array((int) $u->id, $myUnitIds, true));
    @endphp
    <input type="hidden" name="status_laporan" id="status_laporan" value="dilaporkan">
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body py-3">
            <div class="row g-3 align-items-center">
                <div class="col-md-6">
                    <label class="ikp-field-label">Unit Pelapor <span class="text-danger">*</span></label>
                    <select name="unit_id" class="form-select form-select-sm" required>
                        @foreach ($myUnits as $u)
                            <option value="{{ $u->id }}" {{ (string) old('unit_id', $ikp->unit_id ?? Auth::user()->unit_id) === (string) $u->id ? 'selected' : '' }}>
                                {{ $u->nama_unit }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text small">Pilih unit kerja yang melaporkan insiden ini.</div>
                </div>
            </div>
        </div>
    </div>
@else
    <input type="hidden" name="status_laporan" id="status_laporan" value="dilaporkan">
@endif

{{-- Navigasi Tab --}}
<ul class="nav nav-tabs ikp-tabs border-bottom-0" id="ikpTabNav" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="tab-a-btn" data-bs-toggle="tab" data-bs-target="#bagian-a" data-step-label="Data Pasien" type="button" role="tab">
            <i class="bi bi-person-vcard me-1"></i> Data Pasien
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="tab-b-btn" data-bs-toggle="tab" data-bs-target="#bagian-b" data-step-label="Rincian Kejadian" type="button" role="tab">
            <i class="bi bi-exclamation-octagon me-1"></i> Rincian Kejadian
        </button>
    </li>
    @if ($bisaInvestigasi)
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-c-btn" data-bs-toggle="tab" data-bs-target="#bagian-c" data-step-label="Hasil Investigasi & Analisa" type="button" role="tab">
                <i class="bi bi-clipboard2-check me-1"></i> Hasil Investigasi &amp; Analisa
            </button>
        </li>
    @endif
    @if ($mode === 'edit')
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-d-btn" data-bs-toggle="tab" data-bs-target="#bagian-d" data-step-label="Rekomendasi & Tindak Lanjut" type="button" role="tab">
                <i class="bi bi-journal-check me-1"></i> Rekomendasi &amp; Tindak Lanjut
            </button>
        </li>
        @if (!empty($canJustCulture) || $isTimMutu)
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-e-btn" data-bs-toggle="tab" data-bs-target="#bagian-e" data-step-label="Just Culture" type="button" role="tab">
                    <i class="bi bi-diagram-3 me-1"></i> Just Culture
                </button>
            </li>
        @endif
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-f-btn" data-bs-toggle="tab" data-bs-target="#bagian-f" data-step-label="Bukti Tindak Lanjut" type="button" role="tab">
                <i class="bi bi-paperclip me-1"></i> Bukti Tindak Lanjut
                @if (($ikp->attachments?->count() ?? 0) > 0)
                    <span class="badge rounded-pill bg-light text-dark ms-1" style="font-size: 0.7rem;">{{ $ikp->attachments->count() }}</span>
                @endif
            </button>
        </li>
    @endif
</ul>

<div class="card shadow-sm ikp-card-tab mb-4">
    <div class="card-body p-4">
        <div class="tab-content" id="ikpTabContent">

            {{-- ============================================================
                 DATA PASIEN
            ============================================================ --}}
            <div class="tab-pane fade show active" id="bagian-a" role="tabpanel">
                <h5 class="fw-bold text-dark mb-1">Data Pasien</h5>
                <p class="text-muted small mb-4">Seluruh kolom bertanda <span class="text-danger">*</span> wajib diisi.</p>

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="ikp-field-label">Nama Pasien <span class="text-danger">*</span></label>
                        <input type="text" name="nama_pasien" id="nama_pasien" maxlength="150"
                               value="{{ old('nama_pasien', $ikp->nama_pasien) }}"
                               placeholder="Contoh: Tn. A.S. / Ny. R.P."
                               class="form-control @error('nama_pasien') is-invalid @enderror" required>
                        @error('nama_pasien')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="ikp-field-label">No. RM <span class="text-danger">*</span></label>
                        <input type="text" name="no_rm" id="no_rm" maxlength="50"
                               value="{{ old('no_rm', $ikp->no_rm) }}"
                               placeholder="Contoh: 00-12-34-56"
                               class="form-control @error('no_rm') is-invalid @enderror" required>
                        @error('no_rm')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="ikp-field-label">Ruang <span class="text-danger">*</span></label>
                        <input type="text" name="ruang" id="ruang" maxlength="150"
                               value="{{ old('ruang', $ikp->ruang) }}"
                               placeholder="Contoh: Rawat Inap Lt. 3 / ICU / IGD"
                               class="form-control @error('ruang') is-invalid @enderror" required>
                        @error('ruang')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 mt-2">
                        <div class="alert alert-warning py-1 px-3 small mb-0 d-inline-flex align-items-center gap-1">
                            <i class="bi bi-shield-lock flex-shrink-0"></i>
                            <span>Pastikan mengisi menggunakan <strong>inisial</strong>, bukan nama lengkap</span>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="ikp-field-label">Umur — Tahun <span class="text-danger">*</span></label>
                        <input type="number" name="umur_tahun" id="umur_tahun" min="0" max="150" inputmode="numeric"
                               value="{{ old('umur_tahun', $mode === 'edit' ? $ikp->umur_tahun : '') }}"
                               placeholder="0"
                               class="form-control ikp-umur-input @error('umur_tahun') is-invalid @enderror">
                        @error('umur_tahun')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="ikp-field-label">Umur — Bulan <span class="text-muted fw-normal small">(opsional, default 0)</span></label>
                        <input type="number" name="umur_bulan" id="umur_bulan" min="0" max="11" inputmode="numeric"
                               value="{{ old('umur_bulan', $mode === 'edit' ? $ikp->umur_bulan : '') }}"
                               placeholder="0"
                               class="form-control ikp-umur-input @error('umur_bulan') is-invalid @enderror">
                        @error('umur_bulan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="ikp-field-label">Umur — Hari <span class="text-muted fw-normal small">(opsional, default 0)</span></label>
                        <input type="number" name="umur_hari" id="umur_hari" min="0" max="31" inputmode="numeric"
                               value="{{ old('umur_hari', $mode === 'edit' ? $ikp->umur_hari : '') }}"
                               placeholder="0"
                               class="form-control ikp-umur-input @error('umur_hari') is-invalid @enderror">
                        @error('umur_hari')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label class="ikp-field-label">Penanggung Biaya Pasien <span class="text-danger">*</span></label>
                        <select name="penanggung_biaya_kode" class="form-select @error('penanggung_biaya_kode') is-invalid @enderror" required>
                            <option value="">-- Pilih Penanggung Biaya --</option>
                            @foreach ($opsi->get('PENANGGUNG_BIAYA', collect()) as $item)
                                <option value="{{ $item->kode }}" {{ old('penanggung_biaya_kode', $ikp->penanggung_biaya_kode) === $item->kode ? 'selected' : '' }}>
                                    {{ $item->nama }}
                                </option>
                            @endforeach
                        </select>
                        @error('penanggung_biaya_kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label class="ikp-field-label">Jenis Kelamin <span class="text-danger">*</span></label>
                        <select name="jenis_kelamin_kode" class="form-select @error('jenis_kelamin_kode') is-invalid @enderror" required>
                            <option value="">-- Pilih Jenis Kelamin --</option>
                            @foreach ($opsi->get('JENIS_KELAMIN', collect()) as $item)
                                <option value="{{ $item->kode }}" {{ old('jenis_kelamin_kode', $ikp->jenis_kelamin_kode) === $item->kode ? 'selected' : '' }}>
                                    {{ $item->nama }}
                                </option>
                            @endforeach
                        </select>
                        @error('jenis_kelamin_kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label class="ikp-field-label">Tanggal Masuk RS / Pelayanan <span class="text-danger">*</span></label>
                        <input type="date" name="tgl_pelayanan" id="tgl_pelayanan"
                               value="{{ $tglPelayananVal }}"
                               class="form-control @error('tgl_pelayanan') is-invalid @enderror" required>
                        @error('tgl_pelayanan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            {{-- ============================================================
                 RINCIAN KEJADIAN
            ============================================================ --}}
            <div class="tab-pane fade" id="bagian-b" role="tabpanel">
                <h5 class="fw-bold text-dark mb-1">Rincian Kejadian</h5>
                <p class="text-muted small mb-4">Lengkapi detail insiden, kronologis, penilaian dampak & probabilitas, serta tindak lanjut segera.</p>

                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="ikp-field-label">Tanggal Insiden <span class="text-danger">*</span></label>
                        <input type="hidden" name="tgl_waktu_insiden" id="tgl_waktu_insiden" value="{{ $tglWaktuVal }}">
                        <input type="date" id="tgl_insiden_date"
                               value="{{ $tglInsidenDateVal }}"
                               class="form-control @error('tgl_waktu_insiden') is-invalid @enderror" required>
                        <div class="form-text small">Pilih tanggal kejadian dulu, lalu lanjut pilih jam.</div>
                        @error('tgl_waktu_insiden')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-3">
                        <label class="ikp-field-label">Waktu / Jam Insiden (WIB) <span class="text-danger">*</span></label>
                        <input type="time" id="waktu_insiden_time"
                               value="{{ $waktuInsidenTimeVal }}"
                               class="form-control @error('tgl_waktu_insiden') is-invalid @enderror" required>
                        <div class="form-text small">Format 24 jam (contoh: 14:30).</div>
                    </div>

                    <div class="col-md-6">
                        <label class="ikp-field-label">Insiden <span class="text-danger">*</span></label>
                        <input type="text" name="insiden" value="{{ old('insiden', $ikp->insiden) }}"
                               placeholder="Contoh: Pasien Jatuh, Salah Pemberian Obat"
                               class="form-control @error('insiden') is-invalid @enderror" required>
                        @error('insiden')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label class="ikp-field-label">Kronologis Insiden <span class="text-danger">*</span></label>
                        <div class="alert alert-warning py-2 px-3 small mb-2">
                            <i class="bi bi-shield-lock me-1"></i>
                            <strong>Perhatian Kerahasiaan:</strong> Pada narasi kronologis, nama pasien, dokter, perawat, petugas, dan pihak terkait wajib ditulis menggunakan <strong>INISIAL</strong> (contoh: Tn. A.S., dr. CA, Ns. R).
                        </div>
                        <textarea name="kronologis" rows="5"
                                  class="form-control @error('kronologis') is-invalid @enderror"
                                  placeholder="Tuliskan urutan kejadian secara kronologis lengkap dengan pukul/waktu..." required>{{ old('kronologis', $ikp->kronologis) }}</textarea>
                        @error('kronologis')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="ikp-field-label">Jenis Insiden <span class="text-danger">*</span></label>
                        <select name="jenis_insiden_kode" class="form-select @error('jenis_insiden_kode') is-invalid @enderror" required>
                            <option value="">-- Pilih Jenis Insiden --</option>
                            @foreach ($opsi->get('JENIS_INSIDEN', collect()) as $item)
                                <option value="{{ $item->kode }}" {{ old('jenis_insiden_kode', $ikp->jenis_insiden_kode) === $item->kode ? 'selected' : '' }}>
                                    {{ $item->nama }}
                                </option>
                            @endforeach
                        </select>
                        @error('jenis_insiden_kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="ikp-field-label">Insiden Terjadi pada Pasien (Spesialisasi) <span class="text-danger">*</span></label>
                        <select name="spesialisasi_kode" class="form-select @error('spesialisasi_kode') is-invalid @enderror" required>
                            <option value="">-- Pilih Spesialisasi --</option>
                            @foreach ($spesialisasiList as $sp)
                                <option value="{{ $sp->kode }}" {{ old('spesialisasi_kode', $ikp->spesialisasi_kode) === $sp->kode ? 'selected' : '' }}>
                                    {{ $sp->nama }}
                                </option>
                            @endforeach
                        </select>
                        @error('spesialisasi_kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    {{-- Dampak, Probabilitas & Pemetaan Matriks Risiko 5x5 Permenkes --}}
                    <div class="col-md-6">
                        <label class="ikp-field-label">Probabilitas / Frekuensi <span class="text-danger">*</span></label>
                        <select name="probabilitas_kode" id="probabilitas_kode" class="form-select @error('probabilitas_kode') is-invalid @enderror" required>
                            <option value="">-- Pilih Level Probabilitas --</option>
                            @foreach ($probabilitasList as $p)
                                <option value="{{ $p->kode }}" {{ old('probabilitas_kode', $ikp->probabilitas_kode) === $p->kode ? 'selected' : '' }}>
                                    [Level {{ $p->skor }}] {{ $p->kategori }} — {{ $p->keterangan_frekuensi }}
                                </option>
                            @endforeach
                        </select>
                        @error('probabilitas_kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="ikp-field-label">Dampak Klinis terhadap Pasien <span class="text-danger">*</span></label>
                        <select name="dampak_kode" id="dampak_kode" class="form-select @error('dampak_kode') is-invalid @enderror" required>
                            <option value="">-- Pilih Level Dampak --</option>
                            @foreach ($dampakList as $d)
                                <option value="{{ $d->kode }}" {{ old('dampak_kode', $ikp->dampak_kode) === $d->kode ? 'selected' : '' }}>
                                    [Level {{ $d->skor }}] {{ $d->kategori }} — {{ Str::limit($d->definisi, 65) }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text small" id="dampakDefinisiHint"></div>
                        @error('dampak_kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label class="ikp-field-label">Risk Grading Matrix 5&times;5 Permenkes (Otomatis)</label>
                        <div id="ikpRiskPanel" class="ikp-risk-panel">
                            <div class="row g-2 align-items-center">
                                <div class="col-md-3">
                                    <label class="small text-muted d-block mb-1">Skor Risiko</label>
                                    <input type="text" id="riskScoreReadonly" class="form-control form-control-sm fw-bold bg-white"
                                           value="{{ $ikp->skor_risiko ?? '-' }}" readonly>
                                </div>
                                <div class="col-md-3">
                                    <label class="small text-muted d-block mb-1" for="grade_risiko_select">Pita Risiko</label>
                                    <select name="grade_risiko" id="grade_risiko_select"
                                            class="form-select form-select-sm fw-bold @error('grade_risiko') is-invalid @enderror"
                                            style="transition: background-color 0.15s ease, color 0.15s ease;">
                                        <option value="" style="background: #ffffff; color: #0f172a;">-- Pilih Pita Risiko --</option>
                                        @foreach ($gradeList as $gOpt)
                                            <option value="{{ $gOpt->grade }}"
                                                    style="background: #ffffff; color: #0f172a;"
                                                    {{ old('grade_risiko', $ikp->grade_risiko) === $gOpt->grade ? 'selected' : '' }}>
                                                {{ $gOpt->label }}
                                            </option>
                                        @endforeach
                                        @if ($ikp->grade_risiko && !$gradeList->contains('grade', $ikp->grade_risiko) && isset($gradesByKey[$ikp->grade_risiko]))
                                            <option value="{{ $ikp->grade_risiko }}" style="background: #ffffff; color: #0f172a;" selected>
                                                {{ $gradesByKey[$ikp->grade_risiko]->label }} (Nonaktif)
                                            </option>
                                        @endif
                                    </select>
                                    @error('grade_risiko')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="small text-muted d-block mb-1">Rekomendasi Tindak Lanjut</label>
                                    <div id="riskTindakLanjutText" class="small text-dark">
                                        Skor, pita risiko, dan rekomendasi tindak lanjut akan muncul otomatis setelah Probabilitas dan Dampak dipilih.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="ikp-field-label">Orang Pertama yang Melaporkan <span class="text-danger">*</span></label>
                        <select name="pelapor_pertama_kode" class="form-select @error('pelapor_pertama_kode') is-invalid @enderror" required>
                            <option value="">-- Pilih Pelapor --</option>
                            @foreach ($opsi->get('PELAPOR_PERTAMA', collect()) as $item)
                                <option value="{{ $item->kode }}" {{ old('pelapor_pertama_kode', $ikp->pelapor_pertama_kode) === $item->kode ? 'selected' : '' }}>
                                    {{ $item->nama }}
                                </option>
                            @endforeach
                        </select>
                        @error('pelapor_pertama_kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label class="ikp-field-label">Insiden Menyangkut Pasien <span class="text-danger">*</span></label>
                        <select name="kategori_pasien_kode" class="form-select @error('kategori_pasien_kode') is-invalid @enderror" required>
                            <option value="">-- Pilih Kategori Pasien --</option>
                            @foreach ($opsi->get('KATEGORI_PASIEN', collect()) as $item)
                                <option value="{{ $item->kode }}" {{ old('kategori_pasien_kode', $ikp->kategori_pasien_kode) === $item->kode ? 'selected' : '' }}>
                                    {{ $item->nama }}
                                </option>
                            @endforeach
                        </select>
                        @error('kategori_pasien_kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label class="ikp-field-label">Tempat Insiden <span class="text-danger">*</span></label>
                        <select name="tempat_insiden_kode" id="tempat_insiden_kode" class="form-select @error('tempat_insiden_kode') is-invalid @enderror" required>
                            <option value="">-- Pilih Tempat Insiden --</option>
                            @foreach ($opsi->get('TEMPAT_INSIDEN', collect()) as $item)
                                <option value="{{ $item->kode }}" {{ old('tempat_insiden_kode', $ikp->tempat_insiden_kode) === $item->kode ? 'selected' : '' }}>
                                    {{ $item->nama }}
                                </option>
                            @endforeach
                        </select>
                        @error('tempat_insiden_kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12" id="wrap_tempat_detail">
                        <label class="ikp-field-label">Sebutkan Lokasi Spesifik <span class="text-danger">*</span></label>
                        <input type="text" name="tempat_insiden_detail" value="{{ old('tempat_insiden_detail', $ikp->tempat_insiden_detail) }}"
                               placeholder="Contoh: Ruang Rawat Inap Lt. 3, Ruang OK 2, Farmasi Rawat Jalan"
                               class="form-control @error('tempat_insiden_detail') is-invalid @enderror" required>
                        @error('tempat_insiden_detail')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label class="ikp-field-label">Unit / Departemen Terkait Penyebab Insiden <span class="text-danger">*</span></label>
                        <div class="ikp-checkbox-grid @error('unit_terkait') border-danger @enderror">
                            @foreach ($opsi->get('UNIT_TERKAIT', collect()) as $item)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="unit_terkait[]"
                                           id="ut_{{ $item->kode }}" value="{{ $item->kode }}"
                                           {{ in_array($item->kode, $selUnitTerkait, true) ? 'checked' : '' }}>
                                    <label class="form-check-label small" for="ut_{{ $item->kode }}">{{ $item->nama }}</label>
                                </div>
                            @endforeach
                        </div>
                        @error('unit_terkait')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label class="ikp-field-label">Tindak Lanjut yang Dilakukan Segera Setelah Kejadian, dan Hasilnya <span class="text-danger">*</span></label>
                        <textarea name="tindak_lanjut_segera" rows="3"
                                  class="form-control @error('tindak_lanjut_segera') is-invalid @enderror"
                                  placeholder="Jelaskan tindakan cepat yang dilakukan dan hasil/kondisi pasien setelahnya..." required>{{ old('tindak_lanjut_segera', $ikp->tindak_lanjut_segera) }}</textarea>
                        @error('tindak_lanjut_segera')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    @php
                        $tlOlehSelected = old('tindak_lanjut_oleh_kode', $ikp->tindak_lanjut_oleh_kode);
                        $showTlOlehDetail = in_array($tlOlehSelected, \App\Models\Ikp\Ikp::TINDAK_LANJUT_DETAIL_CODES, true);
                    @endphp
                    <div class="col-md-6">
                        <label class="ikp-field-label">Tindak Lanjut Dilakukan Oleh <span class="text-danger">*</span></label>
                        <select name="tindak_lanjut_oleh_kode" id="tindak_lanjut_oleh_kode" class="form-select @error('tindak_lanjut_oleh_kode') is-invalid @enderror" required>
                            <option value="">-- Pilih Pelaksana --</option>
                            @foreach ($opsi->get('TINDAK_LANJUT_OLEH', collect()) as $item)
                                <option value="{{ $item->kode }}" {{ $tlOlehSelected === $item->kode ? 'selected' : '' }}>
                                    {{ $item->nama }}
                                </option>
                            @endforeach
                        </select>
                        @error('tindak_lanjut_oleh_kode')<div class="invalid-feedback">{{ $message }}</div>@enderror

                        <div id="wrap_tindak_lanjut_oleh_detail" class="mt-2 {{ $showTlOlehDetail ? '' : 'd-none' }}">
                            <label class="ikp-field-label mb-1" for="tindak_lanjut_oleh_detail">Terdiri dari...</label>
                            <textarea name="tindak_lanjut_oleh_detail" id="tindak_lanjut_oleh_detail" rows="2" maxlength="1000"
                                      class="form-control @error('tindak_lanjut_oleh_detail') is-invalid @enderror"
                                      placeholder="Sebutkan anggota tim atau petugas lainnya yang melakukan tindak lanjut...">{{ old('tindak_lanjut_oleh_detail', $ikp->tindak_lanjut_oleh_detail) }}</textarea>
                            @error('tindak_lanjut_oleh_detail')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="ikp-field-label d-block">Apakah Kejadian yang Sama Pernah Terjadi pada Pelayanan Lain? <span class="text-danger">*</span></label>
                        <div class="d-flex gap-4 py-2 px-2 ikp-radio-wrap @error('insiden_sama_pelayanan_lain_kode') is-invalid @enderror" id="wrap_insiden_sama">
                            @foreach ($opsi->get('YA_TIDAK', collect()) as $item)
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="insiden_sama_pelayanan_lain_kode"
                                           id="yt_{{ $item->kode }}" value="{{ $item->kode }}"
                                           {{ old('insiden_sama_pelayanan_lain_kode', $ikp->insiden_sama_pelayanan_lain_kode) === $item->kode ? 'checked' : '' }} required>
                                    <label class="form-check-label" for="yt_{{ $item->kode }}">{{ $item->nama }}</label>
                                </div>
                            @endforeach
                        </div>
                        @error('insiden_sama_pelayanan_lain_kode')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    @if (!$bisaInvestigasi)
                        <div class="col-12 mt-2">
                            <div class="alert alert-info py-2 px-3 small mb-0 border-0" style="background: #f0fdfa; color: #0f766e; border-left: 3px solid #007774 !important;">
                                <i class="bi bi-info-circle-fill me-1"></i>
                                <strong>Mode Lapor Awal:</strong> Anda cukup melengkapi <strong>Data Pasien</strong> dan <strong>Rincian Kejadian</strong> lalu klik <strong>Simpan Laporan IKP</strong>. Hasil Investigasi &amp; Analisa Sederhana akan dilengkapi oleh Koordinator / Manager unit Anda.
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- ============================================================
                 HASIL INVESTIGASI & ANALISA (KOORDINATOR / MANAGER / TIM MUTU)
            ============================================================ --}}
            @if ($bisaInvestigasi)
                <div class="tab-pane fade" id="bagian-c" role="tabpanel">
                    <h5 class="fw-bold text-dark mb-1">Hasil Investigasi dan Analisa</h5>
                    <p class="text-muted small mb-4">
                        Lengkapi seluruh kolom bertanda <span class="text-danger">*</span> sebelum mengirimkan laporan final.
                    </p>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="ikp-field-label">Tipe Insiden <span class="text-danger">*</span></label>
                            <select name="tipe_insiden_kode" id="tipe_insiden_kode" class="form-select @error('tipe_insiden_kode') is-invalid @enderror">
                                <option value="">-- Pilih Tipe Insiden --</option>
                                @foreach ($tipeInsidenList as $ti)
                                    <option value="{{ $ti->kode }}" {{ old('tipe_insiden_kode', $ikp->tipe_insiden_kode) === $ti->kode ? 'selected' : '' }}>
                                        {{ $ti->nama }}
                                    </option>
                                @endforeach
                            </select>
                            @error('tipe_insiden_kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="ikp-field-label">Sub Tipe Insiden <span class="text-danger">*</span></label>
                            <select name="sub_tipe_insiden_kode" id="sub_tipe_insiden_kode"
                                    data-initial="{{ old('sub_tipe_insiden_kode', $ikp->sub_tipe_insiden_kode) }}"
                                    class="form-select @error('sub_tipe_insiden_kode') is-invalid @enderror">
                                <option value="">-- Pilih Tipe Insiden terlebih dahulu --</option>
                            </select>
                            @error('sub_tipe_insiden_kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12">
                            <label class="ikp-field-label">Tipe Harm (Dampak yang Terjadi Akibat Insiden) <span class="text-danger">*</span></label>
                            <div class="ikp-checkbox-grid @error('tipe_harm') border-danger @enderror">
                                @foreach ($opsi->get('TIPE_HARM', collect()) as $item)
                                    <div class="form-check">
                                        <input class="form-check-input tipe-harm-cb" type="checkbox" name="tipe_harm[]"
                                               id="th_{{ $item->kode }}" value="{{ $item->kode }}"
                                               {{ in_array($item->kode, $selTipeHarm, true) ? 'checked' : '' }}>
                                        <label class="form-check-label small" for="th_{{ $item->kode }}">{{ $item->nama }}</label>
                                    </div>
                                @endforeach
                            </div>
                            @error('tipe_harm')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6 d-none" id="wrap_icd_cedera">
                            <label class="ikp-field-label">Cedera (Lookup ICD-10 Bab XIX) <span class="text-danger">*</span></label>
                            <div class="icd-lookup-wrap">
                                <div class="input-group input-group-sm mb-1">
                                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                                    <input type="text" class="form-control icd-search-input" data-kelompok="cedera"
                                           data-kode-target="cedera_icd10_kode" data-desc-target="cedera_icd10_deskripsi"
                                           placeholder="Cari kode/deskripsi blok ICD-10 cedera (mis. S00, luka bakar)...">
                                </div>
                                <div class="icd-dropdown"></div>
                            </div>
                            <div class="row g-2">
                                <div class="col-4">
                                    <input type="text" name="cedera_icd10_kode" id="cedera_icd10_kode"
                                           value="{{ old('cedera_icd10_kode', $ikp->cedera_icd10_kode) }}"
                                           placeholder="Kode (mis. S00)"
                                           class="form-control form-control-sm @error('cedera_icd10_kode') is-invalid @enderror">
                                    @error('cedera_icd10_kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-8">
                                    <input type="text" name="cedera_icd10_deskripsi" id="cedera_icd10_deskripsi"
                                           value="{{ old('cedera_icd10_deskripsi', $ikp->cedera_icd10_deskripsi) }}"
                                           placeholder="Deskripsi cedera"
                                           class="form-control form-control-sm">
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 d-none" id="wrap_icd_kausa">
                            <label class="ikp-field-label">Kausa Cedera (Lookup ICD-10 Bab XX) <span class="text-danger">*</span></label>
                            <div class="icd-lookup-wrap">
                                <div class="input-group input-group-sm mb-1">
                                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                                    <input type="text" class="form-control icd-search-input" data-kelompok="kausa"
                                           data-kode-target="kausa_cedera_icd10_kode" data-desc-target="kausa_cedera_icd10_deskripsi"
                                           placeholder="Cari kode/deskripsi kausa (mis. W01, jatuh, obat)...">
                                </div>
                                <div class="icd-dropdown"></div>
                            </div>
                            <div class="row g-2">
                                <div class="col-4">
                                    <input type="text" name="kausa_cedera_icd10_kode" id="kausa_cedera_icd10_kode"
                                           value="{{ old('kausa_cedera_icd10_kode', $ikp->kausa_cedera_icd10_kode) }}"
                                           placeholder="Kode (mis. W01)"
                                           class="form-control form-control-sm @error('kausa_cedera_icd10_kode') is-invalid @enderror">
                                    @error('kausa_cedera_icd10_kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-8">
                                    <input type="text" name="kausa_cedera_icd10_deskripsi" id="kausa_cedera_icd10_deskripsi"
                                           value="{{ old('kausa_cedera_icd10_deskripsi', $ikp->kausa_cedera_icd10_deskripsi) }}"
                                           placeholder="Deskripsi kausa cedera"
                                           class="form-control form-control-sm">
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 d-none" id="wrap_icd_patofisiologi">
                            <label class="ikp-field-label">Diagnosa Patofisiologi (ICD-10 A00-R99) <span class="text-danger">*</span></label>
                            <div class="icd-lookup-wrap">
                                <div class="input-group input-group-sm mb-1">
                                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                                    <input type="text" class="form-control icd-search-input" data-kelompok="patofisiologi"
                                           data-kode-target="diagnosa_patofisiologi_kode" data-desc-target="diagnosa_patofisiologi_deskripsi"
                                           placeholder="Cari referensi ICD-10 patofisiologi atau ketik kode...">
                                </div>
                                <div class="icd-dropdown"></div>
                            </div>
                            <div class="row g-2">
                                <div class="col-4">
                                    <input type="text" name="diagnosa_patofisiologi_kode" id="diagnosa_patofisiologi_kode"
                                           value="{{ old('diagnosa_patofisiologi_kode', $ikp->diagnosa_patofisiologi_kode) }}"
                                           placeholder="Kode (mis. T78.4)"
                                           class="form-control form-control-sm @error('diagnosa_patofisiologi_kode') is-invalid @enderror">
                                    @error('diagnosa_patofisiologi_kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-8">
                                    <input type="text" name="diagnosa_patofisiologi_deskripsi" id="diagnosa_patofisiologi_deskripsi"
                                           value="{{ old('diagnosa_patofisiologi_deskripsi', $ikp->diagnosa_patofisiologi_deskripsi) }}"
                                           placeholder="Deskripsi diagnosa patofisiologi"
                                           class="form-control form-control-sm">
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="ikp-field-label">Derajat Harm (Opsional, WHO ICPS)</label>
                            <select name="derajat_harm_kode" class="form-select @error('derajat_harm_kode') is-invalid @enderror">
                                <option value="">-- Opsional --</option>
                                @foreach ($opsi->get('DERAJAT_HARM', collect()) as $item)
                                    <option value="{{ $item->kode }}" {{ old('derajat_harm_kode', $ikp->derajat_harm_kode) === $item->kode ? 'selected' : '' }}>
                                        {{ $item->nama }}
                                    </option>
                                @endforeach
                            </select>
                            @error('derajat_harm_kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12">
                            <label class="ikp-field-label">Masalah (CMP / SDP) <span class="text-danger">*</span></label>
                            <textarea name="masalah" rows="3" class="form-control @error('masalah') is-invalid @enderror"
                                      placeholder="Uraikan masalah asuhan pelayanan (CMP) dan/atau masalah pelayanan (SDP)...">{{ old('masalah', $ikp->masalah) }}</textarea>
                            @error('masalah')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="ikp-field-label">Penyebab Langsung (Immediate Cause) <span class="text-danger">*</span></label>
                            <textarea name="penyebab_langsung" rows="3" class="form-control @error('penyebab_langsung') is-invalid @enderror">{{ old('penyebab_langsung', $ikp->penyebab_langsung) }}</textarea>
                            @error('penyebab_langsung')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="ikp-field-label">Akar Masalah (Root Cause) <span class="text-danger">*</span></label>
                            <textarea name="akar_masalah" rows="3" class="form-control @error('akar_masalah') is-invalid @enderror">{{ old('akar_masalah', $ikp->akar_masalah) }}</textarea>
                            @error('akar_masalah')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="ikp-field-label">Root Cause (Kategori) <span class="text-danger">*</span></label>
                            <select name="root_cause_kategori_kode" id="root_cause_kategori_kode" class="form-select @error('root_cause_kategori_kode') is-invalid @enderror">
                                <option value="">-- Pilih Kategori Root Cause --</option>
                                @foreach ($rootCauseList as $rc)
                                    <option value="{{ $rc->kode }}" {{ old('root_cause_kategori_kode', $ikp->root_cause_kategori_kode) === $rc->kode ? 'selected' : '' }}>
                                        {{ $rc->nama }}
                                    </option>
                                @endforeach
                            </select>
                            @error('root_cause_kategori_kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="ikp-field-label">Sub Root Cause <span class="text-danger">*</span></label>
                            <select name="root_cause_sub_kode" id="root_cause_sub_kode"
                                    data-initial="{{ old('root_cause_sub_kode', $ikp->root_cause_sub_kode) }}"
                                    class="form-select @error('root_cause_sub_kode') is-invalid @enderror">
                                <option value="">-- Pilih Kategori Root Cause terlebih dahulu --</option>
                            </select>
                            @error('root_cause_sub_kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="ikp-field-label">Orang yang Terlibat sebagai Penyebab Langsung <span class="text-danger">*</span></label>
                            <select name="orang_terlibat_kode" id="orang_terlibat_kode" class="form-select @error('orang_terlibat_kode') is-invalid @enderror">
                                <option value="">-- Pilih Orang yang Terlibat --</option>
                                @foreach ($orangTerlibatList as $ot)
                                    <option value="{{ $ot->kode }}" {{ old('orang_terlibat_kode', $ikp->orang_terlibat_kode) === $ot->kode ? 'selected' : '' }}>
                                        {{ $ot->nama }}
                                    </option>
                                @endforeach
                            </select>
                            @error('orang_terlibat_kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6" id="wrap_orang_terlibat_jenis">
                            <label class="ikp-field-label">Jenis Tenaga <span class="text-danger" id="req_jenis_tenaga">*</span></label>
                            <select name="orang_terlibat_jenis_kode" id="orang_terlibat_jenis_kode"
                                    data-initial="{{ old('orang_terlibat_jenis_kode', $ikp->orang_terlibat_jenis_kode) }}"
                                    class="form-select @error('orang_terlibat_jenis_kode') is-invalid @enderror">
                                <option value="">-- Pilih Orang yang Terlibat terlebih dahulu --</option>
                            </select>
                            @error('orang_terlibat_jenis_kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="ikp-field-label">Proses / Fase Pelayanan <span class="text-danger">*</span></label>
                            <select name="proses_level1_kode" id="proses_level1_kode" class="form-select @error('proses_level1_kode') is-invalid @enderror">
                                <option value="">-- Pilih Proses --</option>
                                @foreach ($prosesLevel1List as $pr)
                                    <option value="{{ $pr->kode }}" {{ old('proses_level1_kode', $ikp->proses_level1_kode) === $pr->kode ? 'selected' : '' }}>
                                        {{ $pr->nama }}
                                    </option>
                                @endforeach
                            </select>
                            @error('proses_level1_kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="ikp-field-label">Sub Proses <span class="text-danger">*</span></label>
                            <select name="proses_level2_kode" id="proses_level2_kode"
                                    data-initial="{{ old('proses_level2_kode', $ikp->proses_level2_kode) }}"
                                    class="form-select @error('proses_level2_kode') is-invalid @enderror">
                                <option value="">-- Pilih Proses terlebih dahulu --</option>
                            </select>
                            @error('proses_level2_kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4" id="wrap_proses_level3">
                            <label class="ikp-field-label">Sub Sub Proses</label>
                            <select name="proses_level3_kode" id="proses_level3_kode"
                                    data-initial="{{ old('proses_level3_kode', $ikp->proses_level3_kode) }}"
                                    class="form-select @error('proses_level3_kode') is-invalid @enderror">
                                <option value="">-- Pilih Sub Proses terlebih dahulu --</option>
                            </select>
                            @error('proses_level3_kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12">
                            <label class="ikp-field-label">Faktor Kontributor <span class="text-danger">*</span></label>
                            <div class="ikp-checkbox-grid @error('faktor_kontributor') border-danger @enderror">
                                @foreach ($faktorLevel1List as $fk)
                                    <div class="form-check">
                                        <input class="form-check-input faktor-l1-cb" type="checkbox" name="faktor_kontributor[]"
                                               id="fk1_{{ $fk->kode }}" value="{{ $fk->kode }}"
                                               {{ in_array($fk->kode, $selFaktorL1, true) ? 'checked' : '' }}>
                                        <label class="form-check-label small fw-semibold" for="fk1_{{ $fk->kode }}">{{ $fk->nama }}</label>
                                    </div>
                                @endforeach
                            </div>
                            @error('faktor_kontributor')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12">
                            <label class="ikp-field-label">Sub Komponen Faktor <span class="text-danger">*</span></label>
                            <div id="faktor_sub_container" class="p-2 rounded border bg-light small text-muted">
                                Pilih minimal satu Faktor Kontributor di atas untuk menampilkan Sub Komponen.
                            </div>
                            @error('faktor_sub')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12">
                            <label class="ikp-field-label">Sub Sub Komponen Faktor (Opsional)</label>
                            <div id="faktor_subsub_container" class="p-2 rounded border bg-light small text-muted">
                                Pilih Sub Komponen Faktor di atas untuk menampilkan rincian Sub Sub Komponen.
                            </div>
                            @error('faktor_subsub')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12 mt-2">
                            <label class="ikp-field-label">Faktor Mitigasi (Opsional)</label>
                            <div class="row g-2">
                                @foreach ([
                                    'mitigasi_pasien' => 'Untuk Pasien',
                                    'mitigasi_fasyankes' => 'Untuk Fasyankes',
                                    'mitigasi_penyebab' => 'Untuk Faktor Penyebab Terkait',
                                ] as $field => $subTitle)
                                    @php $checkedList = old($field, $selectedPivots[$field] ?? []); @endphp
                                    <div class="col-md-4">
                                        <div class="checklist-card">
                                            <div class="checklist-card-title">{{ $subTitle }}</div>
                                            @foreach ($checklistGroups[$field] ?? collect() as $ck)
                                                <div class="form-check mb-1">
                                                    <input class="form-check-input" type="checkbox" name="{{ $field }}[]"
                                                           id="{{ $field }}_{{ $ck->kode }}" value="{{ $ck->kode }}"
                                                           {{ in_array($ck->kode, $checkedList, true) ? 'checked' : '' }}>
                                                    <label class="form-check-label small" for="{{ $field }}_{{ $ck->kode }}">{{ $ck->nama }}</label>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="ikp-field-label">Cara Mendeteksi Insiden <span class="text-danger">*</span></label>
                            <select name="cara_deteksi_kode" class="form-select @error('cara_deteksi_kode') is-invalid @enderror">
                                <option value="">-- Pilih Cara Deteksi --</option>
                                @foreach ($opsi->get('CARA_DETEKSI', collect()) as $item)
                                    <option value="{{ $item->kode }}" {{ old('cara_deteksi_kode', $ikp->cara_deteksi_kode) === $item->kode ? 'selected' : '' }}>
                                        {{ $item->nama }}
                                    </option>
                                @endforeach
                            </select>
                            @error('cara_deteksi_kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="ikp-field-label">Dampak pada Fasyankes <span class="text-danger">*</span></label>
                            <select name="dampak_fasyankes_kode" class="form-select @error('dampak_fasyankes_kode') is-invalid @enderror">
                                <option value="">-- Pilih Dampak pada Fasyankes --</option>
                                @foreach ($opsi->get('DAMPAK_FASYANKES', collect()) as $item)
                                    <option value="{{ $item->kode }}" {{ old('dampak_fasyankes_kode', $ikp->dampak_fasyankes_kode) === $item->kode ? 'selected' : '' }}>
                                        {{ $item->nama }}
                                    </option>
                                @endforeach
                            </select>
                            @error('dampak_fasyankes_kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="ikp-field-label">Rekomendasi <span class="text-danger">*</span></label>
                            <textarea name="rekomendasi" rows="3" class="form-control @error('rekomendasi') is-invalid @enderror">{{ old('rekomendasi', $ikp->rekomendasi) }}</textarea>
                            @error('rekomendasi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="ikp-field-label">Tindakan yang Akan Dilakukan <span class="text-danger">*</span></label>
                            <textarea name="tindakan_akan_dilakukan" rows="3" class="form-control @error('tindakan_akan_dilakukan') is-invalid @enderror">{{ old('tindakan_akan_dilakukan', $ikp->tindakan_akan_dilakukan) }}</textarea>
                            @error('tindakan_akan_dilakukan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12 mt-2">
                            <label class="ikp-field-label">Tindakan Perbaikan (Opsional)</label>
                            <div class="row g-2">
                                @foreach ([
                                    'perbaikan_pasien' => 'Kepada Pasien',
                                    'perbaikan_fasyankes' => 'Kepada Fasyankes',
                                ] as $field => $subTitle)
                                    @php $checkedList = old($field, $selectedPivots[$field] ?? []); @endphp
                                    <div class="col-md-6">
                                        <div class="checklist-card">
                                            <div class="checklist-card-title">{{ $subTitle }}</div>
                                            @foreach ($checklistGroups[$field] ?? collect() as $ck)
                                                <div class="form-check mb-1">
                                                    <input class="form-check-input" type="checkbox" name="{{ $field }}[]"
                                                           id="{{ $field }}_{{ $ck->kode }}" value="{{ $ck->kode }}"
                                                           {{ in_array($ck->kode, $checkedList, true) ? 'checked' : '' }}>
                                                    <label class="form-check-label small" for="{{ $field }}_{{ $ck->kode }}">{{ $ck->nama }}</label>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="col-12 mt-2">
                            <label class="ikp-field-label">Tindakan untuk Mengurangi Risiko (Opsional)</label>
                            <div class="row g-2">
                                @foreach ([
                                    'risiko_pasien' => 'Kepada Pasien',
                                    'risiko_petugas' => 'Kepada Petugas',
                                    'risiko_fasyankes' => 'Untuk Fasyankes / Lingkungan',
                                    'risiko_faktor' => 'Faktor yang Mempengaruhi',
                                ] as $field => $subTitle)
                                    @php $checkedList = old($field, $selectedPivots[$field] ?? []); @endphp
                                    <div class="col-md-6">
                                        <div class="checklist-card">
                                            <div class="checklist-card-title">{{ $subTitle }}</div>
                                            @foreach ($checklistGroups[$field] ?? collect() as $ck)
                                                <div class="form-check mb-1">
                                                    <input class="form-check-input" type="checkbox" name="{{ $field }}[]"
                                                           id="{{ $field }}_{{ $ck->kode }}" value="{{ $ck->kode }}"
                                                           {{ in_array($ck->kode, $checkedList, true) ? 'checked' : '' }}>
                                                    <label class="form-check-label small" for="{{ $field }}_{{ $ck->kode }}">{{ $ck->nama }}</label>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="ikp-field-label">Pembelajaran <span class="text-danger">*</span></label>
                            <textarea name="pembelajaran" rows="3" class="form-control @error('pembelajaran') is-invalid @enderror"
                                      placeholder="Pelajaran penting bagi unit / rumah sakit...">{{ old('pembelajaran', $ikp->pembelajaran) }}</textarea>
                            @error('pembelajaran')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="ikp-field-label">Safety Alert <span class="text-danger">*</span></label>
                            <textarea name="safety_alert" rows="3" class="form-control @error('safety_alert') is-invalid @enderror"
                                      placeholder="Peringatan keselamatan yang perlu disebarluaskan...">{{ old('safety_alert', $ikp->safety_alert) }}</textarea>
                            @error('safety_alert')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            @endif

                @if ($mode === 'edit')
                    {{-- ============================================================
                         TAB 4: REKOMENDASI & TINDAK LANJUT (TIM MUTU / READ-ONLY UNIT)
                    ============================================================ --}}
                    <div class="tab-pane fade" id="bagian-d" role="tabpanel">
                        @include('menu.Ikp.partials._tab_rekomendasi', ['standaloneForm' => false])
                    </div>

                    @if (!empty($canJustCulture) || $isTimMutu)
                        {{-- ============================================================
                             TAB 5: JUST CULTURE (TIM MUTU & MANAGER UNIT BINAAN)
                        ============================================================ --}}
                        <div class="tab-pane fade" id="bagian-e" role="tabpanel">
                            @include('menu.Ikp.partials._tab_just_culture', ['standaloneForm' => false])
                        </div>
                    @endif

                    {{-- ============================================================
                         TAB 6: BUKTI TINDAK LANJUT (UNIT & TIM MUTU)
                    ============================================================ --}}
                    <div class="tab-pane fade" id="bagian-f" role="tabpanel">
                        @include('menu.Ikp.partials._attachments_upload', ['standaloneForm' => false])
                    </div>
                @endif

        </div>
    </div>

    {{-- Satu Footer Wizard Terpadu (adaptif sesuai step aktif) --}}
    <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3 px-4 border-top"
         id="ikpWizardFooter" data-mode="{{ $mode }}" data-has-tab-c="{{ $bisaInvestigasi ? '1' : '0' }}" data-is-tim-mutu="{{ $isTimMutu ? '1' : '0' }}">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('ikp.index') }}" class="btn btn-outline-secondary" id="btnWizardCancel">
                Batal
            </a>
            <button type="button" class="btn btn-outline-secondary d-none" id="btnWizardPrev">
                <i class="bi bi-arrow-left me-1"></i> Sebelumnya
            </button>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-primary fw-semibold" id="btnWizardNext">
                Lanjut ke Rincian Kejadian <i class="bi bi-arrow-right ms-1"></i>
            </button>
            <button type="submit" class="btn btn-primary fw-semibold px-4 d-none" id="btnWizardSubmit">
                <i class="bi bi-save me-1"></i> {{ $mode === 'edit' ? 'Simpan Perubahan' : 'Simpan Laporan IKP' }}
            </button>
        </div>
    </div>
</div>
