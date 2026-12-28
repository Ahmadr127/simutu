<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIMMUTU RS Azra - @yield('title')</title>

    {{-- Font & ikon lokal (self-hosted di public/vendor untuk kesiapan offline/intranet RS) --}}
    <link rel="stylesheet" href="{{ asset('vendor/fonts/nunito/nunito.css') }}?v=1.0">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}?v=1.11.3">
    <link rel="icon" href="{{ asset('favicon_azra.png') }}" type="image/png">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/css/bootstrap.css', 'resources/css/components/header.css', 'resources/css/components/tables.css', 'resources/js/app.js'])
    @else
        <style>
            /*! tailwindcss v4.0.7 | MIT License | https://tailwindcss.com */
        </style>
    @endif

    {{-- Bootstrap 5.3.3 JS lokal dimuat dengan defer --}}
    <script defer src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}?v=5.3.3"></script>

    {{-- CSS tambahan per halaman --}}
    @stack('css')
</head>

@php
    $isTvModeInitial = request()->routeIs('dashboard')
        && request()->query('mode') === 'tv'
        && auth()->check()
        && auth()->user()->hasPermission('cap_dashboard_overview');
@endphp
<body style="zoom: 90%;" class="{{ $isTvModeInitial ? 'tv-mode' : '' }}" data-tv-url-mode="{{ $isTvModeInitial ? '1' : '0' }}">
    <div id="app">

        {{-- Sidebar --}}
        @include('layouts.includes.sidebar')

        <div id="main">

            {{-- Header (Navbar Atas) --}}
            @include('layouts.includes.header')

            {{-- Konten --}}
            <div class="page-content">
                <section class="section">
                    {{-- Global Alerts --}}
                    @include('layouts.includes.alerts')

                    {{-- Konten Utama Halaman --}}
                    @yield('content')
                </section>
            </div>

            {{-- Footer --}}
            {{-- @include('layouts.includes.footer') --}}

        </div>
    </div>

    {{-- JS tambahan per halaman --}}
    @stack('js')
</body>

</html>
