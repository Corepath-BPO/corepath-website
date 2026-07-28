<?php

namespace App\Http\Controllers;

use App\Models\TimeEntry;
use App\Support\PunchDevice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

class TimeClockController extends Controller
{
    /**
     * Start a shift.
     *
     * Every punch-in opens a new shift, so a staff member can work more than
     * one in a day — overtime, or an emergency that brings them back in after
     * they have already punched out. The only thing that blocks a punch-in is
     * a shift that is still open.
     */
    public function punchIn(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (($open = TimeEntry::openShiftFor($user)) !== null) {
            return $this->error(__('You are still punched in from :time. Punch out before starting another shift.', [
                'time' => $open->clock_in_at->format('M j, g:i A'),
            ]));
        }

        $device = PunchDevice::from($request);

        TimeEntry::create([
            'user_id' => $user->id,
            'work_date' => Carbon::today(),
            'clock_in_at' => now(),
            'clock_in_device_type' => $device['type'],
            'clock_in_device' => $device['label'],
            'clock_in_ip' => $device['ip'],
        ]);

        return $this->success(__('Punched in. Have a great shift!'));
    }

    public function startMealBreak(Request $request): RedirectResponse
    {
        $entry = TimeEntry::openShiftFor($request->user());

        if ($entry === null) {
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
        $entry = TimeEntry::openShiftFor($request->user());

        if ($entry === null || $entry->meal_break_start_at === null || $entry->meal_break_end_at !== null) {
            return $this->error(__('No meal break is currently in progress.'));
        }

        $entry->update(['meal_break_end_at' => now()]);

        return $this->success(__('Welcome back from your meal break.'));
    }

    public function punchOut(Request $request): RedirectResponse
    {
        $entry = TimeEntry::openShiftFor($request->user());

        if ($entry === null) {
            return $this->error(__('You are not currently punched in.'));
        }

        // Auto-close an open meal break on punch out.
        if ($entry->meal_break_start_at !== null && $entry->meal_break_end_at === null) {
            $entry->meal_break_end_at = now();
        }

        $device = PunchDevice::from($request);

        $entry->clock_out_at = now();
        $entry->clock_out_device_type = $device['type'];
        $entry->clock_out_device = $device['label'];
        $entry->clock_out_ip = $device['ip'];
        $entry->worked_minutes = $entry->calculateWorkedMinutes();
        $entry->save();

        return $this->success(__('Punched out. See you next shift!'));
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
