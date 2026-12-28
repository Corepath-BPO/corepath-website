<?php

namespace App\Http\Controllers\Employee;

use App\Enums\AttendanceRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttendanceChangeRequestRequest;
use App\Models\AttendanceChangeRequest;
use App\Models\TimeEntry;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        // Anchored to the day the shift began, not necessarily the day the
        // employee picked -- see anchorDate(). The times below are built
        // forward from it, so anchored a day late, every punch lands a day late.
        $entry = isset($validated['time_entry_id'])
            ? TimeEntry::find($validated['time_entry_id'])
            : null;

        $workDate = $request->anchorDate();

        $request->user()->attendanceChangeRequests()->create([
            'time_entry_id' => $entry?->id,
            'work_date' => $workDate->toDateString(),
            ...collect([...$request->shiftPunches(), ...$request->restBreakPunches()])
                ->mapWithKeys(fn (?CarbonInterface $at, string $punch): array => ["requested_{$punch}_at" => $at])
                ->all(),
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
