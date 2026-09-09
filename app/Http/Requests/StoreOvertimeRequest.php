<?php

namespace App\Http\Requests;

use App\Support\PunchSequence;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class StoreOvertimeRequest extends FormRequest
{
    /**
     * The longest overtime window that can be filed in one request.
     */
    private const MAX_HOURS = 16;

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
            'work_date' => ['required', 'date'],
            'started_at' => ['required', 'date_format:H:i'],
            // Deliberately not "after" started_at: overtime that runs to 1 AM
            // has an end time earlier on the clock than its start. The roll
            // onto the next day is settled in window() instead.
            'ended_at' => ['required', 'date_format:H:i', 'different:started_at'],
            'reason' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * The requested overtime as two timestamps, rolled past midnight if need be.
     *
     * @return array{started_at: Carbon, ended_at: Carbon}
     */
    public function window(): array
    {
        [$startedAt, $endedAt] = PunchSequence::build(
            Carbon::parse($this->validated('work_date')),
            [$this->validated('started_at'), $this->validated('ended_at')],
        );

        return ['started_at' => $startedAt, 'ended_at' => $endedAt];
    }

    /**
     * A window longer than a working day is a typo, not overtime.
     *
     * It has to be checked on the built timestamps rather than the clock
     * times, because the roll past midnight is what makes "22:00 to 02:00"
     * four hours instead of minus twenty.
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                ['started_at' => $startedAt, 'ended_at' => $endedAt] = $this->window();

                if ($startedAt->diffInHours($endedAt) > self::MAX_HOURS) {
                    $validator->errors()->add(
                        'ended_at',
                        'Overtime cannot run longer than '.self::MAX_HOURS.' hours. Check the times.',
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'started_at.date_format' => 'Enter the time the overtime started, e.g. 18:00.',
            'ended_at.date_format' => 'Enter the time the overtime ended, e.g. 21:00.',
            'ended_at.different' => 'The overtime must end at a different time than it started.',
        ];
    }
}
