<?php

namespace App\Http\Requests;

use App\Models\Kpi;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreKpiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Kpi::class) === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'target' => ['nullable', 'string', 'max:150'],
            // A share of the scorecard, so it cannot exceed the whole of one.
            //
            // Deliberately not checked against the position's running total:
            // KPIs are added one at a time, and refusing the first one because
            // 30% is not yet 100% would make the page impossible to use. The
            // total is shown on screen and left to the person defining them.
            'weight' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'weight.max' => 'A single KPI cannot be worth more than the whole scorecard.',
        ];
    }
}
