<?php

namespace App\Support;

use App\Models\TimeEntry;
use Illuminate\Support\Carbon;

class AttendanceReport
{
    /**
     * Daily attendance rows + totals for a single user over a date range.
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
            ->get();

        $rows = $entries->map(fn (TimeEntry $e): array => [
            'work_date' => $e->work_date->toDateString(),
            'clock_in' => $e->clock_in_at?->format('h:i A'),
            'break_out' => $e->meal_break_start_at?->format('h:i A'),
            'break_in' => $e->meal_break_end_at?->format('h:i A'),
            'clock_out' => $e->clock_out_at?->format('h:i A'),
            'worked_minutes' => (int) ($e->worked_minutes ?? $e->calculateWorkedMinutes()),
        ])->all();

        return [
            'rows' => $rows,
            'totals' => [
                'days' => collect($rows)->filter(fn (array $r): bool => $r['clock_in'] !== null)->count(),
                'minutes' => (int) collect($rows)->sum('worked_minutes'),
            ],
        ];
    }
}
