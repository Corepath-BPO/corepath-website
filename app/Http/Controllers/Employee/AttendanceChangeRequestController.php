<?php

namespace App\Http\Controllers\Employee;

use App\Enums\AttendanceRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttendanceChangeRequestRequest;
use App\Models\AttendanceChangeRequest;
use App\Models\TimeEntry;
use App\Support\PunchSequence;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class AttendanceChangeRequestController extends Controller
{
    /**
     * Ask an admin to correct a shift.
     *
     * Staff cannot edit their own attendance -- a timesheet its subject can
     * rewrite records nothing -- so a forgotten punch-out or a mistimed break
     * is raised here instead, with the reason it needs changing. The admin
     * decides; approving is what actually moves the punches.
     */
    public function store(StoreAttendanceChangeRequestRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        // Anchored to the day the shift began, not the day the employee
        // picked. The two differ on a night roster: a shift worked 9 PM to
        // 6 AM is filed against the morning it ended as readily as the
        // evening it started, and the times below are built forward from
        // this date -- anchored a day late, every punch lands a day late.
        $entry = isset($validated['time_entry_id'])
            ? TimeEntry::find($validated['time_entry_id'])
            : null;

        $workDate = $entry?->work_date?->copy()->startOfDay()
            ?? Carbon::parse($validated['work_date'])->startOfDay();

        $punches = ['clock_in', 'meal_break_start', 'meal_break_end', 'clock_out'];

        [$clockIn, $breakStart, $breakEnd, $clockOut] = PunchSequence::build(
            $workDate,
            array_map(fn (string $punch): ?string => $validated[$punch] ?? null, $punches),
            array_map(fn (string $punch): ?string => $validated["{$punch}_date"] ?? null, $punches),
        );

        $request->user()->attendanceChangeRequests()->create([
            'time_entry_id' => $entry?->id,
            'work_date' => $workDate->toDateString(),
            'requested_clock_in_at' => $clockIn,
            'requested_meal_break_start_at' => $breakStart,
            'requested_meal_break_end_at' => $breakEnd,
            'requested_clock_out_at' => $clockOut,
            'reason' => $validated['reason'],
            'status' => AttendanceRequestStatus::Pending,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Your correction request has been sent.'),
        ]);

        return back();
    }

    /**
     * Withdraw a request nobody has acted on yet.
     */
    public function destroy(Request $request, AttendanceChangeRequest $attendanceChangeRequest): RedirectResponse
    {
        // Once an admin has ruled on it, the request is the record of that
        // ruling and is no longer the employee's to remove.
        abort_unless(
            $attendanceChangeRequest->user_id === $request->user()->id
                && $attendanceChangeRequest->status->isOpen(),
            SymfonyResponse::HTTP_FORBIDDEN,
        );

        $attendanceChangeRequest->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Correction request withdrawn.'),
        ]);

        return back();
    }
}
