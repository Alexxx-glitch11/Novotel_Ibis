<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortalRole
{
    public function handle(Request $request, Closure $next, string $guard, string $roles): Response
    {
        $allowedRoles = array_filter(explode('|', $roles));
        $activeGuardName = $guard;
        $authGuard = Auth::guard($guard);

        if (! $authGuard->check()) {
            // Allow already-authenticated Admin to enter portals that permit 'admin' role
            if (in_array('admin', $allowedRoles, true) && Auth::guard('admin')->check()) {
                $activeGuardName = 'admin';
                $authGuard = Auth::guard('admin');
            } else {
                return redirect()->guest(route('login'));
            }
        }

        Auth::shouldUse($activeGuardName);
        $user = $authGuard->user();

        if (! $user || ! $user->is_active) {
            $authGuard->logout();
            $request->session()->forget("last_activity_at.{$activeGuardName}");

            return redirect()->guest(route('login'))->withErrors(['email' => 'Akun Anda sedang dinonaktifkan.']);
        }

        abort_unless($user->hasAnyRole($allowedRoles), 403);
        if (! $user->hasRole('admin') && ! app(\App\Services\OutletAccess::class)->outletIds($user)) {
            $landingRoutes = [
                'finance.dashboard', 'finance.live-status', 'finance.logout', 'finance.profile.*',
                'manager.dashboard', 'manager.live-status', 'manager.logout', 'manager.profile.*',
                'cashier.dashboard', 'cashier.live-status', 'cashier.logout', 'cashier.profile.*',
            ];
            abort_unless($request->routeIs(...$landingRoutes), 403, 'Akun portal belum ditetapkan ke outlet.');
        }

        return $next($request);
    }
}
