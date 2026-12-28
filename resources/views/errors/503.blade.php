<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>503 — Layanan Sementara Tidak Tersedia | SIMUTU RS Azra</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Nunito', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(160deg, #f2f7ff 0%, #eef6f6 100%);
            color: #1e293b;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .err-card {
            width: 100%;
            max-width: 520px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            padding: 36px 32px;
            text-align: center;
            box-shadow: 0 18px 40px -16px rgba(15, 23, 42, 0.14);
        }
        .err-brand {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.78rem;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #007774;
            background: #e6f4f3;
            border: 1px solid #b8e2df;
            border-radius: 999px;
            padding: 5px 14px;
            margin-bottom: 22px;
        }
        .err-icon {
            width: 68px;
            height: 68px;
            margin: 0 auto 16px;
            border-radius: 18px;
            background: #e6f4f3;
            color: #007774;
            border: 1px solid #b8e2df;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .err-code-num {
            font-size: 0.85rem;
            font-weight: 800;
            color: #007774;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin-bottom: 6px;
        }
        h1 {
            margin: 0 0 10px;
            font-size: 1.5rem;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.25;
        }
        p {
            margin: 0 0 20px;
            font-size: 0.94rem;
            line-height: 1.6;
            color: #475569;
        }
        .err-ref {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin: 0 auto 24px;
            padding: 8px 14px;
            border-radius: 10px;
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            font-size: 0.82rem;
            color: #334155;
        }
        .err-ref code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-weight: 800;
            color: #0f766e;
            user-select: all;
        }
        .err-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 10px 18px;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }
        .btn-primary {
            background: #007774;
            color: #ffffff;
        }
        .btn-primary:hover { background: #005f5d; }
        .btn-secondary {
            background: #f8fafc;
            color: #334155;
            border-color: #cbd5e1;
        }
        .btn-secondary:hover { background: #f1f5f9; }
    </style>
</head>
<body>
    <main class="err-card" role="main">
        <div class="err-brand">SIMUTU RS Azra</div>
        <div class="err-icon" aria-hidden="true">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
            </svg>
        </div>
        <div class="err-code-num">Error 503</div>
        <h1>Layanan Sementara Tidak Tersedia</h1>
        <p>{{ $message ?? 'Sistem sedang dalam pemeliharaan atau sementara belum dapat terhubung ke layanan data. Silakan tunggu beberapa saat lalu muat ulang.' }}</p>
        @if (!empty($error_code))
            <div class="err-ref">
                <span>Kode Referensi:</span>
                <code>{{ $error_code }}</code>
            </div>
        @endif
        <div class="err-actions">
            <button type="button" class="btn btn-primary" onclick="window.location.reload()">Muat Ulang</button>
            <a href="/" class="btn btn-secondary">Ke Beranda</a>
        </div>
    </main>
</body>
</html>
