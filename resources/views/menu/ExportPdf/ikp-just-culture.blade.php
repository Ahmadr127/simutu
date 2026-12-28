<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Formulir Evaluasi Just Culture — IKP #{{ $ikp->id }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 19mm 14mm 17mm 14mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 9pt;
            color: #111827;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
    </style>
</head>
<body>
    @include('menu.ExportPdf.partials._running_chrome', [
        'logoBase64' => $logoBase64 ?? null,
        'footerLeft' => 'Dokumen Rahasia Internal Tim Mutu &amp; Komite Keselamatan Pasien RS Azra',
        'footerRight' => 'Dicetak ' . now()->format('d-m-Y H:i') . ' WIB',
    ])

    @include('menu.ExportPdf.partials._just_culture_content', [
        'ikp' => $ikp,
        'logoBase64' => $logoBase64 ?? null,
        'justCultureConfig' => $justCultureConfig ?? [],
    ])
</body>
</html>
