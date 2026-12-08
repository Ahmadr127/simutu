@php
    $user = auth()->user();
@endphp

@extends('layouts.app')

@section('title', 'Submit PDSA')

@section('page-title')
    <div class="page-header">
        <div class="page-header-left">
            <h3>SUBMIT PDSA</h3>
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
<section id="pdsa-submit">
    <div class="row match-height">
        <div class="col-12">

            <form method="POST"
                  action="{{ route('pdsa.submit', $assignment->id) }}"
                  enctype="multipart/form-data"
                  class="form form-horizontal">
                @csrf

                {{-- INFO PENUGASAN MUTU --}}
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <div class="row align-items-start">
                            <div class="col-md-6 mb-2 mb-md-0">
                                <span class="text-muted small d-block">Indikator:</span>
                                <span class="fw-bold fs-6 text-dark">{{ $assignment->nama_indikator ?? '-' }}</span>
                                <div class="text-muted small mt-2">
                                    <span class="fw-semibold text-secondary">Periode:</span>
                                    <span class="badge bg-light text-dark border ms-1">{{ $assignment->quarter }} {{ $assignment->tahun }}</span>
                                </div>
                                @if (!empty($assignment->catatan_mutu))
                                    <div class="text-muted small mt-2">
                                        <span class="fw-semibold text-warning d-block">
                                            <i class="bi bi-chat-left-text me-1"></i> Catatan / Arahan Mutu:
                                        </span>
                                        <div class="p-2 mt-1 rounded border border-warning" style="background-color: #fffdf5;">
                                            <span class="text-dark small">{{ $assignment->catatan_mutu }}</span>
                                        </div>
                                    </div>
                                @endif

                                @if (!empty($assignment->catatan_revisi))
                                    <div class="text-muted small mt-2">
                                        <span class="fw-semibold text-danger d-block">
                                            <i class="bi bi-exclamation-triangle me-1"></i> Catatan Revisi dari Tim Mutu:
                                        </span>
                                        <div class="p-2 mt-1 rounded border border-danger" style="background-color: #fff8f8;">
                                            <span class="text-danger fw-semibold small">{{ $assignment->catatan_revisi }}</span>
                                        </div>
                                    </div>
                                @endif
                            </div>
                            <div class="col-md-6">
                                @if ($assignment->deadline)
                                    @php
                                        $deadline = \Carbon\Carbon::parse($assignment->deadline);
                                        $isOverdue = now()->startOfDay()->gt($deadline->startOfDay());
                                        $diffDays = now()->startOfDay()->diffInDays($deadline->startOfDay(), false);
                                    @endphp
                                    <div class="p-3 rounded bg-light border">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="small fw-semibold text-secondary">
                                                <i class="bi bi-calendar-event me-1 text-primary"></i> Batas Waktu Pengisian:
                                            </span>
                                            @if ($isOverdue)
                                                <span class="badge bg-danger">Terlambat {{ abs($diffDays) }} hari</span>
                                            @elseif ($diffDays === 0)
                                                <span class="badge bg-warning text-dark">Hari ini terakhir</span>
                                            @else
                                                <span class="badge bg-info text-white">Sisa {{ $diffDays }} hari</span>
                                            @endif
                                        </div>
                                        <div class="fw-bold text-dark mt-1 fs-6">{{ $deadline->format('d F Y') }}</div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- CONTAINER 1: TAHAPAN PDSA --}}
                <div class="card shadow-sm mb-4">
                    <div class="card-header border-bottom py-3">
                        <h4 class="card-title mb-0">Tahapan PDSA</h4>
                    </div>

                    <div class="card-body p-4">
                        @foreach ([
                            'plan' => 'Plan (Perencanaan)',
                            'do' => 'Do (Pelaksanaan)',
                            'study' => 'Study (Evaluasi)',
                            'action' => 'Action (Tindak Lanjut)'
                        ] as $field => $label)
                            <div class="mb-4">
                                <label class="form-label fw-bold text-dark mb-2" style="font-size: 0.95rem;">
                                    {{ $label }}
                                </label>
                                <textarea
                                    name="{{ $field }}"
                                    rows="4"
                                    class="form-control @error($field) is-invalid @enderror"
                                    required>{{ old($field, $assignment->$field ?? '') }}</textarea>

                                @error($field)
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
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
                        @foreach ([
                            'dampak_primer' => 'Dampak Primer',
                            'dampak_sekunder' => 'Dampak Sekunder',
                            'rencana_tindak_lanjut' => 'Rencana Tindak Lanjut'
                        ] as $field => $label)
                            <div class="mb-4">
                                <label class="form-label fw-bold text-dark mb-2" style="font-size: 0.95rem;">
                                    {{ $label }}
                                </label>
                                <textarea
                                    name="{{ $field }}"
                                    rows="3"
                                    class="form-control @error($field) is-invalid @enderror">{{ old($field, $assignment->$field ?? '') }}</textarea>

                                @error($field)
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                        @endforeach

                        @include('menu.IndikatorMutu.pdsa.partials._pdf_upload')
                    </div>
                </div>

                    <div class="card-footer d-flex justify-content-end gap-2 bg-transparent border-top">
                        <a href="{{ route('pdsa.index') }}" class="btn btn-light-secondary">
                            <i class="bi bi-arrow-left"></i> Kembali
                        </a>
                        <button type="submit" name="action_type" value="draft" class="btn btn-amber" formnovalidate title="Simpan sebagai draf untuk dilanjutkan nanti">
                            <i class="bi bi-save me-1"></i> Simpan Draf
                        </button>
                        <button type="submit" name="action_type" value="submit" class="btn btn-primary" title="Kirim formulir PDSA">
                            <i class="bi bi-send me-1"></i> Kirim PDSA
                        </button>
                    </div>
                </div>

            </form>

        </div>
    </div>
</section>
@endsection

@push('css')
<style>
    .btn-amber {
        background-color: #d97706 !important;
        border-color: #d97706 !important;
        color: #ffffff !important;
    }
    .btn-amber:hover, .btn-amber:focus, .btn-amber:active {
        background-color: #b45309 !important;
        border-color: #b45309 !important;
        color: #ffffff !important;
    }
</style>
@endpush
