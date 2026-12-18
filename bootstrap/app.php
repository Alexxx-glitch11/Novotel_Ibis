<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [
            \App\Http\Middleware\EnforceIdleTimeout::class,
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\AutoTranslate::class,
        ]);
        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'portal' => \App\Http\Middleware\EnsurePortalRole::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        //
    })

    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, \Illuminate\Http\Request $request) {
            if ($e->getStatusCode() === 419) {
                // Form usang (token CSRF tidak cocok), mis. halaman dibiarkan terbuka lama.
                if ($request->routeIs('login.store')) {
                    return redirect()
                        ->route('login')
                        ->withInput($request->only('email'))
                        ->withErrors(['email' => 'Halaman login sudah kedaluwarsa. Silakan coba masuk sekali lagi.']);
                }

                return redirect()
                    ->back(fallback: route('login'))
                    ->withErrors(['session' => 'Halaman sudah kedaluwarsa dan telah dimuat ulang. Silakan ulangi tindakan Anda.']);
            }

            if ($e->getStatusCode() === 405 && ! $request->expectsJson() && $request->isMethod('GET')) {
                // Jika browser (mis. tombol Back / ganti mode Desktop-Mobile di HP) membuka URL POST lewat GET,
                // arahkan balik dengan aman tanpa mengeksekusi aksi apa pun.
                $path = ltrim($request->path(), '/');
                if (str_contains($path, 'logout')) {
                    return redirect()->route('login');
                }
                if (str_starts_with($path, 'cashier/')) {
                    return redirect()->route('cashier.dashboard');
                }
                if (str_starts_with($path, 'admin/')) {
                    return redirect()->route('admin.dashboard');
                }
                if (str_starts_with($path, 'manager/')) {
                    return redirect()->route('manager.dashboard');
                }
                if (str_starts_with($path, 'finance/')) {
                    return redirect()->route('finance.dashboard');
                }
                if (str_starts_with($path, 'reservasi-saya/')) {
                    return redirect()->route('guest.reservations');
                }

                return redirect()->route('home');
            }
        });
    })->create();
