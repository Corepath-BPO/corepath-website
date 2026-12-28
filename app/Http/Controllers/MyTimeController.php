<?php

namespace App\Http\Controllers;

use App\Models\AttendanceChangeRequest;
use App\Models\TimeEntry;
use App\Support\ShiftOvertime;
use App\Support\ShiftSchedule;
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

        $days = $user->timeEntries()
            // Several shifts can share a work_date now, so order by the
            // punch itself to keep them in the order they were worked.
            ->orderByDesc('work_date')
            ->orderByDesc('clock_in_at')
            ->limit(14)
            ->get();

        $variance = ShiftSchedule::varianceFor($days);
        $overtime = ShiftOvertime::forEntries($days);

        return Inertia::render('MyTime', [
            'today' => [
                'status' => $entry->status(),
                'clock_in_at' => $entry->clock_in_at?->format('g:i A'),
                'meal_break' => $entry->mealBreakSpan(),
                'clock_out_at' => $entry->clock_out_at?->format('g:i A'),
                'worked_minutes' => $entry->worked_minutes,
                'rest_breaks' => $entry->restBreakOptions(),
            ],
            'days' => $days
                ->map(fn (TimeEntry $e): array => [
                    // Null on a day with no shift assigned, and on the extra
                    // shifts of a day that already has one. Staff see their
                    // own lateness the moment HR does -- a figure somebody is
                    // measured by should not be one they have to ask for.
                    'schedule' => ($variance[$e->id] ?? null)?->toArray(),
                    // Set when the shift's punches fall inside overtime this
                    // person filed, with where that request stands.
                    'overtime' => $overtime[$e->id] ?? null,
                    // Identifies the shift. A date can hold several now, so it
                    // can no longer be the list key.
                    'id' => $e->id,
                    'work_date' => $e->work_date->toDateString(),
                    'end_date' => $e->endDate(),
                    'status' => $e->status(),
                    'clock_in_at' => $e->clock_in_at?->format('h:i A'),
                    'clock_out_at' => $e->clock_out_at?->format('h:i A'),
                    // Dates and 24-hour times, to prefill the correction
                    // request form with the shift as it currently stands.
                    ...$e->editorValues(),
                    'worked_minutes' => $e->worked_minutes ?? $e->calculateWorkedMinutes(),
                    'shift_minutes' => $e->shiftMinutes(),
                    'break_minutes' => $e->breakMinutes(),
                    'worked_seconds' => $e->workedSeconds(),
                    'shift_seconds' => $e->shiftSeconds(),
                    'break_seconds' => $e->breakSeconds(),
                    'meal_breaks' => $e->meal_break_start_at !== null ? 1 : 0,
                    'rest_breaks' => $e->restBreakCount(),
                    'rest_break_seconds' => $e->restBreakSeconds(),
                    'over_rest_break_minutes' => $e->overRestBreakMinutes(),
                    'punch_integrity' => $e->punchIntegrity(),
                    'geo_integrity' => null,
                    'punches' => $e->punches(),
                ]),
            // Corrections this person has asked for, so a pending request is
            // visible on the shift it concerns rather than vanishing after it
            // is filed and being asked for a second time a day later.
            'corrections' => $user->attendanceChangeRequests()
                ->with('reviewedBy:id,name')
                ->latest()
                ->limit(20)
                ->get()
                ->map(fn (AttendanceChangeRequest $correction): array => [
                    'id' => $correction->id,
                    'time_entry_id' => $correction->time_entry_id,
                    'work_date' => $correction->work_date->toDateString(),
                    'clock_in' => $correction->requested_clock_in_at?->format('g:i A'),
                    'meal_break_start' => $correction->requested_meal_break_start_at?->format('g:i A'),
                    'meal_break_end' => $correction->requested_meal_break_end_at?->format('g:i A'),
                    'clock_out' => $correction->requested_clock_out_at?->format('g:i A'),
                    'rest_breaks' => $correction->requestedRestBreaks(),
                    'reason' => $correction->reason,
                    'status' => $correction->status->value,
                    'status_label' => $correction->status->label(),
                    'reviewed_by' => $correction->reviewedBy?->name,
                    'review_note' => $correction->review_note,
                    'created_at' => $correction->created_at?->diffForHumans(),
                ]),
        ]);
    }
}
