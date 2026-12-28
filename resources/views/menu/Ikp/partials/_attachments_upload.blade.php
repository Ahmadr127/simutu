{{-- Tab 6: Bukti Tindak Lanjut & Alur Penugasan (Multi-File Upload Terus-Menerus untuk Unit & Tim Mutu) --}}
@php
    $standaloneForm = $standaloneForm ?? false;
    $existingAttachments = $ikp->attachments ?? collect();
    $initialCount = $existingAttachments->count();
    $uidPrefix = $standaloneForm ? 'show' : 'edit';
    $statusNow = $ikp->status_laporan ?? \App\Models\Ikp\Ikp::STATUS_DILAPORKAN;
    $defaultTenggat = ($ikp->tenggat_tugas ? $ikp->tenggat_tugas->format('Y-m-d') : now()->addDays(30)->format('Y-m-d'));
    $hasUnresolvedTask = $ikp->exists && \App\Models\Ikp\IkpNotification::where('ikp_id', $ikp->id)->where('is_resolved', false)->exists();
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <h5 class="fw-bold text-dark mb-1">Bukti Tindak Lanjut</h5>
        <p class="text-muted small mb-0">
            Unggah dokumen notulen rapat/UMAN, SOP, atau bukti sosialisasi perbaikan (PDF, JPG, PNG, maks. 5 MB/file). Unit maupun Tim Mutu dapat terus menambahkan file secara berkelanjutan.
        </p>
    </div>
    <span id="ikpBuktiStatusBadge_{{ $uidPrefix }}"
          class="badge px-3 py-2 fw-semibold"
          style="background: {{ $initialCount > 0 ? '#ecfdf5' : '#f1f5f9' }}; color: {{ $initialCount > 0 ? '#047857' : '#64748b' }}; border: 1px solid {{ $initialCount > 0 ? '#a7f3d0' : '#e2e8f0' }}; font-size: 0.78rem;">
        @if ($initialCount > 0)
            <i class="bi bi-check-circle-fill me-1"></i> {{ $initialCount }} Lampiran Tersimpan
        @else
            <i class="bi bi-paperclip me-1"></i> Belum Ada Lampiran
        @endif
    </span>
</div>

{{-- Banner Status Penugasan & Aksi Alur (Khusus Standalone / Halaman Show) --}}
@if ($standaloneForm && $ikp->exists)
    @if ($statusNow === \App\Models\Ikp\Ikp::STATUS_DITUGASKAN)
        <div class="p-3 rounded-3 mb-4" style="background: #f5f3ff; border: 1px solid #c4b5fd;">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                <div>
                    <div class="fw-bold small" style="color: #5b21b6;">
                        <i class="bi bi-bell-fill me-1"></i>
                        Penugasan Aktif ke Unit {{ $ikp->unit?->nama_unit ?? '-' }}
                        @if ($hasUnresolvedTask)
                            <span class="badge ms-1" style="background: #dc2626; color: #fff; font-size: 0.68rem;">Menunggu Upload Bukti Unit</span>
                        @else
                            <span class="badge ms-1" style="background: #059669; color: #fff; font-size: 0.68rem;">Bukti Unit Sudah Diunggah</span>
                        @endif
                    </div>
                    <div class="small text-dark mt-1">
                        <strong>Catatan Tugas:</strong> {{ $ikp->catatan_tugas ?: 'Mohon unggah bukti tindak lanjut perbaikan sesuai rekomendasi.' }}
                    </div>
                    <div class="text-muted mt-1" style="font-size: 0.76rem;">
                        Target Tenggat:
                        <strong class="{{ $ikp->tenggat_tugas && $ikp->tenggat_tugas->isPast() ? 'text-danger' : 'text-dark' }}">
                            {{ $ikp->tenggat_tugas ? $ikp->tenggat_tugas->format('d/m/Y') : '-' }}
                        </strong>
                        @if ($ikp->ditugaskanOleh)
                            &middot; Ditugaskan oleh {{ $ikp->ditugaskanOleh->nama_lengkap ?: $ikp->ditugaskanOleh->username }}
                            ({{ $ikp->ditugaskan_at?->format('d/m/Y H:i') }} WIB)
                        @endif
                    </div>
                </div>
                @if (!$isTimMutu && $hasUnresolvedTask)
                    <span class="small fw-semibold px-2 py-1 rounded" style="background: #ffffff; color: #6d28d9; border: 1px solid #ddd6fe; font-size: 0.74rem;">
                        Unggah min. 1 file bukti di bawah untuk menyelesaikan notifikasi tugas
                    </span>
                @endif
            </div>
        </div>
    @elseif ($statusNow === \App\Models\Ikp\Ikp::STATUS_SELESAI)
        <div class="p-3 rounded-3 mb-4" style="background: #ecfdf5; border: 1px solid #a7f3d0;">
            <div class="fw-bold small text-success">
                <i class="bi bi-patch-check-fill me-1"></i> Tindak Lanjut Laporan IKP Selesai
            </div>
            @if ($ikp->selesai_at)
                <div class="text-muted mt-1" style="font-size: 0.76rem;">
                    Diselesaikan pada {{ $ikp->selesai_at->format('d/m/Y H:i') }} WIB
                    @if ($ikp->diselesaikanOleh)
                        oleh {{ $ikp->diselesaikanOleh->nama_lengkap ?: $ikp->diselesaikanOleh->username }}
                    @endif
                </div>
            @endif
        </div>
    @endif

    {{-- Kontrol Tahapan Status Khusus Tim Mutu (Penugasan Unit & Tandai Selesai) --}}
    @if ($isTimMutu)
        <div class="p-3 rounded-3 mb-4" style="background: #f8fafc; border: 1px solid #e2e8f0;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <div class="fw-bold small text-dark">Kontrol Alur Tindak Lanjut Tim Mutu</div>
                    <div class="text-muted" style="font-size: 0.76rem;">
                        Setelah mengunggah UMAN/notulen rapat, isi catatan tugas &amp; tenggat lalu klik <strong>Kirim Tugas</strong> untuk menugaskan unit, kemudian klik <strong>Tandai Selesai</strong> setelah bukti unit lengkap.
                    </div>
                </div>
                @if ($statusNow !== \App\Models\Ikp\Ikp::STATUS_SELESAI)
                    <form action="{{ route('ikp.selesai', $ikp) }}" method="POST" class="d-inline"
                          data-confirm="Tandai laporan IKP ini sebagai Selesai? Seluruh notifikasi penugasan aktif pada laporan ini akan diselesaikan."
                          data-confirm-title="Selesaikan Laporan IKP"
                          data-confirm-ok="Ya, Tandai Selesai">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-success fw-semibold px-3">
                            <i class="bi bi-check-circle me-1"></i> Tandai Selesai
                        </button>
                    </form>
                @endif
            </div>

            <div class="mt-3 pt-3 border-top">
                <form action="{{ route('ikp.tugaskan', $ikp) }}" method="POST">
                    @csrf
                    <div class="row g-2 align-items-end">
                        <div class="col-md-7">
                            <label class="form-label small fw-semibold text-dark mb-1">Catatan Tugas untuk Unit (Opsional)</label>
                            <input type="text" name="catatan_tugas" class="form-control form-control-sm"
                                   value="{{ old('catatan_tugas', $ikp->catatan_tugas) }}"
                                   placeholder="Contoh: Upload SOP terbaru &amp; bukti sosialisasi unit terkait">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold text-dark mb-1">Target Tenggat (Default 30 Hari)</label>
                            <input type="date" name="tenggat_tugas" class="form-control form-control-sm"
                                   value="{{ old('tenggat_tugas', $defaultTenggat) }}">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-sm btn-primary w-100 fw-semibold">
                                <i class="bi bi-bell me-1"></i> {{ $statusNow === \App\Models\Ikp\Ikp::STATUS_DITUGASKAN ? 'Perbarui Tugas' : 'Kirim Tugas' }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endif

{{-- Daftar Lampiran yang Sudah Tersimpan + Track Record Pengunggah --}}
<div class="mb-4">
    <div class="small fw-bold text-secondary mb-2 text-uppercase" style="letter-spacing: 0.3px;">
        Dokumen Tersimpan ({{ $initialCount }})
    </div>
    @if ($initialCount > 0)
        <div class="d-flex flex-column gap-2" id="ikpExistingList_{{ $uidPrefix }}">
            @foreach ($existingAttachments as $att)
                @php
                    $isMutuUpload = $att->uploader_role === \App\Models\Ikp\IkpAttachment::ROLE_MUTU;
                    $canManageAtt = ($isTimMutu || ((int) $att->uploaded_by === (int) Auth::id() && $statusNow !== \App\Models\Ikp\Ikp::STATUS_SELESAI)) && empty($isPeriodeLocked);
                    $uploaderName = $att->uploader ? ($att->uploader->nama_lengkap ?: $att->uploader->username) : '-';
                    $uploaderUnitName = $att->uploader?->unit?->nama_unit ?? $ikp->unit?->nama_unit ?? 'Unit';
                @endphp
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-2 rounded border bg-white ikp-existing-att-row"
                     data-att-id="{{ $att->id }}">
                    <div class="d-flex align-items-center gap-2 min-w-0" style="flex: 1 1 280px;">
                        @if ($att->isPdf())
                            <i class="bi bi-file-earmark-pdf-fill text-danger fs-4 flex-shrink-0"></i>
                        @else
                            <i class="bi bi-file-earmark-image-fill text-primary fs-4 flex-shrink-0"></i>
                        @endif
                        <div class="min-w-0">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <a href="{{ route('ikp.attachment.view', $att) }}" target="_blank"
                                   class="fw-semibold text-dark text-decoration-none text-truncate ikp-existing-att-name"
                                   style="max-width: 360px;"
                                   title="Buka {{ $att->file_name }}">
                                    {{ $att->file_name }}
                                </a>
                                @if ($isMutuUpload)
                                    <span class="badge rounded-pill px-2 py-1" style="background: #e6f4f3; color: #007774; border: 1px solid #99d6d2; font-size: 0.68rem;">
                                        Tim Mutu
                                    </span>
                                @else
                                    <span class="badge rounded-pill px-2 py-1" style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; font-size: 0.68rem;">
                                        Unit: {{ $uploaderUnitName }}
                                    </span>
                                @endif
                            </div>
                            <div class="text-muted" style="font-size: 0.75rem;">
                                {{ $att->formattedSize() ? $att->formattedSize() . ' · ' : '' }}Diunggah oleh <strong class="text-dark">{{ $uploaderName }}</strong>
                                @if ($att->created_at)
                                    &middot; {{ $att->created_at->format('d/m/Y H:i') }} WIB
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                        <a href="{{ route('ikp.attachment.view', $att) }}" target="_blank"
                           class="btn btn-sm btn-outline-primary py-1 px-2" title="Preview di tab baru">
                            <i class="bi bi-eye me-1"></i> Lihat
                        </a>
                        <a href="{{ route('ikp.attachment.view', ['attachment' => $att->id, 'download' => 1]) }}"
                           class="btn btn-sm btn-outline-secondary py-1 px-2" title="Unduh file">
                            <i class="bi bi-download"></i>
                        </a>
                        @if ($canManageAtt)
                            @if ($standaloneForm)
                                <button type="button" class="btn btn-sm btn-outline-warning py-1 px-2 js-ikp-replace-att"
                                        data-replace-url="{{ route('ikp.attachment.replace', $att) }}"
                                        data-file-name="{{ $att->file_name }}"
                                        title="Ganti file (jika salah upload)">
                                    <i class="bi bi-arrow-repeat me-1"></i> Ganti File
                                </button>
                                <form action="{{ route('ikp.attachment.destroy', $att) }}" method="POST" class="d-inline"
                                      data-confirm="Hapus lampiran bukti {{ $att->file_name }} secara permanen?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" title="Hapus file">
                                        <i class="bi bi-trash me-1"></i> Hapus
                                    </button>
                                </form>
                            @else
                                <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2 js-ikp-toggle-del-att"
                                        data-att-id="{{ $att->id }}" title="Tandai untuk dihapus saat simpan">
                                    <i class="bi bi-trash me-1"></i> Hapus
                                </button>
                            @endif
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        @if (!$standaloneForm)
            <div id="ikpDeleteAttachmentsInputs"></div>
        @endif
    @else
        <div class="p-3 rounded border text-center text-muted small" style="background: #f8fafc;">
            Belum ada file bukti tindak lanjut yang diunggah.
        </div>
    @endif
</div>

{{-- Area Dropzone Multi-Upload Berkelanjutan --}}
@php
    $canUploadNewIkp = (!$standaloneForm || $isTimMutu || $statusNow !== \App\Models\Ikp\Ikp::STATUS_SELESAI) && empty($isPeriodeLocked);
@endphp

@if ($canUploadNewIkp)
@if ($standaloneForm)
    <form action="{{ route('ikp.attachments.upload', $ikp) }}" method="POST" enctype="multipart/form-data" id="ikpStandaloneUploadForm">
        @csrf
@endif

<div class="p-3 rounded" style="border: 1px solid #cbd5e1; background-color: #f8fafc;">
    <label class="form-label fw-bold text-dark mb-2" style="font-size: 0.9rem;">
        Tambah / Unggah Bukti Baru ({{ $isTimMutu ? 'sebagai Tim Mutu — mis. UMAN / Notulen Rapat' : 'sebagai Unit — mis. SOP / Bukti Sosialisasi' }})
    </label>

    <div id="ikpDropzone_{{ $uidPrefix }}"
         class="p-4 rounded text-center bg-white"
         style="border: 1.5px dashed #94a3b8; cursor: pointer; transition: border-color 0.2s, background-color 0.2s;">
        <i class="bi bi-cloud-arrow-up text-primary" style="font-size: 1.85rem;"></i>
        <div class="fw-semibold text-dark mt-1" style="font-size: 0.9rem;">
            Klik untuk memilih file atau seret file ke sini
        </div>
        <div class="text-muted small mt-1">
            Format: <strong>PDF, JPG, PNG</strong> &bull; Maks. 5 MB per file &bull; Hingga 10 file sekaligus
        </div>
    </div>

    <input type="file"
           id="ikpFileInput_{{ $uidPrefix }}"
           name="lampiran_bukti[]"
           accept="application/pdf,image/jpeg,image/png,.pdf,.jpg,.jpeg,.png"
           multiple
           class="d-none">

    <div id="ikpClientErr_{{ $uidPrefix }}" class="text-danger small mt-2 d-none"></div>

    @error('lampiran_bukti')
        <small class="text-danger d-block mt-2">{{ $message }}</small>
    @enderror
    @error('lampiran_bukti.*')
        <small class="text-danger d-block mt-2">{{ $message }}</small>
    @enderror

    <div id="ikpStagedWrap_{{ $uidPrefix }}" class="mt-3 d-none">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="small fw-semibold text-success" id="ikpStagedLabel_{{ $uidPrefix }}">File Baru Dipilih (0):</span>
            <button type="button" id="ikpClearAll_{{ $uidPrefix }}" class="btn btn-link btn-sm text-danger text-decoration-none p-0" style="font-size: 0.78rem;">
                Hapus Semua Pilihan
            </button>
        </div>
        <div id="ikpStagedList_{{ $uidPrefix }}" class="d-flex flex-column gap-2"></div>
    </div>

    @if ($standaloneForm)
        <div class="d-flex justify-content-end mt-3">
            <button type="submit" class="btn btn-primary fw-semibold px-4" id="ikpBtnUpload_{{ $uidPrefix }}" disabled>
                <i class="bi bi-upload me-1"></i> Unggah Bukti Tindak Lanjut
            </button>
        </div>
    @endif
</div>

@if ($standaloneForm)
    </form>
@endif
@else
    <div class="p-3 rounded border small text-muted" style="background: #f8fafc;">
        <i class="bi bi-lock-fill me-1"></i>
        Laporan IKP sudah berstatus <strong>Selesai</strong>. Perubahan dan penambahan dokumen bukti terkunci untuk akun Unit; hubungi Tim Mutu atau Administrator jika diperlukan revisi.
    </div>
@endif

@if ($standaloneForm)
    {{-- Modal Ganti File Lampiran IKP --}}
    <div class="modal fade" id="modalReplaceIkpAtt" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="formReplaceIkpAtt" method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
                @csrf
                <div class="modal-header bg-white border-bottom py-3 px-4">
                    <h5 class="modal-title fw-bold mb-0" style="font-size: 1rem; color: #0f172a;">Ganti File Bukti Tindak Lanjut</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="small text-muted mb-2">File saat ini: <strong class="text-dark" id="replaceIkpOldName">-</strong></div>
                    <label class="form-label small fw-semibold text-dark">Pilih File Pengganti (PDF / JPG / PNG, maks. 5 MB) <span class="text-danger">*</span></label>
                    <input type="file" name="file_pengganti" class="form-control form-control-sm"
                           accept="application/pdf,image/jpeg,image/png,.pdf,.jpg,.jpeg,.png" required>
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

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const prefix = @json($uidPrefix);
    const dropzone = document.getElementById(`ikpDropzone_${prefix}`);
    const fileInput = document.getElementById(`ikpFileInput_${prefix}`);
    const stagedWrap = document.getElementById(`ikpStagedWrap_${prefix}`);
    const stagedList = document.getElementById(`ikpStagedList_${prefix}`);
    const stagedLabel = document.getElementById(`ikpStagedLabel_${prefix}`);
    const clearAllBtn = document.getElementById(`ikpClearAll_${prefix}`);
    const clientErr = document.getElementById(`ikpClientErr_${prefix}`);
    const uploadBtn = document.getElementById(`ikpBtnUpload_${prefix}`);
    const deleteContainer = document.getElementById('ikpDeleteAttachmentsInputs');

    // Modal Ganti File (Standalone Show) — selalu aktif meskipun area upload baru disembunyikan
    document.querySelectorAll('.js-ikp-replace-att').forEach(btn => {
        btn.addEventListener('click', function () {
            const form = document.getElementById('formReplaceIkpAtt');
            const nameEl = document.getElementById('replaceIkpOldName');
            if (!form) return;
            form.action = this.dataset.replaceUrl || '';
            if (nameEl) nameEl.textContent = this.dataset.fileName || '-';
            const inp = form.querySelector('input[type="file"]');
            if (inp) inp.value = '';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalReplaceIkpAtt')).show();
        });
    });

    if (!dropzone || !fileInput) return;

    const MAX_SIZE_BYTES = 5 * 1024 * 1024;
    const MAX_FILES = 10;
    const ALLOWED_EXT = ['.pdf', '.jpg', '.jpeg', '.png'];
    const ALLOWED_MIME = ['application/pdf', 'image/jpeg', 'image/png'];
    let stagedFiles = [];

    function formatSize(bytes) {
        if (bytes >= 1024 * 1024) return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
        return Math.max(1, Math.round(bytes / 1024)) + ' KB';
    }

    function showError(msg) {
        if (!clientErr) return;
        if (!msg) {
            clientErr.textContent = '';
            clientErr.classList.add('d-none');
        } else {
            clientErr.textContent = msg;
            clientErr.classList.remove('d-none');
        }
    }

    function syncInputFiles() {
        const dt = new DataTransfer();
        stagedFiles.forEach(f => dt.items.add(f));
        fileInput.files = dt.files;
        renderStagedList();
        if (uploadBtn) uploadBtn.disabled = stagedFiles.length === 0;
    }

    function renderStagedList() {
        if (stagedFiles.length === 0) {
            stagedWrap.classList.add('d-none');
            stagedList.innerHTML = '';
            return;
        }
        stagedWrap.classList.remove('d-none');
        stagedLabel.textContent = `File Baru Dipilih (${stagedFiles.length}):`;
        stagedList.innerHTML = '';

        stagedFiles.forEach((file, idx) => {
            const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
            const iconClass = isPdf ? 'bi-file-earmark-pdf-fill text-danger' : 'bi-file-earmark-image-fill text-primary';
            const row = document.createElement('div');
            row.className = 'd-flex align-items-center justify-content-between gap-2 px-3 py-2 rounded border bg-white';
            row.innerHTML = `
                <div class="d-flex align-items-center gap-2 text-truncate">
                    <i class="bi ${iconClass} fs-5 flex-shrink-0"></i>
                    <span class="fw-semibold text-dark text-truncate">${file.name.replace(/</g, '&lt;')}</span>
                    <span class="text-muted small flex-shrink-0">(${formatSize(file.size)})</span>
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 flex-shrink-0" title="Batal unggah">
                    <i class="bi bi-x-lg"></i>
                </button>
            `;
            row.querySelector('button').addEventListener('click', function () {
                stagedFiles.splice(idx, 1);
                syncInputFiles();
            });
            stagedList.appendChild(row);
        });
    }

    function addFiles(fileList) {
        showError('');
        const errors = [];
        Array.from(fileList).forEach(file => {
            const lower = file.name.toLowerCase();
            const validType = ALLOWED_MIME.includes(file.type) || ALLOWED_EXT.some(ext => lower.endsWith(ext));
            if (!validType) {
                errors.push(`"${file.name}" bukan file PDF/JPG/PNG.`);
                return;
            }
            if (file.size > MAX_SIZE_BYTES) {
                errors.push(`"${file.name}" melebihi batas ukuran 5 MB.`);
                return;
            }
            const isDup = stagedFiles.some(f => f.name === file.name && f.size === file.size);
            if (isDup) return;
            if (stagedFiles.length >= MAX_FILES) {
                errors.push(`Maksimal ${MAX_FILES} file dalam sekali unggah.`);
                return;
            }
            stagedFiles.push(file);
        });
        if (errors.length > 0) showError(errors.join(' '));
        syncInputFiles();
    }

    dropzone.addEventListener('click', () => fileInput.click());
    fileInput.addEventListener('change', function () {
        if (this.files && this.files.length > 0) addFiles(this.files);
    });
    dropzone.addEventListener('dragover', function (e) {
        e.preventDefault();
        dropzone.style.borderColor = '#007774';
        dropzone.style.backgroundColor = '#ecfdf5';
    });
    dropzone.addEventListener('dragleave', function () {
        dropzone.style.borderColor = '#94a3b8';
        dropzone.style.backgroundColor = '#ffffff';
    });
    dropzone.addEventListener('drop', function (e) {
        e.preventDefault();
        dropzone.style.borderColor = '#94a3b8';
        dropzone.style.backgroundColor = '#ffffff';
        if (e.dataTransfer && e.dataTransfer.files.length > 0) addFiles(e.dataTransfer.files);
    });
    if (clearAllBtn) {
        clearAllBtn.addEventListener('click', function () {
            stagedFiles = [];
            showError('');
            syncInputFiles();
        });
    }

    // Mode edit: toggle tanda hapus pada lampiran lama
    if (deleteContainer) {
        document.querySelectorAll('.js-ikp-toggle-del-att').forEach(btn => {
            btn.addEventListener('click', function () {
                const attId = this.getAttribute('data-att-id');
                const row = this.closest('.ikp-existing-att-row');
                const nameEl = row ? row.querySelector('.ikp-existing-att-name') : null;
                const existingInp = deleteContainer.querySelector(`input[value="${attId}"]`);

                if (existingInp) {
                    existingInp.remove();
                    if (row) row.style.opacity = '1';
                    if (nameEl) nameEl.style.textDecoration = 'none';
                    this.classList.replace('btn-secondary', 'btn-outline-danger');
                    this.innerHTML = '<i class="bi bi-trash"></i>';
                    this.title = 'Tandai untuk dihapus saat simpan';
                } else {
                    const inp = document.createElement('input');
                    inp.type = 'hidden';
                    inp.name = 'delete_attachments[]';
                    inp.value = attId;
                    deleteContainer.appendChild(inp);
                    if (row) row.style.opacity = '0.5';
                    if (nameEl) nameEl.style.textDecoration = 'line-through';
                    this.classList.replace('btn-outline-danger', 'btn-secondary');
                    this.innerHTML = '<i class="bi bi-arrow-counterclockwise"></i>';
                    this.title = 'Batalkan penghapusan';
                }
            });
        });
    }
});
</script>
@endpush
