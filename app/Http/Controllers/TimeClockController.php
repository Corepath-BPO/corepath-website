<?php

namespace App\Http\Controllers;

use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

class TimeClockController extends Controller
{
    public function punchIn(Request $request): RedirectResponse
    {
        $entry = $this->todayEntry($request->user());

        if ($entry->clock_in_at !== null) {
            return $this->error(__('You have already punched in today.'));
        }

        $entry->update(['clock_in_at' => now()]);

        return $this->success(__('Punched in. Have a great shift!'));
    }

    public function startMealBreak(Request $request): RedirectResponse
    {
        $entry = $this->todayEntry($request->user());

        if ($entry->clock_in_at === null || $entry->clock_out_at !== null) {
            return $this->error(__('You need to be punched in to start a meal break.'));
        }

        if ($entry->meal_break_start_at !== null) {
            return $this->error(__('You have already started your meal break.'));
        }

        $entry->update(['meal_break_start_at' => now()]);

        return $this->success(__('Meal break started.'));
    }

    public function endMealBreak(Request $request): RedirectResponse
    {
        $entry = $this->todayEntry($request->user());

        if ($entry->meal_break_start_at === null || $entry->meal_break_end_at !== null) {
            return $this->error(__('No meal break is currently in progress.'));
        }

        $entry->update(['meal_break_end_at' => now()]);

        return $this->success(__('Welcome back from your meal break.'));
    }

    public function punchOut(Request $request): RedirectResponse
    {
        $entry = $this->todayEntry($request->user());

        if ($entry->clock_in_at === null || $entry->clock_out_at !== null) {
            return $this->error(__('You are not currently punched in.'));
        }

        // Auto-close an open meal break on punch out.
        if ($entry->meal_break_start_at !== null && $entry->meal_break_end_at === null) {
            $entry->meal_break_end_at = now();
        }

        $entry->clock_out_at = now();
        $entry->worked_minutes = $entry->calculateWorkedMinutes();
        $entry->save();

        return $this->success(__('Punched out. See you next shift!'));
    }

    /**
     * The shift the user is currently punching against.
     *
     * An open shift (punched in, not out) continues to be the active shift even
     * after midnight, so night shifts can be completed on the next calendar day.
     * Otherwise a shift for today is started.
     */
    private function todayEntry(User $user): TimeEntry
    {
        return TimeEntry::openShiftFor($user) ?? TimeEntry::firstOrCreate([
            'user_id' => $user->id,
            'work_date' => Carbon::today(),
        ]);
    }

    private function success(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }

    private function error(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'error', 'message' => $message]);

        return back();
    }
}
