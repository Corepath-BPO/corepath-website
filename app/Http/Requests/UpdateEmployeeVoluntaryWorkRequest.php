<?php

namespace App\Http\Requests;

use App\Models\Employee;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEmployeeVoluntaryWorkRequest extends FormRequest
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
            'organization_name_address' => ['required', 'string', 'max:255'],
            // Month and year, the precision the native month input produces.
            // A full date is rejected rather than quietly truncated, so a
            // stale client cannot smuggle a day back in.
            'date_from' => ['nullable', 'date_format:Y-m'],
            'date_to' => ['nullable', 'date_format:Y-m', 'after_or_equal:date_from'],
            'hours' => ['nullable', 'integer', 'min:0'],
            'position_nature' => ['nullable', 'string', 'max:255'],
        ];
    }
}
