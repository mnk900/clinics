<?php

namespace App\Http\Controllers;

use App\Domain\Governance\AuditLogger;
use App\Domain\Security\TotpService;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public const MAX_FAILED_ATTEMPTS = 5;
    public const LOCKOUT_MINUTES = 15;

    public function showLoginForm()
    {
        if (Auth::check()) {
            return $this->redirectAfterLogin(Auth::user());
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $email = Str::lower(trim($credentials['email']));
        $throttleKey = $email . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            AuditLogger::record('login_throttled', null, null, ['email' => $email]);

            return back()->withErrors([
                'email' => "Too many login attempts from this network. Please try again in {$seconds} seconds.",
            ])->onlyInput('email');
        }

        $user = User::where('email', $email)->first();

        // Account-level lockout protection (blocks brute force even across rotating IPs)
        if ($user && $user->isLockedOut()) {
            $remaining = max(1, (int) ceil(now()->diffInSeconds($user->locked_until) / 60));
            AuditLogger::record('login_blocked_locked', $user, null, ['email' => $email], $user->id);

            return back()->withErrors([
                'email' => "This account is temporarily locked due to repeated failed attempts. Try again in {$remaining} minute(s) or contact the Super Administrator.",
            ])->onlyInput('email');
        }

        if ($user && Hash::check($credentials['password'], $user->password)) {
            if ($user->is_active === false) {
                AuditLogger::record('login_blocked_inactive', $user, null, ['email' => $email], $user->id);

                return back()->withErrors(['email' => 'This account is inactive. Contact the Super Administrator.'])->onlyInput('email');
            }

            RateLimiter::clear($throttleKey);
            $user->forceFill([
                'failed_login_attempts' => 0,
                'locked_until' => null,
            ])->save();

            // Optional MFA / TOTP Challenge Gate
            if ($user->hasTwoFactorEnabled()) {
                $request->session()->regenerate();
                $request->session()->put([
                    '2fa_pending_user_id' => $user->id,
                    '2fa_pending_remember' => $request->boolean('remember'),
                    '2fa_pending_expires_at' => now()->addMinutes(5)->timestamp,
                ]);
                AuditLogger::record('login_2fa_challenge', $user, null, ['email' => $user->email], $user->id);

                return redirect()->route('login.two-factor');
            }

            return $this->completeLogin($request, $user, $request->boolean('remember'));
        }

        RateLimiter::hit($throttleKey, 60);

        if ($user) {
            $attempts = (int) $user->failed_login_attempts + 1;
            $updates = ['failed_login_attempts' => $attempts];
            if ($attempts >= self::MAX_FAILED_ATTEMPTS) {
                $updates['locked_until'] = now()->addMinutes(self::LOCKOUT_MINUTES);
                AuditLogger::record('account_locked', $user, null, [
                    'email' => $email,
                    'attempts' => $attempts,
                    'lockout_minutes' => self::LOCKOUT_MINUTES,
                ], $user->id);
            }
            $user->forceFill($updates)->save();
        }

        AuditLogger::record('login_failed', $user, null, ['email' => $email], $user?->id);

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    public function showTwoFactorChallenge(Request $request)
    {
        if (! $request->session()->has('2fa_pending_user_id')) {
            return redirect()->route('login');
        }

        return view('auth.two-factor');
    }

    public function verifyTwoFactorChallenge(Request $request, TotpService $totp)
    {
        $userId = $request->session()->get('2fa_pending_user_id');
        $expiresAt = (int) $request->session()->get('2fa_pending_expires_at', 0);

        if (! $userId || time() > $expiresAt) {
            $request->session()->forget(['2fa_pending_user_id', '2fa_pending_remember', '2fa_pending_expires_at']);

            return redirect()->route('login')->withErrors(['email' => 'Two-factor challenge expired. Please sign in again.']);
        }

        $validated = $request->validate([
            'code' => 'required|string|max:20',
        ]);

        $user = User::find($userId);
        if (! $user || ! $user->hasTwoFactorEnabled() || $user->is_active === false) {
            $request->session()->forget(['2fa_pending_user_id', '2fa_pending_remember', '2fa_pending_expires_at']);

            return redirect()->route('login');
        }

        $input = trim($validated['code']);
        $verified = $totp->verifyCode((string) $user->two_factor_secret, $input);

        if (! $verified && $user->two_factor_recovery_codes) {
            $storedCodes = json_decode((string) $user->two_factor_recovery_codes, true);
            if (is_array($storedCodes)) {
                $remaining = $totp->consumeRecoveryCode($storedCodes, $input);
                if ($remaining !== null) {
                    $user->forceFill([
                        'two_factor_recovery_codes' => json_encode($remaining),
                    ])->save();
                    $verified = true;
                    AuditLogger::record('login_2fa_recovery_used', $user, null, ['remaining_codes' => count($remaining)], $user->id);
                }
            }
        }

        if (! $verified) {
            AuditLogger::record('login_2fa_failed', $user, null, ['email' => $user->email], $user->id);

            return back()->withErrors(['code' => 'Invalid authenticator code or recovery code.']);
        }

        $remember = (bool) $request->session()->get('2fa_pending_remember', false);
        $request->session()->forget(['2fa_pending_user_id', '2fa_pending_remember', '2fa_pending_expires_at']);

        return $this->completeLogin($request, $user, $remember);
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            AuditLogger::record('logout', $user, null, null, $user->id);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function completeLogin(Request $request, User $user, bool $remember)
    {
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->put('last_activity_at', time());

        $user->forceFill(['last_login_at' => now()])->save();
        AuditLogger::record('login_success', $user, null, ['email' => $user->email, 'mfa' => $user->hasTwoFactorEnabled()], $user->id);

        return $this->redirectAfterLogin($user);
    }

    private function redirectAfterLogin($user)
    {
        if ($user->hasRole('Camp Registration Staff') && ! $user->hasAnyRole(['Super Administrator', 'Super Admin', 'Camp Manager'])) {
            return redirect()->intended(route('scanner.index'));
        }

        if ($user->hasRole('Patient') && ! $user->can('dashboard.view')) {
            return redirect()->intended(route('home'));
        }

        return redirect()->intended(route('admin.dashboard'));
    }
}
