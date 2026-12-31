@extends('layouts.app')

@section('title', 'Master SPM')
@section('subtitle', 'Pengelolaan daftar Standar Pelayanan Minimal RS Azra')

@section('content')
    <section class="section">
        {{-- Filter Section --}}
        <div class="table-filter-section mb-4">
            <form method="GET" action="{{ route('master-spm.index') }}" class="row g-3 align-items-end">
                @php
                    $isAdminMutu = auth()->user()->hasPermission('cap_indikator_semua_unit');
                    $canSelectUnit = $isAdminMutu || auth()->user()->hasMultipleUnits();
                @endphp
                @if ($canSelectUnit)
                    <div class="col-md-4">
                        <label class="filter-label">Unit / Organisasi</label>
                        <select name="unit_id" class="form-select" onchange="this.form.submit()">
                            <option value="">{{ $isAdminMutu ? '-- Semua Unit --' : '-- Semua Unit Saya --' }}</option>
                            @foreach ($units as $unit)
                                <option value="{{ $unit->id }}"
                                    {{ request('unit_id') == $unit->id ? 'selected' : '' }}>
                                    {{ $unit->nama_unit }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="col-md-3">
                    <label class="filter-label">Periode</label>
                    <select name="periode_id" class="form-select" onchange="this.form.submit()">
                        <option value="">-- Semua Periode --</option>
                        @foreach ($periodes as $p)
                            <option value="{{ $p->id }}"
                                {{ request('periode_id') == $p->id || (!request('periode_id') && $periodeAktif && $periodeAktif->id == $p->id) ? 'selected' : '' }}>
                                {{ $p->nama_periode }}
                                {{ $periodeAktif && $periodeAktif->id == $p->id ? '(Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </form>
        </div>

        <div class="row">
            <div class="col-12 table-column-grow">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        {{-- Integrated Actions for DataTable --}}
                        <div id="table-actions-content" class="d-none">
                            <a href="{{ route('master-spm.create') }}" class="btn btn-primary shadow-sm btn-sm">
                                <i class="bi bi-plus-lg"></i> Tambah Data
                            </a>
                        </div>

                        <table class="table table-striped" id="table1" data-length-change="true" data-empty-text="Belum ada data SPM untuk filter ini." style="width: 100%; min-width: 1000px;">
                            <thead>
                                <tr>
                                    <th class="text-center">NO</th>
                                    <th style="min-width: 350px;">SPM</th>
                                    @if ($canSelectUnit)
                                        <th class="text-center" style="min-width: 210px;">UNIT</th>
                                    @endif
                                    <th class="text-center">TARGET</th>
                                    <th class="text-center">KETERANGAN</th>
                                    <th class="text-center">STATUS</th>
                                    <th class="text-center">AKSI</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($spms as $i => $row)
                                    @php
                                        $unitsList = $row->units_list ?? [];
                                        $isMultiUnit = !empty($row->is_multi_unit);
                                        $usesPerUnit = !empty($row->uses_analisa_per_unit);
                                    @endphp
                                    <tr>
                                        <td class="text-center">{{ $i + 1 }}</td>
                                        <td class="fw-semibold">
                                            <div>{{ $row->nama_spm }}</div>
                                            @if ($isMultiUnit)
                                                <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                                    <span class="badge rounded-pill"
                                                        style="background:#e0f2fe; color:#0369a1; font-weight:600; font-size:0.7rem;">
                                                        <i class="bi bi-diagram-2 me-1"></i>Gabungan ({{ count($unitsList) }} Unit)
                                                    </span>
                                                    @if ($usesPerUnit)
                                                        <span class="badge rounded-pill"
                                                            style="background:#ede9fe; color:#5b21b6; font-weight:600; font-size:0.7rem;">
                                                            <i class="bi bi-card-list me-1"></i>Analisa Per Unit
                                                        </span>
                                                    @endif
                                                </div>
                                                @if (!$canSelectUnit)
                                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                                        @foreach ($unitsList as $uItem)
                                                            <span class="badge bg-light text-dark border fw-normal" style="font-size:0.72rem;">
                                                                {{ $uItem['nama_unit'] }}
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            @endif
                                            @if (!$canSelectUnit && !empty($row->sub_unit))
                                                <div class="fw-normal text-muted mt-1" style="font-size: 0.76rem;">
                                                    {{ $row->sub_unit }}
                                                </div>
                                            @endif
                                        </td>
                                        @if ($canSelectUnit)
                                            <td class="text-center">
                                                @if ($isMultiUnit)
                                                    <div class="d-flex flex-wrap justify-content-center gap-1">
                                                        @foreach ($unitsList as $uItem)
                                                            <span class="badge bg-light text-dark border fw-medium" style="font-size:0.74rem;">
                                                                {{ $uItem['nama_unit'] }}
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <div>{{ $row->unit_label ?? ($row->nama_unit ?? '-') }}</div>
                                                @endif
                                                @if (!empty($row->sub_unit))
                                                    <div class="text-muted mt-1" style="font-size: 0.76rem;">
                                                        {{ $row->sub_unit }}
                                                    </div>
                                                @endif
                                            </td>
                                        @endif

                                        <td class="text-center text-nowrap">
                                            {{ \App\Models\Spm::formatTargetRow($row) }}
                                        </td>
                                        <td class="text-center">
                                            {{ !empty($row->keterangan) ? $row->keterangan : 'Persentase (Numerator / Denominator)' }}
                                        </td>

                                        <td class="text-center">
                                            @php $statusSpmTampil = $row->status_periode ?? $row->status_spm; @endphp
                                            @if ($statusSpmTampil == 'aktif')
                                                <span class="badge bg-success">Aktif</span>
                                            @else
                                                <span class="badge bg-danger">Non-Aktif</span>
                                            @endif
                                        </td>

                                        <td class="text-center text-nowrap">
                                            <a href="{{ route('master-spm.edit', $row->id) . (!empty($periodeDipilih) ? '?periode_id=' . $periodeDipilih->id : '') }}"
                                                class="btn btn-warning btn-sm" title="Edit SPM">
                                                <i class="bi bi-pencil"></i>
                                            </a>

                                            <form action="{{ route('master-spm.destroy', $row->id) }}" method="POST"
                                                class="d-inline" data-confirm="Yakin ingin menghapus spm ini?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm" title="Hapus SPM">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>

                                            @if (
                                                $periodeAktif &&
                                                    $periodeDipilih &&
                                                    $periodeDipilih->id != $periodeAktif->id &&
                                                    is_null($row->sudah_di_periode_aktif))
                                                <form action="{{ route('spm.active', $row->id) }}" method="POST"
                                                    class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-primary btn-sm"
                                                        data-confirm="Masukkan SPM ini ke periode aktif?"
                                                        data-confirm-title="Aktifkan ke Periode Aktif"
                                                        data-confirm-ok="Ya, Masukkan"
                                                        title="Aktifkan ke periode aktif">
                                                        <i class="bi bi-plus-circle"></i>
                                                    </button>
                                                </form>
                                            @endif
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
