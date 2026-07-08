<?php

namespace App\Http\Controllers;

use App\Models\TimeEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class MyTimeController extends Controller
{
    /**
     * Personal time clock — available to every authenticated user, admins included.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $entry = TimeEntry::openShiftFor($user) ?? TimeEntry::firstOrNew([
            'user_id' => $user->id,
            'work_date' => Carbon::today(),
        ]);

        return Inertia::render('MyTime', [
            'today' => [
                'status' => $entry->status(),
                'clock_in_at' => $entry->clock_in_at?->format('g:i A'),
                'meal_break_start_at' => $entry->meal_break_start_at?->format('g:i A'),
                'meal_break_end_at' => $entry->meal_break_end_at?->format('g:i A'),
                'clock_out_at' => $entry->clock_out_at?->format('g:i A'),
                'worked_minutes' => $entry->worked_minutes,
            ],
            'days' => $user->timeEntries()
                ->orderByDesc('work_date')
                ->limit(14)
                ->get()
                ->map(fn (TimeEntry $e): array => [
                    'work_date' => $e->work_date->toDateString(),
                    'status' => $e->status(),
                    'clock_in_at' => $e->clock_in_at?->format('h:i A'),
                    'clock_out_at' => $e->clock_out_at?->format('h:i A'),
                    'worked_minutes' => $e->worked_minutes ?? $e->calculateWorkedMinutes(),
                    'shift_minutes' => $e->shiftMinutes(),
                    'break_minutes' => $e->breakMinutes(),
                    'worked_seconds' => $e->workedSeconds(),
                    'shift_seconds' => $e->shiftSeconds(),
                    'break_seconds' => $e->breakSeconds(),
                    'meal_breaks' => $e->meal_break_start_at !== null ? 1 : 0,
                    'rest_breaks' => 0,
                    'punch_integrity' => $e->punchIntegrity(),
                    'geo_integrity' => null,
                    'punches' => $e->punches(),
                ]),
        ]);
    }
}
