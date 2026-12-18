<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('admin');
        if (! $guard->check()) {
            return redirect()->guest(route('login'));
        }

        Auth::shouldUse('admin');
        $user = $guard->user();
        if (! $user || ! $user->is_active) {
            $guard->logout();
            $request->session()->forget('last_activity_at.admin');

            return redirect()->guest(route('login'))->withErrors(['email' => 'Akun Anda sedang dinonaktifkan.']);
        }
        abort_unless($user->hasRole('admin'), 403);

        $routeName = (string) $request->route()?->getName();
        if (str_starts_with($routeName, 'admin.profile.')) {
            return $next($request);
        }
        $permission = match (true) {
            $routeName === 'admin.dashboard' => 'admin.dashboard.view',
            $routeName === 'admin.live-status' => 'admin.dashboard.view',
            str_starts_with($routeName, 'admin.reports.') => 'admin.dashboard.view',
            in_array($routeName, ['admin.reservations.index', 'admin.reservations.show', 'admin.reservations.export'], true) => 'admin.reservations.view',
            str_starts_with($routeName, 'admin.cancellations.') => 'admin.reservations.manage',
            $routeName === 'admin.tax-service.index' => 'admin.configuration.view',
            str_starts_with($routeName, 'admin.tax-service.') => 'admin.configuration.propose',
            $routeName === 'admin.areas.smoking' => ['admin.tables.manage', 'admin.outlets.manage'],
            $routeName === 'admin.outlets.index' => 'admin.outlets.view',
            str_starts_with($routeName, 'admin.outlets.') || str_starts_with($routeName, 'admin.areas.') => 'admin.outlets.manage',
            $routeName === 'admin.tables.index' => 'admin.tables.view',
            str_starts_with($routeName, 'admin.tables.') || str_starts_with($routeName, 'admin.floorplan.') => 'admin.tables.manage',
            $routeName === 'admin.menu.index' => 'admin.menu.view',
            str_starts_with($routeName, 'admin.menu.') => 'admin.menu.manage',
            $routeName === 'admin.users.index' => 'admin.users.view',
            str_starts_with($routeName, 'admin.users.') => 'admin.users.manage',
            $routeName === 'admin.content.index' => 'admin.content.view',
            str_starts_with($routeName, 'admin.content.') => 'admin.content.manage',
            $routeName === 'admin.configuration.index' => 'admin.configuration.view',
            str_starts_with($routeName, 'admin.configuration.') => 'admin.configuration.propose',
            in_array($routeName, ['admin.audit.index', 'admin.audit.export'], true) => 'admin.audit.view',
            default => null,
        };

        $allowed = is_array($permission)
            ? collect($permission)->contains(fn (string $p): bool => $request->user()->can($p))
            : ($permission !== null && $request->user()->can($permission));
        abort_unless($allowed, 403);

        return $next($request);
    }
}
