<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/dinea-favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="admin-app admin-login-page">
    <main class="admin-login-card">
        <div class="admin-login-brand">
            <img src="{{ asset('images/dinea-login-logo.webp') }}?v=2" alt="DINEA">
        </div>
        <p class="admin-eyebrow">RESERVATION MANAGEMENT</p>
        <h1>{{ $title }}</h1>
        <p class="admin-login-sub">{{ $subtitle }}</p>

        @if (session('reset_success'))
            <div class="admin-alert is-success" role="status">{{ session('reset_success') }}</div>
        @endif

        @if (session('idle_logout') || request()->boolean('idle'))
            <div class="admin-alert" style="background:#fff7ed;border:1px solid #fed7aa;color:#9a3412;margin-bottom:14px;padding:10px 14px;border-radius:10px;font-size:13px;" role="status">
                {{ session('idle_logout') ?: ('Sesi Anda berakhir otomatis karena tidak ada aktivitas selama ' . app(\App\Services\ReservationSettings::class)->idleTimeoutMinutes() . ' menit. Silakan masuk kembali.') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="admin-alert is-error" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="post" action="{{ $action }}">
            @csrf
            <label>
                {{ __('portal.login_email') }}
                <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
            </label>

            <label>
                {{ __('portal.login_password') }}
                <div class="admin-password-wrap">
                    <input type="password" name="password" id="portal-password" autocomplete="current-password" required>
                    <button type="button" class="admin-password-toggle" data-password-toggle aria-label="{{ __('portal.show_password') }}" aria-pressed="false" title="{{ __('portal.toggle_password') }}">
                        <svg data-eye-open xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <svg data-eye-closed xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none" aria-hidden="true">
                            <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/>
                            <path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/>
                            <path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/>
                            <path d="m2 2 20 20"/>
                        </svg>
                    </button>
                </div>
            </label>

            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                <label class="admin-checkbox" style="margin:0;">
                    <input type="checkbox" name="remember" value="1"> {{ __('portal.login_remember') }}
                </label>
                <a href="{{ route('password.request') }}" style="font-size:12.5px;font-weight:600;color:#1f1d5c;text-decoration:none;">Lupa kata sandi?</a>
            </div>

            <button class="admin-button admin-primary admin-full-button" type="submit">{{ __('portal.login_submit') }}</button>
        </form>

        <div class="admin-login-divider"><span>{{ __('portal.login_or') }}</span></div>

        <a href="{{ route('auth.google.redirect') }}" class="admin-button admin-google-button">
            <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z"/>
                <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"/>
                <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"/>
            </svg>
            {{ __('portal.login_google') }}
        </a>
    </main>

    <script>
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                window.location.reload();
            }
        });

        document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
            button.addEventListener('click', function () {
                var input = button.parentElement.querySelector('input');
                var isHidden = input.type === 'password';
                input.type = isHidden ? 'text' : 'password';
                button.setAttribute('aria-pressed', String(isHidden));
                button.setAttribute('aria-label', isHidden ? @json(__('portal.hide_password')) : @json(__('portal.show_password')));
                button.querySelector('[data-eye-open]').style.display = isHidden ? 'none' : '';
                button.querySelector('[data-eye-closed]').style.display = isHidden ? '' : 'none';
            });
        });
    </script>
</body>
</html>
