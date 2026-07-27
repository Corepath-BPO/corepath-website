<?php

namespace App\Http\Requests;

use App\Enums\EducationLevel;
use App\Models\Employee;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateEmployeeEducationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $employee = $this->route('employee');

        // Self routes have no {employee}; fall back to the current user's employee.
        $employee ??= $this->user()?->employee;

        return $employee instanceof Employee
            && $this->user()?->can('update', $employee) === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'level' => ['required', new Enum(EducationLevel::class)],
            'school_name' => ['required', 'string', 'max:255'],
            'degree_course' => ['nullable', 'string', 'max:255'],
            // Four-digit years. The upper bound allows for enrolments that
            // have not finished yet without accepting a typo like 20255.
            'period_from' => ['nullable', 'integer', 'digits:4', 'min:1900', 'max:'.(date('Y') + 10)],
            'period_to' => ['nullable', 'integer', 'digits:4', 'min:1900', 'max:'.(date('Y') + 10), 'gte:period_from'],
            'highest_level_units' => ['nullable', 'string', 'max:255'],
            'year_graduated' => ['nullable', 'string', 'max:9'],
            'honors' => ['nullable', 'string', 'max:255'],
        ];
    }
}
