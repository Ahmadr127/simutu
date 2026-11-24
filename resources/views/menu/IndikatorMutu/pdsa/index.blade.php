@extends('layouts.app')

@section('title', 'PDSA')
@section('subtitle', 'Siklus perbaikan mutu melalui tahapan Plan-Do-Study-Action')

@section('content')
@php
    $statusConfig = [
        'assigned' => ['label' => 'Ditugaskan', 'style' => 'background-color: #fef3c7; color: #92400e; border: 1px solid #fde68a;'],
        'proses' => ['label' => 'Proses', 'style' => 'background-color: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd;'],
        'submitted' => ['label' => 'Sudah Isi', 'style' => 'background-color: #e0e7ff; color: #3730a3; border: 1px solid #c7d2fe;'],
        'revised' => ['label' => 'Revisi', 'style' => 'background-color: #fee2e2; color: #991b1b; border: 1px solid #fecaca;'],
        'approved' => ['label' => 'Disetujui', 'style' => 'background-color: #dcfce7; color: #166534; border: 1px solid #bbf7d0;'],
    ];
@endphp
    <section class="section">
        {{-- Filter & Actions Section --}}
        <div class="table-filter-section mb-4">
            <div class="row align-items-end">
                <div class="col">
                    <form method="GET" class="row g-3 align-items-end">
                        @if (in_array(Auth::user()->unit_id, [1, 2]))
                            <div class="col-md-4">
                                <label class="filter-label">Unit / Organisasi</label>
                                <select name="unit_id" class="form-select" onchange="this.form.submit()">
                                    <option value="">-- Semua Unit --</option>
                                    @foreach ($units as $unit)
                                        <option value="{{ $unit->id }}" {{ request('unit_id') == $unit->id ? 'selected' : '' }}>
                                            {{ $unit->nama_unit }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="filter-label">Status Capaian</label>
                                <select name="status_capaian" class="form-select" onchange="this.form.submit()">
                                    <option value="">-- Semua Status Capaian --</option>
                                    <option value="tercapai" {{ request('status_capaian') == 'tercapai' ? 'selected' : '' }}>Tercapai</option>
                                    <option value="tidak_tercapai" {{ request('status_capaian') == 'tidak_tercapai' ? 'selected' : '' }}>Tidak Tercapai</option>
                                </select>
                            </div>
                        @endif

                        <div class="col-md-3">
                            <label class="filter-label">Tahun</label>
                            <select name="tahun" class="form-select" onchange="this.form.submit()">
                                <option value="">-- Semua Tahun --</option>
                                @foreach ($tahunList as $tahun)
                                    <option value="{{ $tahun }}" {{ request('tahun') == $tahun ? 'selected' : '' }}>
                                        {{ $tahun }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </form>
                </div>
                <div class="col-auto pb-2">
                    <div id="table-legend-placeholder"></div>
                </div>
            </div>
        </div>

        @if (in_array(Auth::user()->unit_id, [1, 2]))
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    {{-- Integrated Actions for DataTable --}}
                    <div id="table-actions-content" class="d-none">
                        <a href="{{ route('pdsa.export.pdf', ['unit_id' => request('unit_id'), 'tahun' => request('tahun')]) }}"
                            class="btn btn-danger shadow-sm btn-sm">
                            <i class="bi bi-file-earmark-pdf"></i> Download PDF
                        </a>
                    </div>
                    

                    <table class="table table-striped" id="table1">
                            <thead>
                                <tr>
                                    <th class="text-center">NO</th>
                                    <th>INDIKATOR</th>
                                    <th class="text-center">UNIT</th>
                                    <th class="text-center">TAHUN</th>
                                    <th class="text-center">QUARTER</th>
                                    <th class="text-center">TARGET</th>
                                    <th class="text-center">NILAI</th>
                                    <th class="text-center">STATUS</th>
                                    <th class="text-center">AKSI</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($data as $i => $row)
                                    <tr>
                                        <td class="text-center">{{ $i + 1 }}</td>
                                        <td>
                                            <span class="fw-semibold text-dark">{{ $row->nama_indikator }}</span>
                                            @if ($row->status_pdsa === 'revised' && !empty($row->catatan_revisi))
                                                <div class="small text-danger mt-1 fst-italic" title="{{ $row->catatan_revisi }}">
                                                    <i class="bi bi-exclamation-triangle me-1"></i>Revisi: {{ Str::limit($row->catatan_revisi, 70) }}
                                                </div>
                                            @elseif (!empty($row->catatan_mutu))
                                                <div class="small text-muted mt-1 fst-italic" title="{{ $row->catatan_mutu }}">
                                                    <i class="bi bi-chat-left-text me-1 text-primary"></i>Arahan: {{ Str::limit($row->catatan_mutu, 70) }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="text-center">{{ $row->nama_unit }}</td>
                                        <td class="text-center">{{ $row->tahun }}</td>
                                        <td class="text-center">{{ $row->quarter }}</td>
                                        <td class="text-center">
                                            @if ($row->arah_target === 'lebih_besar')
                                                ≥ {{ rtrim(rtrim(number_format($row->target_indikator, 2), '0'), '.') }}%
                                            @elseif ($row->arah_target === 'lebih_kecil')
                                                ≤ {{ rtrim(rtrim(number_format($row->target_indikator, 2), '0'), '.') }}%
                                            @elseif ($row->arah_target === 'range')
                                                {{ rtrim(rtrim(number_format($row->target_min, 2), '0'), '.') }}
                                                -
                                                {{ rtrim(rtrim(number_format($row->target_max, 2), '0'), '.') }}%
                                            @endif
                                        </td>

                                        <td class="text-center">
                                            @php
                                                $isTercapai = false;
                                                if ($row->arah_target === 'lebih_besar') {
                                                    $isTercapai = $row->nilai_quarter >= $row->target_indikator;
                                                } elseif ($row->arah_target === 'lebih_kecil') {
                                                    $isTercapai = $row->nilai_quarter <= $row->target_indikator;
                                                } elseif ($row->arah_target === 'range') {
                                                    $isTercapai = $row->nilai_quarter >= $row->target_min && $row->nilai_quarter <= $row->target_max;
                                                }
                                            @endphp
                                            <span class="fw-semibold">
                                                {{ rtrim(rtrim(number_format($row->nilai_quarter, 2), '0'), '.') }}%
                                            </span>
                                            <div class="mt-1">
                                                @if ($isTercapai)
                                                    <span class="badge" style="font-size: 0.68rem; padding: 2px 6px; border-radius: 4px; background-color: #dcfce7; color: #166534; border: 1px solid #bbf7d0;">Tercapai</span>
                                                @else
                                                    <span class="badge" style="font-size: 0.68rem; padding: 2px 6px; border-radius: 4px; background-color: #fee2e2; color: #991b1b; border: 1px solid #fecaca;">Tidak Tercapai</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            @if ($row->status_pdsa === null)
                                                <span class="text-muted small">-</span>
                                            @else
                                                @php
                                                    $stMutu = $statusConfig[$row->status_pdsa] ?? ['label' => ucfirst($row->status_pdsa), 'style' => 'background-color: #f1f5f9; color: #475569; border: 1px solid #e2e8f0;'];
                                                @endphp
                                                <span class="badge fw-semibold px-2 py-1" style="{{ $stMutu['style'] }} font-size: 0.75rem; border-radius: 4px;">
                                                    {{ $stMutu['label'] }}
                                                </span>
                                                @if ($row->deadline && in_array($row->status_pdsa, ['assigned', 'proses', 'revised']))
                                                    @php
                                                        $deadlineDate = \Carbon\Carbon::parse($row->deadline);
                                                        $isOverdue = now()->startOfDay()->gt($deadlineDate->startOfDay());
                                                        $diffDays = now()->startOfDay()->diffInDays($deadlineDate->startOfDay(), false);
                                                    @endphp
                                                    <div class="mt-1">
                                                        @if ($isOverdue)
                                                            <small class="text-danger fw-semibold d-block" style="font-size: 0.72rem;">
                                                                Terlambat {{ abs($diffDays) }} hr
                                                            </small>
                                                        @elseif ($diffDays === 0)
                                                            <small class="text-warning fw-semibold d-block" style="font-size: 0.72rem;">
                                                                Hari ini
                                                            </small>
                                                        @else
                                                            <small class="text-muted d-block" style="font-size: 0.72rem;">
                                                                Sisa {{ $diffDays }} hr
                                                            </small>
                                                        @endif
                                                    </div>
                                                @endif
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if ($row->pdsa_id === null)
                                                {{-- Mutu menugaskan PDSA via Modal --}}
                                                <button type="button" 
                                                    class="btn btn-primary btn-sm btn-assign-trigger"
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#assignPdsaModal"
                                                    data-indikator-id="{{ $row->indikator_id }}"
                                                    data-indikator-name="{{ $row->nama_indikator }}"
                                                    data-unit-id="{{ $row->unit_id }}"
                                                    data-unit-name="{{ $row->nama_unit }}"
                                                    data-tahun="{{ $row->tahun }}"
                                                    data-quarter="{{ $row->quarter }}"
                                                    title="Tugaskan PDSA">
                                                    <i class="bi bi-send me-1"></i> Tugaskan
                                                </button>
                                            @elseif ($row->status_pdsa === 'submitted')
                                                {{-- Unit Sudah Mengisi -> Siap di-review Mutu --}}
                                                <a href="{{ route('pdsa.show', $row->pdsa_id) }}" class="btn btn-primary btn-sm shadow-sm"
                                                    title="Periksa dan Review Form PDSA">
                                                    <i class="bi bi-clipboard-check me-1"></i> Review
                                                </a>
                                            @else
                                                <a href="{{ route('pdsa.show', $row->pdsa_id) }}" class="btn btn-outline-secondary btn-sm"
                                                    title="Lihat Detail PDSA">
                                                    <i class="bi bi-eye me-1"></i> Detail
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                </div>
            </div>

        @else
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    {{-- Integrated Actions for DataTable --}}
                    <div id="table-actions-content" class="d-none">
                        <a href="{{ route('pdsa.export.pdf', ['unit_id' => request('unit_id'), 'tahun' => request('tahun')]) }}"
                            class="btn btn-danger shadow-sm btn-sm">
                            <i class="bi bi-file-earmark-pdf"></i> Download PDF
                        </a>
                    </div>


                    <table class="table table-striped" id="table1">
                            <thead>
                                <tr>
                                    <th class="text-center">NO</th>
                                    <th>INDIKATOR</th>
                                    <th class="text-center">TAHUN</th>
                                    <th class="text-center">QUARTER</th>
                                    <th class="text-center">BATAS WAKTU</th>
                                    <th class="text-center">STATUS</th>
                                    <th class="text-center">AKSI</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($pdsaList as $ind)
                                    <tr>
                                        <td class="text-center">{{ $loop->iteration }}</td>
                                        <td>
                                            <span class="fw-semibold text-dark">{{ $ind->nama_indikator }}</span>
                                            @if ($ind->status_pdsa === 'revised' && !empty($ind->catatan_revisi))
                                                <div class="small text-danger mt-1 fst-italic" title="{{ $ind->catatan_revisi }}">
                                                    <i class="bi bi-exclamation-triangle me-1"></i>Revisi: {{ Str::limit($ind->catatan_revisi, 70) }}
                                                </div>
                                            @elseif (!empty($ind->catatan_mutu))
                                                <div class="small text-muted mt-1 fst-italic" title="{{ $ind->catatan_mutu }}">
                                                    <i class="bi bi-chat-left-text me-1 text-primary"></i>Arahan: {{ Str::limit($ind->catatan_mutu, 70) }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="text-center">{{ $ind->tahun }}</td>
                                        <td class="text-center">{{ $ind->quarter }}</td>
                                        <td class="text-center">
                                            @if ($ind->deadline)
                                                @php
                                                    $deadline = \Carbon\Carbon::parse($ind->deadline);
                                                    $isOverdue = now()->startOfDay()->gt($deadline->startOfDay());
                                                    $diffDays = now()->startOfDay()->diffInDays($deadline->startOfDay(), false);
                                                @endphp
                                                <div class="fw-medium text-dark">{{ $deadline->format('d/m/Y') }}</div>
                                                @if (in_array($ind->status_pdsa, ['assigned', 'proses', 'revised']))
                                                    @if ($isOverdue)
                                                        <small class="text-danger fw-semibold d-block" style="font-size: 0.72rem;">
                                                            Terlambat {{ abs($diffDays) }} hr
                                                        </small>
                                                    @elseif ($diffDays === 0)
                                                        <small class="text-warning fw-semibold d-block" style="font-size: 0.72rem;">
                                                            Hari ini terakhir
                                                        </small>
                                                    @else
                                                        <small class="text-muted d-block" style="font-size: 0.72rem;">
                                                            Sisa {{ $diffDays }} hari
                                                        </small>
                                                    @endif
                                                @else
                                                    <small class="text-muted d-block" style="font-size: 0.72rem;">
                                                        Selesai
                                                    </small>
                                                @endif
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @php
                                                $st = $statusConfig[$ind->status_pdsa] ?? ['label' => ucfirst($ind->status_pdsa), 'style' => 'background-color: #f1f5f9; color: #475569; border: 1px solid #e2e8f0;'];
                                            @endphp
                                            <span class="badge fw-semibold px-2 py-1" style="{{ $st['style'] }} font-size: 0.78rem; border-radius: 4px;">
                                                {{ $st['label'] }}
                                            </span>
                                        </td>

                                        <td class="text-center">
                                            @if ($ind->status_pdsa === 'assigned')
                                                <a href="{{ route('pdsa.submit.form', $ind->id) }}" class="btn btn-sm btn-primary" title="Isi Form PDSA">
                                                    <i class="bi bi-pencil me-1"></i> Isi
                                                </a>
                                            @elseif ($ind->status_pdsa === 'revised')
                                                <a href="{{ route('pdsa.edit', $ind->id) }}" class="btn btn-sm btn-primary" title="Perbaiki Revisi PDSA">
                                                    <i class="bi bi-pencil-square me-1"></i> Perbaiki
                                                </a>
                                            @else
                                                <a href="{{ route('pdsa.edit', $ind->id) }}" class="btn btn-sm btn-outline-secondary" title="Lihat / Edit Form">
                                                    <i class="bi bi-pencil-square me-1"></i> Edit
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">
                                            Tidak ada data PDSA.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                </div>
            </div>

        @endif

        {{-- Modal Tugaskan PDSA (Tim Mutu) --}}
        @if (in_array(Auth::user()->unit_id, [1, 2]))
            <div class="modal fade" id="assignPdsaModal" tabindex="-1" aria-labelledby="assignPdsaModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow">
                        <div class="modal-header py-3" style="background-color: #00796b !important;">
                            <h5 class="modal-title text-white" id="assignPdsaModalLabel" style="color: #ffffff !important;">
                                <i class="bi bi-send me-2 text-white" style="color: #ffffff !important;"></i><span class="text-white" style="color: #ffffff !important;">Tugaskan Pengisian PDSA</span>
                            </h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close" style="filter: brightness(0) invert(1);"></button>
                        </div>
                        <form action="{{ route('pdsa.assign') }}" method="POST" id="assignPdsaForm">
                            @csrf
                            <input type="hidden" name="indikator_id" id="modalIndikatorId">
                            <input type="hidden" name="unit_id" id="modalUnitId">
                            <input type="hidden" name="tahun" id="modalTahun">
                            <input type="hidden" name="quarter" id="modalQuarter">

                            <div class="modal-body">
                                <div class="alert alert-light border mb-3">
                                    <div class="mb-2">
                                        <span class="text-muted small d-block">Indikator:</span>
                                        <span class="fw-bold text-dark" id="modalIndikatorName">-</span>
                                    </div>
                                    <div class="row">
                                        <div class="col-6">
                                            <span class="text-muted small d-block">Unit Kerja:</span>
                                            <span class="fw-semibold text-dark" id="modalUnitName">-</span>
                                        </div>
                                        <div class="col-6">
                                            <span class="text-muted small d-block">Periode:</span>
                                            <span class="fw-semibold text-dark" id="modalPeriode">-</span>
                                        </div>
                                    </div>
                                </div>

                                {{-- Dynamic Deadline Switch --}}
                                <div class="card bg-light border-0 mb-3">
                                    <div class="card-body p-3">
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" id="toggleDeadline" role="switch">
                                            <label class="form-check-label fw-semibold" for="toggleDeadline">
                                                Tentukan Batas Waktu Pengisian (Deadline)
                                            </label>
                                        </div>

                                        <div id="deadlineContainer" class="mt-3 d-none">
                                            <label class="form-label small fw-semibold text-secondary">Tanggal Batas Waktu:</label>
                                            <input type="date" name="deadline" id="deadlineInput" class="form-control" min="{{ date('Y-m-d') }}">
                                            <small class="text-muted mt-1 d-block" style="font-size: 0.8rem;">
                                                Unit kerja akan melihat tanggal batas waktu ini pada daftar tugas mereka.
                                            </small>
                                        </div>
                                    </div>
                                </div>

                                {{-- Catatan Arahan Mutu --}}
                                <div class="mb-2">
                                    <label class="form-label fw-semibold">
                                        Catatan / Arahan Mutu <span class="text-muted fw-normal">(Opsional)</span>
                                    </label>
                                    <textarea name="catatan_mutu" class="form-control" rows="3" placeholder="Contoh: Mohon fokus analisis pada keterlambatan respon triwulan ini..."></textarea>
                                </div>
                            </div>

                            <div class="modal-footer bg-light">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-send me-1"></i> Tugaskan Sekarang
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif

    </section>
@endsection

@push('js')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const assignModal = document.getElementById('assignPdsaModal');
        if (assignModal) {
            assignModal.addEventListener('show.bs.modal', function (event) {
                const button = event.relatedTarget;
                if (!button) return;

                document.getElementById('modalIndikatorId').value = button.getAttribute('data-indikator-id');
                document.getElementById('modalUnitId').value = button.getAttribute('data-unit-id');
                document.getElementById('modalTahun').value = button.getAttribute('data-tahun');
                document.getElementById('modalQuarter').value = button.getAttribute('data-quarter');

                document.getElementById('modalIndikatorName').textContent = button.getAttribute('data-indikator-name');
                document.getElementById('modalUnitName').textContent = button.getAttribute('data-unit-name');
                document.getElementById('modalPeriode').textContent = button.getAttribute('data-quarter') + ' ' + button.getAttribute('data-tahun');

                const toggle = document.getElementById('toggleDeadline');
                const container = document.getElementById('deadlineContainer');
                const input = document.getElementById('deadlineInput');
                if (toggle && container && input) {
                    toggle.checked = false;
                    container.classList.add('d-none');
                    input.value = '';
                    input.disabled = true;
                }
            });

            const toggleDeadline = document.getElementById('toggleDeadline');
            const deadlineContainer = document.getElementById('deadlineContainer');
            const deadlineInput = document.getElementById('deadlineInput');

            if (toggleDeadline && deadlineContainer && deadlineInput) {
                toggleDeadline.addEventListener('change', function () {
                    if (this.checked) {
                        deadlineContainer.classList.remove('d-none');
                        deadlineInput.disabled = false;
                        if (!deadlineInput.value) {
                            const target = new Date();
                            target.setDate(target.getDate() + 7);
                            const y = target.getFullYear();
                            const m = String(target.getMonth() + 1).padStart(2, '0');
                            const d = String(target.getDate()).padStart(2, '0');
                            deadlineInput.value = `${y}-${m}-${d}`;
                        }
                    } else {
                        deadlineContainer.classList.add('d-none');
                        deadlineInput.disabled = true;
                        deadlineInput.value = '';
                    }
                });
            }
        }
    });
</script>
@endpush