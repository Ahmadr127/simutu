@extends('layouts.app')

@section('title', $title)
@section('subtitle', $subtitle)

@section('content')
<div class="mb-3">
    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Ringkasan 4 Pilar
    </a>
</div>

<div class="card border-0 shadow-sm" style="border-radius: 12px;">
    <div class="card-body py-5 text-center">
        <div class="mb-3">
            <i class="bi bi-bar-chart-steps text-muted" style="font-size: 2.5rem;"></i>
        </div>
        <h5 class="fw-bold mb-2" style="color: #25396f;">{{ $moduleName }}</h5>
        <p class="text-muted mb-0 mx-auto" style="max-width: 480px; font-size: 0.9rem;">
            Halaman detail dashboard untuk modul <strong>{{ $moduleName }}</strong> sedang dalam tahap persiapan dan akan menampilkan data secara otomatis setelah modul input datanya tersedia.
        </p>
    </div>
</div>
@endsection
