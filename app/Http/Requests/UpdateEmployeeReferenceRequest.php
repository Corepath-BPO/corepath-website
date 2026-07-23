<?php

namespace App\Http\Requests;

use App\Models\Employee;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEmployeeReferenceRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:50'],
        ];
    }
}
