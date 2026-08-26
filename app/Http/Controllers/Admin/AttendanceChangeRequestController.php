<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttendanceRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\AttendanceChangeRequest;
use App\Models\TimeEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceChangeRequestController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->value() ?: AttendanceRequestStatus::Pending->value;

        return Inertia::render('admin/attendance-requests/Index', [
            'filters' => ['status' => $status],
            'statuses' => collect(AttendanceRequestStatus::cases())
                ->map(fn (AttendanceRequestStatus $case): array => [
                    'value' => $case->value,
                    'label' => $case->label(),
                ])
                ->all(),
            'pendingCount' => AttendanceChangeRequest::query()->pending()->count(),
            'requests' => AttendanceChangeRequest::query()
                ->with([
                    'user:id,name,photo_path',
                    'user.employee:id,user_id,employee_number',
                    'timeEntry',
                    'reviewedBy:id,name',
                ])
                ->where('status', $status)
                ->latest()
                ->paginate(20)
                ->withQueryString()
                ->through(fn (AttendanceChangeRequest $changeRequest): array => $this->row($changeRequest)),
        ]);
    }

    /**
     * One request as the queue renders it: what the shift says now, beside
     * what the employee says it should say.
     *
     * @return array<string, mixed>
     */
    private function row(AttendanceChangeRequest $changeRequest): array
    {
        $entry = $changeRequest->timeEntry;

        return [
            'id' => $changeRequest->id,
            'employeeName' => $changeRequest->user?->name,
            'employeeNumber' => $changeRequest->user?->employee?->employee_number,
            'employeePhoto' => $changeRequest->user?->photo_path,
            'workDate' => $changeRequest->work_date->toDateString(),
            // No entry means the shift was never punched at all -- approving
            // creates it, which is worth saying on the card.
            'hasEntry' => $entry !== null,
            'current' => [
                'clock_in' => $entry?->clock_in_at?->format('g:i A'),
                'meal_break_start' => $entry?->meal_break_start_at?->format('g:i A'),
                'meal_break_end' => $entry?->meal_break_end_at?->format('g:i A'),
                'clock_out' => $entry?->clock_out_at?->format('g:i A'),
                'worked_minutes' => $entry?->worked_minutes ?? $entry?->calculateWorkedMinutes(),
            ],
            'requested' => [
                'clock_in' => $changeRequest->requested_clock_in_at?->format('g:i A'),
                'meal_break_start' => $changeRequest->requested_meal_break_start_at?->format('g:i A'),
                'meal_break_end' => $changeRequest->requested_meal_break_end_at?->format('g:i A'),
                'clock_out' => $changeRequest->requested_clock_out_at?->format('g:i A'),
                'worked_minutes' => $this->requestedWorkedMinutes($changeRequest),
            ],
            'reason' => $changeRequest->reason,
            'status' => $changeRequest->status->value,
            'statusLabel' => $changeRequest->status->label(),
            'reviewedBy' => $changeRequest->reviewedBy?->name,
            'reviewedAt' => $changeRequest->reviewed_at?->diffForHumans(),
            'reviewNote' => $changeRequest->review_note,
            'createdAt' => $changeRequest->created_at?->diffForHumans(),
        ];
    }

    /**
     * Hours the request would produce if approved, so the reviewer can see
     * what they are signing off on rather than working it out from four times.
     */
    private function requestedWorkedMinutes(AttendanceChangeRequest $changeRequest): ?int
    {
        if ($changeRequest->requested_clock_out_at === null) {
            return null;
        }

        return $this->applyTo(new TimeEntry, $changeRequest)->calculateWorkedMinutes();
    }

    /**
     * Copy the requested punches onto a shift, without saving.
     */
    private function applyTo(TimeEntry $entry, AttendanceChangeRequest $changeRequest): TimeEntry
    {
        [
            $entry->clock_in_at,
            $entry->meal_break_start_at,
            $entry->meal_break_end_at,
            $entry->clock_out_at,
        ] = $changeRequest->requestedPunches();

        return $entry;
    }

    /**
     * Rule on a request.
     *
     * Unlike the 201 File queue, approving here is the edit: the requested
     * punches are already structured times, so re-typing them into the
     * attendance editor would only be a chance to mistype them. Declining
     * leaves the shift exactly as it stands.
     */
    public function update(Request $request, AttendanceChangeRequest $attendanceChangeRequest): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(AttendanceRequestStatus::class)],
            'review_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $status = AttendanceRequestStatus::from($validated['status']);

        $attendanceChangeRequest->update([
            // Approving is what moves the punches; the id it comes back with
            // is the shift the correction landed on, which for a missed
            // punch-in is one that did not exist a moment ago.
            'time_entry_id' => $status === AttendanceRequestStatus::Approved
                ? $this->apply($attendanceChangeRequest)->id
                : $attendanceChangeRequest->time_entry_id,
            'status' => $status,
            'review_note' => $validated['review_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $status === AttendanceRequestStatus::Approved
                ? __('Attendance corrected.')
                : __('Request declined.'),
        ]);

        return back();
    }

    /**
     * Write the requested punches onto the shift.
     *
     * A request against a day that was never punched has no entry to correct,
     * so approving creates one -- that is the whole point of a missed
     * punch-in. The request keeps the id either way, so the queue can show
     * afterwards which shift it moved.
     */
    private function apply(AttendanceChangeRequest $changeRequest): TimeEntry
    {
        $entry = $changeRequest->timeEntry ?? new TimeEntry([
            'user_id' => $changeRequest->user_id,
            'work_date' => $changeRequest->work_date->toDateString(),
        ]);

        $this->applyTo($entry, $changeRequest);

        $entry->worked_minutes = $entry->clock_out_at !== null
            ? $entry->calculateWorkedMinutes()
            : null;
        $entry->save();

        return $entry;
    }
}
