<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Pengelolaan profil mandiri & ubah kata sandi untuk seluruh role portal
 * (Admin, Manager, Finance, Kasir).
 */
class PortalProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $portal = $this->resolvePortal($request);
        /** @var User $user */
        $user = $request->user() ?? Auth::guard($portal)->user();
        $user->loadMissing(['outlet', 'outlets', 'roles']);

        return view("{$portal}.profile", [
            'user' => $user,
            'portal' => $portal,
            'updateProfileRoute' => route("{$portal}.profile.update"),
            'updatePasswordRoute' => route("{$portal}.profile.password"),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $portal = $this->resolvePortal($request);
        /** @var User $user */
        $user = $request->user() ?? Auth::guard($portal)->user();

        if ($request->has('email')) {
            $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:100',
                Rule::unique('users', 'email')->ignore($user->users_id, 'users_id'),
            ],
            'phone_number' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+().\\-\\s]{6,20}$/'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
        ], [
            'phone_number.regex' => 'Format nomor telepon tidak valid.',
        ]);

        $oldValues = [
            'name' => $user->name,
            'email' => $user->email,
            'phone_number' => $user->phone_number,
            'avatar_path' => $user->avatar_path,
        ];

        $oldAvatarPath = $user->avatar_path;
        $avatarPath = $oldAvatarPath;
        $shouldDeleteOldAvatar = false;

        if ($request->boolean('remove_avatar') && $oldAvatarPath) {
            $avatarPath = null;
            $shouldDeleteOldAvatar = true;
        }
        if ($request->hasFile('avatar')) {
            $stored = $request->file('avatar')->store('avatars', 'public');
            if ($stored) {
                $avatarPath = $stored;
                $shouldDeleteOldAvatar = (bool) $oldAvatarPath;
            }
        }

        $user->update([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'phone_number' => isset($validated['phone_number']) && trim($validated['phone_number']) !== ''
                ? trim($validated['phone_number'])
                : null,
            'avatar_path' => $avatarPath,
        ]);

        if ($shouldDeleteOldAvatar && $oldAvatarPath && $oldAvatarPath !== $avatarPath) {
            Storage::disk('public')->delete($oldAvatarPath);
        }

        AuditLog::create([
            'users_id' => $user->users_id,
            'action' => 'profile_updated',
            'entity_type' => 'user',
            'entity_id' => $user->users_id,
            'old_values' => $oldValues,
            'new_values' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone_number' => $user->phone_number,
                'avatar_path' => $user->avatar_path,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()
            ->route("{$portal}.profile.edit")
            ->with('success', 'Profil akun berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $portal = $this->resolvePortal($request);
        $activeGuard = Auth::guard($portal)->check() ? $portal : 'admin';
        /** @var User $user */
        $user = $request->user() ?? Auth::guard($activeGuard)->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        if (! Hash::check($validated['current_password'], (string) $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Kata sandi saat ini tidak sesuai.',
            ]);
        }

        $user->forceFill([
            'password' => $validated['password'],
            'remember_token' => Str::random(60),
        ])->save();

        // Segarkan autentikasi sesi aktif tanpa memutus token CSRF di tab lain.
        $csrfToken = $request->session()->token();
        Auth::guard($activeGuard)->login($user);
        $request->session()->put('_token', $csrfToken);
        $request->session()->put("last_activity_at.{$activeGuard}", now()->timestamp);

        AuditLog::create([
            'users_id' => $user->users_id,
            'action' => 'password_changed',
            'entity_type' => 'user',
            'entity_id' => $user->users_id,
            'old_values' => null,
            'new_values' => ['password_updated' => true],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()
            ->route("{$portal}.profile.edit")
            ->with('success', 'Kata sandi berhasil diperbarui.');
    }

    private function resolvePortal(Request $request): string
    {
        return match (true) {
            $request->is('admin', 'admin/*') => 'admin',
            $request->is('manager', 'manager/*') => 'manager',
            $request->is('finance', 'finance/*') => 'finance',
            $request->is('cashier', 'cashier/*') => 'cashier',
            default => 'web',
        };
    }
}
