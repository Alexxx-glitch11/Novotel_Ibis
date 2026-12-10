<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('portal.login_admin_title') }} · RRMS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="admin-app admin-login-page">
    <main class="admin-login-card">
        <div class="admin-login-brand"><img src="{{ asset('images/NovoLogo.png') }}" alt="Novotel"><img src="{{ asset('images/IbisLogo.png') }}" alt="ibis"></div>
        <p class="admin-eyebrow">RESERVATION MANAGEMENT</p>
        <h1>{{ __('portal.login_admin_title') }}</h1>
        <p class="admin-login-sub">{{ __('portal.login_admin_subtitle') }}</p>
        @if ($errors->any())<div class="admin-alert is-error" role="alert">{{ $errors->first() }}</div>@endif
        <form method="post" action="{{ route('admin.login.store') }}">
            @csrf
            <label>{{ __('portal.login_email') }}<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></label>
            <label>{{ __('portal.login_password') }}<input type="password" name="password" autocomplete="current-password" required></label>
            <label class="admin-checkbox"><input type="checkbox" name="remember" value="1"> {{ __('portal.login_remember') }}</label>
            <button class="admin-button admin-primary admin-full-button">{{ __('portal.login_submit') }}</button>
        </form>
    </main>
</body>
</html>
