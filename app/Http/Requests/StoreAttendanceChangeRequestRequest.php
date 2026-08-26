<?php

namespace App\Http\Requests;

use App\Models\AttendanceChangeRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAttendanceChangeRequestRequest extends FormRequest
{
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
