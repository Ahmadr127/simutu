<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk - SIMMUTU RS AZRA</title>
    <link rel="stylesheet" href="{{ asset('vendor/fonts/nunito/nunito.css') }}?v=1.0">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}?v=1.11.3">
    <link rel="icon" href="{{ asset('favicon_azra.png') }}" type="image/png">
    <link rel="stylesheet" href="{{ Vite::asset('resources/css/app.css') }}">
    <style>
        body {
            font-family: 'Nunito', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .input-icon {
            font-size: 1.05rem;
            line-height: 1;
        }
        .login-btn i {
            font-size: 1.05rem;
            line-height: 1;
            margin-right: 0.4rem;
            vertical-align: -0.1em;
        }
        .login-alert-inline {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 14px;
            margin-bottom: 18px;
            border-radius: 10px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            font-size: 0.88rem;
            line-height: 1.45;
            font-weight: 600;
        }
        .login-alert-inline i {
            font-size: 1.1rem;
            color: #dc2626;
            flex-shrink: 0;
            margin-top: 1px;
        }
    </style>
</head>

<body>
    {{-- Notifikasi Toast Global SIMMUTU --}}
    @include('layouts.includes.alerts')

    <div class="login-container">
        <div class="auth-left">
            <form method="POST" action="{{ route('login.process') }}">
                @csrf

                @php
                    $loginErrorMessage = session('error') ?: ($errors->any() ? $errors->first() : null);
                @endphp
                @if ($loginErrorMessage)
                    <div class="login-alert-inline" role="alert">
                        <i class="bi bi-exclamation-circle-fill"></i>
                        <span>{{ $loginErrorMessage }}</span>
                    </div>
                @endif

                <div class="input-group">
                    <label for="username">Nama Pengguna</label>
                    <div class="input-icon-wrapper">
                        <input type="text" name="username" id="username" required autofocus
                            placeholder="Masukkan nama pengguna" value="{{ old('username') }}">
                        <i class="bi bi-person input-icon"></i>
                    </div>
                </div>

                <div class="input-group">
                    <label for="password">Kata Sandi</label>
                    <div class="input-icon-wrapper">
                        <input type="password" name="password" id="password" required
                            placeholder="Masukkan kata sandi">
                        <i class="bi bi-lock input-icon toggle-password"></i>
                    </div>
                </div>

                <button type="submit" class="login-btn">
                    <i class="bi bi-box-arrow-in-right"></i>
                    Masuk
                </button>
            </form>
        </div>

        <div class="auth-right">
            <div class="hospital-logo">
                <img src="{{ asset('assets/logo/logo-azra.png') }}" alt="Logo RS Azra">
            </div>
            <h1 class="login-title">SISTEM INFORMASI MANAJEMEN MUTU</h1>
            <p class="login-subtitle">Masuk ke sistem manajemen mutu rumah sakit</p>
        </div>
    </div>

    <script>
        // Toggle password visibility
        document.querySelector('.toggle-password').addEventListener('click', function() {
            const input = this.parentElement.querySelector('input');
            if (input.type === 'password') {
                input.type = 'text';
                this.classList.remove('bi-lock');
                this.classList.add('bi-unlock');
            } else {
                input.type = 'password';
                this.classList.remove('bi-unlock');
                this.classList.add('bi-lock');
            }
        });
    </script>
</body>

</html>
