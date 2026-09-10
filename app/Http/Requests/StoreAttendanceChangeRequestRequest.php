<?php

namespace App\Http\Requests;

use App\Models\AttendanceChangeRequest;
use App\Models\TimeEntry;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAttendanceChangeRequestRequest extends FormRequest
{
    /**
     * The requester's shifts on the day being corrected, resolved once.
     *
     * @var Collection<int, TimeEntry>|null
     */
    private ?Collection $shiftsOnWorkDate = null;

    /**
     * Bind a day-level request to the shift it can only be about.
     *
     * The correction form names the shift when it is opened from one, and
     * carries a date alone when it is opened from the page header. An unnamed
     * request against a day that already holds exactly one shift is a
     * correction to that shift and has to be resolved to it here, because
     * approving an unbound request creates a shift: left unbound, the
     * corrected times are filed as a second shift standing beside the wrong
     * ones they were meant to replace, and the day is counted twice.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('time_entry_id')) {
            return;
        }

        $shifts = $this->shiftsOnWorkDate();

        if ($shifts->count() === 1) {
            $this->merge(['time_entry_id' => $shifts->first()->id]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Scoped to the requester: a shift id belonging to somebody else
            // must not resolve, or the reason field becomes a way to rewrite a
            // colleague's timesheet.
            'time_entry_id' => [
                'nullable',
                'integer',
                Rule::exists('time_entries', 'id')->where('user_id', $this->user()?->id),
            ],
            // A correction is always about a day already worked. Tomorrow's
            // shift has nothing to correct yet.
            'work_date' => ['required', 'date', 'before_or_equal:today'],
            'clock_in' => ['nullable', 'date_format:H:i'],
            'meal_break_start' => ['nullable', 'date_format:H:i'],
            'meal_break_end' => ['nullable', 'date_format:H:i'],
            'clock_out' => ['nullable', 'date_format:H:i'],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    /**
     * Checks that have to run whether or not the field they report on was
     * submitted at all.
     *
     * Neither belongs in rules(): a rule on a nullable attribute is skipped
     * when the attribute is absent, and "no times were given" and "no shift
     * was named" are precisely the absent cases.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            $this->atLeastOnePunch(...),
            $this->theShiftIsNamedWhenTheDayHasSeveral(...),
            $this->noOpenRequestForTheSameShift(...),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.min' => 'Please explain what happened in a little more detail.',
            'work_date.before_or_equal' => 'You can only ask for a correction to a day already worked.',
        ];
    }

    /**
     * A request with no times on it asks for nothing.
     *
     * Reported against clock_in because it is the first field on the form, so
     * the message lands where someone is already looking.
     */
    private function atLeastOnePunch(Validator $validator): void
    {
        $punches = array_filter(
            [
                $this->input('clock_in'),
                $this->input('meal_break_start'),
                $this->input('meal_break_end'),
                $this->input('clock_out'),
            ],
            fn (mixed $time): bool => $time !== null && $time !== '',
        );

        if ($punches === []) {
            $validator->errors()->add('clock_in', 'Give at least one corrected time.');
        }
    }

    /**
     * A day holding more than one shift has to say which one.
     *
     * Only the employee knows whether the times describe the shift they
     * worked in the morning or the call-in that followed it, and a guess
     * would rewrite one of the two. Days with one shift or none never reach
     * here -- the first is bound in prepareForValidation(), the second is the
     * missed punch-in that approving is meant to create.
     */
    private function theShiftIsNamedWhenTheDayHasSeveral(Validator $validator): void
    {
        if ($this->filled('time_entry_id') || $this->shiftsOnWorkDate()->count() < 2) {
            return;
        }

        $validator->errors()->add(
            'time_entry_id',
            'That day already has more than one shift on it. Open the shift you want corrected and ask from there.',
        );
    }

    /**
     * @return Collection<int, TimeEntry>
     */
    private function shiftsOnWorkDate(): Collection
    {
        if ($this->shiftsOnWorkDate !== null) {
            return $this->shiftsOnWorkDate;
        }

        // Runs before validation, so the date is whatever was posted: an
        // unparseable one resolves to no shifts and the date rule reports it.
        $workDate = $this->filled('work_date')
            ? rescue(fn (): Carbon => Carbon::parse($this->input('work_date')), null, false)
            : null;

        if ($this->user() === null || $workDate === null) {
            return $this->shiftsOnWorkDate = collect();
        }

        $started = TimeEntry::query()
            ->where('user_id', $this->user()->id)
            ->whereDate('work_date', $workDate)
            ->orderBy('clock_in_at')
            ->get();

        if ($started->isNotEmpty()) {
            return $this->shiftsOnWorkDate = $started;
        }

        // A shift belongs to the date it began, so a night shift punched out
        // at six in the morning leaves that morning's date holding nothing --
        // and that date is exactly what someone correcting the shift they
        // just finished will pick. Fall back to the shift that ended on it.
        // Only as a fallback: on a night roster every date is the morning
        // after something, and a shift already begun that evening is the one
        // meant by "today".
        return $this->shiftsOnWorkDate = TimeEntry::query()
            ->where('user_id', $this->user()->id)
            ->whereDate('clock_out_at', $workDate)
            ->orderBy('clock_in_at')
            ->get();
    }

    /**
     * One open request per shift.
     *
     * A second ask on the same shift cannot be acted on independently -- the
     * first approval rewrites the punches the second was written against --
     * and it doubles the queue for one problem.
     */
    private function noOpenRequestForTheSameShift(Validator $validator): void
    {
        $entryId = $this->input('time_entry_id');
        $workDate = $this->input('work_date');

        if ($entryId === null && $workDate === null) {
            return;
        }

        $exists = AttendanceChangeRequest::query()
            ->pending()
            ->where('user_id', $this->user()?->id)
            ->when(
                $entryId === null || $entryId === '',
                // A day with no shift on it is identified by its date alone.
                fn ($query) => $query->whereNull('time_entry_id')->whereDate('work_date', $workDate),
                fn ($query) => $query->where('time_entry_id', $entryId),
            )
            ->exists();

        if ($exists) {
            $validator->errors()->add(
                'time_entry_id',
                'You already have a correction request pending for this shift.',
            );
        }
    }
}
