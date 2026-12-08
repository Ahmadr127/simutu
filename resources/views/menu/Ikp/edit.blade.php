@extends('layouts.app')

@section('title', 'Edit Laporan IKP')
@section('subtitle', $isTimMutu ? 'Perbarui laporan dan lengkapi hasil investigasi & analisa' : 'Perbarui data laporan insiden')

@section('content')
    <section class="section">
        <form action="{{ route('ikp.update', $ikp) }}" method="POST" id="ikpForm" enctype="multipart/form-data" novalidate>
            @csrf
            @method('PUT')
            @include('menu.Ikp.partials._form')
        </form>
    </section>
@endsection

@push('js')
    @include('menu.Ikp.partials._form_js')
@endpush
