<?php

namespace App\Http\Controllers;

use App\Domain\Governance\AuditLogger;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class PasswordResetController extends Controller
{
    public const TOKEN_EXPIRY_MINUTES = 30;

    public function showForgotForm()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|max:191',
        ]);

        $email = Str::lower(trim($validated['email']));
        $user = User::where('email', $email)->where('is_active', true)->first();

        if ($user) {
            $plainToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $plainToken);

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $email],
                ['token' => $tokenHash, 'created_at' => now()]
            );

            $resetUrl = route('password.reset', ['token' => $plainToken]) . '?email=' . urlencode($email);

            try {
                Mail::raw(
                    "A password reset was requested for your Maxcare Clinics staff account.\n\n"
                    . "Reset link (expires in " . self::TOKEN_EXPIRY_MINUTES . " minutes):\n{$resetUrl}\n\n"
                    . "If you did not request this, ignore this message and notify the Super Administrator.",
                    function ($message) use ($email) {
                        $message->to($email)->subject('Maxcare Clinics — Secure Password Reset');
                    }
                );
            } catch (\Throwable $e) {
                // Fail safely without revealing mail transport state to unauthenticated callers
            }

            AuditLogger::record('password_reset_requested', $user, null, ['email' => $email], $user->id);
        }

        // Strict non-enumeration: always return the same generic message
        return back()->with('status', 'If an active staff account matches that email, a time-limited password reset link has been sent.');
    }

    public function showResetForm(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(Request $request)
    {
        $validated = $request->validate([
            'token' => 'required|string|size:64',
            'email' => 'required|email|max:191',
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()],
        ]);

        $email = Str::lower(trim($validated['email']));
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (! $record || ! hash_equals((string) $record->token, hash('sha256', $validated['token']))) {
            AuditLogger::record('password_reset_invalid_token', null, null, ['email' => $email]);

            return back()->withErrors(['email' => 'This password reset link is invalid or has already been used.']);
        }

        $createdAt = \Carbon\Carbon::parse($record->created_at);
        if ($createdAt->addMinutes(self::TOKEN_EXPIRY_MINUTES)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            AuditLogger::record('password_reset_expired_token', null, null, ['email' => $email]);

            return back()->withErrors(['email' => 'This password reset link has expired. Please request a new one.']);
        }

        $user = User::where('email', $email)->where('is_active', true)->first();
        if (! $user) {
            return back()->withErrors(['email' => 'Unable to reset password for this account.']);
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
            'password_changed_at' => now(),
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->save();

        DB::table('password_reset_tokens')->where('email', $email)->delete();
        // Revoke any existing database sessions for this user
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        AuditLogger::record('password_reset_completed', $user, null, ['email' => $email], $user->id);

        return redirect()->route('login')->with('status', 'Your password has been reset securely. Please sign in with your new password.');
    }
}
