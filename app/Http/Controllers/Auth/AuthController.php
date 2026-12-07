<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\EmailVerificationCode;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const EMAIL_CODE_CACHE_PREFIX = 'email-verification-code:';

    private const EMAIL_SEND_LIMIT_PREFIX = 'email-verification-send:';

    private const EMAIL_ATTEMPT_LIMIT_PREFIX = 'email-verification-attempt:';

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);
        $throttleKey = Str::transliterate(
            Str::lower(trim($validated['username'])).'|'.$request->ip()
        );

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            event(new Lockout($request));

            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'username' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        if (! Auth::attempt([
            'username' => Str::lower(trim($validated['username'])),
            'password' => $validated['password'],
        ], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'username' => 'Username atau password yang Anda masukkan salah.',
            ]);
        }

        if (Auth::user()->status !== 'active') {
            Auth::logout();

            throw ValidationException::withMessages([
                'username' => 'Akun Anda sedang tidak aktif. Silakan hubungi administrator.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function showChangePassword(): View
    {
        return view('auth.change-password');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'password' => [
                'required',
                'string',
                PasswordRule::defaults(),
                'confirmed',
            ],
        ]);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $user->update([
            'password' => $validated['password'],
            'must_change_password' => false,
        ]);

        return redirect()->route('dashboard');
    }

    public function showEmailSetup(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        if ($user->email && $user->email_verified_at) {
            return redirect()->route('dashboard');
        }

        return view('auth.email-verification', [
            'user' => $user,
        ]);
    }

    public function storeEmail(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $validated = $request->validate([
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Alamat email sudah digunakan.',
        ]);

        $email = mb_strtolower(trim($validated['email']));

        if ($user->email && $user->email_verified_at && $user->email === $email) {
            return redirect()->route('dashboard');
        }

        if ($user->email !== $email) {
            $user->email = $email;
            $user->email_verified_at = null;
            $user->save();
        }

        $this->sendEmailVerificationCode($user);

        return redirect()
            ->route('email.setup')
            ->with('success', 'Kode verifikasi telah dikirim ke alamat email Anda.');
    }

    public function verifyEmail(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Kode OTP wajib diisi.',
            'code.digits' => 'Kode OTP harus terdiri dari 6 angka.',
        ]);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        if ($user->email && $user->email_verified_at) {
            return redirect()->route('dashboard');
        }

        $attemptLimitKey = self::EMAIL_ATTEMPT_LIMIT_PREFIX.$user->id;

        if (RateLimiter::tooManyAttempts($attemptLimitKey, 5)) {
            throw ValidationException::withMessages([
                'code' => 'Terlalu banyak percobaan. Silakan minta kode OTP baru.',
            ]);
        }

        $verification = Cache::get(self::EMAIL_CODE_CACHE_PREFIX.$user->id);

        if (
            ! is_array($verification)
            || ! isset($verification['email'], $verification['hash'])
            || ! is_string($verification['email'])
            || ! is_string($verification['hash'])
            || ! hash_equals($user->email ?? '', $verification['email'])
        ) {
            throw ValidationException::withMessages([
                'code' => 'Kode OTP tidak tersedia atau sudah kedaluwarsa. Minta kode baru.',
            ]);
        }

        if (! Hash::check($validated['code'], $verification['hash'])) {
            RateLimiter::hit($attemptLimitKey, 600);

            throw ValidationException::withMessages([
                'code' => 'Kode OTP salah.',
            ]);
        }

        $user->forceFill([
            'email_verified_at' => now(),
        ])->save();

        Cache::forget(self::EMAIL_CODE_CACHE_PREFIX.$user->id);
        RateLimiter::clear($attemptLimitKey);

        return redirect()
            ->route('dashboard')
            ->with('success', 'Alamat email berhasil diverifikasi.');
    }

    public function resendEmailVerification(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        if ($user->email && $user->email_verified_at) {
            return redirect()->route('dashboard');
        }

        if (! $user->email) {
            return redirect()
                ->route('email.setup')
                ->withErrors([
                    'email' => 'Isi alamat email terlebih dahulu.',
                ]);
        }

        $this->sendEmailVerificationCode($user);

        return redirect()
            ->route('email.setup')
            ->with('success', 'Kode verifikasi baru telah dikirim.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function sendEmailVerificationCode(User $user): void
    {
        $sendLimitKey = self::EMAIL_SEND_LIMIT_PREFIX.$user->id;

        if (RateLimiter::tooManyAttempts($sendLimitKey, 1)) {
            $seconds = RateLimiter::availableIn($sendLimitKey);

            throw ValidationException::withMessages([
                'email' => "Tunggu {$seconds} detik sebelum meminta kode baru.",
            ]);
        }

        $code = (string) random_int(100000, 999999);

        Cache::put(
            self::EMAIL_CODE_CACHE_PREFIX.$user->id,
            [
                'email' => $user->email,
                'hash' => Hash::make($code),
            ],
            now()->addMinutes(10),
        );

        Mail::to($user->email)->send(new EmailVerificationCode($code));

        RateLimiter::hit($sendLimitKey, 60);
        RateLimiter::clear(self::EMAIL_ATTEMPT_LIMIT_PREFIX.$user->id);
    }
}
