<?php

namespace App\Http\Requests;

use App\Enums\LeaveDayPortion;
use App\Enums\LeaveType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Validator;

class StoreLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'leave_type' => ['required', new Enum(LeaveType::class)],
            'leave_type_other' => ['nullable', 'required_if:leave_type,others', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'day_portion' => ['required', new Enum(LeaveDayPortion::class)],
            'reason' => ['required', 'string', 'max:2000'],
            'work_covered_by' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * A missing portion is a whole day.
     *
     * Every leave filed before half days existed is one, and so is a request
     * from anything that has not learned about the field yet.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->filled('day_portion')) {
            $this->merge(['day_portion' => LeaveDayPortion::WholeDay->value]);
        }
    }

    /**
     * A half day belongs to one date.
     *
     * Half of a range is not a thing the balance can be charged for -- half
     * of which day? -- and letting it through would file three days as 1.5
     * without saying which day and a half were taken.
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $portion = LeaveDayPortion::from($this->validated('day_portion'));

                $start = Carbon::parse($this->validated('start_date'));
                $end = Carbon::parse($this->validated('end_date'));

                if ($portion->isHalfDay() && ! $start->isSameDay($end)) {
                    $validator->errors()->add(
                        'day_portion',
                        'A half day covers a single date. Set the same From and To date, or file whole days.',
                    );
                }
            },
        ];
    }
}
