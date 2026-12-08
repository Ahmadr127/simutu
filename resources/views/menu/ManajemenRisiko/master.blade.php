@extends('layouts.app')

@section('title', 'Master Risk Register')
@section('subtitle', 'Pengelolaan daftar profil risiko RS, Unit, PPI, dan K3 beserta status aktif pemantauan')

@push('css')
<style>
    .mrr-card {
        background: #ffffff;
        border: 1px solid #e9eef5;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .mrr-table thead th {
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.35px;
        color: #475569;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 0.75rem 0.85rem;
        white-space: nowrap;
    }
    .mrr-table tbody td {
        vertical-align: top;
        font-size: 0.86rem;
        padding: 0.85rem 0.85rem;
        border-bottom: 1px solid #f1f5f9;
        color: #1e293b;
    }
    .mrr-table tbody tr:last-child td {
        border-bottom: 0;
    }
    .mrr-table tbody tr:hover td {
        background: #f8fafc;
    }
    .mrr-table tbody tr.is-inactive td {
        background: #fafbfc;
        opacity: 0.78;
    }

    /* Badge Warna Kategori Konsisten dengan Pemantauan & Dashboard */
    .mr-cat-badge {
        display: inline-block;
        padding: 3px 9px;
        border-radius: 6px;
        font-size: 0.71rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .mr-cat-tingkat_rs   { background: #dbeafe; color: #1d4ed8; }
    .mr-cat-tingkat_unit { background: #e0f2fe; color: #0369a1; }
    .mr-cat-ppi          { background: #fef3c7; color: #b45309; }
    .mr-cat-k3           { background: #ffe4e6; color: #be123c; }

    /* Quick Toggle Switch */
    .mrr-status-wrap {
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        gap: 4px;
    }
    .mrr-status-wrap .form-switch {
        padding-left: 2.3em;
        min-height: 1.25rem;
        margin: 0;
    }
    .mrr-status-wrap .form-check-input {
        width: 2.2em;
        height: 1.15em;
        cursor: pointer;
    }
    .mrr-status-wrap .form-check-input:checked {
        background-color: #059669;
        border-color: #059669;
    }

    /* Fixed Header & Footer + Scrollable Body Modal */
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
</style>
@endpush

@section('content')
<section class="section">
    {{-- Filter Section (Gaya Master Indikator) --}}
    <div class="mrr-card p-3 mb-3">
        <form method="GET" action="{{ route('manajemen-risiko.master.index') }}">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Unit / Organisasi</label>
                    <select name="unit_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">-- {{ $restrictUnitScope ? 'Semua Unit Saya' : 'Semua Unit' }} --</option>
                        @foreach ($units as $u)
                            <option value="{{ $u->id }}" {{ (string) $selectedUnitId === (string) $u->id ? 'selected' : '' }}>
                                {{ $u->nama_unit }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Jenis Risk Register</label>
                    <select name="kategori" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">-- Semua Jenis Risk Register --</option>
                        @foreach ($kategoriLabels as $kKey => $kLabel)
                            <option value="{{ $kKey }}" {{ $selectedKategori === $kKey ? 'selected' : '' }}>
                                {{ $kLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-secondary mb-1">Tahun Periode</label>
                    <select name="tahun" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach ($tahunList as $th)
                            <option value="{{ $th }}" {{ (int) $selectedTahun === (int) $th ? 'selected' : '' }}>
                                {{ $th }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-1">
                    <label class="form-label small fw-semibold text-secondary mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua</option>
                        <option value="aktif" {{ $selectedStatus === 'aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="nonaktif" {{ $selectedStatus === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>

                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Cari Risiko</label>
                    <div class="d-flex gap-1">
                        <input type="text" name="q" value="{{ $searchQuery }}" class="form-control form-control-sm" placeholder="Kata kunci...">
                        <button type="submit" class="btn btn-sm btn-primary px-2 flex-shrink-0" title="Terapkan filter">
                            <i class="bi bi-search"></i>
                        </button>
                        <a href="{{ route('manajemen-risiko.master.index') }}" class="btn btn-sm btn-outline-secondary px-2 flex-shrink-0" title="Reset filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>

    {{-- Tabel Master Risk Register --}}
    <div class="mrr-card" style="overflow: hidden;">
        <div class="px-4 py-3 border-bottom bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <h6 class="mb-0 fw-bold" style="color: #0f172a; font-size: 0.95rem;">
                    Daftar Master Risk Register ({{ $selectedTahun }})
                </h6>
                <span class="badge rounded-pill bg-light text-dark border fw-semibold" style="font-size: 0.72rem;">
                    Total: {{ $summary['total'] }}
                </span>
                <span class="badge rounded-pill fw-semibold" style="background: #dcfce7; color: #166534; font-size: 0.72rem;" id="mrrCountAktif">
                    Aktif: {{ $summary['aktif'] }}
                </span>
                <span class="badge rounded-pill fw-semibold" style="background: #f1f5f9; color: #475569; font-size: 0.72rem;" id="mrrCountNonaktif">
                    Nonaktif: {{ $summary['nonaktif'] }}
                </span>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                @if (auth()->user()->hasPermission('manajemen_risiko'))
                    <a href="{{ route('manajemen-risiko.index', ['tahun' => $selectedTahun]) }}"
                       class="btn btn-sm btn-outline-secondary fw-semibold px-3">
                        <i class="bi bi-clipboard2-pulse me-1"></i> Ke Pemantauan
                    </a>
                @endif
                <button type="button" class="btn btn-sm btn-primary fw-semibold px-3 shadow-sm"
                        data-bs-toggle="modal" data-bs-target="#modalCreateMasterRisk">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Data
                </button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table mb-0 mrr-table">
                <thead>
                    <tr>
                        <th class="text-center ps-3" style="width: 48px;">No</th>
                        <th style="width: 195px;">Unit &amp; Kategori</th>
                        <th style="min-width: 260px;">Pernyataan Risiko</th>
                        <th style="min-width: 260px;">Upaya Mitigasi</th>
                        <th class="text-center" style="width: 120px;">Status</th>
                        <th class="text-center pe-3" style="width: 105px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($risks as $idx => $risk)
                        @php
                            $katLabel = $allKategoriLabels[$risk->kategori] ?? ucfirst($risk->kategori);
                            $unitLabel = $risk->unit?->nama_unit ?? ($risk->kategori === 'tingkat_rs' ? 'Tingkat RS' : '-');
                            $payload = [
                                'id' => $risk->id,
                                'kategori' => $risk->kategori,
                                'tahun' => $risk->tahun,
                                'unit_id' => $risk->unit_id,
                                'pernyataan_risiko' => $risk->pernyataan_risiko,
                                'upaya_mitigasi' => $risk->upaya_mitigasi,
                                'keterangan_kendala' => $risk->keterangan_kendala ?? '',
                                'status_aktif' => $risk->status_aktif ? 1 : 0,
                                'update_url' => route('manajemen-risiko.master.update', $risk),
                            ];
                        @endphp
                        <tr class="{{ !$risk->status_aktif ? 'is-inactive' : '' }}" data-risk-row="{{ $risk->id }}">
                            <td class="text-center text-muted ps-3 fw-semibold">{{ $idx + 1 }}</td>
                            <td>
                                <span class="mr-cat-badge mr-cat-{{ $risk->kategori }}">{{ $katLabel }}</span>
                                <div class="fw-semibold text-dark small mt-1">{{ $unitLabel }}</div>
                                <div class="text-muted" style="font-size: 0.72rem;">
                                    Tahun {{ $risk->tahun }}
                                    @if ($risk->monitorings_count > 0)
                                        &middot; {{ $risk->monitorings_count }} bln terpantau
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark" style="line-height: 1.45;">
                                    {!! nl2br(e($risk->pernyataan_risiko)) !!}
                                </div>
                                @if ($risk->keterangan_kendala)
                                    <div class="mt-2 px-2 py-1 rounded small" style="background: #fffbeb; border: 1px solid #fde68a; color: #92400e; font-size: 0.76rem;">
                                        <i class="bi bi-info-circle me-1"></i>
                                        <strong>Kendala:</strong> {{ $risk->keterangan_kendala }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div class="text-secondary" style="line-height: 1.5;">
                                    {!! nl2br(e($risk->upaya_mitigasi)) !!}
                                </div>
                            </td>
                            <td class="text-center">
                                <div class="mrr-status-wrap">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input js-mrr-toggle-status"
                                               type="checkbox"
                                               role="switch"
                                               data-url="{{ route('manajemen-risiko.master.toggle-status', $risk) }}"
                                               data-risk-id="{{ $risk->id }}"
                                               {{ $risk->status_aktif ? 'checked' : '' }}
                                               title="Klik untuk mengaktifkan / menonaktifkan risiko ini pada Pemantauan & Dashboard">
                                    </div>
                                    <span class="badge js-mrr-status-badge {{ $risk->status_aktif ? 'bg-success' : 'bg-secondary' }}" style="font-size: 0.7rem;">
                                        {{ $risk->status_aktif ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </div>
                            </td>
                            <td class="text-center pe-3 text-nowrap">
                                <div class="d-inline-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-warning text-white py-1 px-2 js-mrr-edit"
                                            data-risk='@json($payload)' title="Edit Master Risk Register">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <form action="{{ route('manajemen-risiko.master.destroy', $risk) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Hapus Master Risk Register ini beserta seluruh riwayat pemantauan dan lampirannya?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger py-1 px-2" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <div class="d-flex flex-column align-items-center justify-content-center py-2">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center mb-3"
                                         style="width: 56px; height: 56px; background: #f1f5f9; color: #64748b;">
                                        <i class="bi bi-shield-plus fs-4"></i>
                                    </div>
                                    <div class="fw-semibold text-dark mb-1">Belum ada data Master Risk Register</div>
                                    <p class="text-muted small mb-3">
                                        Tambahkan profil risiko untuk Tahun {{ $selectedTahun }} atau ubah filter di atas.
                                    </p>
                                    <button type="button" class="btn btn-sm btn-primary fw-semibold px-3"
                                            data-bs-toggle="modal" data-bs-target="#modalCreateMasterRisk">
                                        <i class="bi bi-plus-lg me-1"></i> Tambah Data
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>

{{-- Modal Tambah Master Risk Register --}}
<div class="modal fade mr-modal-scroll" id="modalCreateMasterRisk" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form action="{{ route('manajemen-risiko.master.store') }}" method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
            @csrf
            <div class="modal-header bg-white border-bottom py-3 px-4">
                <h5 class="modal-title fw-bold mb-0" style="color: #0f172a; font-size: 1.02rem;">
                    Tambah Master Risk Register
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold text-dark">Jenis Risk Register <span class="text-danger">*</span></label>
                            <select name="kategori" id="mrrCreateKategori" class="form-select form-select-sm" required>
                                @foreach ($kategoriLabels as $kKey => $kLabel)
                                    <option value="{{ $kKey }}" {{ ($selectedKategori ?: array_key_first($kategoriLabels)) === $kKey ? 'selected' : '' }}>
                                        {{ $kLabel }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-semibold text-dark">Tahun Periode <span class="text-danger">*</span></label>
                            <input type="number" name="tahun" class="form-control form-control-sm"
                                   value="{{ $selectedTahun }}" min="2020" max="2100" required>
                        </div>

                        <div class="col-md-4" id="mrrCreateUnitWrap">
                            <label class="form-label small fw-semibold text-dark">
                                Unit Kerja <span class="text-danger js-mrr-unit-req">*</span>
                            </label>
                            <select name="unit_id" id="mrrCreateUnitId" class="form-select form-select-sm">
                                @if (!$restrictUnitScope)
                                    <option value="">-- Tingkat RS / Opsional --</option>
                                @endif
                                @foreach ($units as $u)
                                    <option value="{{ $u->id }}" {{ (string) ($selectedUnitId ?: ($restrictUnitScope ? Auth::user()->unit_id : '')) === (string) $u->id ? 'selected' : '' }}>
                                        {{ $u->nama_unit }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark">Pernyataan Risiko <span class="text-danger">*</span></label>
                            <textarea name="pernyataan_risiko" rows="3" class="form-control form-control-sm"
                                      placeholder="Tuliskan pernyataan risiko yang teridentifikasi..." required></textarea>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark">Upaya Mitigasi <span class="text-danger">*</span></label>
                            <textarea name="upaya_mitigasi" rows="3" class="form-control form-control-sm"
                                      placeholder="Tuliskan rencana / upaya mitigasi untuk mengendalikan risiko..." required></textarea>
                        </div>

                        <div class="col-md-8">
                            <label class="form-label small fw-semibold text-dark">Keterangan Kendala (Opsional)</label>
                            <textarea name="keterangan_kendala" rows="2" class="form-control form-control-sm"
                                      placeholder="Contoh: Kendala anggaran / budget pengadaan, keterbatasan SDM, dll."></textarea>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-dark">Status Awal</label>
                            <select name="status_aktif" class="form-select form-select-sm">
                                <option value="1" selected>Aktif Dipantau</option>
                                <option value="0">Nonaktif</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark">Lampiran Kajian / Mitigasi Awal (Opsional)</label>
                            <input type="file" name="lampiran[]" class="form-control form-control-sm"
                                   accept="application/pdf,image/jpeg,image/png,.pdf,.jpg,.jpeg,.png" multiple>
                            <div class="form-text small">Format PDF, JPG, atau PNG (maks. 5 MB per file, maks. 10 file).</div>
                        </div>
                    </div>
                </div>
            <div class="modal-footer bg-light border-top py-2 px-4">
                <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-primary fw-semibold px-4">
                    <i class="bi bi-save me-1"></i> Simpan Data
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Edit Master Risk Register --}}
<div class="modal fade mr-modal-scroll" id="modalEditMasterRisk" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form id="formEditMasterRisk" method="POST" class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
            @csrf
            @method('PUT')
            <div class="modal-header bg-white border-bottom py-3 px-4">
                <h5 class="modal-title fw-bold mb-0" style="color: #0f172a; font-size: 1.02rem;">
                    Edit Master Risk Register
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold text-dark">Jenis Risk Register <span class="text-danger">*</span></label>
                            <select name="kategori" id="mrrEditKategori" class="form-select form-select-sm" required>
                                @foreach ($kategoriLabels as $kKey => $kLabel)
                                    <option value="{{ $kKey }}">{{ $kLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-semibold text-dark">Tahun Periode <span class="text-danger">*</span></label>
                            <input type="number" name="tahun" id="mrrEditTahun" class="form-control form-control-sm" min="2020" max="2100" required>
                        </div>

                        <div class="col-md-4" id="mrrEditUnitWrap">
                            <label class="form-label small fw-semibold text-dark">
                                Unit Kerja <span class="text-danger js-mrr-unit-req">*</span>
                            </label>
                            <select name="unit_id" id="mrrEditUnitId" class="form-select form-select-sm">
                                @if (!$restrictUnitScope)
                                    <option value="">-- Tingkat RS / Opsional --</option>
                                @endif
                                @foreach ($units as $u)
                                    <option value="{{ $u->id }}">{{ $u->nama_unit }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark">Pernyataan Risiko <span class="text-danger">*</span></label>
                            <textarea name="pernyataan_risiko" id="mrrEditPernyataan" rows="3" class="form-control form-control-sm" required></textarea>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark">Upaya Mitigasi <span class="text-danger">*</span></label>
                            <textarea name="upaya_mitigasi" id="mrrEditMitigasi" rows="3" class="form-control form-control-sm" required></textarea>
                        </div>

                        <div class="col-md-8">
                            <label class="form-label small fw-semibold text-dark">Keterangan Kendala (Opsional)</label>
                            <textarea name="keterangan_kendala" id="mrrEditKendala" rows="2" class="form-control form-control-sm"
                                      placeholder="Contoh: Kendala budget / pengadaan..."></textarea>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-dark">Status Risiko</label>
                            <select name="status_aktif" id="mrrEditStatusAktif" class="form-select form-select-sm">
                                <option value="1">Aktif Dipantau</option>
                                <option value="0">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                </div>
            <div class="modal-footer bg-light border-top py-2 px-4">
                <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-warning text-white fw-semibold px-4">
                    <i class="bi bi-save me-1"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = @json(csrf_token());

    function bindKatUnit(katId, wrapId, unitId) {
        const kat = document.getElementById(katId);
        const wrap = document.getElementById(wrapId);
        const unit = document.getElementById(unitId);
        if (!kat || !wrap) return;
        function sync() {
            const needUnit = kat.value === 'tingkat_unit';
            const star = wrap.querySelector('.js-mrr-unit-req');
            if (star) star.classList.toggle('d-none', !needUnit);
            if (unit) unit.required = needUnit;
        }
        kat.addEventListener('change', sync);
        sync();
    }
    bindKatUnit('mrrCreateKategori', 'mrrCreateUnitWrap', 'mrrCreateUnitId');
    bindKatUnit('mrrEditKategori', 'mrrEditUnitWrap', 'mrrEditUnitId');

    // Edit Modal
    document.querySelectorAll('.js-mrr-edit').forEach(btn => {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.dataset.risk || '{}');
            const f = document.getElementById('formEditMasterRisk');
            if (!f) return;
            f.action = d.update_url || '';
            const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v ?? ''; };
            setVal('mrrEditKategori', d.kategori);
            setVal('mrrEditTahun', d.tahun);
            setVal('mrrEditUnitId', d.unit_id || '');
            setVal('mrrEditPernyataan', d.pernyataan_risiko);
            setVal('mrrEditMitigasi', d.upaya_mitigasi);
            setVal('mrrEditKendala', d.keterangan_kendala);
            setVal('mrrEditStatusAktif', String(d.status_aktif ?? 1));
            const kat = document.getElementById('mrrEditKategori');
            if (kat) kat.dispatchEvent(new Event('change'));
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditMasterRisk')).show();
        });
    });

    // Toggle Cepat Aktif / Nonaktif via AJAX
    function recalcCounts() {
        const toggles = Array.from(document.querySelectorAll('.js-mrr-toggle-status'));
        const aktif = toggles.filter(t => t.checked).length;
        const nonaktif = toggles.length - aktif;
        const elA = document.getElementById('mrrCountAktif');
        const elN = document.getElementById('mrrCountNonaktif');
        if (elA) elA.textContent = `Aktif: ${aktif}`;
        if (elN) elN.textContent = `Nonaktif: ${nonaktif}`;
    }

    document.querySelectorAll('.js-mrr-toggle-status').forEach(sw => {
        sw.addEventListener('change', async function () {
            const url = this.dataset.url;
            const checked = this.checked;
            const row = this.closest('tr');
            const badge = row ? row.querySelector('.js-mrr-status-badge') : null;

            this.disabled = true;
            try {
                const res = await fetch(url, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ status_aktif: checked ? 1 : 0 }),
                });
                if (!res.ok) throw new Error('Gagal memperbarui status');
                const data = await res.json();
                const isAktif = Boolean(data.status_aktif);
                if (row) row.classList.toggle('is-inactive', !isAktif);
                if (badge) {
                    badge.textContent = isAktif ? 'Aktif' : 'Nonaktif';
                    badge.classList.toggle('bg-success', isAktif);
                    badge.classList.toggle('bg-secondary', !isAktif);
                }
                recalcCounts();
            } catch (err) {
                this.checked = !checked;
                alert('Gagal mengubah status Risk Register. Silakan coba lagi.');
            } finally {
                this.disabled = false;
            }
        });
    });
});
</script>
@endpush
