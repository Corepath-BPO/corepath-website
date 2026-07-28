<?php

namespace App\Http\Requests;

use App\Enums\SalaryChangeType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEmployeeSalaryRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Route-level module access already gates this; the admin check keeps
        // the request honest if it is ever mounted somewhere else.
        return $this->user()?->isAdmin() === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'effective_date' => ['required', 'date'],
            // Capped well above any realistic salary rather than left open:
            // the column is decimal(12,2) and an overflow would be a silent
            // truncation of someone's pay.
            'amount' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'change_type' => ['required', Rule::enum(SalaryChangeType::class)],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
