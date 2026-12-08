{{-- Reusable Multi-PDF Upload Partial for PDSA Submit & Edit --}}
@php
    $existingAttachments = $attachments ?? collect();
    $initialCount = $existingAttachments->count();
@endphp

<div id="dokumen-bukti"
     class="mb-2 mt-2 p-3 rounded"
     data-initial-count="{{ $initialCount }}"
     style="border: 1px solid {{ $initialCount > 0 ? '#86efac' : '#fecaca' }}; background-color: {{ $initialCount > 0 ? '#f0fdf4' : '#fff5f5' }}; transition: border-color 0.25s ease, background-color 0.25s ease;">

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
        <label class="form-label fw-bold text-dark mb-0" style="font-size: 0.95rem;">
            Dokumen Bukti Perbaikan (PDF) <span class="text-danger">*</span>
        </label>
        <span id="pdsaBuktiStatusBadge"
              class="fw-semibold"
              style="font-size: 0.85rem; color: {{ $initialCount > 0 ? '#166534' : '#991b1b' }};">
            @if ($initialCount > 0)
                <i class="bi bi-check-circle-fill me-1"></i> Sudah Ada Bukti ({{ $initialCount }} PDF)
            @else
                <i class="bi bi-exclamation-circle-fill me-1"></i> Belum Ada Bukti PDF
            @endif
        </span>
    </div>

    <div class="text-muted small mb-3">
        Lampirkan dokumen bukti perbaikan berformat PDF (maks. 5 MB per file). Jika dokumen belum siap, Anda dapat menyimpannya sebagai draf terlebih dahulu.
    </div>

    {{-- Daftar Lampiran yang Sudah Tersimpan --}}
    @if ($initialCount > 0)
        <div class="mb-3">
            <div class="small fw-semibold text-secondary mb-2">File Tersimpan ({{ $initialCount }}):</div>
            <div class="d-flex flex-column gap-2" id="existingPdfList">
                @foreach ($existingAttachments as $att)
                    @php
                        $sizeKb = $att->file_size ? round($att->file_size / 1024, 1) : null;
                        $sizeLabel = $sizeKb !== null
                            ? ($sizeKb >= 1024 ? round($sizeKb / 1024, 2) . ' MB' : $sizeKb . ' KB')
                            : '';
                    @endphp
                    <div class="d-flex align-items-center justify-content-between gap-2 px-3 py-2 rounded border bg-white existing-pdf-row"
                         data-att-id="{{ $att->id }}">
                        <div class="d-flex align-items-center gap-2 text-truncate">
                            <i class="bi bi-file-earmark-pdf-fill text-danger fs-5 flex-shrink-0"></i>
                            <a href="{{ route('pdsa.attachment.view', $att->id) }}" target="_blank"
                               class="text-dark fw-semibold text-decoration-none text-truncate existing-pdf-name"
                               title="Buka {{ $att->file_name }}">
                                {{ $att->file_name }}
                            </a>
                            @if ($sizeLabel)
                                <span class="text-muted small flex-shrink-0">({{ $sizeLabel }})</span>
                            @endif
                        </div>
                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                            <a href="{{ route('pdsa.attachment.view', $att->id) }}" target="_blank"
                               class="btn btn-sm btn-outline-secondary py-0 px-2" title="Lihat PDF">
                                <i class="bi bi-eye"></i>
                            </a>
                            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 btn-toggle-delete-pdf"
                                    data-att-id="{{ $att->id }}" title="Hapus file ini">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
            <div id="deleteAttachmentsInputs"></div>
        </div>
    @endif

    {{-- Dropzone Multi-Upload PDF --}}
    <div id="pdsaPdfDropzone"
         class="p-4 rounded text-center"
         style="border: 1.5px dashed {{ $initialCount > 0 ? '#4ade80' : '#cbd5e1' }}; background-color: #ffffff; cursor: pointer; transition: border-color 0.2s, background-color 0.2s;">
        <i class="bi bi-cloud-arrow-up text-primary" style="font-size: 1.8rem;"></i>
        <div class="fw-semibold text-dark mt-1" style="font-size: 0.9rem;">
            Klik untuk memilih file PDF atau seret file ke sini
        </div>
        <div class="text-muted small mt-1">
            Format: <strong>.pdf</strong> &bull; Bisa pilih beberapa file sekaligus atau menambah bertahap
        </div>
    </div>
    <input type="file"
           id="pdsaPdfInput"
           name="lampiran_pdf[]"
           accept="application/pdf,.pdf"
           multiple
           class="d-none">

    <div id="pdsaPdfClientError" class="text-danger small mt-2 d-none"></div>

    @error('lampiran_pdf')
        <small class="text-danger d-block mt-2">{{ $message }}</small>
    @enderror
    @error('lampiran_pdf.*')
        <small class="text-danger d-block mt-2">{{ $message }}</small>
    @enderror

    {{-- Daftar File Baru yang Akan Diunggah --}}
    <div id="pdsaPdfStagedWrap" class="mt-3 d-none">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="small fw-semibold text-success" id="pdsaPdfStagedLabel">File Baru Dipilih (0):</span>
            <button type="button" id="pdsaPdfClearAll" class="btn btn-link btn-sm text-danger text-decoration-none p-0" style="font-size: 0.78rem;">
                Hapus Semua Pilihan
            </button>
        </div>
        <div id="pdsaPdfStagedList" class="d-flex flex-column gap-2"></div>
    </div>
</div>

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('dokumen-bukti');
    const statusBadge = document.getElementById('pdsaBuktiStatusBadge');
    const dropzone = document.getElementById('pdsaPdfDropzone');
    const fileInput = document.getElementById('pdsaPdfInput');
    const stagedWrap = document.getElementById('pdsaPdfStagedWrap');
    const stagedList = document.getElementById('pdsaPdfStagedList');
    const stagedLabel = document.getElementById('pdsaPdfStagedLabel');
    const clearAllBtn = document.getElementById('pdsaPdfClearAll');
    const clientErr = document.getElementById('pdsaPdfClientError');
    const deleteContainer = document.getElementById('deleteAttachmentsInputs');

    if (!dropzone || !fileInput) return;

    const MAX_SIZE_BYTES = 5 * 1024 * 1024; // 5 MB
    const MAX_FILES = 10;
    const initialCount = container ? parseInt(container.getAttribute('data-initial-count') || '0', 10) : 0;
    let stagedFiles = [];

    function updateVisualIndicator() {
        const deletedCount = deleteContainer ? deleteContainer.querySelectorAll('input[name="delete_attachments[]"]').length : 0;
        const activeTotal = Math.max(0, initialCount - deletedCount) + stagedFiles.length;

        if (container) {
            container.style.borderColor = activeTotal > 0 ? '#86efac' : '#fecaca';
            container.style.backgroundColor = activeTotal > 0 ? '#f0fdf4' : '#fff5f5';
        }
        if (dropzone) {
            dropzone.style.borderColor = activeTotal > 0 ? '#4ade80' : '#cbd5e1';
            dropzone.style.backgroundColor = '#ffffff';
        }
        if (statusBadge) {
            if (activeTotal > 0) {
                statusBadge.style.color = '#166534';
                statusBadge.innerHTML = `<i class="bi bi-check-circle-fill me-1"></i> Sudah Ada Bukti (${activeTotal} PDF)`;
            } else {
                statusBadge.style.color = '#991b1b';
                statusBadge.innerHTML = `<i class="bi bi-exclamation-circle-fill me-1"></i> Belum Ada Bukti PDF`;
            }
        }
    }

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
        updateVisualIndicator();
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
            const row = document.createElement('div');
            row.className = 'd-flex align-items-center justify-content-between gap-2 px-3 py-2 rounded border bg-white';
            row.innerHTML = `
                <div class="d-flex align-items-center gap-2 text-truncate">
                    <i class="bi bi-file-earmark-pdf-fill text-danger fs-5 flex-shrink-0"></i>
                    <span class="fw-semibold text-dark text-truncate">${file.name.replace(/</g, '&lt;')}</span>
                    <span class="text-muted small flex-shrink-0">(${formatSize(file.size)})</span>
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 flex-shrink-0" title="Batal unggah file ini">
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
            const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
            if (!isPdf) {
                errors.push(`"${file.name}" bukan file PDF.`);
                return;
            }
            if (file.size > MAX_SIZE_BYTES) {
                errors.push(`"${file.name}" melebihi batas ukuran 5 MB.`);
                return;
            }
            const isDuplicate = stagedFiles.some(f => f.name === file.name && f.size === file.size);
            if (isDuplicate) return;
            if (stagedFiles.length >= MAX_FILES) {
                errors.push(`Maksimal ${MAX_FILES} file PDF dalam sekali unggah.`);
                return;
            }
            stagedFiles.push(file);
        });

        if (errors.length > 0) {
            showError(errors.join(' '));
        }
        syncInputFiles();
    }

    dropzone.addEventListener('click', () => fileInput.click());

    fileInput.addEventListener('change', function () {
        if (this.files && this.files.length > 0) {
            addFiles(this.files);
        }
    });

    dropzone.addEventListener('dragover', function (e) {
        e.preventDefault();
        dropzone.style.borderColor = '#007774';
        dropzone.style.backgroundColor = '#ecfdf5';
    });

    dropzone.addEventListener('dragleave', function () {
        dropzone.style.backgroundColor = '#ffffff';
        updateVisualIndicator();
    });

    dropzone.addEventListener('drop', function (e) {
        e.preventDefault();
        dropzone.style.backgroundColor = '#ffffff';
        if (e.dataTransfer && e.dataTransfer.files.length > 0) {
            addFiles(e.dataTransfer.files);
        }
        updateVisualIndicator();
    });

    if (clearAllBtn) {
        clearAllBtn.addEventListener('click', function () {
            stagedFiles = [];
            showError('');
            syncInputFiles();
        });
    }

    // Toggle hapus untuk lampiran yang sudah tersimpan (edit/draf)
    document.querySelectorAll('.btn-toggle-delete-pdf').forEach(btn => {
        btn.addEventListener('click', function () {
            const attId = this.getAttribute('data-att-id');
            const row = this.closest('.existing-pdf-row');
            const nameEl = row ? row.querySelector('.existing-pdf-name') : null;
            const existingInput = deleteContainer ? deleteContainer.querySelector(`input[value="${attId}"]`) : null;

            if (existingInput) {
                existingInput.remove();
                if (row) row.style.opacity = '1';
                if (nameEl) nameEl.style.textDecoration = 'none';
                this.classList.replace('btn-secondary', 'btn-outline-danger');
                this.innerHTML = '<i class="bi bi-trash"></i>';
                this.title = 'Hapus file ini';
            } else if (deleteContainer) {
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
            updateVisualIndicator();
        });
    });

    // Validasi client-side: wajib minimal 1 PDF saat menekan "Kirim PDSA" (bukan Simpan Draf)
    const parentForm = container ? container.closest('form') : null;
    if (parentForm) {
        parentForm.addEventListener('submit', function (e) {
            const submitter = e.submitter;
            const actionType = submitter ? submitter.getAttribute('value') : null;
            const isSubmitAction = submitter && submitter.getAttribute('name') === 'action_type' && actionType === 'submit';

            if (!isSubmitAction) {
                return;
            }

            const deletedCount = deleteContainer ? deleteContainer.querySelectorAll('input[name="delete_attachments[]"]').length : 0;
            const activeTotal = Math.max(0, initialCount - deletedCount) + stagedFiles.length;

            if (activeTotal < 1) {
                e.preventDefault();
                showError('Mohon lampirkan minimal 1 dokumen bukti perbaikan (PDF) sebelum mengirim. Jika belum siap, simpan sebagai draf terlebih dahulu.');
                if (container) {
                    container.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
        });
    }
});
</script>
@endpush
