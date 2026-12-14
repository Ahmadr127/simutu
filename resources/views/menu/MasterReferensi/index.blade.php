@extends('layouts.app')

@section('title', 'Master Referensi Mutu & Risiko')
@section('subtitle', 'Kelola daftar Jenis Risiko (Usulan Risk Register) dan Opsi Dropdown Formulir IKP secara dinamis')

@push('css')
<style>
    .mref-nav-pills .nav-link {
        color: #475569;
        font-weight: 600;
        font-size: 0.88rem;
        border-radius: 10px;
        padding: 0.55rem 1.1rem;
        border: 1px solid #e2e8f0;
        background: #ffffff;
    }
    .mref-nav-pills .nav-link.active {
        background: #007774;
        color: #ffffff;
        border-color: #007774;
    }
</style>
@endpush

@section('content')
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
        <ul class="nav nav-pills mref-nav-pills gap-2">
            <li class="nav-item">
                <a class="nav-link {{ $activeTab === 'jenis_risiko' ? 'active' : '' }}"
                   href="{{ route('master-referensi.index', ['tab' => 'jenis_risiko']) }}">
                    <i class="bi bi-tags me-1"></i> Jenis Risiko ({{ $jenisRisikoList->count() }})
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ $activeTab === 'opsi_ikp' ? 'active' : '' }}"
                   href="{{ route('master-referensi.index', ['tab' => 'opsi_ikp', 'kelompok' => $selectedKelompok]) }}">
                    <i class="bi bi-list-check me-1"></i> Opsi Dropdown IKP
                </a>
            </li>
        </ul>

        <div class="d-flex gap-2">
            @if ($activeTab === 'jenis_risiko')
                <button type="button" class="btn btn-sm btn-success fw-semibold px-3"
                        data-bs-toggle="modal" data-bs-target="#modalTambahJenisRisiko">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Jenis Risiko
                </button>
            @else
                <button type="button" class="btn btn-sm btn-success fw-semibold px-3"
                        data-bs-toggle="modal" data-bs-target="#modalTambahOpsiIkp">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Opsi IKP
                </button>
            @endif
        </div>
    </div>

    @if ($activeTab === 'jenis_risiko')
        <div class="card shadow-sm border-0" style="border-radius: 12px;">
            <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h6 class="mb-0 fw-bold" style="color: #25396f;">Master Jenis Risiko (Usulan Risk Register)</h6>
                    <div class="small text-muted">Dropdown Jenis Risiko dan keterangan bantuannya pada formulir Usulan Risk Register membaca langsung dari daftar ini.</div>
                </div>
                <a href="{{ route('manajemen-risiko.index', ['tab' => 'usulan']) }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Buka Usulan Risk Register
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-uppercase text-muted">
                            <th class="ps-3" style="width: 75px;">Urutan</th>
                            <th style="width: 180px;">Jenis Risiko</th>
                            <th>Keterangan / Definisi Bantuan</th>
                            <th style="width: 100px;" class="text-center">Status</th>
                            <th style="width: 150px;" class="text-center pe-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($jenisRisikoList as $jr)
                            <tr class="{{ $jr->is_aktif ? '' : 'table-light text-muted' }}">
                                <td class="ps-3 fw-semibold">{{ $jr->urutan }}</td>
                                <td><span class="fw-bold text-dark">{{ $jr->nama }}</span></td>
                                <td class="small">{{ $jr->keterangan ?: '-' }}</td>
                                <td class="text-center">
                                    @if ($jr->is_aktif)
                                        <span class="badge rounded-pill" style="background: #dcfce7; color: #166534;">Aktif</span>
                                    @else
                                        <span class="badge rounded-pill bg-secondary">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-center pe-3 text-nowrap">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-primary py-1 px-2 js-edit-jr"
                                            data-url="{{ route('master-referensi.jenis-risiko.update', $jr) }}"
                                            data-nama="{{ $jr->nama }}"
                                            data-keterangan="{{ $jr->keterangan ?? '' }}"
                                            data-urutan="{{ $jr->urutan }}">
                                        <i class="bi bi-pencil-square"></i> Edit
                                    </button>
                                    <form method="POST" action="{{ route('master-referensi.jenis-risiko.toggle', $jr) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="btn btn-sm {{ $jr->is_aktif ? 'btn-outline-secondary' : 'btn-outline-success' }} py-1 px-2"
                                                title="{{ $jr->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }}">
                                            <i class="bi {{ $jr->is_aktif ? 'bi-pause-circle' : 'bi-check-circle' }}"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">Belum ada data Jenis Risiko.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="card shadow-sm border-0 mb-3" style="border-radius: 12px;">
            <div class="card-body py-3">
                <form method="GET" action="{{ route('master-referensi.index') }}" class="row g-2 align-items-end">
                    <input type="hidden" name="tab" value="opsi_ikp">
                    <div class="col-12 col-md-5">
                        <label class="form-label small fw-semibold text-secondary mb-1">Filter Kelompok Opsi IKP</label>
                        <select name="kelompok" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="ALL" {{ $selectedKelompok === 'ALL' ? 'selected' : '' }}>-- Semua Kelompok --</option>
                            @foreach ($kelompokOptions as $kKey => $kLbl)
                                <option value="{{ $kKey }}" {{ $selectedKelompok === $kKey ? 'selected' : '' }}>
                                    {{ $kLbl }} ({{ $kKey }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-7 text-md-end">
                        <span class="small text-muted">Menampilkan <strong>{{ $opsiList->count() }}</strong> opsi dropdown IKP.</span>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm border-0" style="border-radius: 12px;">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-uppercase text-muted">
                            <th class="ps-3" style="width: 70px;">Urutan</th>
                            <th style="width: 170px;">Kelompok</th>
                            <th style="width: 110px;">Kode</th>
                            <th>Nama Opsi</th>
                            <th>Keterangan</th>
                            <th style="width: 95px;" class="text-center">Status</th>
                            <th style="width: 150px;" class="text-center pe-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($opsiList as $op)
                            <tr class="{{ $op->is_aktif ? '' : 'table-light text-muted' }}">
                                <td class="ps-3 fw-semibold">{{ $op->urutan }}</td>
                                <td>
                                    <span class="badge bg-light text-dark border small">{{ $kelompokOptions[$op->kelompok] ?? $op->kelompok }}</span>
                                </td>
                                <td><code>{{ $op->kode }}</code></td>
                                <td class="fw-semibold text-dark">{{ $op->nama }}</td>
                                <td class="small text-muted">{{ $op->keterangan ?: '-' }}</td>
                                <td class="text-center">
                                    @if ($op->is_aktif)
                                        <span class="badge rounded-pill" style="background: #dcfce7; color: #166534;">Aktif</span>
                                    @else
                                        <span class="badge rounded-pill bg-secondary">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-center pe-3 text-nowrap">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-primary py-1 px-2 js-edit-opsi"
                                            data-url="{{ route('master-referensi.ikp-opsi.update', $op) }}"
                                            data-kelompok="{{ $kelompokOptions[$op->kelompok] ?? $op->kelompok }}"
                                            data-kode="{{ $op->kode }}"
                                            data-nama="{{ $op->nama }}"
                                            data-urutan="{{ $op->urutan }}"
                                            data-keterangan="{{ $op->keterangan ?? '' }}">
                                        <i class="bi bi-pencil-square"></i> Edit
                                    </button>
                                    <form method="POST" action="{{ route('master-referensi.ikp-opsi.toggle', $op) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="btn btn-sm {{ $op->is_aktif ? 'btn-outline-secondary' : 'btn-outline-success' }} py-1 px-2"
                                                title="{{ $op->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }}">
                                            <i class="bi {{ $op->is_aktif ? 'bi-pause-circle' : 'bi-check-circle' }}"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">Belum ada opsi pada kelompok ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</section>

{{-- Modal Tambah Jenis Risiko --}}
<div class="modal fade" id="modalTambahJenisRisiko" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('master-referensi.jenis-risiko.store') }}" class="modal-content border-0 shadow">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Jenis Risiko Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Nama Jenis Risiko <span class="text-danger">*</span></label>
                        <input type="text" name="nama" class="form-control form-control-sm" required maxlength="60" placeholder="Misal: Klinis / TI">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Urutan</label>
                        <input type="number" name="urutan" class="form-control form-control-sm" min="0" max="999" value="{{ $jenisRisikoList->count() + 1 }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Keterangan / Definisi Bantuan</label>
                        <textarea name="keterangan" rows="3" class="form-control form-control-sm" placeholder="Penjelasan singkat yang muncul sebagai bantuan saat unit memilih jenis risiko ini..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-success fw-semibold px-3">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Edit Jenis Risiko --}}
<div class="modal fade" id="modalEditJenisRisiko" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="formEditJr" action="#" class="modal-content border-0 shadow">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Jenis Risiko</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Nama Jenis Risiko <span class="text-danger">*</span></label>
                        <input type="text" name="nama" id="editJrNama" class="form-control form-control-sm" required maxlength="60">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Urutan</label>
                        <input type="number" name="urutan" id="editJrUrutan" class="form-control form-control-sm" min="0" max="999">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Keterangan / Definisi Bantuan</label>
                        <textarea name="keterangan" id="editJrKeterangan" rows="3" class="form-control form-control-sm"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-primary fw-semibold px-3">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Tambah Opsi IKP --}}
<div class="modal fade" id="modalTambahOpsiIkp" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('master-referensi.ikp-opsi.store') }}" class="modal-content border-0 shadow">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Opsi Dropdown IKP</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Kelompok <span class="text-danger">*</span></label>
                        <select name="kelompok" class="form-select form-select-sm" required>
                            @foreach ($kelompokOptions as $kKey => $kLbl)
                                <option value="{{ $kKey }}" {{ $selectedKelompok === $kKey ? 'selected' : '' }}>
                                    {{ $kLbl }} ({{ $kKey }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Kode Unik <span class="text-danger">*</span></label>
                        <input type="text" name="kode" class="form-control form-control-sm text-uppercase" required maxlength="20" placeholder="Misal: UT-99">
                    </div>
                    <div class="col-md-9">
                        <label class="form-label small fw-semibold">Nama Opsi <span class="text-danger">*</span></label>
                        <input type="text" name="nama" class="form-control form-control-sm" required maxlength="180">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Urutan</label>
                        <input type="number" name="urutan" class="form-control form-control-sm" min="0" max="999" value="{{ $opsiList->count() + 1 }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Keterangan</label>
                        <textarea name="keterangan" rows="2" class="form-control form-control-sm"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-success fw-semibold px-3">Simpan Opsi</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Edit Opsi IKP --}}
<div class="modal fade" id="modalEditOpsiIkp" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="formEditOpsi" action="#" class="modal-content border-0 shadow">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Opsi Dropdown IKP</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Kelompok</label>
                        <input type="text" id="editOpsiKelompok" class="form-control form-control-sm bg-light" readonly>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Kode</label>
                        <input type="text" id="editOpsiKode" class="form-control form-control-sm bg-light" readonly>
                    </div>
                    <div class="col-md-9">
                        <label class="form-label small fw-semibold">Nama Opsi <span class="text-danger">*</span></label>
                        <input type="text" name="nama" id="editOpsiNama" class="form-control form-control-sm" required maxlength="180">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Urutan</label>
                        <input type="number" name="urutan" id="editOpsiUrutan" class="form-control form-control-sm" min="0" max="999">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Keterangan</label>
                        <textarea name="keterangan" id="editOpsiKeterangan" rows="2" class="form-control form-control-sm"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-primary fw-semibold px-3">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const editJrModal = document.getElementById('modalEditJenisRisiko');
    const editJrForm = document.getElementById('formEditJr');
    document.querySelectorAll('.js-edit-jr').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!editJrModal || !editJrForm) return;
            editJrForm.action = btn.dataset.url;
            document.getElementById('editJrNama').value = btn.dataset.nama || '';
            document.getElementById('editJrUrutan').value = btn.dataset.urutan || 0;
            document.getElementById('editJrKeterangan').value = btn.dataset.keterangan || '';
            bootstrap.Modal.getOrCreateInstance(editJrModal).show();
        });
    });

    const editOpsiModal = document.getElementById('modalEditOpsiIkp');
    const editOpsiForm = document.getElementById('formEditOpsi');
    document.querySelectorAll('.js-edit-opsi').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!editOpsiModal || !editOpsiForm) return;
            editOpsiForm.action = btn.dataset.url;
            document.getElementById('editOpsiKelompok').value = btn.dataset.kelompok || '';
            document.getElementById('editOpsiKode').value = btn.dataset.kode || '';
            document.getElementById('editOpsiNama').value = btn.dataset.nama || '';
            document.getElementById('editOpsiUrutan').value = btn.dataset.urutan || 0;
            document.getElementById('editOpsiKeterangan').value = btn.dataset.keterangan || '';
            bootstrap.Modal.getOrCreateInstance(editOpsiModal).show();
        });
    });
});
</script>
@endpush
