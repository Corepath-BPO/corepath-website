<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkShiftRequest extends FormRequest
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
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('work_shifts', 'name')->ignore($this->route('workShift')),
            ],
            // No rule that the end must be later than the start: a shift that
            // ends earlier ends the next morning, which is the normal case
            // here. Equal times are a full twenty-four hours.
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i'],
            // Capped at a day: a break longer than the shift would make every
            // day it judges read as over-break by hours.
            'break_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
