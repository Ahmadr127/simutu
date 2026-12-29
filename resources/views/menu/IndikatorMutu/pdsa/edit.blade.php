@php
    $user = auth()->user();
@endphp

@extends('layouts.app')

@section('title', 'Edit PDSA')

@section('page-title')
    <div class="page-header">
        <div class="page-header-left">
            <h3>EDIT PDSA</h3>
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
<section id="pdsa-edit">
    <div class="row justify-content-center">
        <div class="col">

            {{-- Error --}}
            @if ($errors->any())
                <div class="alert alert-danger mb-4">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('pdsa.update', $pdsa->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                {{-- CATATAN INSTRUKSI / ARAHAN (PRIORITAS: CATATAN REVISI JIKA REVISI, ATAU ARAHAN AWAL JIKA BUKAN REVISI) --}}
                @if(!empty($pdsa->catatan_revisi))
                    <div class="alert alert-danger shadow-sm border-danger mb-4 p-3" style="background-color: #fff8f8;">
                        <div class="d-flex align-items-center mb-2">
                            <i class="bi bi-exclamation-triangle-fill text-danger fs-5 me-2"></i>
                            <h6 class="alert-heading text-danger fw-bold mb-0">Catatan Revisi dari Tim Mutu:</h6>
                        </div>
                        <div class="text-dark ps-4" style="line-height: 1.6; word-break: break-word;">
                            {!! nl2br(e(trim($pdsa->catatan_revisi))) !!}
                        </div>
                    </div>
                @elseif(!empty($pdsa->catatan_mutu))
                    <div class="alert alert-light border border-warning shadow-sm mb-4 p-3" style="background-color: #fffdf5;">
                        <div class="d-flex align-items-center mb-2">
                            <i class="bi bi-chat-left-text-fill text-warning fs-5 me-2"></i>
                            <h6 class="text-warning fw-bold mb-0">Arahan Awal Tim Mutu:</h6>
                        </div>
                        <div class="text-dark ps-4" style="line-height: 1.6; word-break: break-word;">
                            {!! nl2br(e(trim($pdsa->catatan_mutu))) !!}
                        </div>
                    </div>
                @endif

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
                                    class="form-control"
                                    required>{{ old($field, $pdsa->$field) }}</textarea>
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
                                    class="form-control"
                                    required>{{ old($field, $pdsa->$field) }}</textarea>
                            </div>
                        @endforeach

                        @include('menu.IndikatorMutu.pdsa.partials._pdf_upload')
                    </div>

                    {{-- FOOTER / TOMBOL AKSI --}}
                    <div class="card-footer d-flex justify-content-end gap-2 bg-transparent border-top">
                        <a href="{{ route('pdsa.index') }}" class="btn btn-light-secondary">
                            <i class="bi bi-arrow-left"></i> Kembali
                        </a>
                        @if(!empty($isMutu) || Auth::user()->isKomiteMutu())
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-1"></i> Simpan
                            </button>
                        @else
                            @if (in_array((string) ($pdsa->status_pdsa ?? ''), ['assigned', 'proses', 'revised'], true))
                                <button type="submit" name="action_type" value="draft" class="btn btn-amber" formnovalidate title="Simpan sebagai draf untuk dilanjutkan nanti">
                                    <i class="bi bi-save me-1"></i> Simpan Draf
                                </button>
                                <button type="submit" name="action_type" value="submit" class="btn btn-primary" title="Kirim formulir PDSA">
                                    <i class="bi bi-send me-1"></i> Kirim PDSA
                                </button>
                            @else
                                <button type="submit" name="action_type" value="submit" class="btn btn-primary" title="Simpan perubahan (status tetap Menunggu Review Tim Mutu)">
                                    <i class="bi bi-save me-1"></i> Simpan Perubahan
                                </button>
                            @endif
                        @endif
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
