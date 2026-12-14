@extends('layouts.app')

@section('title', 'Pemantauan & Tindak Lanjut Risk Register')
@section('subtitle', ($kategoriLabels[$risk->kategori] ?? ucfirst($risk->kategori)) . ' · ' . ($risk->unit?->nama_unit ?? 'Tingkat RS') . ' · ' . $bulanLabel . ' ' . $selectedTahun)

@push('css')
<style>
    .mrm-card {
        background: #ffffff;
        border: 1px solid #e9eef5;
        border-radius: 14px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .mr-cat-badge {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 6px;
        font-size: 0.72rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .mr-cat-tingkat_rs   { background: #dbeafe; color: #1d4ed8; }
    .mr-cat-tingkat_unit { background: #e0f2fe; color: #0369a1; }
    .mr-cat-ppi          { background: #fef3c7; color: #b45309; }
    .mr-cat-k3           { background: #ffe4e6; color: #be123c; }

    .mrm-month-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 11px;
        border-radius: 8px;
        font-size: 0.78rem;
        font-weight: 600;
        text-decoration: none;
        background: #f8fafc;
        color: #475569;
        border: 1px solid #e2e8f0;
        transition: all 0.15s ease;
    }
    .mrm-month-pill:hover {
        background: #f1f5f9;
        border-color: #cbd5e1;
        color: #0f172a;
    }
    .mrm-month-pill.is-active {
        background: #007774;
        border-color: #007774;
        color: #ffffff;
    }
    .mrm-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }
    .mrm-dot-ok    { background: #10b981; }
    .mrm-dot-alert { background: #ef4444; }
    .mrm-dot-empty { background: #cbd5e1; }
    .mrm-month-pill.is-active .mrm-dot-empty { background: rgba(255,255,255,0.55); }
    .mrm-month-pill.is-active .mrm-dot-ok    { background: #6ee7b7; }
    .mrm-month-pill.is-active .mrm-dot-alert { background: #fca5a5; }

    .mrm-kicker {
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.45px;
        color: #64748b;
        margin-bottom: 0.25rem;
    }
    .mrm-doc-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.65rem;
        padding: 0.65rem 0.8rem;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #fafbfc;
    }
</style>
@endpush

@section('content')
<section class="section">
    {{-- Top Navigation & Actions --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <a href="{{ route('manajemen-risiko.index', $backParams) }}"
           class="btn btn-sm btn-outline-secondary fw-semibold px-3">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Pemantauan Risk Register
        </a>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('manajemen-risiko.export.pdf', ['risk_id' => $risk->id, 'tahun' => $selectedTahun, 'semester' => $defaultSemester]) }}"
               target="_blank" class="btn btn-sm btn-danger fw-semibold px-3">
                <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF ({{ $defaultSemester }} {{ $selectedTahun }})
            </a>
        </div>
    </div>

    {{-- Header Profil Risiko + Navigasi Cepat 12 Bulan --}}
    @if (!empty($lockBanner) && !empty($isPeriodeLocked))
        <div class="alert d-flex align-items-center gap-2 mb-3 py-2 px-3 border-0 shadow-sm"
             style="border-radius: 10px; background: #fef2f2; color: #991b1b; border-left: 4px solid #dc2626 !important;">
            <i class="bi bi-lock-fill fs-5 flex-shrink-0"></i>
            <span class="small fw-semibold">{{ $lockBanner }}</span>
        </div>
    @endif

    <div class="mrm-card p-4 mb-3">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
            <span class="mr-cat-badge mr-cat-{{ $risk->kategori }}">
                {{ $kategoriLabels[$risk->kategori] ?? ucfirst($risk->kategori) }}
            </span>
            <span class="badge bg-light text-dark border fw-semibold" style="font-size: 0.74rem;">
                {{ $risk->unit?->nama_unit ?? 'Tingkat RS' }}
            </span>
            <span class="badge bg-light text-secondary border fw-semibold" style="font-size: 0.74rem;">
                Tahun {{ $selectedTahun }}
            </span>
        </div>

        <div class="mrm-kicker mt-2">Pernyataan Risiko (Master)</div>
        <div class="fw-bold text-dark" style="font-size: 1rem; line-height: 1.45;">
            {!! nl2br(e($risk->pernyataan_risiko)) !!}
        </div>

        <div class="mt-3 p-3 rounded" style="background: #f8fafc; border: 1px solid #e2e8f0;">
            <div class="mrm-kicker">Upaya Mitigasi Awal (Master &mdash; Tetap Terjaga Sepanjang Tahun)</div>
            <div class="small text-secondary" style="line-height: 1.55;">
                {!! nl2br(e($risk->upaya_mitigasi)) !!}
            </div>
            @if ($risk->keterangan_kendala)
                <div class="mt-2 small" style="color: #92400e;">
                    <strong>Catatan Kendala Master:</strong> {{ $risk->keterangan_kendala }}
                </div>
            @endif
        </div>

        <hr class="my-3" style="border-color: #f1f5f9;">

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <div class="mrm-kicker mb-0">Pilih Bulan Pemantauan ({{ $selectedTahun }})</div>
            <div class="d-flex align-items-center gap-3 small text-muted" style="font-size: 0.74rem;">
                <span><span class="mrm-dot mrm-dot-ok me-1"></span>Tidak Ada Kejadian</span>
                <span><span class="mrm-dot mrm-dot-alert me-1"></span>Ada Kejadian</span>
                <span><span class="mrm-dot mrm-dot-empty me-1"></span>Belum Diisi</span>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-1">
            @foreach ($namaBulanSingkat as $mNum => $mShort)
                @php
                    $mRow = $monitoringsByMonth->get($mNum);
                    $dotClass = !$mRow
                        ? 'mrm-dot-empty'
                        : ($mRow->status_kejadian === 'ada_kejadian' ? 'mrm-dot-alert' : 'mrm-dot-ok');
                    $mUrl = route('manajemen-risiko.register.monitoring.show', array_merge(
                        ['riskRegister' => $risk->id, 'tahun' => $selectedTahun, 'bulan' => $mNum],
                        array_filter(['kategori' => request('kategori'), 'unit_id' => request('unit_id')])
                    ));
                @endphp
                <a href="{{ $mUrl }}" class="mrm-month-pill {{ (int) $selectedBulan === (int) $mNum ? 'is-active' : '' }}">
                    <span class="mrm-dot {{ $dotClass }}"></span>
                    <span>{{ $mShort }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <div class="row g-3">
        {{-- Kolom Kiri: Form Pemantauan & Tindak Lanjut --}}
        <div class="col-lg-8">
            <div class="mrm-card" style="overflow: hidden;">
                <div class="px-4 py-3 border-bottom bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h6 class="mb-0 fw-bold" style="color: #0f172a; font-size: 0.96rem;">
                            Evaluasi &amp; Tindak Lanjut &mdash; {{ $bulanLabel }} {{ $selectedTahun }}
                        </h6>
                        <div class="small text-muted">
                            {{ $currentMonitoring ? 'Status bulan ini sudah tercatat, Anda dapat memperbaruinya kapan saja.' : 'Belum ada data pemantauan untuk bulan ' . $bulanLabel . ' ' . $selectedTahun . '.' }}
                        </div>
                    </div>
                    @if ($currentMonitoring)
                        <span class="badge rounded-pill px-3 py-2 fw-bold"
                              style="{{ $currentMonitoring->status_kejadian === 'ada_kejadian' ? 'background:#fef2f2; color:#b91c1c; border:1px solid #fecaca;' : 'background:#ecfdf5; color:#047857; border:1px solid #a7f3d0;' }}">
                            {{ $currentMonitoring->statusLabel() }}
                        </span>
                    @else
                        <span class="badge rounded-pill px-3 py-2 fw-semibold bg-light text-secondary border">
                            Belum Dipantau
                        </span>
                    @endif
                </div>

                <form action="{{ route('manajemen-risiko.register.monitoring.save', $risk) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="tahun" value="{{ $selectedTahun }}">
                    <input type="hidden" name="bulan" value="{{ $selectedBulan }}">

                    <div class="p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-dark" for="monStatusKejadian">
                                    Status Kejadian ({{ $bulanLabel }}) <span class="text-danger">*</span>
                                </label>
                                <select name="status_kejadian" id="monStatusKejadian" class="form-select form-select-sm"
                                        {{ !$canEdit ? 'disabled' : '' }} required>
                                    @php
                                        $curSt = old('status_kejadian', $currentMonitoring?->status_kejadian ?? 'tidak_ada_kejadian');
                                    @endphp
                                    <option value="tidak_ada_kejadian" {{ $curSt === 'tidak_ada_kejadian' ? 'selected' : '' }}>
                                        Tidak Ada Kejadian
                                    </option>
                                    <option value="ada_kejadian" {{ $curSt === 'ada_kejadian' ? 'selected' : '' }}>
                                        Ada Kejadian
                                    </option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-dark" for="monJenisDok">
                                    Jenis Dokumen yang Diunggah
                                </label>
                                <select name="jenis_dokumen" id="monJenisDok" class="form-select form-select-sm"
                                        {{ !$canEdit ? 'disabled' : '' }}>
                                    @foreach ($jenisDokumenLabels as $jk => $jl)
                                        <option value="{{ $jk }}" {{ old('jenis_dokumen', $defaultJenis) === $jk ? 'selected' : '' }}>
                                            {{ $jl }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label small fw-semibold text-dark" for="monKronologis">
                                    1. Kronologis Kejadian ({{ $bulanLabel }})
                                    <span class="text-muted fw-normal">(opsional jika Tidak Ada Kejadian)</span>
                                </label>
                                <textarea name="kronologis" id="monKronologis" rows="3" class="form-control form-control-sm"
                                          {{ !$canEdit ? 'readonly' : '' }}
                                          placeholder="Uraikan kronologis singkat kejadian pada bulan {{ $bulanLabel }} (atau kosongkan jika Tidak Ada Kejadian)...">{{ old('kronologis', $currentMonitoring?->kronologis ?? ($currentMonitoring?->status_kejadian === 'ada_kejadian' ? $currentMonitoring?->evaluasi : '')) }}</textarea>
                            </div>

                            <div class="col-12">
                                <label class="form-label small fw-semibold text-dark" for="monRedesign">
                                    2. Redesign Upaya Mitigasi ({{ $bulanLabel }})
                                    <span class="text-muted fw-normal">(khusus bulan kejadian, tidak menimpa Mitigasi Awal Master)</span>
                                </label>
                                <textarea name="redesign_mitigasi" id="monRedesign" rows="3" class="form-control form-control-sm"
                                          {{ !$canEdit ? 'readonly' : '' }}
                                          placeholder="Tuliskan upaya mitigasi baru / perbaikan khusus bulan ini tanpa mengubah mitigasi awal di Master maupun bulan sebelumnya...">{{ old('redesign_mitigasi', $currentMonitoring?->redesign_mitigasi ?? ($currentMonitoring?->status_kejadian === 'ada_kejadian' ? $currentMonitoring?->rencana_tindak_lanjut : '')) }}</textarea>
                            </div>

                            @if ($canEdit)
                                <div class="col-12">
                                    <label class="form-label small fw-semibold text-dark" for="monLampiran">
                                        3. Upload Bukti Dokumen (Bukti Kejadian / RCA / SPO Baru / Mitigasi)
                                    </label>
                                    <input type="file" name="lampiran[]" id="monLampiran" class="form-control form-control-sm"
                                           accept="application/pdf,image/jpeg,image/png,.pdf,.jpg,.jpeg,.png" multiple>
                                    <div class="form-text small">Multi-upload PDF, JPG, atau PNG (maks. 5 MB/file, hingga 10 file). Tersimpan privat.</div>
                                </div>
                            @endif

                            <div class="col-12">
                                <label class="form-label small fw-semibold text-dark" for="monKendalaBulan">
                                    4. Kendala / Catatan Bulan {{ $bulanLabel }} (Opsional)
                                </label>
                                <textarea name="kendala_bulan" id="monKendalaBulan" rows="2" class="form-control form-control-sm"
                                          {{ !$canEdit ? 'readonly' : '' }}
                                          placeholder="Catat kendala pelaksanaan mitigasi (mis. anggaran/pengadaan) atau catatan tambahan bulan ini...">{{ old('kendala_bulan', $currentMonitoring?->kendala_bulan) }}</textarea>
                            </div>
                        </div>
                    </div>

                    @if ($canEdit)
                        <div class="px-4 py-3 bg-light border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <a href="{{ route('manajemen-risiko.index', $backParams) }}"
                               class="btn btn-sm btn-outline-secondary px-3">
                                Kembali
                            </a>
                            <button type="submit" class="btn btn-sm btn-primary fw-semibold px-4">
                                <i class="bi bi-save me-1"></i> Simpan Evaluasi &amp; Bukti
                            </button>
                        </div>
                    @endif
                </form>
            </div>
        </div>

        {{-- Kolom Kanan: Ringkasan Tahunan & Daftar Dokumen Bukti --}}
        <div class="col-lg-4">
            @php
                $totPantau = $monitoringsByMonth->count();
                $totOk = $monitoringsByMonth->where('status_kejadian', 'tidak_ada_kejadian')->count();
                $totAda = $monitoringsByMonth->where('status_kejadian', 'ada_kejadian')->count();
            @endphp
            <div class="mrm-card p-3 mb-3">
                <div class="mrm-kicker mb-2">Ringkasan Tahun {{ $selectedTahun }}</div>
                <div class="row g-2 text-center">
                    <div class="col-4">
                        <div class="p-2 rounded" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                            <div class="fw-bold" style="font-size: 1.15rem; color: #007774;">{{ $totPantau }}/12</div>
                            <div class="text-muted" style="font-size: 0.7rem;">Terpantau</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded" style="background: #ecfdf5; border: 1px solid #a7f3d0;">
                            <div class="fw-bold" style="font-size: 1.15rem; color: #059669;">{{ $totOk }}</div>
                            <div class="text-muted" style="font-size: 0.7rem;">Tidak Ada</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded" style="background: #fef2f2; border: 1px solid #fecaca;">
                            <div class="fw-bold" style="font-size: 1.15rem; color: #dc2626;">{{ $totAda }}</div>
                            <div class="text-muted" style="font-size: 0.7rem;">Ada Kejadian</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mrm-card" style="overflow: hidden;">
                <div class="px-3 py-3 border-bottom bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold" style="font-size: 0.9rem; color: #0f172a;">
                        Dokumen Bukti Tersimpan
                    </h6>
                    <span class="badge rounded-pill bg-light text-secondary border fw-semibold" style="font-size: 0.72rem;">
                        {{ $risk->attachments->count() }} File
                    </span>
                </div>
                <div class="p-3">
                    @if ($risk->attachments->isNotEmpty())
                        <div class="d-flex flex-column gap-2">
                            @foreach ($risk->attachments as $att)
                                <div class="mrm-doc-item">
                                    <div class="min-w-0">
                                        <a href="{{ route('manajemen-risiko.attachment.view', $att) }}" target="_blank"
                                           class="fw-semibold text-dark text-decoration-none small d-block text-truncate"
                                           style="max-width: 195px;" title="{{ $att->file_name }}">
                                            <i class="bi {{ $att->isPdf() ? 'bi-file-earmark-pdf-fill text-danger' : 'bi-file-earmark-image-fill text-primary' }} me-1"></i>
                                            {{ $att->file_name }}
                                        </a>
                                        <div class="text-muted" style="font-size: 0.72rem;">
                                            {{ $att->jenisLabel() }}{{ $att->formattedSize() ? ' · ' . $att->formattedSize() : '' }}
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                        <a href="{{ route('manajemen-risiko.attachment.view', $att) }}" target="_blank"
                                           class="btn btn-sm btn-outline-primary py-0 px-2" title="Lihat File">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="{{ route('manajemen-risiko.attachment.view', ['attachment' => $att->id, 'download' => 1]) }}"
                                           class="btn btn-sm btn-outline-secondary py-0 px-2" title="Unduh">
                                            <i class="bi bi-download"></i>
                                        </a>
                                        @if ($canEdit)
                                            <button type="button" class="btn btn-sm btn-outline-warning py-0 px-2 js-mr-replace-att"
                                                    data-replace-url="{{ route('manajemen-risiko.attachment.replace', $att) }}"
                                                    data-file-name="{{ $att->file_name }}"
                                                    title="Ganti File">
                                                <i class="bi bi-arrow-repeat"></i>
                                            </button>
                                            <form action="{{ route('manajemen-risiko.attachment.destroy', $att) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('Hapus dokumen bukti {{ addslashes($att->file_name) }} secara permanen?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Hapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-4 text-muted small">
                            <i class="bi bi-folder2-open fs-4 d-block mb-1"></i>
                            Belum ada dokumen bukti tersimpan.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

@if ($canEdit)
    <div class="modal fade" id="modalReplaceRiskAtt" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="formReplaceRiskAtt" method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
                @csrf
                <div class="modal-header bg-white border-bottom py-3 px-4">
                    <h5 class="modal-title fw-bold mb-0" style="font-size: 1rem; color: #0f172a;">Ganti Dokumen Bukti Risk Register</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="small text-muted mb-2">File saat ini: <strong class="text-dark" id="replaceRiskOldName">-</strong></div>
                    <label class="form-label small fw-semibold text-dark">Pilih File Pengganti (PDF / JPG / PNG, maks. 5 MB) <span class="text-danger">*</span></label>
                    <input type="file" name="file_pengganti" class="form-control form-control-sm"
                           accept="application/pdf,image/jpeg,image/png,.pdf,.jpg,.jpeg,.png" required>
                    <div class="form-text small">File lama akan otomatis dihapus dari server setelah file pengganti tersimpan.</div>
                </div>
                <div class="modal-footer bg-light border-top py-2 px-4">
                    <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-warning text-white fw-semibold px-4">
                        <i class="bi bi-arrow-repeat me-1"></i> Ganti File
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection

@if ($canEdit)
@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('modalReplaceRiskAtt');
    const formEl = document.getElementById('formReplaceRiskAtt');
    const nameEl = document.getElementById('replaceRiskOldName');
    if (!modalEl || !formEl) return;

    document.querySelectorAll('.js-mr-replace-att').forEach(btn => {
        btn.addEventListener('click', function () {
            formEl.action = this.dataset.replaceUrl || '';
            if (nameEl) nameEl.textContent = this.dataset.fileName || '-';
            const inp = formEl.querySelector('input[type="file"]');
            if (inp) inp.value = '';
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    });
});
</script>
@endpush
@endif
