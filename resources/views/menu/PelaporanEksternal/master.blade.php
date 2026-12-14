@extends('layouts.app')

@section('title', 'Kelola Master Pelaporan Eksternal')
@section('subtitle', 'Tambah, ubah, atur siklus bulanan/triwulan, jadwal bulan, dan tanggal deadline pelaporan wajib rumah sakit')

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
        <a href="{{ route('pelaporan-eksternal.index') }}" class="btn btn-sm btn-outline-secondary px-3">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Pelaporan Eksternal
        </a>
        <button type="button" class="btn btn-sm btn-success fw-semibold px-3"
                data-bs-toggle="modal" data-bs-target="#modalTambahLaporan">
            <i class="bi bi-plus-lg me-1"></i> Tambah Jenis Laporan
        </button>
    </div>

    <div class="card shadow-sm border-0" style="border-radius: 12px;">
        <div class="card-header bg-white py-3 border-bottom">
            <h6 class="mb-0 fw-bold" style="color: #25396f;">Daftar Master Pelaporan Eksternal ({{ $masters->count() }})</h6>
            <div class="small text-muted">Perubahan siklus, jadwal bulan triwulan, deadline tanggal, maupun status aktif langsung diterapkan ke kartu &amp; matriks pelaporan.</div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr class="small text-uppercase text-muted">
                        <th class="ps-3 text-center" style="width: 52px;">No</th>
                        <th style="width: 110px;">Kode</th>
                        <th>Nama Laporan &amp; PIC</th>
                        <th style="width: 190px;">Siklus &amp; Jadwal</th>
                        <th style="width: 115px;" class="text-center">Deadline</th>
                        <th style="width: 95px;" class="text-center">Status</th>
                        <th style="width: 150px;" class="text-center pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($masters as $m)
                        @php
                            $isTw = $m->isTriwulan();
                            $sched = $m->scheduledMonths();
                        @endphp
                        <tr class="{{ $m->is_aktif ? '' : 'table-light text-muted' }}">
                            <td class="ps-3 text-center fw-semibold">{{ $loop->iteration }}</td>
                            <td>
                                <span class="badge bg-light text-primary border fw-bold px-2 py-1">{{ $m->kode }}</span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $m->displayNama() }}</div>
                                <div class="small text-muted">PIC: {{ $m->penanggung_jawab ?: '-' }}</div>
                            </td>
                            <td>
                                @if ($isTw)
                                    <span class="badge" style="background: #eef2ff; color: #3730a3;">Triwulan ({{ count($sched) }}x/thn)</span>
                                    <div class="small text-muted mt-1">Bulan: {{ implode(', ', $sched) }}</div>
                                @else
                                    <span class="badge" style="background: #ecfdf5; color: #047857;">Bulanan (12x/thn)</span>
                                    <div class="small text-muted mt-1">Bulan 1 s.d. 12</div>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border fw-semibold">Tgl {{ $m->deadline_tanggal }}</span>
                            </td>
                            <td class="text-center">
                                @if ($m->is_aktif)
                                    <span class="badge rounded-pill" style="background: #dcfce7; color: #166534;">Aktif</span>
                                @else
                                    <span class="badge rounded-pill bg-secondary">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-center pe-3 text-nowrap">
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary py-1 px-2 js-edit-pe"
                                        data-url="{{ route('pelaporan-eksternal.master.update', $m) }}"
                                        data-kode="{{ $m->kode }}"
                                        data-nama="{{ $m->nama }}"
                                        data-siklus="{{ $isTw ? 'triwulan' : 'bulanan' }}"
                                        data-deadline="{{ $m->deadline_tanggal }}"
                                        data-pic="{{ $m->penanggung_jawab ?? '' }}"
                                        data-urutan="{{ $m->urutan }}"
                                        data-months='@json($sched)'>
                                    <i class="bi bi-pencil-square"></i> Edit
                                </button>
                                <form method="POST" action="{{ route('pelaporan-eksternal.master.toggle', $m) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="btn btn-sm {{ $m->is_aktif ? 'btn-outline-secondary' : 'btn-outline-success' }} py-1 px-2"
                                            title="{{ $m->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }}">
                                        <i class="bi {{ $m->is_aktif ? 'bi-pause-circle' : 'bi-check-circle' }}"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">Belum ada master pelaporan eksternal.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>

{{-- Modal Tambah Master Laporan --}}
<div class="modal fade" id="modalTambahLaporan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('pelaporan-eksternal.master.store') }}" class="modal-content border-0 shadow">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Master Pelaporan Eksternal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Kode Laporan <span class="text-danger">*</span></label>
                        <input type="text" name="kode" class="form-control form-control-sm text-uppercase" required maxlength="30" placeholder="Misal: SIRS">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Deadline Tanggal <span class="text-danger">*</span></label>
                        <input type="number" name="deadline_tanggal" class="form-control form-control-sm" min="1" max="31" value="10" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Urutan</label>
                        <input type="number" name="urutan" class="form-control form-control-sm" min="0" max="999" value="{{ $masters->count() + 1 }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Nama Laporan <span class="text-danger">*</span></label>
                        <input type="text" name="nama" class="form-control form-control-sm" required maxlength="180" placeholder="Nama lengkap laporan eksternal">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Siklus Pelaporan <span class="text-danger">*</span></label>
                        <select name="siklus" id="addPeSiklus" class="form-select form-select-sm" required>
                            <option value="bulanan">Bulanan (12x/tahun)</option>
                            <option value="triwulan">Triwulan (Jadwal Bulan Khusus)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Penanggung Jawab (PIC)</label>
                        <input type="text" name="penanggung_jawab" class="form-control form-control-sm" maxlength="120" placeholder="Misal: Komite Mutu / PPI">
                    </div>
                    <div class="col-12 d-none" id="addPeBulanWrap">
                        <label class="form-label small fw-semibold mb-1">Pilih Bulan Jadwal (Khusus Siklus Triwulan)</label>
                        <div class="row g-1 border rounded p-2 bg-light">
                            @foreach ($namaBulan as $bNum => $bNama)
                                <div class="col-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="bulan_jadwal[]" value="{{ $bNum }}"
                                               id="addPeM_{{ $bNum }}" {{ in_array($bNum, [1, 4, 7, 10], true) ? 'checked' : '' }}>
                                        <label class="form-check-label small" for="addPeM_{{ $bNum }}">{{ $bNum }} - {{ $bNama }}</label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-success fw-semibold px-3">Simpan Master</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Edit Master Laporan --}}
<div class="modal fade" id="modalEditLaporan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="formEditPe" action="#" class="modal-content border-0 shadow">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Master Pelaporan Eksternal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Kode Laporan <span class="text-danger">*</span></label>
                        <input type="text" name="kode" id="editPeKode" class="form-control form-control-sm text-uppercase" required maxlength="30">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Deadline Tanggal <span class="text-danger">*</span></label>
                        <input type="number" name="deadline_tanggal" id="editPeDeadline" class="form-control form-control-sm" min="1" max="31" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Urutan</label>
                        <input type="number" name="urutan" id="editPeUrutan" class="form-control form-control-sm" min="0" max="999">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Nama Laporan <span class="text-danger">*</span></label>
                        <input type="text" name="nama" id="editPeNama" class="form-control form-control-sm" required maxlength="180">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Siklus Pelaporan <span class="text-danger">*</span></label>
                        <select name="siklus" id="editPeSiklus" class="form-select form-select-sm" required>
                            <option value="bulanan">Bulanan (12x/tahun)</option>
                            <option value="triwulan">Triwulan (Jadwal Bulan Khusus)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Penanggung Jawab (PIC)</label>
                        <input type="text" name="penanggung_jawab" id="editPePic" class="form-control form-control-sm" maxlength="120">
                    </div>
                    <div class="col-12 d-none" id="editPeBulanWrap">
                        <label class="form-label small fw-semibold mb-1">Pilih Bulan Jadwal (Khusus Siklus Triwulan)</label>
                        <div class="row g-1 border rounded p-2 bg-light">
                            @foreach ($namaBulan as $bNum => $bNama)
                                <div class="col-4">
                                    <div class="form-check">
                                        <input class="form-check-input js-edit-pe-month" type="checkbox" name="bulan_jadwal[]" value="{{ $bNum }}"
                                               id="editPeM_{{ $bNum }}">
                                        <label class="form-check-label small" for="editPeM_{{ $bNum }}">{{ $bNum }} - {{ $bNama }}</label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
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
    const addSiklus = document.getElementById('addPeSiklus');
    const addWrap = document.getElementById('addPeBulanWrap');
    if (addSiklus && addWrap) {
        const syncAdd = () => addWrap.classList.toggle('d-none', addSiklus.value !== 'triwulan');
        addSiklus.addEventListener('change', syncAdd);
        syncAdd();
    }

    const editModalEl = document.getElementById('modalEditLaporan');
    const editForm = document.getElementById('formEditPe');
    const editSiklus = document.getElementById('editPeSiklus');
    const editWrap = document.getElementById('editPeBulanWrap');
    const syncEdit = () => {
        if (editSiklus && editWrap) {
            editWrap.classList.toggle('d-none', editSiklus.value !== 'triwulan');
        }
    };
    if (editSiklus) editSiklus.addEventListener('change', syncEdit);

    document.querySelectorAll('.js-edit-pe').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!editModalEl || !editForm) return;
            editForm.action = btn.dataset.url;
            document.getElementById('editPeKode').value = btn.dataset.kode || '';
            document.getElementById('editPeNama').value = btn.dataset.nama || '';
            document.getElementById('editPeDeadline').value = btn.dataset.deadline || 10;
            document.getElementById('editPePic').value = btn.dataset.pic || '';
            document.getElementById('editPeUrutan').value = btn.dataset.urutan || 0;
            editSiklus.value = btn.dataset.siklus || 'bulanan';

            let months = [1, 4, 7, 10];
            try {
                const parsed = JSON.parse(btn.dataset.months || '[]');
                if (Array.isArray(parsed) && parsed.length > 0) months = parsed.map(Number);
            } catch (e) {}

            document.querySelectorAll('.js-edit-pe-month').forEach(function (cb) {
                cb.checked = months.includes(Number(cb.value));
            });

            syncEdit();
            bootstrap.Modal.getOrCreateInstance(editModalEl).show();
        });
    });
});
</script>
@endpush
