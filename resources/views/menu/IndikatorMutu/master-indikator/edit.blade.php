@extends('layouts.app')

@section('title', 'Edit Indikator Mutu')
@section('subtitle', 'Perbarui identitas, kategori, target, dan profil indikator mutu')

@section('content')
    <section id="basic-vertical-layouts">
        @if (!empty($targetPeriode) && strtolower((string) ($targetPeriode->status ?? '')) !== 'aktif')
            <div class="alert alert-info border-0 shadow-sm mb-3 d-flex align-items-center gap-2" style="border-radius: 10px;">
                <i class="bi bi-calendar2-event-fill"></i>
                <span>
                    Anda sedang mengedit indikator untuk <strong>Periode {{ $targetPeriode->tahun }}</strong> (persiapan periode mendatang).
                    Perubahan tidak akan memengaruhi data periode yang sedang berjalan.
                </span>
            </div>
        @endif
        <form action="{{ route('master-indikator.update', $indikator->id) }}" method="POST">
            @csrf
            @method('PUT')
            <input type="hidden" name="target_periode_id" value="{{ old('target_periode_id', $targetPeriodeId ?? '') }}">
            @include('menu.IndikatorMutu.master-indikator._form_unified')
        </form>
    </section>
@endsection
