<?php

namespace App\Http\Requests;

use App\Models\WorkShift;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkShiftAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Only a live shift can be assigned. A retired one stays
            // resolvable for the days it already judged, but nobody new is
            // put on it.
            'work_shift_id' => [
                'required',
                Rule::exists(WorkShift::class, 'id')->where('is_active', true),
            ],
            // One schedule per employee per day: two rows on the same date
            // would make "which shift was in force" unanswerable.
            'effective_from' => [
                'required', 'date',
                Rule::unique('work_shift_assignments', 'effective_from')
                    ->where('employee_id', $this->route('employee')->id),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'effective_from.unique' => __('This employee already has a shift starting on that date. Edit or remove that one instead.'),
        ];
    }
}
