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

        // The card tracks the shift in progress, not the calendar day. Once a
        // shift is punched out it drops back to not_started so the next one --
        // overtime, or an emergency call-in -- can be started; the finished
        // shift is still listed under the history below.
        $entry = TimeEntry::openShiftFor($user) ?? new TimeEntry([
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
                // Several shifts can share a work_date now, so order by the
                // punch itself to keep them in the order they were worked.
                ->orderByDesc('work_date')
                ->orderByDesc('clock_in_at')
                ->limit(14)
                ->get()
                ->map(fn (TimeEntry $e): array => [
                    // Identifies the shift. A date can hold several now, so it
                    // can no longer be the list key.
                    'id' => $e->id,
                    'work_date' => $e->work_date->toDateString(),
                    'end_date' => $e->endDate(),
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
