<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class ClinicSetting extends Model
{
    use HasFactory;

    protected $guarded = [];

    /**
     * Get setting value by key with cache support.
     */
    public static function getValue(string $key, ?string $default = null): ?string
    {
        return Cache::remember('clinic_setting_' . $key, 3600, function () use ($key, $default) {
            $setting = self::where('key', $key)->first();
            return $setting ? $setting->value : $default;
        });
    }

    /**
     * Set setting value by key and clear cache.
     */
    public static function setValue(string $key, ?string $value): void
    {
        self::updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
        Cache::forget('clinic_setting_' . $key);
    }
}
