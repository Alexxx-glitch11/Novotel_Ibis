<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lupa Kata Sandi · {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/dinea-favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="admin-app admin-login-page">
    <main class="admin-login-card">
        <div class="admin-login-brand">
            <img src="{{ asset('images/dinea-login-logo.webp') }}?v=2" alt="DINEA">
        </div>
        <p class="admin-eyebrow">PEMULIHAN AKUN</p>
        <h1>Lupa Kata Sandi</h1>
        <p class="admin-login-sub">Masukkan alamat email akun Anda. Kami akan mengirimkan tautan untuk membuat kata sandi baru tanpa perlu kata sandi lama.</p>

        @if (session('status'))
            <div class="admin-alert is-success" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="admin-alert is-error" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="post" action="{{ route('password.email') }}">
            @csrf
            <label>
                Alamat Email
                <input type="email" name="email" value="{{ old('email', request('email')) }}" autocomplete="username" required autofocus placeholder="nama@domain.com">
            </label>

            <button class="admin-button admin-primary admin-full-button" type="submit" style="margin-top:12px;">
                Kirim Tautan Reset Kata Sandi
            </button>
        </form>

        <p style="margin-top:18px;text-align:center;font-size:13px;">
            <a href="{{ route('login') }}" style="color:#1f1d5c;font-weight:600;text-decoration:none;">← Kembali ke halaman masuk</a>
        </p>
    </main>
</body>
</html>
