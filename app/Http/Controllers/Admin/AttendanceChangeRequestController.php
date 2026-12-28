<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttendanceRequestStatus;
use App\Enums\RestBreak;
use App\Http\Controllers\Controller;
use App\Models\AttendanceChangeRequest;
use App\Models\TimeEntry;
use App\Notifications\AttendanceRequestReviewed;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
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
            // Set while pending when the employee asked for the shift to start
            // on another day -- a move, which the card has to say out loud.
            'movesShiftFrom' => $changeRequest->status->isOpen()
                && $entry !== null
                && ! $entry->work_date->isSameDay($changeRequest->work_date)
                    ? $entry->work_date->toDateString()
                    : null,
            'current' => [
                'clock_in' => $this->punchLabel($entry?->clock_in_at, $changeRequest),
                'meal_break_start' => $this->punchLabel($entry?->meal_break_start_at, $changeRequest),
                'meal_break_end' => $this->punchLabel($entry?->meal_break_end_at, $changeRequest),
                'clock_out' => $this->punchLabel($entry?->clock_out_at, $changeRequest),
                ...$this->restBreakLabels($entry, '', $changeRequest),
                'worked_minutes' => $entry?->worked_minutes ?? $entry?->calculateWorkedMinutes(),
            ],
            'requested' => [
                'clock_in' => $this->punchLabel($changeRequest->requested_clock_in_at, $changeRequest),
                'meal_break_start' => $this->punchLabel($changeRequest->requested_meal_break_start_at, $changeRequest),
                'meal_break_end' => $this->punchLabel($changeRequest->requested_meal_break_end_at, $changeRequest),
                'clock_out' => $this->punchLabel($changeRequest->requested_clock_out_at, $changeRequest),
                ...$this->restBreakLabels($changeRequest, 'requested_', $changeRequest),
                'worked_minutes' => $this->requestedWorkedMinutes($changeRequest),
            ],
            // What the correction replaced, once it has replaced it. Null
            // while a request is still pending -- there is nothing to compare
            // against yet, and 'current' is the live shift -- and null too on
            // anything decided before the punches were kept, so the card can
            // say so rather than pass the approved times off as the originals.
            'previous' => $changeRequest->keptPreviousPunches() ? [
                'clock_in' => $this->punchLabel($changeRequest->previous_clock_in_at, $changeRequest),
                'meal_break_start' => $this->punchLabel($changeRequest->previous_meal_break_start_at, $changeRequest),
                'meal_break_end' => $this->punchLabel($changeRequest->previous_meal_break_end_at, $changeRequest),
                'clock_out' => $this->punchLabel($changeRequest->previous_clock_out_at, $changeRequest),
                ...$this->restBreakLabels($changeRequest, 'previous_', $changeRequest),
                'worked_minutes' => $changeRequest->previous_worked_minutes,
            ] : null,
            // A correction that created the shift replaced no punches at all,
            // which is a different statement from not knowing what it replaced.
            'createdTheShift' => $changeRequest->keptPreviousPunches()
                && $changeRequest->previous_clock_in_at === null,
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
    /**
     * A punch as the card prints it: the time, plus its date when that is not
     * the work date -- a punch-out the next morning (or the next night) must
     * not read as if it were the same day.
     */
    private function punchLabel(?CarbonInterface $at, AttendanceChangeRequest $changeRequest): ?string
    {
        if ($at === null) {
            return null;
        }

        return $at->isSameDay($changeRequest->work_date)
            ? $at->format('g:i A')
            : $at->format('g:i A · D, M j');
    }

    /**
     * The rest break punches off a shift or a request, labelled for the card.
     *
     * @return array<string, ?string>
     */
    private function restBreakLabels(TimeEntry|AttendanceChangeRequest|null $source, string $prefix, AttendanceChangeRequest $changeRequest): array
    {
        return collect(RestBreak::fields())
            ->mapWithKeys(fn (string $field): array => [
                $field => $this->punchLabel($source?->{"{$prefix}{$field}_at"}, $changeRequest),
            ])
            ->all();
    }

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

        foreach (RestBreak::fields() as $field) {
            $entry->{"{$field}_at"} = $changeRequest->{"requested_{$field}_at"};
        }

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

        // An unbound request approved against a day that has since collected
        // several shifts cannot be placed: approving would create yet another
        // one and the day would be counted twice over. Which shift the times
        // belong to is a question for a person, in the attendance editor.
        if ($status === AttendanceRequestStatus::Approved
            && $attendanceChangeRequest->timeEntry === null
            && $this->shiftsOn($attendanceChangeRequest)->count() > 1) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('That day already has more than one shift. Correct the right one in the attendance editor.'),
            ]);

            return back();
        }

        // Approving must not stack two shifts on the same hours. The time clock
        // cannot do it -- it refuses a punch-in while a shift is open -- but a
        // correction can: a missed night filed against the morning it ended is
        // dated a day late, and if the next night is punched before the ruling
        // the approved times land on top of it, counting the night twice.
        if ($status === AttendanceRequestStatus::Approved
            && ($overlap = $this->overlappingShift($attendanceChangeRequest)) !== null) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('These times overlap the shift on :date (:from – :to). Check the date with the employee, or fix that shift first in the attendance editor.', [
                    'date' => $overlap->work_date->format('D, M j'),
                    'from' => $overlap->clock_in_at->format('g:i A'),
                    'to' => $overlap->clock_out_at?->format('g:i A') ?? __('still open'),
                ]),
            ]);

            return back();
        }

        // Approving is what moves the punches; the shift it comes back with is
        // the one the correction landed on, which for a missed punch-in is one
        // that did not exist a moment ago.
        $entry = $status === AttendanceRequestStatus::Approved
            ? $this->apply($attendanceChangeRequest)
            : null;

        $attendanceChangeRequest->update([
            'time_entry_id' => $entry?->id ?? $attendanceChangeRequest->time_entry_id,
            'status' => $status,
            'review_note' => $validated['review_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $attendanceChangeRequest->user?->notify(new AttendanceRequestReviewed($attendanceChangeRequest));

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
     * punch-in. It has to look again first, though: a shift punched between
     * the ask and the ruling is the shift the correction is about, and a new
     * one written beside it leaves the wrong times on the timesheet with the
     * right ones underneath, counting the day twice. update() has already
     * refused the ambiguous case, so at most one shift is found here. The
     * request keeps the id either way, so the queue can show afterwards which
     * shift it moved.
     *
     * What the shift said first is copied onto the request before anything is
     * written, because writing is what destroys it: the queue reads "on
     * record" live from the entry, so without this the approved times become
     * their own before-and-after the moment they land.
     */
    private function apply(AttendanceChangeRequest $changeRequest): TimeEntry
    {
        $entry = $this->targetShift($changeRequest);

        $changeRequest->fill($this->snapshotOf($entry));

        $this->applyTo($entry, $changeRequest);

        // The request's date is the day the shift begins: the same day for an
        // ordinary correction, another day when the employee asked to move it.
        $entry->work_date = $changeRequest->work_date->toDateString();

        $entry->worked_minutes = $entry->clock_out_at !== null
            ? $entry->calculateWorkedMinutes()
            : null;
        $entry->save();

        return $entry;
    }

    /**
     * The shift as it reads now, in the shape the request stores it.
     *
     * A shift about to be created has nothing on it and snapshots as four
     * nulls; `previous_captured_at` is what says those nulls were looked at
     * rather than never recorded.
     *
     * @return array<string, mixed>
     */
    private function snapshotOf(TimeEntry $entry): array
    {
        return [
            'previous_clock_in_at' => $entry->clock_in_at,
            'previous_meal_break_start_at' => $entry->meal_break_start_at,
            'previous_meal_break_end_at' => $entry->meal_break_end_at,
            'previous_clock_out_at' => $entry->clock_out_at,
            ...collect(RestBreak::fields())
                ->mapWithKeys(fn (string $field): array => ["previous_{$field}_at" => $entry->{"{$field}_at"}])
                ->all(),
            'previous_worked_minutes' => $entry->worked_minutes,
            'previous_captured_at' => now(),
        ];
    }

    /**
     * The shifts already standing on the day a request is about.
     *
     * @return Collection<int, TimeEntry>
     */
    /**
     * The shift approving would write onto: the one named, else the day's
     * own, else a new one for a day never punched.
     */
    private function targetShift(AttendanceChangeRequest $changeRequest): TimeEntry
    {
        return $changeRequest->timeEntry
            ?? $this->shiftsOn($changeRequest)->first()
            ?? new TimeEntry([
                'user_id' => $changeRequest->user_id,
                'work_date' => $changeRequest->work_date->toDateString(),
            ]);
    }

    /**
     * Another of the employee's shifts that the corrected times would share
     * hours with, if any.
     *
     * The corrected shift runs from its punch-in to its punch-out -- or to its
     * last punch while it is left open. A shift still open itself is treated
     * as running on, since nothing yet says where it stops.
     */
    private function overlappingShift(AttendanceChangeRequest $changeRequest): ?TimeEntry
    {
        $target = $this->targetShift($changeRequest);
        $corrected = $this->applyTo($target->replicate(), $changeRequest);
        $start = $corrected->clock_in_at;
        $end = $corrected->clock_out_at ?? $corrected->lastPunchAt();

        if ($start === null || $end === null) {
            return null;
        }

        return TimeEntry::query()
            ->where('user_id', $changeRequest->user_id)
            ->when($target->exists, fn ($query) => $query->whereKeyNot($target->getKey()))
            ->whereNotNull('clock_in_at')
            ->where('clock_in_at', '<', $end)
            ->where(fn ($query) => $query->whereNull('clock_out_at')->orWhere('clock_out_at', '>', $start))
            ->orderBy('clock_in_at')
            ->first();
    }

    private function shiftsOn(AttendanceChangeRequest $changeRequest): Collection
    {
        return TimeEntry::query()
            ->where('user_id', $changeRequest->user_id)
            ->whereDate('work_date', $changeRequest->work_date)
            ->orderBy('clock_in_at')
            ->get();
    }
}
