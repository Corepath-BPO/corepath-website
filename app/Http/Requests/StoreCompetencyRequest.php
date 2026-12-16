<?php

namespace App\Http\Requests;

use App\Models\Competency;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCompetencyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Competency::class) === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            // A share of the competency half of an appraisal, so it cannot
            // exceed the whole of one.
            //
            // Deliberately not checked against the running total: the list is
            // built one competency at a time, and refusing the first because
            // 30 is not yet 100 would make the page impossible to use. The
            // total is shown on screen and left to the person defining them.
            'weight' => ['required', 'numeric', 'min:0', 'max:100'],
            // What the competency looks like in practice, one line each.
            'indicators' => ['nullable', 'array', 'max:12'],
            'indicators.*' => ['required', 'string', 'max:255'],
            // A name for each rating, 1 first. All five or none: a scale
            // with gaps would show some ratings as bare numbers.
            'levels' => ['nullable', 'array', 'size:5'],
            'levels.*' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'weight.max' => 'A single competency cannot be worth more than the whole set.',
            'levels.size' => 'Name all five levels, or leave them all blank.',
            'levels.*.required' => 'Name all five levels, or leave them all blank.',
        ];
    }
}
