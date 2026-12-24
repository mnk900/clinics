<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SeoRedirect extends Model
{
    public const CACHE_KEY = 'maxcare_seo_redirects_active';

    protected $fillable = [
        'source_path', 'target_url', 'status_code',
        'is_active', 'hit_count', 'last_hit_at', 'notes', 'created_by',
    ];

    protected $casts = [
        'status_code' => 'integer',
        'is_active' => 'boolean',
        'hit_count' => 'integer',
        'last_hit_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => self::flushCache());
        static::deleted(fn () => self::flushCache());
    }

    public static function normalizePath(string $path): string
    {
        $clean = '/' . ltrim(trim($path), '/');
        $clean = rtrim($clean, '/');

        return $clean === '' ? '/' : strtolower($clean);
    }

    private static ?array $memoryMap = null;

    /**
     * @return array<string, array{id: int, target_url: string, status_code: int}>
     */
    public static function activeMap(): array
    {
        if (self::$memoryMap !== null) {
            return self::$memoryMap;
        }

        return self::$memoryMap = Cache::remember(self::CACHE_KEY, 300, function () {
            return self::where('is_active', true)
                ->get(['id', 'source_path', 'target_url', 'status_code'])
                ->keyBy(fn (self $r) => self::normalizePath($r->source_path))
                ->map(fn (self $r) => [
                    'id' => $r->id,
                    'target_url' => $r->target_url,
                    'status_code' => in_array((int) $r->status_code, [301, 302, 307, 308], true) ? (int) $r->status_code : 301,
                ])
                ->all();
        });
    }

    public static function flushCache(): void
    {
        self::$memoryMap = null;
        Cache::forget(self::CACHE_KEY);
    }
}
