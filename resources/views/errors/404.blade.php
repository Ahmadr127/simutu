<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 — Halaman Tidak Ditemukan | SIMUTU RS Azra</title>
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
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                <line x1="8" y1="11" x2="14" y2="11"></line>
            </svg>
        </div>
        <div class="err-code-num">Error 404</div>
        <h1>Halaman Tidak Ditemukan</h1>
        <p>{{ $message ?? 'Data atau alamat halaman yang Anda cari tidak ditemukan, sudah dipindahkan, atau sudah dihapus.' }}</p>
        <div class="err-actions">
            <button type="button" class="btn btn-secondary" onclick="window.history.back()">Kembali</button>
            <a href="/" class="btn btn-primary">Ke Beranda</a>
        </div>
    </main>
</body>
</html>
