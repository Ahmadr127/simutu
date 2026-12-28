{{-- Shared Running Chrome untuk PDF Non-Indikator Mutu (DomPDF 3.x):
     - Halaman 2+ otomatis menampilkan LOGO RS Azra saja di atas kertas (tanpa kop penuh)
     - Halaman 1 (dan halaman awal lampiran berkop penuh) membungkus kopnya dengan .pdf-first-header-cover
       agar menutupi running logo tanpa tumpang tindih
     - Setiap halaman menampilkan penomoran halaman ("Halaman 1", "Halaman 2", ...) --}}
@php
    $chromeLogoTop = $chromeLogoTop ?? '-13mm';
    $chromeCoverPull = $chromeCoverPull ?? '-15mm';
    $chromeFooterBottom = $chromeFooterBottom ?? '-11mm';
    $chromeRenderFooter = !empty($footerLeft ?? '');
@endphp

<style>
    body {
        margin: 0;
        padding: 0;
    }
    .pdf-running-logo {
        position: fixed;
        top: {{ $chromeLogoTop }};
        left: 0;
        right: 0;
        height: 10mm;
        z-index: -1;
    }
    .pdf-running-logo img {
        height: 24px;
        width: auto;
    }
    .pdf-first-header-cover {
        position: relative;
        top: {{ $chromeCoverPull }};
        margin-bottom: {{ $chromeCoverPull }};
        z-index: 5;
        background-color: #ffffff;
        padding-top: 2mm;
        margin-left: -2mm;
        margin-right: -2mm;
        padding-left: 2mm;
        padding-right: 2mm;
    }
    .pdf-page-num::after {
        content: "Halaman " counter(page);
        font-weight: bold;
        color: #334155;
    }
    .pdf-running-footer {
        position: fixed;
        bottom: {{ $chromeFooterBottom }};
        left: 0;
        right: 0;
        height: 8mm;
        border-top: 0.6px solid #cbd5e1;
        padding-top: 3px;
        font-size: 7.4pt;
        color: #64748b;
        z-index: 3;
    }
    .pdf-running-footer table {
        width: 100%;
        border-collapse: collapse;
    }
    .pdf-running-footer td {
        vertical-align: middle;
        padding: 0;
        border: 0;
    }
</style>

@if (!empty($logoBase64))
    <div class="pdf-running-logo">
        <img src="{{ $logoBase64 }}" alt="RS Azra">
    </div>
@endif

@if ($chromeRenderFooter)
    <div class="pdf-running-footer">
        <table>
            <tr>
                <td style="text-align: left;">{!! $footerLeft !!}</td>
                <td style="text-align: right; white-space: nowrap;">
                    @if (!empty($footerRight ?? ''))
                        {!! $footerRight !!} &nbsp;&middot;&nbsp;
                    @endif
                    <span class="pdf-page-num"></span>
                </td>
            </tr>
        </table>
    </div>
@endif
