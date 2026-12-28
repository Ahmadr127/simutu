@extends('layouts.app')

@section('title', 'Profil Indikator')
@section('subtitle', 'Detail pengukuran, kelengkapan profil, dan definisi operasional indikator mutu')

@section('content')
    <section class="section">
        {{-- Filter & Legend Section (Identik dengan Master Indikator) --}}
        <div class="table-filter-section mb-4">
            <div class="row align-items-end">
                <div class="col">
                    <form method="GET" action="{{ route('kamus-indikator.index') }}" class="row g-3 align-items-end">
                        @php
                            $canSelectUnit = $isAdminMutu || count($units) > 1;
                        @endphp
                        @if ($canSelectUnit)
                            <div class="col-md-3">
                                <label class="filter-label">Unit / Organisasi</label>
                                <select name="unit_id" class="form-select" onchange="this.form.submit()">
                                    <option value="">-- {{ $isAdminMutu ? 'Semua Unit' : 'Semua Unit Saya' }} --</option>
                                    @foreach ($units as $unit)
                                        <option value="{{ $unit->id }}" {{ (string) $unitId === (string) $unit->id ? 'selected' : '' }}>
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
                                    <option value="{{ $p->id }}" {{ (string) $periodeId === (string) $p->id ? 'selected' : '' }}>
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
                                    <a href="{{ route('kamus-indikator.index', array_filter(['unit_id' => request('unit_id'), 'periode_id' => $periodeId, 'kategori_indikator' => request('kategori_indikator')])) }}"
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
                <div class="col-auto pb-1">
                    <div id="table-legend-placeholder"></div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body">
                {{-- Legend moved into header placeholder (6 Kategori — Grid 3x2 Ringkas) --}}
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

                <div>
                    <table class="table table-striped" id="table1" data-length-change="true">
                        <thead>
                            <tr>
                                <th class="text-center">No</th>
                                <th style="min-width: 320px;">Indikator</th>
                                <th class="text-center">Unit</th>
                                <th class="text-center">Kategori Indikator</th>
                                <th class="text-center">Status Profil</th>
                                <th class="text-center">Dimensi Mutu</th>
                                <th class="text-center">Periode Pengumpulan</th>
                                <th class="text-center">Periode Analisis</th>
                                <th class="text-center">Penyajian Data</th>
                                <th class="text-center">Penanggung Jawab</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($mutu as $m)
                                @php
                                    $colColor = '';
                                    $colStyle = '';
                                    $filterKat = strtolower((string) request('kategori_indikator', ''));
                                    $kategori = $m->kategori_indikator ?? '';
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
                                    <td class="text-center">{{ $loop->iteration }}</td>
                                    <td class="{{ $colColor }} fw-semibold" @if ($colStyle) style="{{ $colStyle }}" @endif>
                                        <div>{{ $m->nama_indikator }}</div>
                                        @if (!empty($m->nama_spk_mou))
                                            <div class="fw-normal mt-1" style="font-size: 0.76rem; color: #334155;">
                                                {{ $m->nama_spk_mou }}
                                            </div>
                                        @endif
                                        @php $isAbsolutRow = \App\Models\tbl_indikator::isAbsolutRow($m); @endphp
                                        <div class="fw-normal mt-1 d-inline-flex align-items-center gap-1" style="font-size: 0.72rem; color: #475569;">
                                            <span>Target: {{ \App\Models\tbl_indikator::formatTargetRow($m) }}</span>
                                            <span class="badge" style="background: #ffffff; color: #334155; border: 1px solid rgba(15, 23, 42, 0.2); font-weight: 500; font-size: 0.65rem; padding: 0.1rem 0.35rem;">
                                                {{ $isAbsolutRow ? 'Absolut' : '%' }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="text-center">{{ $m->nama_unit ?? '-' }}</td>
                                    <td class="text-center">{{ $m->kategori_indikator ?: '-' }}</td>
                                    <td class="text-center">
                                        @if (!empty($m->profil_lengkap))
                                            <span class="badge" style="background: #ffffff; color: #1f2937; border: 1px solid rgba(17, 24, 39, 0.28); font-weight: 500; font-size: 0.74rem; padding: 0.28rem 0.55rem;">
                                                <i class="bi bi-check-circle me-1" style="color: #15803d;"></i>Profil Lengkap
                                            </span>
                                        @else
                                            <span class="badge" style="background: #ffffff; color: #1f2937; border: 1px solid rgba(17, 24, 39, 0.28); font-weight: 500; font-size: 0.74rem; padding: 0.28rem 0.55rem;">
                                                <i class="bi bi-exclamation-circle me-1" style="color: #d97706;"></i>Profil Belum Lengkap
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-center">{{ $m->nama_dimensi_mutu ?: '-' }}</td>
                                    <td class="text-center">{{ $m->nama_periode_pengumpulan_data ?: '-' }}</td>
                                    <td class="text-center">{{ $m->nama_periode_analisis_data ?: '-' }}</td>
                                    <td class="text-center">{{ $m->nama_penyajian_data ?: '-' }}</td>
                                    <td class="text-center">{{ $m->penanggung_jawab ?: '-' }}</td>
                                    <td class="text-center">
                                        <div class="d-inline-flex gap-1 align-items-center">
                                            <a href="{{ route('export.profile', $m->id) }}"
                                                class="btn btn-info btn-sm text-white"
                                                target="_blank"
                                                title="Unduh PDF Profil Indikator">
                                                <i class="bi bi-file-earmark-pdf"></i>
                                            </a>

                                            @if (!empty($canEditProfil))
                                                <a href="{{ route('kamus-indikator.edit', $m->id) . (!empty($periodeId) ? '?periode_id=' . $periodeId : '') }}"
                                                    class="btn btn-warning btn-sm"
                                                    title="{{ !empty($m->profil_lengkap) ? 'Edit Profil Indikator' : 'Lengkapi Profil Indikator' }}">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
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
    </section>
@endsection
