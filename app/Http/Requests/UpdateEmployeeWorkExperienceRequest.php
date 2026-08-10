<?php

namespace App\Http\Requests;

use App\Enums\AppointmentStatus;
use App\Models\Employee;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateEmployeeWorkExperienceRequest extends FormRequest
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
            // Month and year, the precision the native month input produces.
            // A full date is rejected rather than quietly truncated, so a
            // stale client cannot smuggle a day back in.
            'date_from' => ['required', 'date_format:Y-m'],
            'date_to' => ['nullable', 'date_format:Y-m', 'after_or_equal:date_from'],
            'is_current' => ['boolean'],
            'position_title' => ['required', 'string', 'max:255'],
            'organization' => ['required', 'string', 'max:255'],
            'monthly_salary' => ['nullable', 'numeric', 'min:0'],
            'salary_grade_step' => ['nullable', 'string', 'max:255'],
            'appointment_status' => ['nullable', new Enum(AppointmentStatus::class)],
            'is_government_service' => ['boolean'],
        ];
    }
}
