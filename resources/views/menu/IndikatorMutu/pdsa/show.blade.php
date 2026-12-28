@extends('layouts.app')

@section('title', 'Detail PDSA')

@section('page-title')
    <div class="page-header">
        <div class="page-header-left">
            <h3>DETAIL PDSA</h3>
            <p class="text-subtitle text-muted">
                Daftar indikator mutu yang tidak tercapai dan memerlukan PDSA
            </p>
        </div>

        <div class="page-header-right">
            <div class="justify-content-end d-flex">
                <form method="POST" action="/logout">
                    <span class="greeting-card">
                        <strong>👋 Hello, {{ Auth::user()->unit->nama_unit }}</strong>
                    </span>
                    @csrf
                    <button type="submit" class="btn btn-primary logout-btn">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </button>
                </form>
            </div>

            <div>
                <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item">
                            <a href="{{ url('/') }}">Dashboard</a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">
                            PDSA
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
@endsection

@section('content')
    <section id="pdsa-detail">
        <div class="row">

            {{-- INFO --}}
            <div class="col-12">
                <div class="card mb-4 shadow-sm">
                    <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center">
                        <h4 class="card-title mb-0">Informasi Penugasan</h4>
                        @if (!empty($isKomiteMutu) || Auth::user()->isKomiteMutu())
                            <button type="button" class="btn btn-outline-primary btn-sm"
                                data-bs-toggle="modal" data-bs-target="#modalEditCatatanMutu"
                                title="Ubah Penugasan & Catatan">
                                <i class="bi bi-pencil-square me-1"></i> Ubah Penugasan
                            </button>
                        @endif
                    </div>
                    <div class="card-body pt-3">
                        @if (!empty($pdsa->nama_indikator))
                            <div class="row mb-2">
                                <div class="col-md-3 fw-semibold text-secondary">Indikator</div>
                                <div class="col-md-9 fw-bold text-dark">
                                    : {{ $pdsa->nama_indikator }}
                                </div>
                            </div>
                        @endif

                        @if (!empty($pdsa->nama_unit))
                            <div class="row mb-2">
                                <div class="col-md-3 fw-semibold text-secondary">Unit Kerja</div>
                                <div class="col-md-9 text-dark">
                                    : {{ $pdsa->nama_unit }}
                                </div>
                            </div>
                        @endif

                        <div class="row mb-2">
                            <div class="col-md-3 fw-semibold text-secondary">Periode</div>
                            <div class="col-md-9">
                                : <span class="badge bg-light text-dark border">{{ $pdsa->quarter }} {{ $pdsa->tahun }}</span>
                            </div>
                        </div>

                        <div class="row mb-2">
                            <div class="col-md-3 fw-semibold text-secondary">Batas Waktu</div>
                            <div class="col-md-9">
                                : 
                                @if ($pdsa->deadline)
                                    @php
                                        $deadline = \Carbon\Carbon::parse($pdsa->deadline);
                                        $isOverdue = now()->startOfDay()->gt($deadline->startOfDay());
                                        $diffDays = now()->startOfDay()->diffInDays($deadline->startOfDay(), false);
                                    @endphp
                                    <span class="fw-semibold text-dark">{{ $deadline->format('d F Y') }}</span>
                                    @if (in_array($pdsa->status_pdsa, ['assigned', 'proses', 'revised']))
                                        @if ($isOverdue)
                                            <span class="badge bg-danger ms-2">Terlambat {{ abs($diffDays) }} hari</span>
                                        @elseif ($diffDays === 0)
                                            <span class="badge bg-warning text-dark ms-2">Hari ini terakhir</span>
                                        @else
                                            <span class="badge bg-info text-white ms-2">Sisa {{ $diffDays }} hari</span>
                                        @endif
                                    @endif
                                @else
                                    <span class="text-muted">Tidak ditentukan (fleksibel)</span>
                                @endif
                            </div>
                        </div>

                        @if (!empty($pdsa->catatan_mutu))
                            <div class="row mb-3 align-items-start">
                                <div class="col-md-3 fw-semibold text-secondary pt-1">Catatan / Arahan Mutu</div>
                                <div class="col-md-9">
                                    <div class="p-2 px-3 rounded border text-dark" style="background-color: #fffdf5; border-color: #ffe0b2; line-height: 1.6; word-break: break-word;">
                                        {!! nl2br(e(trim($pdsa->catatan_mutu))) !!}
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if (!empty($pdsa->catatan_revisi))
                            <div class="row mb-3 align-items-start">
                                <div class="col-md-3 fw-semibold text-danger pt-1">Catatan Revisi</div>
                                <div class="col-md-9">
                                    <div class="p-2 px-3 rounded border border-danger text-danger" style="background-color: #fff8f8;">
                                        <div class="fw-semibold" style="line-height: 1.6; word-break: break-word;">
                                            {!! nl2br(e(trim($pdsa->catatan_revisi))) !!}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <div class="row mb-2">
                            <div class="col-md-3 fw-semibold text-secondary">Status</div>
                            <div class="col-md-9"> :
                                <span class="badge
                                    @if($pdsa->status_pdsa == 'assigned') bg-warning
                                    @elseif($pdsa->status_pdsa == 'proses') bg-info text-white
                                    @elseif($pdsa->status_pdsa == 'submitted') bg-primary
                                    @elseif($pdsa->status_pdsa == 'revised') bg-danger
                                    @elseif($pdsa->status_pdsa == 'approved') bg-success
                                    @endif">
                                    @if($pdsa->status_pdsa == 'assigned')
                                        Ditugaskan
                                    @elseif($pdsa->status_pdsa == 'proses')
                                        Proses
                                    @elseif($pdsa->status_pdsa == 'submitted')
                                        Sudah Isi
                                    @elseif($pdsa->status_pdsa == 'revised')
                                        Revisi
                                    @elseif($pdsa->status_pdsa == 'approved')
                                        Disetujui
                                    @endif
                                </span>
                            </div>
                        </div>

                        @php
                            $buktiCount = isset($attachments) ? $attachments->count() : 0;
                        @endphp
                        <div class="row mb-2">
                            <div class="col-md-3 fw-semibold text-secondary">Bukti Perbaikan (PDF)</div>
                            <div class="col-md-9"> :
                                @if ($buktiCount > 0)
                                    <a href="#dokumen-bukti" class="badge text-decoration-none fw-semibold px-2 py-1"
                                       style="background-color: #dcfce7; color: #166534; border: 1px solid #86efac; font-size: 0.78rem;">
                                        <i class="bi bi-file-earmark-check-fill me-1"></i> Sudah Diunggah ({{ $buktiCount }} PDF)
                                    </a>
                                @else
                                    <span class="badge fw-semibold px-2 py-1"
                                          style="background-color: #fee2e2; color: #991b1b; border: 1px solid #fecaca; font-size: 0.78rem;">
                                        <i class="bi bi-file-earmark-x me-1"></i> Belum Diunggah
                                    </span>
                                @endif
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            {{-- DETAIL PDSA --}}
            <div class="col-12">

                @if (in_array($pdsa->status_pdsa, ['assigned', 'proses']) && !$pdsa->plan && !$pdsa->do && !$pdsa->study && !$pdsa->action && $buktiCount === 0)
                    <div class="card shadow-sm mb-4">
                        <div class="card-header border-bottom py-3">
                            <h4 class="card-title mb-0">Tahapan PDSA</h4>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-light border border-info text-center py-4 my-2" style="border-radius: 12px; background-color: #f7fcfe;">
                                <i class="bi bi-hourglass-split fs-1 text-info d-block mb-2"></i>
                                <h5 class="fw-semibold text-dark">
                                    @if ($pdsa->status_pdsa === 'proses')
                                        Formulir PDSA Sedang Diproses / Draf oleh Unit
                                    @else
                                        Formulir PDSA Belum Diisi oleh Unit
                                    @endif
                                </h5>
                                <p class="text-muted mb-0">Tugas perbaikan mutu ini telah dikirim ke unit kerja. Unit terkait wajib mengisi tahapan <strong>Plan, Do, Study, dan Action</strong> sebelum formulir dapat diperiksa (di-approve) oleh Komite Mutu.</p>
                            </div>
                        </div>
                        <div class="card-footer d-flex justify-content-end align-items-center gap-2">
                            <a href="{{ route('pdsa.index') }}" class="btn btn-light-secondary">
                                <i class="bi bi-arrow-left"></i> Kembali
                            </a>
                            <a href="{{ route('pdsa.edit', $pdsa->id) }}" title="Edit" class="btn btn-warning">
                                <i class="bi bi-pencil"></i> Edit
                            </a>
                        </div>
                    </div>
                @else
                    {{-- CONTAINER 1: TAHAPAN PDSA --}}
                    <div class="card shadow-sm mb-4">
                        <div class="card-header border-bottom py-3">
                            <h4 class="card-title mb-0">Tahapan PDSA</h4>
                        </div>

                        <div class="card-body p-4">
                            @php
                                $pdsaStages = [
                                    'plan' => 'Plan (Perencanaan)',
                                    'do' => 'Do (Pelaksanaan)',
                                    'study' => 'Study (Evaluasi)',
                                    'action' => 'Action (Tindak Lanjut)',
                                ];
                            @endphp

                            @foreach ($pdsaStages as $f => $label)
                                <div class="mb-4">
                                    <label class="form-label fw-bold text-dark mb-2" style="font-size: 0.95rem;">
                                        {{ $label }}
                                    </label>
                                    <div class="p-3 rounded border text-dark" style="background-color: #f8fafc; border-color: #e2e8f0 !important; word-break: break-word; line-height: 1.7; font-size: 0.95rem;">{!! !empty($pdsa->$f) ? nl2br(e(trim($pdsa->$f))) : '<span class="text-muted fst-italic">Belum diisi oleh unit.</span>' !!}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- CONTAINER 2: ANALISA DAMPAK & RENCANA TINDAK LANJUT --}}
                    <div class="card shadow-sm mb-4">
                        <div class="card-header border-bottom py-3">
                            <h4 class="card-title mb-0">Analisa Dampak & Rencana Tindak Lanjut</h4>
                        </div>

                        <div class="card-body p-4">
                            @php
                                $dampakStages = [
                                    'dampak_primer' => 'Dampak Primer',
                                    'dampak_sekunder' => 'Dampak Sekunder',
                                    'rencana_tindak_lanjut' => 'Rencana Tindak Lanjut',
                                ];
                            @endphp

                            @foreach ($dampakStages as $f => $label)
                                <div class="mb-4">
                                    <label class="form-label fw-bold text-dark mb-2" style="font-size: 0.95rem;">
                                        {{ $label }}
                                    </label>
                                    <div class="p-3 rounded border text-dark" style="background-color: #f8fafc; border-color: #e2e8f0 !important; word-break: break-word; line-height: 1.7; font-size: 0.95rem;">{!! !empty($pdsa->$f) ? nl2br(e(trim($pdsa->$f))) : '<span class="text-muted fst-italic">Belum diisi oleh unit.</span>' !!}</div>
                                </div>
                            @endforeach

                            {{-- DOKUMEN BUKTI PERBAIKAN (PDF) --}}
                            <div id="dokumen-bukti" class="mb-2 mt-2 pt-3 border-top">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                    <label class="form-label fw-bold text-dark mb-0" style="font-size: 0.95rem;">
                                        Dokumen Bukti Perbaikan (PDF)
                                    </label>
                                    @if ($buktiCount > 0)
                                        <span class="fw-semibold" style="color: #166534; font-size: 0.85rem;">
                                            <i class="bi bi-check-circle-fill me-1"></i> Sudah Diunggah ({{ $buktiCount }} PDF)
                                        </span>
                                    @else
                                        <span class="fw-semibold" style="color: #991b1b; font-size: 0.85rem;">
                                            <i class="bi bi-exclamation-circle-fill me-1"></i> Belum Diunggah
                                        </span>
                                    @endif
                                </div>

                                @if ($buktiCount > 0)
                                    <div class="p-3 rounded" style="background-color: #f0fdf4; border: 1px solid #bbf7d0;">
                                        <div class="d-flex flex-column gap-2">
                                            @foreach ($attachments as $att)
                                                @php
                                                    $sizeKb = $att->file_size ? round($att->file_size / 1024, 1) : null;
                                                    $sizeLabel = $sizeKb !== null
                                                        ? ($sizeKb >= 1024 ? round($sizeKb / 1024, 2) . ' MB' : $sizeKb . ' KB')
                                                        : '';
                                                @endphp
                                                <div class="d-flex align-items-center justify-content-between gap-2 px-3 py-2 rounded border bg-white"
                                                     style="border-color: #bbf7d0 !important;">
                                                    <div class="d-flex align-items-center gap-2 text-truncate">
                                                        <i class="bi bi-file-earmark-pdf-fill text-danger fs-5 flex-shrink-0"></i>
                                                        <a href="{{ route('pdsa.attachment.view', $att->id) }}" target="_blank"
                                                           class="fw-semibold text-dark text-decoration-none text-truncate"
                                                           title="Buka {{ $att->file_name }}">
                                                            {{ $att->file_name }}
                                                        </a>
                                                        @if ($sizeLabel)
                                                            <span class="text-muted small flex-shrink-0">({{ $sizeLabel }})</span>
                                                        @endif
                                                    </div>
                                                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                                        <a href="{{ route('pdsa.attachment.view', $att->id) }}" target="_blank"
                                                           class="btn btn-sm btn-outline-success py-1 px-2" title="Buka PDF di tab baru">
                                                            <i class="bi bi-eye me-1"></i> Lihat
                                                        </a>
                                                        <a href="{{ route('pdsa.attachment.view', ['id' => $att->id, 'download' => 1]) }}"
                                                           class="btn btn-sm btn-outline-secondary py-1 px-2" title="Unduh PDF">
                                                            <i class="bi bi-download"></i>
                                                        </a>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @else
                                    <div class="p-3 rounded d-flex align-items-center gap-2"
                                         style="background-color: #fff5f5; border: 1px solid #fecaca; color: #991b1b; font-size: 0.9rem;">
                                        <i class="bi bi-file-earmark-x fs-5 flex-shrink-0"></i>
                                        <span>Unit belum mengunggah dokumen bukti pelaksanaan perbaikan (PDF).</span>
                                    </div>
                                @endif
                            </div>

                        </div>

                        <div class="card-footer d-flex justify-content-end align-items-center gap-2 bg-transparent border-top">
                            <a href="{{ route('pdsa.index') }}" class="btn btn-light-secondary">
                                <i class="bi bi-arrow-left"></i> Kembali
                            </a>

                            <a href="{{ route('pdsa.edit', $pdsa->id) }}" title="Edit" class="btn btn-warning">
                                <i class="bi bi-pencil"></i> Edit
                            </a>

                            @if ($pdsa->status_pdsa === 'submitted')
                                <div class="d-flex gap-2">
                                    <button type="button" title="Revisi" class="btn btn-danger" data-bs-toggle="modal"
                                        data-bs-target="#modalRevisi">
                                        <i class="bi bi-x-circle"></i> Revisi
                                    </button>

                                    <form action="{{ route('pdsa.approve', $pdsa->id) }}" method="POST" class="m-0">
                                        @csrf
                                        <button type="submit" title="Approve" class="btn btn-primary">
                                            <i class="bi bi-check-circle"></i> Approve
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                    @if ($pdsa->status_pdsa === 'submitted')

                        {{-- Modal Revisi --}}
                        <form action="{{ route('pdsa.revise', $pdsa->id) }}" method="POST">
                            @csrf
                            <div class="modal fade" id="modalRevisi" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">

                                        <div class="modal-header bg-danger text-white">
                                            <h5 class="modal-title text-white" style="color: #ffffff !important;">
                                                <i class="bi bi-arrow-repeat me-2 text-white"></i><span class="text-white" style="color: #ffffff !important;">Catatan Revisi PDSA</span>
                                            </h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close" style="filter: brightness(0) invert(1);"></button>
                                        </div>

                                        <div class="modal-body">
                                            <label class="form-label fw-semibold">Catatan Revisi untuk Unit</label>
                                            <textarea name="catatan_revisi" class="form-control" rows="5" placeholder="Tuliskan catatan perbaikan atau revisi untuk unit..." required></textarea>
                                        </div>

                                        <div class="modal-footer">
                                            <button type="submit" class="btn btn-danger">
                                                Kirim Revisi
                                            </button>
                                        </div>

                                    </div>
                                </div>
                            </div>
                        </form>

                    @endif

                    {{-- Modal Ubah Catatan & Batas Waktu PDSA (Tim Mutu) --}}
                    @if (!empty($isKomiteMutu) || Auth::user()->isKomiteMutu())
                        <div class="modal fade" id="modalEditCatatanMutu" tabindex="-1" aria-labelledby="modalEditCatatanMutuLabel" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 shadow">
                                    <div class="modal-header py-3" style="background-color: #00796b !important;">
                                        <h5 class="modal-title text-white" id="modalEditCatatanMutuLabel" style="color: #ffffff !important;">
                                            <i class="bi bi-pencil-square me-2 text-white" style="color: #ffffff !important;"></i><span class="text-white" style="color: #ffffff !important;">Ubah Penugasan & Catatan</span>
                                        </h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close" style="filter: brightness(0) invert(1);"></button>
                                    </div>
                                    <form method="POST" action="{{ route('pdsa.update.catatan', $pdsa->id) }}">
                                        @csrf
                                        <div class="modal-body">
                                            <div class="alert alert-light border mb-3">
                                                <div class="mb-2">
                                                    <span class="text-muted small d-block">Indikator:</span>
                                                    <span class="fw-bold text-dark">{{ $pdsa->nama_indikator ?? '-' }}</span>
                                                </div>
                                                <div class="row">
                                                    <div class="col-6">
                                                        <span class="text-muted small d-block">Unit Kerja:</span>
                                                        <span class="fw-semibold text-dark">{{ $pdsa->nama_unit ?? '-' }}</span>
                                                    </div>
                                                    <div class="col-6">
                                                        <span class="text-muted small d-block">Periode:</span>
                                                        <span class="fw-semibold text-dark">{{ $pdsa->quarter }} {{ $pdsa->tahun }}</span>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- Batas Waktu (Deadline) --}}
                                            <div class="card bg-light border-0 mb-3">
                                                <div class="card-body p-3">
                                                    <div class="form-check form-switch mb-0">
                                                        <input class="form-check-input" type="checkbox" id="toggleShowDeadline" role="switch" {{ $pdsa->deadline ? 'checked' : '' }}>
                                                        <label class="form-check-label fw-semibold" for="toggleShowDeadline">
                                                            Tentukan Batas Waktu Pengisian (Deadline)
                                                        </label>
                                                    </div>

                                                    <div id="showDeadlineContainer" class="mt-3 {{ $pdsa->deadline ? '' : 'd-none' }}">
                                                        <label class="form-label small fw-semibold text-secondary">Tanggal Batas Waktu:</label>
                                                        <input type="date" name="deadline" id="showDeadlineInput" class="form-control" min="{{ date('Y-m-d') }}" value="{{ $pdsa->deadline }}" {{ $pdsa->deadline ? '' : 'disabled' }}>
                                                        <small class="text-muted mt-1 d-block" style="font-size: 0.8rem;">
                                                            Unit kerja akan melihat tanggal batas waktu ini pada daftar tugas mereka.
                                                        </small>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- Catatan Arahan Mutu --}}
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">
                                                    Catatan / Arahan Mutu <span class="text-muted fw-normal">(Opsional)</span>
                                                </label>
                                                <textarea name="catatan_mutu" class="form-control" rows="3" placeholder="Tulis catatan atau instruksi perbaikan untuk unit...">{{ old('catatan_mutu', $pdsa->catatan_mutu) }}</textarea>
                                            </div>

                                            {{-- Catatan Revisi (Jika status revisi atau ada catatan revisi) --}}
                                            @if ($pdsa->status_pdsa === 'revised' || !empty($pdsa->catatan_revisi))
                                                <div class="mb-2">
                                                    <label class="form-label fw-semibold text-danger">
                                                        Catatan Revisi <span class="text-muted fw-normal">(Ubah arahan perbaikan untuk unit)</span>
                                                    </label>
                                                    <textarea name="catatan_revisi" class="form-control border-danger" rows="3" placeholder="Tuliskan catatan revisi untuk unit...">{{ old('catatan_revisi', $pdsa->catatan_revisi) }}</textarea>
                                                </div>
                                            @endif
                                        </div>

                                        <div class="modal-footer bg-light">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-primary">
                                                <i class="bi bi-save me-1"></i> Simpan Perubahan
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif

                </div>
            </div>

        </div>
    </section>
@endsection

@push('js')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const toggleShow = document.getElementById('toggleShowDeadline');
        const showDeadlineContainer = document.getElementById('showDeadlineContainer');
        const showDeadlineInput = document.getElementById('showDeadlineInput');

        if (toggleShow && showDeadlineContainer && showDeadlineInput) {
            toggleShow.addEventListener('change', function () {
                if (this.checked) {
                    showDeadlineContainer.classList.remove('d-none');
                    showDeadlineInput.disabled = false;
                    if (!showDeadlineInput.value) {
                        const target = new Date();
                        target.setDate(target.getDate() + 7);
                        const y = target.getFullYear();
                        const m = String(target.getMonth() + 1).padStart(2, '0');
                        const d = String(target.getDate()).padStart(2, '0');
                        showDeadlineInput.value = `${y}-${m}-${d}`;
                    }
                } else {
                    showDeadlineContainer.classList.add('d-none');
                    showDeadlineInput.disabled = true;
                    showDeadlineInput.value = '';
                }
            });
        }
    });
</script>
@endpush