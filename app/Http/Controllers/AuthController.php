<?php

namespace App\Http\Controllers;

use App\Domain\Governance\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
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

        $throttleKey = Str::lower($credentials['email']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            AuditLogger::record('login_throttled', null, null, ['email' => $credentials['email']]);
            return back()->withErrors([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ])->onlyInput('email');
        }

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = Auth::user();
            if ($user->is_active === false) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                AuditLogger::record('login_blocked_inactive', $user, null, ['email' => $credentials['email']], $user->id);
                return back()->withErrors(['email' => 'This account is inactive. Contact the Super Administrator.'])->onlyInput('email');
            }

            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();
            $user->forceFill(['last_login_at' => now()])->save();
            AuditLogger::record('login_success', $user, null, ['email' => $user->email], $user->id);

            return $this->redirectAfterLogin($user);
        }

        RateLimiter::hit($throttleKey, 60);
        AuditLogger::record('login_failed', null, null, ['email' => $credentials['email']]);

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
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
