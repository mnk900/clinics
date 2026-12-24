<?php

namespace App\Http\Middleware;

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

        if (! $user->hasAnyRole(self::STAFF_ROLES)) {
            abort(403, 'Unauthorized: staff role required.');
        }

        return $next($request);
    }
}
