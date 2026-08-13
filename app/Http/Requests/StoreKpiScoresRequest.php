<?php

namespace App\Http\Requests;

use App\Models\KpiReview;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * HR's ratings for a month, saved as a set.
 *
 * Ratings are nullable here even though release requires all of them: HR
 * scores a scorecard over more than one sitting, and refusing a partial save
 * would mean losing the rows already filled in. Completeness is checked at
 * release, which is the moment it actually matters.
 */
class StoreKpiScoresRequest extends FormRequest
{
    public function authorize(): bool
    {
        $review = $this->route('review');

        return $review instanceof KpiReview
            && $this->user()?->can('score', $review) === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'overall_remarks' => ['nullable', 'string', 'max:5000'],
            'scores' => ['required', 'array'],
            'scores.*.id' => ['required', 'integer'],
            'scores.*.rating' => ['nullable', 'integer', 'between:1,5'],
            'scores.*.remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'scores.*.rating.between' => 'A rating runs from 1 to 5.',
        ];
    }
}
