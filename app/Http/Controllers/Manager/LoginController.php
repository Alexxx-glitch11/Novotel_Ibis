<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->hasAnyRole(['manager', 'admin'])) {
            return redirect()->route('manager.dashboard');
        }

        return view('auth.portal-login', [
            'portal' => 'manager',
            'title' => __('portal.login_manager_title'),
            'subtitle' => __('portal.login_manager_subtitle'),
            'action' => route('manager.login.store'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $credentials['is_active'] = true;

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => __('portal.invalid_login')])->onlyInput('email');
        }

        $request->session()->regenerate();
        if (! $request->user()->hasAnyRole(['manager', 'admin'])) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors(['email' => __('portal.role_access_denied', ['role' => __('portal.manager_role')])])->onlyInput('email');
        }

        return redirect()->intended(route('manager.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('manager.login');
    }
}
