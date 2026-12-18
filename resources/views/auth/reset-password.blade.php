<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Buat Kata Sandi Baru · {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/dinea-favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="admin-app admin-login-page">
    <main class="admin-login-card">
        <div class="admin-login-brand">
            <img src="{{ asset('images/dinea-login-logo.webp') }}?v=2" alt="DINEA">
        </div>
        <p class="admin-eyebrow">PEMULIHAN AKUN</p>
        <h1>Buat Kata Sandi Baru</h1>
        <p class="admin-login-sub">Silakan masukkan kata sandi baru minimal 8 karakter untuk akun Anda.</p>

        @if ($errors->any())
            <div class="admin-alert is-error" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="post" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <label>
                Alamat Email
                <input type="email" name="email" value="{{ old('email', $email) }}" autocomplete="username" required>
            </label>

            <label>
                Kata Sandi Baru
                <input type="password" name="password" minlength="8" autocomplete="new-password" required autofocus placeholder="Minimal 8 karakter">
            </label>

            <label>
                Konfirmasi Kata Sandi Baru
                <input type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required placeholder="Ulangi kata sandi baru">
            </label>

            <button class="admin-button admin-primary admin-full-button" type="submit" style="margin-top:12px;">
                Simpan Kata Sandi Baru
            </button>
        </form>
    </main>
</body>
</html>
