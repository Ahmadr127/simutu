@extends('layouts.app')

@section('title', 'Master Indikator')
@section('subtitle', 'Halaman pengelolaan data target dan realisasi indikator mutu')

@section('content')
    <section class="section">
        {{-- Filter Section --}}
        <div class="table-filter-section mb-4">
            <div class="row align-items-end">
                <div class="col">
                    <form method="GET" action="{{ route('master-indikator.index') }}" class="row g-3 align-items-end">
                        @php
                            $isAdminMutu = $isAdminMutu ?? auth()->user()->hasPermission('cap_indikator_semua_unit');
                            $canManageMaster = $canManageMaster ?? auth()->user()->hasPermission('master_indikator');
                            $canSelectUnit = $isAdminMutu || auth()->user()->hasMultipleUnits();
                        @endphp
                        @if ($canSelectUnit)
                            <div class="col-md-3">
                                <label class="filter-label">Unit / Organisasi</label>
                                <select name="unit_id" class="form-select" onchange="this.form.submit()">
                                    <option value="">-- {{ $isAdminMutu ? 'Semua Unit' : 'Semua Unit Saya' }} --</option>
                                    @foreach ($units as $unit)
                                        <option value="{{ $unit->id }}" {{ request('unit_id') == $unit->id ? 'selected' : '' }}>
                                            {{ $unit->nama_unit }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="col-md-3">
                            <label class="filter-label">Kategori Indikator</label>
                            <select name="kategori_indikator" class="form-select" onchange="this.form.submit()">
                                <option value="">-- Semua Kategori --</option>
                                @foreach (\App\Models\tbl_kamus_indikator::KATEGORI_FILTER_ORDER as $katOpt)
                                    <option value="{{ $katOpt }}" {{ request('kategori_indikator') === $katOpt ? 'selected' : '' }}>
                                        {{ $katOpt }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="filter-label">Tahun Periode</label>
                            <select name="periode_id" class="form-select" onchange="this.form.submit()">
                                @foreach ($periodes as $p)
                                    <option value="{{ $p->id }}" {{ $periodeId == $p->id ? 'selected' : '' }}>
                                        {{ $p->tahun }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="filter-label">Cari Indikator / SPK / Mitra</label>
                            <div class="d-flex align-items-stretch">
                                <input type="text" name="q" value="{{ request('q') }}"
                                    class="form-control"
                                    style="border-top-right-radius: 0; border-bottom-right-radius: 0;"
                                    placeholder="Nama indikator, SPK/MoU, mitra...">
                                <button type="submit" class="btn btn-outline-primary d-inline-flex align-items-center justify-content-center px-3"
                                    style="border-top-left-radius: 0; border-bottom-left-radius: 0; margin-left: -1px;{{ request()->filled('q') ? ' border-top-right-radius: 0; border-bottom-right-radius: 0;' : '' }}"
                                    title="Cari">
                                    <i class="bi bi-search"></i>
                                </button>
                                @if (request()->filled('q'))
                                    <a href="{{ route('master-indikator.index', array_filter(['unit_id' => request('unit_id'), 'periode_id' => $periodeId, 'kategori_indikator' => request('kategori_indikator')])) }}"
                                        class="btn btn-reset-soft d-inline-flex align-items-center justify-content-center px-2"
                                        style="border-top-left-radius: 0; border-bottom-left-radius: 0; margin-left: -1px;"
                                        title="Reset pencarian">
                                        <i class="bi bi-x-lg"></i>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </form>
                </div>
                <div class="col-auto pb-2">
                    <div id="table-legend-placeholder"></div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12 table-column-grow">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        {{-- Integrated Actions for DataTable --}}
                        @if ($canManageMaster)
                            <div id="table-actions-content" class="d-none">
                                <a href="{{ route('master-indikator.create') }}" class="btn btn-primary shadow-sm btn-sm">
                                    <i class="bi bi-plus-lg"></i> Tambah Data
                                </a>
                            </div>
                        @endif

                        {{-- Integrated Legend for DataTable (6 Kategori — Grid 3x2 Ringkas) --}}
                        <div id="table-legend-content" class="d-none">
                            <div style="display: grid; grid-template-columns: repeat(3, auto); gap: 6px 14px; align-items: center;">
                                <div class="d-flex align-items-center text-nowrap">
                                    <span class="badge bg-danger me-2" style="width: 12px; height: 12px; border-radius: 4px;">&nbsp;</span>
                                    <small class="text-muted fw-medium">Nasional</small>
                                </div>
                                <div class="d-flex align-items-center text-nowrap">
                                    <span class="badge bg-success me-2" style="width: 12px; height: 12px; border-radius: 4px;">&nbsp;</span>
                                    <small class="text-muted fw-medium">Prioritas RS</small>
                                </div>
                                <div class="d-flex align-items-center text-nowrap">
                                    <span class="badge me-2" style="width: 12px; height: 12px; border-radius: 4px; background: #cbd5e1; border: 1px solid #94a3b8;">&nbsp;</span>
                                    <small class="text-muted fw-medium">Prioritas Unit</small>
                                </div>
                                <div class="d-flex align-items-center text-nowrap">
                                    <span class="badge me-2" style="width: 12px; height: 12px; border-radius: 4px; background: #2563eb;">&nbsp;</span>
                                    <small class="text-muted fw-medium">Kontrak Klinis</small>
                                </div>
                                <div class="d-flex align-items-center text-nowrap">
                                    <span class="badge me-2" style="width: 12px; height: 12px; border-radius: 4px; background: #7c3aed;">&nbsp;</span>
                                    <small class="text-muted fw-medium">Kontrak Manajemen</small>
                                </div>
                                <div class="d-flex align-items-center text-nowrap">
                                    <span class="badge me-2" style="width: 12px; height: 12px; border-radius: 4px; background: #0dcaf0;">&nbsp;</span>
                                    <small class="text-muted fw-medium">Mutu Unit</small>
                                </div>
                            </div>
                        </div>


                        <table class="table table-striped" id="table1" data-length-change="true" style="width: 100%; min-width: 1000px;">
                                <thead>
                                    <tr>
                                        <th class="text-center">NO</th>
                                        <th style="min-width: 350px;">INDIKATOR</th>
                                        @if ($canSelectUnit)
                                            <th class="text-center">UNIT</th>
                                        @endif
                                        <th class="text-center">TARGET</th>
                                        <th class="text-center">KELENGKAPAN PROFIL</th>
                                        <th class="text-center">STATUS</th>
                                        <th class="text-center">AKSI</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($indikators as $i => $row)
                                        @php
                                            $colColor = '';
                                            $colStyle = '';
                                            $filterKat = strtolower((string) request('kategori_indikator', ''));
                                            $kategori = $row->kategori_indikator ?? '';
                                            $targetKat = $filterKat !== '' ? $filterKat : strtolower($kategori);

                                            if (str_contains($targetKat, 'nasional')) {
                                                $colColor = 'table-danger';
                                            } elseif (str_contains($targetKat, 'prioritas rs')) {
                                                $colColor = 'table-success';
                                            } elseif (str_contains($targetKat, 'prioritas unit')) {
                                                $colColor = 'table-secondary';
                                            } elseif (str_contains($targetKat, 'mutu kontrak klinis')) {
                                                $colStyle = '--bs-table-bg: #dbeafe; --bs-table-accent-bg: #dbeafe; background-color: #dbeafe !important;';
                                            } elseif (str_contains($targetKat, 'mutu kontrak manajemen')) {
                                                $colStyle = '--bs-table-bg: #f3e8ff; --bs-table-accent-bg: #f3e8ff; background-color: #f3e8ff !important;';
                                            } elseif (str_contains($targetKat, 'mutu unit')) {
                                                $colColor = 'table-info';
                                            }
                                        @endphp
                                        <tr>
                                            <td class="text-center">{{ $i + 1 }}</td>
                                            <td class="{{ $colColor }} fw-semibold" @if ($colStyle) style="{{ $colStyle }}" @endif>
                                                <div>{{ $row->nama_indikator }}</div>
                                                @if (!empty($row->nama_spk_mou))
                                                    <div class="fw-normal mt-1" style="font-size: 0.76rem; color: #334155;">
                                                        {{ $row->nama_spk_mou }}
                                                    </div>
                                                @endif
                                                @if (!empty($row->root_indikator_id))
                                                    <div class="d-inline-flex align-items-center gap-1 mt-1 fw-normal"
                                                        title="Versi baru untuk periode ini (histori tahun sebelumnya tetap utuh)"
                                                        style="font-size: 11px; opacity: 0.78;">
                                                        <i class="bi bi-arrow-return-right" style="font-size: 10px;"></i>
                                                        <span>Versi diperbarui</span>
                                                    </div>
                                                @endif
                                            </td>
                                            @if ($canSelectUnit)
                                                <td class="text-center">{{ $row->nama_unit ?? '-' }}</td>
                                            @endif

                                            <td class="text-center text-nowrap">
                                                @php
                                                    $isAbsolutRow = \App\Models\tbl_indikator::isAbsolutRow($row);
                                                @endphp
                                                <div class="fw-semibold">{{ \App\Models\tbl_indikator::formatTargetRow($row) }}</div>
                                                <div>
                                                    <span class="badge" style="background: {{ $isAbsolutRow ? '#f1f5f9' : '#f8fafc' }}; color: {{ $isAbsolutRow ? '#334155' : '#64748b' }}; border: 1px solid #cbd5e1; font-weight: 500; font-size: 0.68rem; padding: 0.14rem 0.42rem;">
                                                        {{ $isAbsolutRow ? 'Absolut' : '%' }}
                                                    </span>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                @if (!empty($row->profil_lengkap))
                                                    <span class="badge" style="background: #ffffff; color: #1f2937; border: 1px solid rgba(17, 24, 39, 0.28); font-weight: 500; font-size: 0.74rem; padding: 0.28rem 0.55rem;">
                                                        <i class="bi bi-check-circle me-1" style="color: #15803d;"></i>Profil Lengkap
                                                    </span>
                                                    @if (empty($row->is_inm))
                                                        <div class="mt-1">
                                                            @if (!empty($row->is_profil_verified))
                                                                @php
                                                                    $verAtFmt = \Carbon\Carbon::parse($row->profil_verified_at)->timezone('Asia/Jakarta')->format('d/m/Y H:i');
                                                                    $verTip = 'Diverifikasi oleh ' . ($row->profil_verifier_name ?? 'Manager') . ' pada ' . $verAtFmt . ' WIB' . (!empty($row->profil_verified_note) ? ' · Catatan: ' . $row->profil_verified_note : '');
                                                                @endphp
                                                                <span class="badge" title="{{ $verTip }}" style="background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; font-weight: 600; font-size: 0.7rem; padding: 0.2rem 0.5rem;">
                                                                    <i class="bi bi-patch-check-fill me-1"></i>Terverifikasi Manager
                                                                </span>
                                                            @elseif (empty($row->unit_has_validator))
                                                                <span class="badge" title="Unit ini tidak memiliki Manager/Supervisor; profil langsung berlaku tanpa verifikasi Manager" style="background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; font-weight: 500; font-size: 0.7rem; padding: 0.2rem 0.5rem;">
                                                                    Tanpa Verifikasi Manager
                                                                </span>
                                                            @else
                                                                <span class="badge" title="Menunggu verifikasi Manager unit (tidak menghambat pengisian laporan)" style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a; font-weight: 500; font-size: 0.7rem; padding: 0.2rem 0.5rem;">
                                                                    Belum Diverifikasi Manager
                                                                </span>
                                                            @endif
                                                        </div>
                                                    @endif
                                                @else
                                                    <span class="badge" style="background: #ffffff; color: #1f2937; border: 1px solid rgba(17, 24, 39, 0.28); font-weight: 500; font-size: 0.74rem; padding: 0.28rem 0.55rem;">
                                                        <i class="bi bi-exclamation-circle me-1" style="color: #d97706;"></i>Profil Belum Lengkap
                                                    </span>
                                                @endif
                                                @if (!empty($row->is_inm) && !$isAdminMutu)
                                                    <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                                        <i class="bi bi-lock-fill me-1"></i>Profil INM dikelola Tim Mutu
                                                    </div>
                                                @endif
                                            </td>

                                            <td class="text-center">
                                                @php $statusTampil = $row->status_periode ?? $row->status_indikator; @endphp
                                                @if($statusTampil == 'aktif')
                                                    <span class="badge bg-success">Aktif</span>
                                                @else
                                                    <span class="badge bg-danger">Non-Aktif</span>
                                                @endif
                                            </td>

                                            <td class="text-center text-nowrap" style="white-space: nowrap !important;">
                                                <div class="d-inline-flex align-items-center justify-content-center flex-nowrap gap-1">
                                                    @if (!empty($row->kamus_id))
                                                        <a href="{{ route('export.profile', $row->kamus_id) }}"
                                                            class="btn btn-info btn-sm text-white d-inline-flex align-items-center justify-content-center flex-shrink-0"
                                                            style="height: 31px; width: 31px; padding: 0;"
                                                            target="_blank"
                                                            title="Lihat / Cetak PDF Profil Indikator">
                                                            <i class="bi bi-file-earmark-pdf"></i>
                                                        </a>
                                                    @endif

                                                    @if (!empty($row->can_verify_profil) && empty($row->is_profil_verified))
                                                        <form action="{{ route('kamus-indikator.verify-profil', $row->id) }}" method="POST"
                                                            class="d-inline"
                                                            data-confirm="Verifikasi Profil Indikator &quot;{{ $row->nama_indikator }}&quot;?"
                                                            data-confirm-title="Verifikasi Profil Indikator"
                                                            data-confirm-ok="Ya, Verifikasi">
                                                            @csrf
                                                            @if (!empty($periodeId))
                                                                <input type="hidden" name="periode_id" value="{{ $periodeId }}">
                                                            @endif
                                                            <button type="submit"
                                                                class="btn btn-success btn-sm d-inline-flex align-items-center justify-content-center text-nowrap flex-shrink-0"
                                                                style="height: 31px; padding: 0 9px; font-size: 0.76rem; white-space: nowrap !important;"
                                                                title="Verifikasi Profil Indikator oleh Manager">
                                                                <i class="bi bi-patch-check me-1"></i>Verifikasi
                                                            </button>
                                                        </form>
                                                    @endif

                                                    @if (!empty($row->can_edit_profil))
                                                        <a href="{{ route('kamus-indikator.edit', $row->kamus_id) . (!empty($periodeId) ? '?periode_id=' . $periodeId : '') }}"
                                                            class="btn btn-primary btn-sm d-inline-flex align-items-center justify-content-center text-nowrap flex-shrink-0"
                                                            style="{{ empty($row->can_edit_master) ? 'height: 31px; padding: 0 10px; font-size: 0.78rem; white-space: nowrap !important;' : 'height: 31px; width: 31px; padding: 0;' }}"
                                                            title="{{ !empty($row->profil_lengkap) ? 'Edit Profil Indikator' : 'Lengkapi Profil Indikator' }}">
                                                            <i class="bi bi-file-earmark-text"></i>
                                                            @if (empty($row->can_edit_master))
                                                                <span class="ms-1" style="white-space: nowrap !important;">{{ !empty($row->profil_lengkap) ? 'Edit Profil' : 'Lengkapi Profil' }}</span>
                                                            @endif
                                                        </a>
                                                    @endif

                                                    @if (!empty($row->can_edit_master))
                                                        <a href="{{ route('master-indikator.edit', $row->id) . (!empty($periodeId) ? '?periode_id=' . $periodeId : '') }}"
                                                            class="btn btn-warning btn-sm d-inline-flex align-items-center justify-content-center flex-shrink-0"
                                                            style="height: 31px; width: 31px; padding: 0;"
                                                            title="Edit Master & Profil Indikator">
                                                            <i class="bi bi-pencil"></i>
                                                        </a>

                                                        <form action="{{ route('master-indikator.destroy', $row->id) }}" method="POST"
                                                            class="d-inline" data-confirm="Yakin ingin menghapus indikator ini?">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-danger btn-sm d-inline-flex align-items-center justify-content-center flex-shrink-0"
                                                                style="height: 31px; width: 31px; padding: 0;"
                                                                title="Hapus / Nonaktifkan">
                                                                <i class="bi bi-trash"></i>
                                                            </button>
                                                        </form>

                                                        @if($isAdminMutu && $periodeAktif && $periodeDipilih && $periodeDipilih->id != $periodeAktif->id && is_null($row->sudah_di_periode_aktif))
                                                            <form action="{{ route('indikator.active', $row->id) }}" method="POST" class="d-inline">
                                                                @csrf
                                                                <button type="submit" class="btn btn-success btn-sm d-inline-flex align-items-center justify-content-center flex-shrink-0"
                                                                    style="height: 31px; width: 31px; padding: 0;"
                                                                    data-confirm="Masukkan indikator ini ke periode aktif ({{ $periodeAktif->tahun }})?"
                                                                    data-confirm-title="Aktifkan ke Periode Aktif"
                                                                    data-confirm-ok="Ya, Masukkan"
                                                                    title="Aktifkan ke periode aktif">
                                                                    <i class="bi bi-plus-circle"></i>
                                                                </button>
                                                            </form>
                                                        @endif
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
    </section>
@endsection