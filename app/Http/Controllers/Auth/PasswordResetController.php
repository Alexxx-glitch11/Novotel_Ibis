<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Alur Lupa Kata Sandi via tautan email bertoken (tanpa perlu mengingat kata sandi lama).
 */
class PasswordResetController extends Controller
{
    public function requestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:100'],
        ]);

        $email = strtolower(trim($data['email']));
        $user = User::whereRaw('LOWER(email) = ?', [$email])->where('is_active', true)->first();

        if ($user) {
            $token = Password::broker()->createToken($user);
            $resetUrl = route('password.reset', ['token' => $token, 'email' => $user->email]);
            $expireMinutes = (int) config('auth.passwords.users.expire', 60);

            try {
                Mail::send('emails.auth.reset-password', [
                    'user' => $user,
                    'resetUrl' => $resetUrl,
                    'expireMinutes' => $expireMinutes,
                ], function ($m) use ($user): void {
                    $m->to($user->email)->subject('Permintaan Pengaturan Ulang Kata Sandi — Novotel & Ibis Yogyakarta International Airport');
                });
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with(
            'status',
            'Jika alamat email terdaftar dan aktif, tautan pengaturan ulang kata sandi telah dikirim ke email Anda.',
        );
    }

    public function resetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:100'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::whereRaw('LOWER(email) = ?', [$email])->where('is_active', true)->first();

        if (! $user || ! Password::broker()->tokenExists($user, $validated['token'])) {
            throw ValidationException::withMessages([
                'email' => 'Tautan reset kata sandi tidak valid atau sudah kedaluwarsa (berlaku 60 menit). Silakan minta tautan baru.',
            ]);
        }

        $user->forceFill([
            'password' => $validated['password'],
            'remember_token' => Str::random(60),
        ])->save();

        Password::broker()->deleteToken($user);

        AuditLog::create([
            'users_id' => $user->users_id,
            'action' => 'password_reset_via_email',
            'entity_type' => 'user',
            'entity_id' => $user->users_id,
            'old_values' => null,
            'new_values' => ['password_reset' => true],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()
            ->route('login')
            ->with('reset_success', 'Kata sandi berhasil diatur ulang. Silakan masuk menggunakan kata sandi baru Anda.');
    }
}
