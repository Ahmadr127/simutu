<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 — Akses Ditolak | SIMUTU RS Azra</title>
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
            max-width: 500px;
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
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .err-code-num {
            font-size: 0.85rem;
            font-weight: 800;
            color: #dc2626;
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
            margin: 0 0 24px;
            font-size: 0.94rem;
            line-height: 1.6;
            color: #475569;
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
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
            </svg>
        </div>
        <div class="err-code-num">Error 403</div>
        <h1>Akses Ditolak</h1>
        <p>{{ $message ?? 'Anda tidak memiliki izin untuk mengakses halaman atau melakukan tindakan ini. Hubungi Tim Mutu atau Tim IT jika Anda merasa seharusnya memiliki akses.' }}</p>
        <div class="err-actions">
            <button type="button" class="btn btn-secondary" onclick="window.history.back()">Kembali</button>
            <a href="/" class="btn btn-primary">Ke Beranda</a>
        </div>
    </main>
</body>
</html>
