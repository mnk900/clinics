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
        'verified_same_as_urls',
        'ga4_measurement_id',
        'cdn_asset_base_url',
        'notif_email_enabled',
        'notif_whatsapp_enabled',
        'notif_sms_enabled',
    ];

    protected $fillable = [
        'key', 'label', 'value', 'group', 'type', 'is_public', 'updated_by',
    ];

    protected $casts = [
        'is_public' => 'boolean',
    ];

    private static ?array $memoryCache = null;

    public static function allCached(): array
    {
        if (self::$memoryCache !== null) {
            return self::$memoryCache;
        }

        return self::$memoryCache = Cache::remember('clinic_settings_all', 600, function () {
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
        self::$memoryCache = null;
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

    /**
     * Return strictly validated, admin-verified external profile URLs for Schema.org sameAs.
     * Never invents or fabricates unverified social or directory links.
     *
     * @return array<int, string>
     */
    public static function verifiedSameAsUrls(): array
    {
        $raw = self::getValue('verified_same_as_urls', '');
        if (! $raw) {
            return [];
        }

        $candidates = preg_split('/[\r\n,]+/', $raw) ?: [];
        $verified = [];

        foreach ($candidates as $item) {
            $url = trim($item);
            if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL)) {
                continue;
            }
            $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
            $host = strtolower((string) parse_url($url, PHP_URL_HOST));
            if ($scheme !== 'https' || $host === '' || in_array($host, ['localhost', '127.0.0.1', 'example.com'], true)) {
                continue;
            }
            $verified[] = $url;
        }

        return array_values(array_unique($verified));
    }
}
