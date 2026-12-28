@push('css')
<style>
    .mr-modal-scroll .modal-dialog {
        height: auto !important;
        max-height: 88vh !important;
        margin: 1.25rem auto !important;
    }
    .mr-modal-scroll .modal-content {
        max-height: 88vh !important;
        display: flex !important;
        flex-direction: column !important;
        overflow: hidden !important;
    }
    .mr-modal-scroll .modal-header,
    .mr-modal-scroll .modal-footer {
        flex-shrink: 0 !important;
    }
    .mr-modal-scroll .modal-body {
        flex: 1 1 auto !important;
        min-height: 0 !important;
        overflow-y: auto !important;
        max-height: calc(88vh - 135px) !important;
    }

    /* Tipografi lega & nyaman dibaca khusus Modal "Ada Kejadian" (konsisten gaya bawaan halaman) */
    #modalAdaKejadian .modal-dialog {
        max-width: 860px !important;
        width: 94vw;
        max-height: 92vh !important;
    }
    #modalAdaKejadian .modal-content {
        max-height: 92vh !important;
        border-radius: 14px !important;
    }
    #modalAdaKejadian .modal-body {
        max-height: calc(92vh - 155px) !important;
        padding: 1.5rem 1.75rem !important;
    }
    #modalAdaKejadian .ak-title {
        color: #b91c1c;
        font-size: 1.25rem;
        line-height: 1.35;
    }
    #modalAdaKejadian .ak-subtitle {
        font-size: 0.96rem;
        color: #475569;
        margin-top: 3px;
    }
    #modalAdaKejadian .ak-risk-label {
        font-size: 0.84rem;
        font-weight: 700;
        letter-spacing: 0.4px;
        text-transform: uppercase;
        color: #475569;
    }
    #modalAdaKejadian .ak-risk-text {
        font-size: 1.04rem;
        font-weight: 600;
        color: #0f172a;
        line-height: 1.5;
        margin-top: 4px;
    }
    #modalAdaKejadian .ak-field-label {
        font-size: 1rem;
        font-weight: 600;
        color: #0f172a;
        margin-bottom: 0.45rem;
        display: block;
    }
    #modalAdaKejadian .form-control {
        font-size: 1rem;
        line-height: 1.55;
        padding: 0.6rem 0.85rem;
        color: #0f172a;
    }
    #modalAdaKejadian .ak-help {
        font-size: 0.9rem;
        color: #475569;
        margin-top: 0.4rem;
    }
    #modalAdaKejadian .modal-footer .btn {
        font-size: 0.96rem;
        padding: 0.5rem 1.15rem;
    }
</style>
@endpush

@if ($showAdaKejadian ?? true)
{{-- Modal Khusus "Ada Kejadian" (4 Isian Fokus: Kronologis, Redesign Mitigasi, Bukti, Kendala — Tanpa Edit Master) --}}
<div class="modal fade mr-modal-scroll" id="modalAdaKejadian" tabindex="-1" aria-labelledby="modalAdaKejadianLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form id="formAdaKejadian" method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow-lg">
            @csrf
            <input type="hidden" name="tahun" value="{{ $selectedTahun }}">
            <input type="hidden" name="bulan" value="{{ $selectedBulan }}">
            <input type="hidden" name="status_kejadian" value="ada_kejadian">
            <input type="hidden" name="jenis_dokumen" value="kejadian_rca">
            <div class="modal-header bg-white border-bottom py-3 px-4">
                <div>
                    <h5 class="modal-title fw-bold mb-0 ak-title" id="modalAdaKejadianLabel">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> Tindak Lanjut Kejadian &mdash; {{ $bulanLabel }} {{ $selectedTahun }}
                    </h5>
                    <div class="ak-subtitle" id="akSubtitle"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-4 pb-3 border-bottom">
                    <div class="ak-risk-label">Risiko Terkait</div>
                    <div class="ak-risk-text" id="akPernyataan"></div>
                </div>

                <div class="row g-4">
                    <div class="col-12">
                        <label class="ak-field-label" for="akKronologis">
                            1. Kronologis Kejadian <span class="text-danger">*</span>
                        </label>
                        <textarea name="kronologis" id="akKronologis" rows="4" class="form-control"
                                  placeholder="Jelaskan kronologis singkat kejadian pada bulan {{ $bulanLabel }}..." required></textarea>
                    </div>

                    <div class="col-12">
                        <label class="ak-field-label" for="akRedesign">
                            2. Redesign Upaya Mitigasi <span class="text-danger">*</span>
                        </label>
                        <textarea name="redesign_mitigasi" id="akRedesign" rows="4" class="form-control"
                                  placeholder="Tuliskan upaya mitigasi baru/perbaikan khusus bulan kejadian (tidak mengubah Mitigasi Awal di Master maupun bulan sebelumnya)..." required></textarea>
                    </div>

                    <div class="col-12">
                        <label class="ak-field-label" for="akLampiran">
                            3. Upload Bukti Dokumen <span class="fw-normal text-secondary">(Bukti Kejadian / RCA / SPO Baru)</span>
                        </label>
                        <input type="file" name="lampiran[]" id="akLampiran" class="form-control"
                               accept="application/pdf,image/jpeg,image/png,.pdf,.jpg,.jpeg,.png" multiple>
                        <div class="ak-help">
                            <i class="bi bi-info-circle me-1"></i>Bisa unggah lebih dari 1 file sekaligus. Format: PDF, JPG, atau PNG (maks. 5 MB per file, hingga 10 file).
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="ak-field-label" for="akKendala">
                            4. Kendala / Catatan <span class="fw-normal text-secondary">(Opsional)</span>
                        </label>
                        <textarea name="kendala_bulan" id="akKendala" rows="3" class="form-control"
                                  placeholder="Catatan kendala pelaksanaan atau informasi tambahan..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-top py-3 px-4 gap-2">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger fw-semibold">
                    <i class="bi bi-save me-1"></i> Simpan Kejadian &amp; Redesign
                </button>
            </div>
        </form>
    </div>
</div>
@endif

@if (($showReviewUsulan ?? true) && !empty($isTimMutu))
    {{-- Modal 4: Review Usulan Risk Register (Khusus Tim Mutu) --}}
    <div class="modal fade mr-modal-scroll" id="modalReviewUsulan" tabindex="-1" aria-labelledby="modalReviewUsulanLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <form id="formReviewUsulan" method="POST" class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
                @csrf
                @method('PATCH')
                <div class="modal-header bg-white border-bottom py-3 px-4">
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="modalReviewUsulanLabel" style="color: #0f172a; font-size: 1.02rem;">
                            Review Usulan Risk Register
                        </h5>
                        <div class="small text-muted" id="reviewUsulanMeta"></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                        <div class="p-3 rounded border mb-3" style="background: #f8fafc;">
                            <div class="fw-bold text-dark small mb-1" id="reviewUsulanJudul"></div>
                            <div class="small text-muted" id="reviewUsulanUraian" style="white-space: pre-line;"></div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold text-dark">Keputusan Status <span class="text-danger">*</span></label>
                                <select name="status_usulan" id="reviewStatusUsulan" class="form-select form-select-sm" required>
                                    @foreach ($statusUsulanLabels as $sk => $sl)
                                        <option value="{{ $sk }}">{{ $sl }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label small fw-semibold text-dark">Catatan Tim Mutu</label>
                                <textarea name="catatan_mutu" id="reviewCatatanMutu" rows="3" class="form-control form-control-sm"
                                          placeholder="Berikan alasan penerimaan / penolakan atau arahan perbaikan..."></textarea>
                            </div>

                            <div class="col-12 d-none" id="reviewPromoteWrap">
                                <div class="p-3 rounded border" style="background: #f0fdf4; border-color: #bbf7d0 !important;">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" name="promote_to_register" value="1" id="reviewPromoteCb">
                                        <label class="form-check-label small fw-semibold text-success" for="reviewPromoteCb">
                                            Sekaligus tambahkan otomatis ke daftar Risk Register tahun usulan
                                        </label>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-md-5">
                                            <label class="form-label small text-secondary mb-1">Masukkan ke Kategori</label>
                                            <select name="promote_kategori" class="form-select form-select-sm">
                                                @foreach ($kategoriLabels as $kKey => $kLabel)
                                                    <option value="{{ $kKey }}" {{ $kKey === 'tingkat_unit' ? 'selected' : '' }}>
                                                        {{ $kLabel }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-7">
                                            <label class="form-label small text-secondary mb-1">Upaya Mitigasi Awal</label>
                                            <input type="text" name="promote_mitigasi" class="form-control form-control-sm"
                                                   placeholder="Opsional — dapat dilengkapi kemudian">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <div class="modal-footer bg-light border-top py-2 px-4">
                    <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold px-4">
                        <i class="bi bi-check-lg me-1"></i> Simpan Keputusan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif
