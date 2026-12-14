@extends('layouts.app')

@section('title', 'Master STARKES')
@section('subtitle', 'Kelola master 16 Bab, Elemen Penilaian (EP), Smart Import instrumen Excel/CSV, dan ambang batas warna rapor')

@push('css')
    @include('menu.Starkes.partials._styles')
@endpush

@section('content')
{{-- Ringkasan Hasil Import (jika baru selesai impor) --}}
@if (session('starkes_import_summary'))
    @php $imp = session('starkes_import_summary'); @endphp
    <div class="alert alert-success border-0 shadow-sm mb-3">
        <div class="fw-bold mb-1"><i class="bi bi-check-circle-fill me-1"></i> Ringkasan Smart Import STARKES</div>
        <div class="small">
            Sheet: <strong>{{ $imp['sheet_name'] }}</strong> (Header baris {{ $imp['header_row'] }}) &middot;
            Total baris dibaca: <strong>{{ $imp['total_data_rows'] }}</strong> &middot;
            EP Baru: <strong>{{ $imp['created'] }}</strong> &middot;
            EP Diperbarui: <strong>{{ $imp['updated'] }}</strong> &middot;
            Baris Duplikat Dilewati: <strong>{{ $imp['duplicates_skipped'] }}</strong>
            @if (($imp['scores_imported'] ?? 0) > 0)
                &middot; Skor Diimpor: <strong>{{ $imp['scores_imported'] }}</strong>
            @endif
            @if (($imp['failed'] ?? 0) > 0)
                &middot; <span class="text-danger fw-bold">Gagal: {{ $imp['failed'] }}</span>
            @endif
        </div>
        @if (!empty($imp['errors']))
            <ul class="small text-danger mb-0 mt-2">
                @foreach ($imp['errors'] as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        @endif
    </div>
@endif

<div class="row g-3 mb-3">
    {{-- Kartu 1: Smart Import Excel / CSV & Template --}}
    <div class="col-12 col-lg-7">
        <div class="st-panel p-3 p-md-4 h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-file-earmark-spreadsheet me-1" style="color: #007774;"></i> Smart Import Instrumen Excel / CSV</h6>
                    <div class="small text-muted">Otomatis mendeteksi sheet <code>CHECKLIST</code>, baris header, dan deduplikasi per <code>(Bab, Standar / EP)</code>.</div>
                </div>
                <a href="{{ route('starkes.template') }}" class="btn btn-sm st-btn-excel fw-semibold">
                    <i class="bi bi-file-earmark-excel me-1"></i> Download Template
                </a>
            </div>

            <form method="POST" action="{{ route('starkes.import') }}" enctype="multipart/form-data">
                @csrf

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilih File Excel (.xlsx) atau CSV (.csv)</label>
                    <input type="file" name="file" class="form-control form-control-sm" accept=".xlsx,.csv" required>
                    <div class="form-text">Maksimal 10 MB. Kolom wajib: <code>Bab</code> dan <code>Standar / EP</code>. Impor hanya memperbarui daftar master EP dan tidak mengubah hasil penilaian audit yang sudah berjalan.</div>
                </div>

                <button type="submit" class="btn btn-sm btn-success fw-semibold px-3" style="background: #007774; border-color: #007774;">
                    <i class="bi bi-upload me-1"></i> Impor Instrumen STARKES
                </button>
            </form>
        </div>
    </div>

    {{-- Kartu 2: Pengaturan Ambang Batas & Warna Rapor (Dinamis seperti Master Pita) --}}
    <div class="col-12 col-lg-5">
        <div class="st-panel p-3 p-md-4 h-100">
            <h6 class="fw-bold mb-1 text-dark"><i class="bi bi-palette me-1" style="color: #007774;"></i> Ambang Batas &amp; Warna Rapor</h6>
            <div class="small text-muted mb-3">Atur warna, batas persentase, dan label kategori capaian secara dinamis.</div>

            <form method="POST" action="{{ route('starkes.aturan.update') }}" id="formAturanStarkes">
                @csrf
                @method('PUT')

                {{-- Kategori 1: Tinggi / Baik --}}
                <div class="border rounded-3 p-2 mb-2" style="background: #f8fafc;">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="small fw-bold text-dark">Kategori 1 (Tertinggi)</span>
                        <span class="small text-muted">Capaian &ge; Batas 1</span>
                    </div>
                    <div class="st-tier-grid">
                        <input type="color" name="warna_hijau"
                               value="{{ old('warna_hijau', $aturan['warna_hijau'] ?? '#059669') }}"
                               class="st-color-input"
                               title="Pilih warna kategori tertinggi" required>
                        <div class="input-group input-group-sm st-pct-group">
                            <span class="input-group-text">&ge;</span>
                            <input type="number" step="0.01" min="1" max="100" name="batas_hijau"
                                   value="{{ old('batas_hijau', $aturan['batas_hijau']) }}" class="form-control" required>
                            <span class="input-group-text">%</span>
                        </div>
                        <input type="text" maxlength="60" name="label_hijau"
                               value="{{ old('label_hijau', $aturan['label_hijau']) }}"
                               class="form-control form-control-sm st-label-input" placeholder="Label status" required>
                    </div>
                </div>

                {{-- Kategori 2: Menengah --}}
                <div class="border rounded-3 p-2 mb-2" style="background: #f8fafc;">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="small fw-bold text-dark">Kategori 2 (Menengah)</span>
                        <span class="small text-muted">Capaian &ge; Batas 2</span>
                    </div>
                    <div class="st-tier-grid">
                        <input type="color" name="warna_kuning"
                               value="{{ old('warna_kuning', $aturan['warna_kuning'] ?? '#d97706') }}"
                               class="st-color-input"
                               title="Pilih warna kategori menengah" required>
                        <div class="input-group input-group-sm st-pct-group">
                            <span class="input-group-text">&ge;</span>
                            <input type="number" step="0.01" min="1" max="99.99" name="batas_kuning" id="inputBatasKuning"
                                   value="{{ old('batas_kuning', $aturan['batas_kuning']) }}" class="form-control" required>
                            <span class="input-group-text">%</span>
                        </div>
                        <input type="text" maxlength="60" name="label_kuning"
                               value="{{ old('label_kuning', $aturan['label_kuning']) }}"
                               class="form-control form-control-sm st-label-input" placeholder="Label status" required>
                    </div>
                </div>

                {{-- Kategori 3: Rendah / Prioritas --}}
                <div class="border rounded-3 p-2 mb-3" style="background: #f8fafc;">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="small fw-bold text-dark">Kategori 3 (Prioritas TL)</span>
                        <span class="small text-muted">Otomatis di bawah Batas 2</span>
                    </div>
                    <div class="st-tier-grid">
                        <input type="color" name="warna_merah"
                               value="{{ old('warna_merah', $aturan['warna_merah'] ?? '#dc2626') }}"
                               class="st-color-input"
                               title="Pilih warna kategori prioritas" required>
                        <div class="input-group input-group-sm st-pct-group">
                            <span class="input-group-text">&lt;</span>
                            <input type="text" id="previewBatasMerah"
                                   value="{{ number_format((float) old('batas_kuning', $aturan['batas_kuning']), 0) }}"
                                   class="form-control bg-light text-muted" readonly tabindex="-1">
                            <span class="input-group-text">%</span>
                        </div>
                        <input type="text" maxlength="60" name="label_merah"
                               value="{{ old('label_merah', $aturan['label_merah']) }}"
                               class="form-control form-control-sm st-label-input" placeholder="Label status" required>
                    </div>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" id="btnSimpanAturan" class="btn btn-sm btn-success fw-semibold px-3"
                            style="background: #007774; border-color: #007774;" disabled>
                        <i class="bi bi-save me-1"></i> Simpan Ambang &amp; Warna
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Kartu 3: Master Elemen Penilaian (EP) dengan Pagination 25 per Halaman --}}
<div class="st-panel p-3 p-md-4 mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h6 class="fw-bold mb-0 text-dark">Master Elemen Penilaian (EP)</h6>
            <div class="small text-muted">
                @if ($masterEps->total() > 0)
                    Menampilkan <strong>{{ $masterEps->firstItem() }}–{{ $masterEps->lastItem() }}</strong> dari <strong>{{ $masterEps->total() }} EP</strong>
                @else
                    Belum ada data EP pada filter saat ini.
                @endif
            </div>
        </div>
        <button type="button" class="btn btn-sm btn-success fw-semibold" style="background: #007774; border-color: #007774;"
                data-bs-toggle="modal" data-bs-target="#modalAddEp">
            <i class="bi bi-plus-lg me-1"></i> Tambah EP
        </button>
    </div>

    <form method="GET" action="{{ route('starkes.master') }}" class="row g-2 mb-3">
        <div class="col-12 col-md-4">
            <select name="master_bab_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Bab ({{ $masterBabs->count() }})</option>
                @foreach ($masterBabs as $mb)
                    <option value="{{ $mb->id }}" {{ (int) $masterBabFilter === (int) $mb->id ? 'selected' : '' }}>
                        {{ $mb->kode }} — {{ $mb->nama }} ({{ $mb->active_eps_count }} EP)
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-6">
            <div class="input-group input-group-sm">
                <input type="text" name="master_q" value="{{ $masterSearch }}" class="form-control"
                       placeholder="Cari kode EP, uraian elemen penilaian, atau bukti regulasi...">
                <button type="submit" class="btn btn-outline-secondary">Cari</button>
            </div>
        </div>
        <div class="col-12 col-md-2">
            @if ($masterBabFilter || $masterSearch !== '')
                <a href="{{ route('starkes.master') }}" class="btn btn-sm btn-outline-secondary w-100">Reset</a>
            @endif
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-top st-table mb-0">
            <thead>
                <tr>
                    <th>Bab</th>
                    <th style="min-width: 140px;">Standar / EP</th>
                    <th style="min-width: 260px;">Elemen Penilaian</th>
                    <th>Kode</th>
                    <th>Opsi Skor</th>
                    <th class="text-center">Status</th>
                    <th class="text-end" style="min-width: 140px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($masterEps as $ep)
                    @php
                        $isOpsi10_0 = trim((string) $ep->opsi_skor) === '10-0';
                    @endphp
                    <tr class="{{ $ep->is_aktif ? '' : 'table-light text-muted' }}">
                        <td class="fw-bold">{{ $ep->bab?->kode ?? '-' }}</td>
                        <td class="fw-semibold text-dark">{{ $ep->kode_ep }}</td>
                        <td>
                            <div>{{ \Illuminate\Support\Str::limit($ep->elemen_penilaian, 150) }}</div>
                            @if ($ep->bukti_regulasi)
                                <div class="small text-muted mt-1" style="font-size: 0.75rem;">
                                    <strong>Bukti:</strong> {{ \Illuminate\Support\Str::limit($ep->bukti_regulasi, 110) }}
                                </div>
                            @endif
                        </td>
                        <td>
                            @if (filled($ep->kode_metode))
                                <span class="st-chip-kode">{{ $ep->kode_metode }}</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            @if ($isOpsi10_0)
                                <span class="st-chip-opsi-10-0">10-0</span>
                            @elseif (filled($ep->opsi_skor))
                                <span class="st-chip-opsi-10-5-0">{{ $ep->opsi_skor }}</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if ($ep->is_aktif)
                                <span class="st-chip-aktif">Aktif</span>
                            @else
                                <span class="st-chip-nonaktif">Non-Aktif</span>
                            @endif
                        </td>
                        <td class="text-end" style="white-space: nowrap;">
                            <button type="button"
                                    class="btn btn-sm btn-outline-success py-0 px-2 js-edit-ep-btn"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalEditEp"
                                    data-action="{{ route('starkes.ep.update', $ep->id) }}"
                                    data-bab-id="{{ $ep->bab_id }}"
                                    data-kode-ep="{{ $ep->kode_ep }}"
                                    data-elemen="{{ $ep->elemen_penilaian }}"
                                    data-kode-metode="{{ $ep->kode_metode }}"
                                    data-bukti="{{ $ep->bukti_regulasi }}"
                                    data-metode="{{ $ep->metode_audit }}"
                                    data-opsi="{{ $ep->opsi_skor }}"
                                    data-urutan="{{ $ep->urutan }}">
                                Edit
                            </button>
                            <form method="POST" action="{{ route('starkes.ep.toggle', $ep->id) }}" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm {{ $ep->is_aktif ? 'btn-outline-danger' : 'btn-outline-primary' }} py-0 px-2">
                                    {{ $ep->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada data Elemen Penilaian.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($masterEps->total() > 0)
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-2 border-top">
            <div class="small text-muted">
                Menampilkan <strong>{{ $masterEps->firstItem() }}–{{ $masterEps->lastItem() }}</strong> dari <strong>{{ $masterEps->total() }} EP</strong>
                (Halaman {{ $masterEps->currentPage() }} dari {{ $masterEps->lastPage() }})
            </div>
            @if ($masterEps->hasPages())
                <div>
                    {{ $masterEps->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    @endif
</div>

{{-- Kartu 4: Master 16 Bab STARKES --}}
<div class="st-panel p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h6 class="fw-bold mb-0 text-dark">Master Bab Standar Akreditasi ({{ $masterBabs->count() }} Bab)</h6>
            <div class="small text-muted">Kelola daftar Bab, kelompok, urutan tampilan, serta status aktif.</div>
        </div>
        <button type="button" class="btn btn-sm btn-outline-success fw-semibold"
                data-bs-toggle="modal" data-bs-target="#modalAddBab">
            <i class="bi bi-plus-lg me-1"></i> Tambah Bab
        </button>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle st-table mb-0">
            <thead>
                <tr>
                    <th class="text-center" style="width: 70px;">Urutan</th>
                    <th>Kode</th>
                    <th>Nama Bab</th>
                    <th>Kelompok</th>
                    <th class="text-center">EP Aktif / Total</th>
                    <th class="text-center">Status</th>
                    <th class="text-end" style="min-width: 145px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($masterBabs as $mb)
                    <tr class="{{ $mb->is_aktif ? '' : 'table-light text-muted' }}">
                        <td class="text-center">{{ $mb->urutan }}</td>
                        <td class="fw-bold text-dark">{{ $mb->kode }}</td>
                        <td>{{ $mb->nama }}</td>
                        <td>{{ $mb->kelompok }}</td>
                        <td class="text-center">{{ $mb->active_eps_count }} / {{ $mb->eps_count }}</td>
                        <td class="text-center">
                            @if ($mb->is_aktif)
                                <span class="st-chip-aktif">Aktif</span>
                            @else
                                <span class="st-chip-nonaktif">Non-Aktif</span>
                            @endif
                        </td>
                        <td class="text-end" style="white-space: nowrap;">
                            <button type="button"
                                    class="btn btn-sm btn-outline-success py-0 px-2 js-edit-bab-btn"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalEditBab"
                                    data-action="{{ route('starkes.bab.update', $mb->id) }}"
                                    data-kode="{{ $mb->kode }}"
                                    data-nama="{{ $mb->nama }}"
                                    data-kelompok="{{ $mb->kelompok }}"
                                    data-urutan="{{ $mb->urutan }}">
                                Edit
                            </button>
                            <form method="POST" action="{{ route('starkes.bab.toggle', $mb->id) }}" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm {{ $mb->is_aktif ? 'btn-outline-danger' : 'btn-outline-primary' }} py-0 px-2">
                                    {{ $mb->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Modal Tambah EP --}}
<div class="modal fade" id="modalAddEp" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('starkes.ep.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Tambah Elemen Penilaian (EP)</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Bab <span class="text-danger">*</span></label>
                        <select name="bab_id" class="form-select form-select-sm" required>
                            @foreach ($masterBabs as $mb)
                                <option value="{{ $mb->id }}" {{ (int) $masterBabFilter === (int) $mb->id ? 'selected' : '' }}>
                                    {{ $mb->kode }} — {{ $mb->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Standar / Kode EP <span class="text-danger">*</span></label>
                        <input type="text" name="kode_ep" class="form-control form-control-sm" placeholder="Contoh: TKRS 9 EP a" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Opsi Skor <span class="text-danger">*</span></label>
                        <select name="opsi_skor" class="form-select form-select-sm" required>
                            <option value="10-5-0">10-5-0 (Lengkap/Sebagian/Tidak)</option>
                            <option value="10-0">10-0 (Regulasi saja)</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Elemen Penilaian <span class="text-danger">*</span></label>
                        <textarea name="elemen_penilaian" rows="3" class="form-control form-control-sm" required></textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kode Metode</label>
                        <input type="text" name="kode_metode" class="form-control form-control-sm" placeholder="R / D / W / O / S">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Metode Audit</label>
                        <input type="text" name="metode_audit" class="form-control form-control-sm" placeholder="Telusur dokumen, wawancara, observasi">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Urutan</label>
                        <input type="number" name="urutan" min="0" class="form-control form-control-sm" placeholder="Otomatis">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Bukti / Regulasi yang Diperiksa</label>
                        <textarea name="bukti_regulasi" rows="2" class="form-control form-control-sm"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-success fw-semibold" style="background: #007774; border-color: #007774;">Simpan EP</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Edit EP --}}
<div class="modal fade" id="modalEditEp" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" id="formEditEp" action="" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Edit Elemen Penilaian (EP)</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Bab <span class="text-danger">*</span></label>
                        <select name="bab_id" id="editEpBabId" class="form-select form-select-sm" required>
                            @foreach ($masterBabs as $mb)
                                <option value="{{ $mb->id }}">{{ $mb->kode }} — {{ $mb->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Standar / Kode EP <span class="text-danger">*</span></label>
                        <input type="text" name="kode_ep" id="editEpKode" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Opsi Skor <span class="text-danger">*</span></label>
                        <select name="opsi_skor" id="editEpOpsi" class="form-select form-select-sm" required>
                            <option value="10-5-0">10-5-0</option>
                            <option value="10-0">10-0 (Regulasi)</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Elemen Penilaian <span class="text-danger">*</span></label>
                        <textarea name="elemen_penilaian" id="editEpElemen" rows="3" class="form-control form-control-sm" required></textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kode Metode</label>
                        <input type="text" name="kode_metode" id="editEpKodeMetode" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Metode Audit</label>
                        <input type="text" name="metode_audit" id="editEpMetode" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Urutan</label>
                        <input type="number" name="urutan" id="editEpUrutan" min="0" class="form-control form-control-sm">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Bukti / Regulasi yang Diperiksa</label>
                        <textarea name="bukti_regulasi" id="editEpBukti" rows="2" class="form-control form-control-sm"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-success fw-semibold" style="background: #007774; border-color: #007774;">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Tambah Bab --}}
<div class="modal fade" id="modalAddBab" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('starkes.bab.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Tambah Bab STARKES</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kode Bab <span class="text-danger">*</span></label>
                        <input type="text" name="kode" maxlength="20" class="form-control form-control-sm" placeholder="TKRS" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Kelompok <span class="text-danger">*</span></label>
                        <select name="kelompok" class="form-select form-select-sm" required>
                            <option value="MRS">MRS (Manajemen RS)</option>
                            <option value="PBP">PBP (Pelayanan Pasien)</option>
                            <option value="SKP">SKP (Keselamatan Pasien)</option>
                            <option value="PROGNAS">PROGNAS (Program Nasional)</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Urutan</label>
                        <input type="number" name="urutan" min="0" class="form-control form-control-sm" placeholder="Otomatis">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Nama Bab <span class="text-danger">*</span></label>
                        <input type="text" name="nama" maxlength="150" class="form-control form-control-sm" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-success fw-semibold" style="background: #007774; border-color: #007774;">Simpan Bab</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Edit Bab --}}
<div class="modal fade" id="modalEditBab" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" id="formEditBab" action="" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Edit Bab STARKES</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kode Bab <span class="text-danger">*</span></label>
                        <input type="text" name="kode" id="editBabKode" maxlength="20" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Kelompok <span class="text-danger">*</span></label>
                        <select name="kelompok" id="editBabKelompok" class="form-select form-select-sm" required>
                            <option value="MRS">MRS (Manajemen RS)</option>
                            <option value="PBP">PBP (Pelayanan Pasien)</option>
                            <option value="SKP">SKP (Keselamatan Pasien)</option>
                            <option value="PROGNAS">PROGNAS (Program Nasional)</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Urutan</label>
                        <input type="number" name="urutan" id="editBabUrutan" min="0" class="form-control form-control-sm">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Nama Bab <span class="text-danger">*</span></label>
                        <input type="text" name="nama" id="editBabNama" maxlength="150" class="form-control form-control-sm" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-success fw-semibold" style="background: #007774; border-color: #007774;">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const inputBatasKuning = document.getElementById('inputBatasKuning');
    const previewBatasMerah = document.getElementById('previewBatasMerah');
    if (inputBatasKuning && previewBatasMerah) {
        inputBatasKuning.addEventListener('input', function () {
            previewBatasMerah.value = this.value || '0';
        });
    }

    // Aktifkan tombol Simpan Ambang & Warna hanya jika ada perubahan dari nilai awal
    const formAturan = document.getElementById('formAturanStarkes');
    const btnSimpanAturan = document.getElementById('btnSimpanAturan');
    if (formAturan && btnSimpanAturan) {
        const watchedFields = Array.from(formAturan.querySelectorAll('input[name]'))
            .filter(el => el.type !== 'hidden');
        const initialSnapshot = watchedFields.map(el => el.value);

        function checkAturanDirty() {
            const isDirty = watchedFields.some((el, i) => el.value !== initialSnapshot[i]);
            btnSimpanAturan.disabled = !isDirty;
        }

        watchedFields.forEach(el => {
            el.addEventListener('input', checkAturanDirty);
            el.addEventListener('change', checkAturanDirty);
        });
        checkAturanDirty();
    }

    document.querySelectorAll('.js-edit-ep-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('formEditEp').action = this.dataset.action;
            document.getElementById('editEpBabId').value = this.dataset.babId || '';
            document.getElementById('editEpKode').value = this.dataset.kodeEp || '';
            document.getElementById('editEpElemen').value = this.dataset.elemen || '';
            document.getElementById('editEpKodeMetode').value = this.dataset.kodeMetode || '';
            document.getElementById('editEpBukti').value = this.dataset.bukti || '';
            document.getElementById('editEpMetode').value = this.dataset.metode || '';
            document.getElementById('editEpOpsi').value = this.dataset.opsi || '10-5-0';
            document.getElementById('editEpUrutan').value = this.dataset.urutan || 0;
        });
    });

    document.querySelectorAll('.js-edit-bab-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('formEditBab').action = this.dataset.action;
            document.getElementById('editBabKode').value = this.dataset.kode || '';
            document.getElementById('editBabNama').value = this.dataset.nama || '';
            document.getElementById('editBabKelompok').value = this.dataset.kelompok || 'MRS';
            document.getElementById('editBabUrutan').value = this.dataset.urutan || 0;
        });
    });
});
</script>
@endpush
