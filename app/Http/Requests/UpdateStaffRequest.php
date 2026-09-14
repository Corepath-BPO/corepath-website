<?php

namespace App\Http\Requests;

use App\Enums\EmploymentStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $employee = $this->route('employee');

        // Only compared against a hire date that was actually sent: the rule
        // resolves the other field's value, and a null one would be read as
        // the literal string "hire_date" and fail every submission.
        $separatedOn = ['nullable', 'date', 'before_or_equal:today'];

        if ($this->filled('hire_date')) {
            $separatedOn[] = 'after_or_equal:hire_date';
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($employee?->user_id)],
            'employee_number' => ['nullable', 'string', 'max:255', Rule::unique('employees', 'employee_number')->ignore($employee?->id)],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'position_id' => ['nullable', 'integer', 'exists:positions,id'],
            // Nobody approves their own leave.
            'supervisor_id' => ['nullable', 'integer', 'exists:users,id', Rule::notIn(array_filter([$employee?->user_id]))],
            'hire_date' => ['nullable', 'date'],
            'birthdate' => ['nullable', 'date', 'before:today'],
            'phone' => ['nullable', 'string', 'max:50'],
            'employment_status' => ['required', new Enum(EmploymentStatus::class)],
            'separated_on' => $separatedOn,
        ];
    }
}
