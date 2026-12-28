<?php

namespace App\Support;

use App\Enums\RestBreak;
use App\Models\TimeEntry;
use Illuminate\Support\Carbon;

class AttendanceReport
{
    /**
     * Attendance rows + totals for a single user over a date range.
     *
     * One row per shift, so a day worked twice -- overtime, or an emergency
     * call-in -- contributes two rows and one day to the totals.
     *
     * @return array{rows: list<array<string, mixed>>, totals: array{days: int, minutes: int}}
     */
    public static function forUser(int $userId, Carbon $from, Carbon $to): array
    {
        $entries = TimeEntry::query()
            ->where('user_id', $userId)
            ->whereDate('work_date', '>=', $from)
            ->whereDate('work_date', '<=', $to)
            ->orderBy('work_date')
            ->orderBy('clock_in_at')
            ->get();

        $rows = $entries->map(fn (TimeEntry $e): array => [
            'work_date' => $e->work_date->toDateString(),
            // Set only when the shift finishes on a later date than it began,
            // so an overnight shift is not misread as ending in the morning of
            // the day it started.
            'end_date' => $e->endDate(),
            'clock_in' => $e->clock_in_at?->format('h:i A'),
            'meal_break' => $e->mealBreakSpan(),
            'morning_break' => $e->restBreakSpan(RestBreak::Morning),
            'afternoon_break' => $e->restBreakSpan(RestBreak::Afternoon),
            'clock_out' => $e->clock_out_at?->format('h:i A'),
            'worked_minutes' => (int) ($e->worked_minutes ?? $e->calculateWorkedMinutes()),
        ])->all();

        return [
            'rows' => $rows,
            'totals' => [
                // Distinct dates, not rows: two shifts on one date is one day
                // worked, however the minutes add up.
                'days' => collect($rows)
                    ->filter(fn (array $r): bool => $r['clock_in'] !== null)
                    ->pluck('work_date')
                    ->unique()
                    ->count(),
                'minutes' => (int) collect($rows)->sum('worked_minutes'),
            ],
        ];
    }
}
