@extends('layouts.app')

@section('title', 'Buat Laporan IKP')
@section('subtitle', 'Formulir Pelaporan Insiden Keselamatan Pasien (IKP)')

@section('content')
    <section class="section">
        <form action="{{ route('ikp.store') }}" method="POST" id="ikpForm" novalidate>
            @csrf
            @include('menu.Ikp.partials._form')
        </form>
    </section>
@endsection

@push('js')
    @include('menu.Ikp.partials._form_js')
@endpush
