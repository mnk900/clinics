<?php

namespace App\Http\Middleware;

use App\Domain\Governance\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveStaff
{
    public const STAFF_ROLES = [
        'Super Administrator',
        'Super Admin',
        'Website Administrator',
        'Receptionist',
        'Clinic Staff / Receptionist',
        'Appointment Coordinator',
        'International Patient Coordinator',
        'Doctor/Clinician',
        'Doctor',
        'Camp Manager',
        'Camp Registration Staff',
        'Marketing Manager',
        'Reporting Officer',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->is_active === false) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'Your staff account has been deactivated. Contact the Super Administrator.']);
        }

        if ($user->isLockedOut()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'Your account is temporarily locked. Contact the Super Administrator.']);
        }

        // Enforce idle clinical session timeout (defaults to config('session.lifetime', 60) minutes)
        $maxIdleSeconds = max(5, (int) config('session.lifetime', 60)) * 60;
        $lastActivity = (int) $request->session()->get('last_activity_at', 0);
        if ($lastActivity > 0 && (time() - $lastActivity) > $maxIdleSeconds) {
            AuditLogger::record('session_expired_idle', $user, null, ['idle_seconds' => time() - $lastActivity], $user->id);
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'Your session expired due to inactivity. Please sign in again.']);
        }
        $request->session()->put('last_activity_at', time());

        if (! $user->hasAnyRole(self::STAFF_ROLES)) {
            abort(403, 'Unauthorized: staff role required.');
        }

        return $next($request);
    }
}
