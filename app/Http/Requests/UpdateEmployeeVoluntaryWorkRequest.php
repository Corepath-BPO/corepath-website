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
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'hours' => ['nullable', 'integer', 'min:0'],
            'position_nature' => ['nullable', 'string', 'max:255'],
        ];
    }
}
