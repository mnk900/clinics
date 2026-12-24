<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class ClinicSetting extends Model
{
    use HasFactory;

    public const ALLOWED_KEYS = [
        'phone_mobile',
        'phone_whatsapp',
        'phone_landline',
        'clinic_email',
        'email_primary',
        'address_street',
        'google_maps_embed',
        'operating_hours_weekdays',
        'operating_hours_sunday',
        'site_logo',
        'site_tagline',
        'hero_badge',
        'usd_to_pkr_rate',
        'gbp_to_pkr_rate',
        'aed_to_pkr_rate',
        'sar_to_pkr_rate',
        'robots_txt',
    ];

    protected $fillable = [
        'key', 'label', 'value', 'group', 'type', 'is_public', 'updated_by',
    ];

    protected $casts = [
        'is_public' => 'boolean',
    ];

    public static function allCached(): array
    {
        return Cache::remember('clinic_settings_all', 600, function () {
            return self::query()->pluck('value', 'key')->toArray();
        });
    }

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $all = self::allCached();
        return array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== ''
            ? (string) $all[$key]
            : $default;
    }

    public static function setValue(string $key, ?string $value, ?int $updatedBy = null): void
    {
        self::updateOrCreate(
            ['key' => $key],
            array_filter([
                'value' => $value,
                'updated_by' => $updatedBy,
            ], fn ($v) => $v !== null || $value === null)
        );
        self::flushCache($key);
    }

    public static function flushCache(?string $key = null): void
    {
        Cache::forget('clinic_settings_all');
        if ($key) {
            Cache::forget('clinic_setting_' . $key);
        }
    }

    /**
     * Format WhatsApp number into clean digits-only string for wa.me links (no spaces, no double ++).
     */
    public static function whatsappDigits(?string $raw = null): string
    {
        $number = $raw ?? self::getValue('phone_whatsapp', '923000559132');
        $digits = preg_replace('/\D+/', '', (string) $number) ?? '';
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0') && strlen($digits) === 11) {
            $digits = '92' . substr($digits, 1);
        }
        return $digits ?: '923000559132';
    }
}
