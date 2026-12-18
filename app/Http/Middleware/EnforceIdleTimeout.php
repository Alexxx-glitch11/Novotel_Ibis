<?php

namespace App\Http\Middleware;

use App\Services\ReservationSettings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logout otomatis apabila pengguna tidak beraktivitas selama 15–30 menit (default 20 menit).
 * Request polling latar belakang (live-status / X-Live-Refresh) tidak memperpanjang waktu aktif.
 */
class EnforceIdleTimeout
{
    private const GUARDS = ['admin', 'manager', 'finance', 'cashier', 'web'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession()) {
            return $next($request);
        }

        $idleMinutes = app(ReservationSettings::class)->idleTimeoutMinutes();
        $timeoutSeconds = $idleMinutes * 60;
        $now = now()->timestamp;

        $isBackgroundPoll = $request->is('*/live-status')
            || $request->routeIs('*.live-status')
            || $request->header('X-Live-Refresh') === '1';

        $targetGuard = match (true) {
            $request->is('admin', 'admin/*') => 'admin',
            $request->is('manager', 'manager/*') => 'manager',
            $request->is('finance', 'finance/*') => 'finance',
            $request->is('cashier', 'cashier/*') => 'cashier',
            default => null,
        };

        $expiredTargetGuard = false;

        foreach (self::GUARDS as $guard) {
            if (! Auth::guard($guard)->check()) {
                continue;
            }

            $key = "last_activity_at.{$guard}";
            $last = (int) $request->session()->get($key, 0);

            if ($last > 0 && ($now - $last) >= $timeoutSeconds) {
                Auth::guard($guard)->logout();
                $request->session()->forget($key);
                if ($guard === $targetGuard || ($targetGuard === null && $guard === 'web')) {
                    $expiredTargetGuard = true;
                }
                continue;
            }

            if ($last === 0 && ($guard === $targetGuard || ($targetGuard === null && $guard === 'web'))) {
                $request->session()->put($key, $now);
            } elseif (! $isBackgroundPoll && $guard === $targetGuard) {
                $request->session()->put($key, $now);
            } elseif (! $isBackgroundPoll && $targetGuard === null && $guard === 'web') {
                $request->session()->put($key, $now);
            }
        }

        if ($expiredTargetGuard) {
            if ($request->expectsJson() || $isBackgroundPoll) {
                return response()->json([
                    'message' => "Sesi berakhir otomatis karena tidak ada aktivitas selama {$idleMinutes} menit.",
                    'idle_expired' => true,
                    'login_url' => route('login', ['idle' => 1]),
                ], 401);
            }

            return redirect()
                ->guest(route('login', ['idle' => 1]))
                ->with('idle_logout', "Sesi Anda berakhir otomatis karena tidak ada aktivitas selama {$idleMinutes} menit. Silakan masuk kembali.");
        }

        return $next($request);
    }
}
