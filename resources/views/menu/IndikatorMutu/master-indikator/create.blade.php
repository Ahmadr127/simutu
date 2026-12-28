@extends('layouts.app')

@section('title', 'Tambah Indikator Mutu')
@section('subtitle', 'Daftarkan indikator mutu baru beserta kategori, target, dan profil indikator')

@section('content')
    <section id="basic-vertical-layouts">
        <form action="{{ route('master-indikator.store') }}" method="POST">
            @csrf
            @include('menu.IndikatorMutu.master-indikator._form_unified')
        </form>
    </section>
@endsection
