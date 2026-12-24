<?php

namespace App\Providers;

use App\Models\Appointment;
use App\Models\ClinicHour;
use App\Models\ClinicSetting;
use App\Models\Patient;
use App\Models\PatientDocument;
use App\Policies\AppointmentPolicy;
use App\Policies\PatientDocumentPolicy;
use App\Policies\PatientPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Patient::class, PatientPolicy::class);
        Gate::policy(Appointment::class, AppointmentPolicy::class);
        Gate::policy(PatientDocument::class, PatientDocumentPolicy::class);

        // Super Administrator bypasses granular Gate checks safely
        Gate::before(function ($user, $ability) {
            if ($user && $user->hasAnyRole(['Super Administrator', 'Super Admin'])) {
                return true;
            }
            return null;
        });

        try {
            if (Schema::hasTable('clinic_settings')) {
                View::share('clinicSettings', ClinicSetting::allCached());
            } else {
                View::share('clinicSettings', []);
            }

            if (Schema::hasTable('clinic_hours')) {
                View::share('clinicHoursSummary', ClinicHour::summary());
            } else {
                View::share('clinicHoursSummary', [
                    'open_summary' => 'Saturday – Thursday: 10:00 AM – 10:00 PM',
                    'closed_summary' => 'Friday: Closed',
                    'closed_days' => [5],
                    'rows' => collect(),
                ]);
            }
        } catch (\Throwable) {
            View::share('clinicSettings', []);
            View::share('clinicHoursSummary', [
                'open_summary' => 'Saturday – Thursday: 10:00 AM – 10:00 PM',
                'closed_summary' => 'Friday: Closed',
                'closed_days' => [5],
                'rows' => collect(),
            ]);
        }
    }
}
