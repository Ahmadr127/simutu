@extends('layouts.app')

@section('title', 'Master Pita & Matriks Risiko IKP')
@section('subtitle', 'Kelola daftar pita warna risiko dan pemetaan Matriks Grading 5x5 standar Permenkes (Probabilitas x Dampak)')

@push('css')
<style>
    .mr-nav-pills .nav-link {
        color: #475569;
        font-weight: 600;
        font-size: 0.88rem;
        border-radius: 10px;
        padding: 0.55rem 1.1rem;
        border: 1px solid #e2e8f0;
        background: #ffffff;
    }
    .mr-nav-pills .nav-link.active {
        background: #007774;
        color: #ffffff;
        border-color: #007774;
    }
    .mr-swatch {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 34px;
        height: 26px;
        padding: 0 8px;
        border-radius: 6px;
        font-size: 0.74rem;
        font-weight: 700;
        letter-spacing: 0.3px;
    }
    .mr-status-wrap {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
    }
    .mr-status-wrap .form-switch {
        padding-left: 2.35rem;
        margin-bottom: 0;
        min-height: auto;
    }
    .mr-status-wrap .form-check-input {
        width: 2.15rem;
        height: 1.15rem;
        cursor: pointer;
        margin-top: 0;
    }
    .mr-status-wrap .form-check-input:checked {
        background-color: #059669;
        border-color: #059669;
    }
    .mr-matrix-legend {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
        padding: 0.65rem 0.9rem;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
    }
    .mr-matrix-table {
        border-collapse: separate;
        border-spacing: 8px;
        width: 100%;
        table-layout: fixed;
    }
    .mr-matrix-table thead th {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.65rem 0.5rem;
        color: #1e293b;
        vertical-align: middle;
    }
    .mr-matrix-table tbody th {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.65rem 0.8rem;
        color: #1e293b;
        vertical-align: middle;
    }
    .mr-axis-num {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 22px;
        height: 22px;
        border-radius: 6px;
        background: #e2e8f0;
        color: #1e293b;
        font-size: 0.74rem;
        font-weight: 800;
        flex-shrink: 0;
    }
    .mr-matrix-cell {
        border-radius: 10px;
        padding: 0.65rem 0.7rem;
        box-shadow: inset 0 0 0 1px rgba(15, 23, 42, 0.1);
        transition: background-color 0.15s ease, color 0.15s ease;
        vertical-align: middle;
    }
    .mr-matrix-score {
        font-size: 0.74rem;
        font-weight: 700;
        margin-bottom: 0.45rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .mr-cell-short-badge {
        font-size: 0.68rem;
        font-weight: 800;
        padding: 1px 6px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.24);
        letter-spacing: 0.3px;
    }
    .mr-matrix-select {
        font-size: 0.78rem;
        font-weight: 600;
        border-radius: 7px;
        background-color: #ffffff;
        color: #0f172a;
        border: 0;
        padding: 0.32rem 1.85rem 0.32rem 0.55rem;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.16);
    }
    .mr-matrix-select:focus {
        box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.85), 0 0 0 4px rgba(15, 23, 42, 0.25);
    }
</style>
@endpush

@section('content')
@php
    $gradeColorMap = [];
    foreach ($grades as $g) {
        $gradeColorMap[$g->grade] = [
            'hex' => $g->hexColor('#64748b'),
            'text' => $g->contrastTextColor(),
            'label' => $g->label,
            'short' => $g->shortCode(),
        ];
    }
@endphp

<section class="section">
    @if ($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-3">
            <div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle me-1"></i> Terjadi kesalahan validasi:</div>
            <ul class="mb-0 small">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <ul class="nav nav-pills mr-nav-pills gap-2" role="tablist">
            <li class="nav-item" role="presentation">
                <a class="nav-link {{ $activeTab === 'pita' ? 'active' : '' }}"
                   href="{{ route('ikp.master-risiko.index', ['tab' => 'pita']) }}">
                    <i class="bi bi-palette me-1"></i> Daftar Pita Risiko ({{ $grades->count() }})
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link {{ $activeTab === 'matriks' ? 'active' : '' }}"
                   href="{{ route('ikp.master-risiko.index', ['tab' => 'matriks']) }}">
                    <i class="bi bi-grid-3x3-gap me-1"></i> Matriks Grading 5&times;5
                </a>
            </li>
        </ul>

        @if ($activeTab === 'pita')
            <div>
                <button type="button" class="btn btn-sm btn-success fw-semibold px-3"
                        data-bs-toggle="modal" data-bs-target="#modalTambahPita">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Pita Risiko
                </button>
            </div>
        @endif
    </div>

    @if ($activeTab === 'pita')
        <div class="card shadow-sm border-0" style="border-radius: 12px;">
            <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h6 class="mb-0 fw-bold" style="color: #25396f;">Daftar Pita Risiko IKP</h6>
                    <div class="small text-muted">Penentuan pita risiko menggunakan pemetaan langsung per pasangan sel pada Matriks Grading 5&times;5 (standar Permenkes).</div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-uppercase text-muted">
                            <th class="ps-3" style="width: 65px;">Urutan</th>
                            <th style="width: 95px;" class="text-center">Pita / Warna</th>
                            <th style="width: 200px;">Nama &amp; Kode</th>
                            <th>Tingkat Investigasi / Tindakan</th>
                            <th style="width: 135px;" class="text-center">Status</th>
                            <th style="width: 105px;" class="text-center pe-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($grades as $g)
                            @php
                                $hex = $g->hexColor('#64748b');
                                $txt = $g->contrastTextColor();
                            @endphp
                            <tr class="{{ $g->is_aktif ? '' : 'table-light text-muted' }}">
                                <td class="ps-3 fw-semibold">{{ $g->urutan }}</td>
                                <td class="text-center">
                                    <span class="mr-swatch" style="background-color: {{ $hex }}; color: {{ $txt }};">
                                        {{ $g->shortCode() }}
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $g->label }}</div>
                                    <div class="small text-muted">Kode: <code>{{ $g->grade }}</code></div>
                                </td>
                                <td class="small">{{ $g->tindak_lanjut ?: '-' }}</td>
                                <td class="text-center">
                                    <form method="POST" action="{{ route('ikp.master-risiko.grade.toggle', $g) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <div class="mr-status-wrap">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input"
                                                       type="checkbox"
                                                       role="switch"
                                                       id="switchGrade_{{ $g->id }}"
                                                       {{ $g->is_aktif ? 'checked' : '' }}
                                                       onchange="this.form.submit()"
                                                       title="{{ $g->is_aktif ? 'Klik untuk menonaktifkan pita' : 'Klik untuk mengaktifkan pita' }}">
                                            </div>
                                            <label class="small fw-semibold mb-0 {{ $g->is_aktif ? 'text-success' : 'text-secondary' }}"
                                                   for="switchGrade_{{ $g->id }}" style="cursor: pointer;">
                                                {{ $g->is_aktif ? 'Aktif' : 'Nonaktif' }}
                                            </label>
                                        </div>
                                    </form>
                                </td>
                                <td class="text-center pe-3 text-nowrap">
                                    <button type="button"
                                            class="btn btn-sm btn-success py-1 px-2 js-edit-grade"
                                            data-id="{{ $g->id }}"
                                            data-url="{{ route('ikp.master-risiko.grade.update', $g) }}"
                                            data-grade="{{ $g->grade }}"
                                            data-label="{{ $g->label }}"
                                            data-singkatan="{{ $g->shortCode() }}"
                                            data-hex="{{ $hex }}"
                                            data-urutan="{{ $g->urutan }}"
                                            data-tindak="{{ $g->tindak_lanjut ?? '' }}"
                                            data-aktif="{{ $g->is_aktif ? '1' : '0' }}"
                                            title="Edit Pita Risiko">
                                        <i class="bi bi-pencil-square me-1"></i>Edit
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Belum ada data pita risiko.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <form method="POST" action="{{ route('ikp.master-risiko.matrix.save') }}">
            @csrf
            <div class="card shadow-sm border-0" style="border-radius: 12px;">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="mb-1 fw-bold" style="color: #25396f;">Matriks Grading Risiko 5&times;5 Standar Permenkes (Probabilitas &times; Dampak)</h6>
                    <div class="small text-muted">Baris menunjukkan <strong>Probabilitas / Frekuensi (5 di atas &rarr; 1 di bawah)</strong> dan kolom menunjukkan <strong>Dampak Klinis (1 di kiri &rarr; 5 di kanan)</strong>. Pilih pita untuk tiap sel lalu klik <strong>Simpan Matriks</strong>.</div>
                </div>
                <div class="card-body p-3 p-md-4">
                    <div class="mr-matrix-legend mb-3">
                        <span class="small fw-semibold text-secondary me-1">Legenda Pita Aktif:</span>
                        @foreach ($activeGrades as $ag)
                            <span class="mr-swatch" style="background-color: {{ $ag->hexColor() }}; color: {{ $ag->contrastTextColor() }};">
                                {{ $ag->label }} ({{ $ag->shortCode() }})
                            </span>
                        @endforeach
                    </div>

                    <div class="table-responsive">
                        <table class="mr-matrix-table" style="min-width: 840px;">
                            <thead>
                                <tr>
                                    <th style="width: 22%;" class="text-start px-3">
                                        <div class="small text-uppercase fw-bold text-secondary" style="letter-spacing: 0.4px;">Probabilitas &darr;</div>
                                        <div class="small text-muted fw-normal">vs Dampak Klinis &rarr;</div>
                                    </th>
                                    @foreach ($dampakList as $d)
                                        <th class="text-center" style="width: 15.6%;" title="{{ $d->definisi ?? '' }}">
                                            <div class="d-inline-flex align-items-center justify-content-center gap-1 mb-1">
                                                <span class="mr-axis-num">{{ $d->skor }}</span>
                                                <span class="small fw-bold text-dark">{{ $d->kategori }}</span>
                                            </div>
                                            <div class="text-muted fw-normal text-truncate" style="font-size: 0.71rem;" title="{{ $d->definisi ?? '' }}">
                                                {{ \Illuminate\Support\Str::limit($d->definisi ?? '', 42) }}
                                            </div>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($probabilitasList as $p)
                                    <tr>
                                        <th title="{{ $p->keterangan_frekuensi ?? '' }}">
                                            <div class="d-flex align-items-start gap-2">
                                                <span class="mr-axis-num mt-1">{{ $p->skor }}</span>
                                                <div class="min-w-0">
                                                    <div class="fw-bold text-dark" style="font-size: 0.84rem; line-height: 1.25;">{{ $p->kategori }}</div>
                                                    @if ($p->keterangan_frekuensi)
                                                        <div class="text-muted fw-normal mt-1" style="font-size: 0.71rem; line-height: 1.3;">
                                                            {{ $p->keterangan_frekuensi }}
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </th>
                                        @foreach ($dampakList as $d)
                                            @php
                                                $currentGrade = $matrix[$d->skor][$p->skor] ?? ($activeGrades->first()?->grade ?? 'biru');
                                                $cMeta = $gradeColorMap[$currentGrade] ?? ['hex' => '#64748b', 'text' => '#ffffff', 'short' => '-'];
                                            @endphp
                                            <td class="mr-matrix-cell js-matrix-cell"
                                                style="background-color: {{ $cMeta['hex'] }}; color: {{ $cMeta['text'] }};">
                                                <div class="mr-matrix-score">
                                                    <span>P{{ $p->skor }} &middot; D{{ $d->skor }}</span>
                                                    <span class="mr-cell-short-badge js-cell-short">{{ $cMeta['short'] }}</span>
                                                </div>
                                                <select name="matrix[{{ $d->skor }}][{{ $p->skor }}]"
                                                        class="form-select form-select-sm mr-matrix-select js-matrix-select"
                                                        aria-label="Probabilitas {{ $p->skor }} Dampak {{ $d->skor }}">
                                                    @foreach ($activeGrades as $optG)
                                                        <option value="{{ $optG->grade }}" {{ $currentGrade === $optG->grade ? 'selected' : '' }}>
                                                            {{ $optG->label }}
                                                        </option>
                                                    @endforeach
                                                    @if (!$activeGrades->contains('grade', $currentGrade) && isset($gradesByKey[$currentGrade]))
                                                        <option value="{{ $currentGrade }}" selected>
                                                            {{ $gradesByKey[$currentGrade]->label }} (Nonaktif)
                                                        </option>
                                                    @endif
                                                </select>
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-white py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2 border-top">
                    <span class="small text-muted">
                        <i class="bi bi-shield-check me-1 text-success"></i>
                        Perubahan matriks berlaku untuk penilaian laporan baru dan tidak mengubah histori laporan sebelumnya.
                    </span>
                    <button type="submit" class="btn btn-success fw-semibold px-4">
                        <i class="bi bi-save me-1"></i> Simpan Matriks
                    </button>
                </div>
            </div>
        </form>
    @endif
</section>

{{-- Modal Tambah Pita Risiko --}}
<div class="modal fade" id="modalTambahPita" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('ikp.master-risiko.grade.store') }}" class="modal-content border-0 shadow">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Pita Risiko Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Nama Pita <span class="text-danger">*</span></label>
                        <input type="text" name="label" class="form-control form-control-sm" required maxlength="50" placeholder="Misal: Oranye (Very High)">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Singkatan</label>
                        <input type="text" name="singkatan" class="form-control form-control-sm" maxlength="15" placeholder="Misal: VH">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kode Sistem (Slug)</label>
                        <input type="text" name="grade" class="form-control form-control-sm" maxlength="30" placeholder="Otomatis dari nama pita">
                        <div class="form-text" style="font-size: 0.72rem;">Huruf kecil/angka/garis bawah, misal <code>oranye</code>.</div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Warna <span class="text-danger">*</span></label>
                        <input type="color" name="warna_hex" class="form-control form-control-sm form-control-color w-100" value="#f97316" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Urutan</label>
                        <input type="number" name="urutan" class="form-control form-control-sm" min="0" max="999" value="{{ $grades->count() + 1 }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Tingkat Investigasi / Tindakan</label>
                        <textarea name="tindak_lanjut" rows="3" class="form-control form-control-sm" placeholder="Deskripsi tindakan atau tingkat investigasi untuk pita risiko ini..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-success fw-semibold px-3">Simpan Pita</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Edit Pita Risiko --}}
<div class="modal fade" id="modalEditPita" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="formEditPita" action="#" class="modal-content border-0 shadow">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Pita Risiko</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Nama Pita <span class="text-danger">*</span></label>
                        <input type="text" name="label" id="editGradeLabel" class="form-control form-control-sm" required maxlength="50">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Singkatan</label>
                        <input type="text" name="singkatan" id="editGradeSingkatan" class="form-control form-control-sm" maxlength="15">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kode Sistem</label>
                        <input type="text" id="editGradeSlug" class="form-control form-control-sm bg-light" readonly>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Warna <span class="text-danger">*</span></label>
                        <input type="color" name="warna_hex" id="editGradeHex" class="form-control form-control-sm form-control-color w-100" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Urutan</label>
                        <input type="number" name="urutan" id="editGradeUrutan" class="form-control form-control-sm" min="0" max="999">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Tingkat Investigasi / Tindakan</label>
                        <textarea name="tindak_lanjut" id="editGradeTindak" rows="3" class="form-control form-control-sm"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-success fw-semibold px-3">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const gradeMap = @json($gradeColorMap);

    // Live preview warna sel Matriks 5x5 saat dropdown berubah
    document.querySelectorAll('.js-matrix-select').forEach(function (sel) {
        sel.addEventListener('change', function () {
            const cell = sel.closest('.js-matrix-cell');
            const info = gradeMap[sel.value] || { hex: '#64748b', text: '#ffffff', short: '-' };
            if (cell) {
                cell.style.backgroundColor = info.hex;
                cell.style.color = info.text;
                const shortEl = cell.querySelector('.js-cell-short');
                if (shortEl) shortEl.textContent = info.short;
            }
        });
    });

    // Modal Edit Pita Risiko
    const editModalEl = document.getElementById('modalEditPita');
    const editForm = document.getElementById('formEditPita');
    document.querySelectorAll('.js-edit-grade').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!editModalEl || !editForm) return;
            editForm.action = btn.dataset.url;
            document.getElementById('editGradeSlug').value = btn.dataset.grade || '';
            document.getElementById('editGradeLabel').value = btn.dataset.label || '';
            document.getElementById('editGradeSingkatan').value = btn.dataset.singkatan || '';
            document.getElementById('editGradeHex').value = btn.dataset.hex || '#2563eb';
            document.getElementById('editGradeUrutan').value = btn.dataset.urutan || 0;
            document.getElementById('editGradeTindak').value = btn.dataset.tindak || '';
            bootstrap.Modal.getOrCreateInstance(editModalEl).show();
        });
    });
});
</script>
@endpush
