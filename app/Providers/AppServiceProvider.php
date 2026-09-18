<?php

namespace App\Providers;

use App\Models\ClinicSetting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (Schema::hasTable('clinic_settings')) {
            $settings = ClinicSetting::all()->pluck('value', 'key')->toArray();
            View::share('clinicSettings', $settings);
        }
    }
}
