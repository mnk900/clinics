<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class ClinicHour extends Model
{
    use HasFactory;

    public const DAY_NAMES = [
        0 => 'Sunday',
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
    ];

    protected $fillable = [
        'branch_id', 'day_of_week', 'open_time', 'close_time', 'is_closed',
    ];

    protected $casts = [
        'day_of_week' => 'integer',
        'is_closed' => 'boolean',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function dayName(): string
    {
        return self::DAY_NAMES[$this->day_of_week] ?? 'Day';
    }

    /**
     * Build single-source-of-truth formatted schedule summary from clinic_hours.
     */
    public static function summary(?int $branchId = null): array
    {
        return Cache::remember('clinic_hours_summary_' . ($branchId ?? 'default'), 300, function () use ($branchId) {
            $query = self::query()->orderBy('day_of_week');
            if ($branchId) {
                $query->where('branch_id', $branchId);
            }
            $rows = $query->get();

            if ($rows->isEmpty()) {
                return [
                    'open_summary' => 'Saturday – Thursday: 10:00 AM – 10:00 PM',
                    'closed_summary' => 'Friday: Closed',
                    'closed_days' => [5],
                    'rows' => collect(),
                ];
            }

            $closed = $rows->where('is_closed', true);
            $open = $rows->where('is_closed', false);
            $firstOpen = $open->first();

            $openHoursText = $firstOpen
                ? Carbon::parse($firstOpen->open_time)->format('g:i A') . ' – ' . Carbon::parse($firstOpen->close_time)->format('g:i A')
                : '10:00 AM – 10:00 PM';

            $closedNames = $closed->map(fn ($r) => $r->dayName())->values()->all();
            $closedDays = $closed->pluck('day_of_week')->values()->all();

            // Natural day range label
            if ($closedDays === [5]) {
                $openDaysLabel = 'Saturday – Thursday';
            } elseif ($closedDays === [0]) {
                $openDaysLabel = 'Monday – Saturday';
            } else {
                $openDaysLabel = $open->map(fn ($r) => substr($r->dayName(), 0, 3))->implode(', ');
            }

            return [
                'open_summary' => "{$openDaysLabel}: {$openHoursText}",
                'closed_summary' => empty($closedNames) ? 'Open Daily' : implode(', ', $closedNames) . ': Closed',
                'closed_days' => $closedDays,
                'rows' => $rows,
            ];
        });
    }

    public static function flushCache(?int $branchId = null): void
    {
        Cache::forget('clinic_hours_summary_default');
        if ($branchId) {
            Cache::forget('clinic_hours_summary_' . $branchId);
        }
    }
}
