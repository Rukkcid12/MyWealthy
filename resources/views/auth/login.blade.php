<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk · MyWealthy</title>
    @include('layouts.assets')
</head>
<body class="mwLogin">
    <main>
        <header>@include('layouts.mark') MyWealthy</header>
        <h1>Selamat datang kembali</h1>
        <p>Masuk untuk melihat keuangan keluarga Anda.</p>
        @if ($errors->any())
            <div role="alert">{{ $errors->first() === trans('auth.failed') ? 'Email atau kata sandi tidak cocok. Coba lagi.' : $errors->first() }}</div>
        @endif
        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        <form id="loginForm" method="POST" action="{{ route('login', [], false) }}">
            @csrf
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" placeholder="nama@email.com" required>
            <label for="password">Kata sandi</label>
            <div class="relative">
                <input id="password" type="password" name="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required>
                <button type="button" id="showPassword" aria-label="Tampilkan kata sandi" aria-pressed="false"><i class="mw-icon icon-eye"></i></button>
            </div>
            <div class="options">
                <label><input name="remember" type="checkbox" @checked(old('remember'))> Ingat saya</label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request', [], false) }}">Lupa kata sandi?</a>
                @endif
            </div>
            <button type="submit">Masuk</button>
        </form>
    </main>
    <svg class="hills" viewBox="0 0 1440 320" preserveAspectRatio="none" aria-hidden="true">
        <path fill="#9ed4bc" opacity=".26" d="M0 12C320 61 310 273 780 284S1160 142 1440 84V320H0Z"/>
        <path fill="#58ac98" opacity=".35" d="M0 148C300 37 405 304 756 311S1189 161 1440 47V320H0Z"/>
        <path fill="#20796e" d="M0 102C202 96 399 330 790 320S1224 182 1440 152V320H0Z"/>
        <path fill="#114c4e" d="M0 221Q147 135 382 270T1010 267Q1300 143 1440 226V320H0Z"/>
        <g stroke="#d0ffeb" stroke-width="1" fill="none" opacity=".38">
            @for ($i=0; $i<38; $i++)
                <path d="M0 {{110+6*$i}} C230 {{116+3*$i}} 332 {{338+4*$i}} 794 {{328+4*$i}} S1210 {{189+2*$i}} 1440 {{161+7*$i}}"/>
            @endfor
        </g>
    </svg>
    @include('layouts.loading-overlay')
</body>
</html>
