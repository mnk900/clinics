<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Governance\AuditLogger;
use App\Domain\Security\TotpService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AccountSecurityController extends Controller
{
    public function index(Request $request, TotpService $totp)
    {
        $user = $request->user();
        $pendingSecret = $request->session()->get('pending_2fa_secret');
        $provisioningUri = $pendingSecret ? $totp->provisioningUri($user->email, $pendingSecret) : null;

        return view('admin.security.account', compact('user', 'pendingSecret', 'provisioningUri'));
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required|string',
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()],
        ]);

        $user = $request->user();
        if (! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
            'password_changed_at' => now(),
        ])->save();

        $request->session()->regenerate();
        AuditLogger::record('password_changed', $user, null, ['email' => $user->email], $user->id);

        return back()->with('success', 'Password updated securely.');
    }

    public function initiateTwoFactor(Request $request, TotpService $totp)
    {
        $secret = $totp->generateSecret();
        $request->session()->put('pending_2fa_secret', $secret);

        return back()->with('success', 'Authenticator setup initialized. Enter a 6-digit code from your authenticator app to confirm.');
    }

    public function confirmTwoFactor(Request $request, TotpService $totp)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:12',
        ]);

        $secret = (string) $request->session()->get('pending_2fa_secret', '');
        if ($secret === '' || ! $totp->verifyCode($secret, $validated['code'])) {
            return back()->withErrors(['code' => 'Invalid 6-digit authenticator code. Please verify your device clock and try again.']);
        }

        $recovery = $totp->generateRecoveryCodes(8);
        $user = $request->user();
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => json_encode($recovery['hashed']),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $request->session()->forget('pending_2fa_secret');
        AuditLogger::record('two_factor_enabled', $user, null, ['email' => $user->email], $user->id);

        return back()
            ->with('success', 'Multi-factor authentication (TOTP 2FA) enabled. Store your recovery codes safely.')
            ->with('two_factor_recovery_codes_once', $recovery['plain']);
    }

    public function disableTwoFactor(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required|string',
        ]);

        $user = $request->user();
        if (! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is required to disable 2FA.']);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        AuditLogger::record('two_factor_disabled', $user, null, ['email' => $user->email], $user->id);

        return back()->with('success', 'Multi-factor authentication has been disabled.');
    }
}
