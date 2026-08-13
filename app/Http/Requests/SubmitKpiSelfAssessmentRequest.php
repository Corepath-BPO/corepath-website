<?php

namespace App\Http\Requests;

use App\Models\KpiReview;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The employee's own rating of their month.
 *
 * Submitted once and then locked, so unlike HR's partial saves every KPI has
 * to carry a rating: this is the whole of their side of the review, not a
 * draft they can come back to.
 */
class SubmitKpiSelfAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $review = $this->route('review');

        return $review instanceof KpiReview
            && $this->user()?->can('selfAssess', $review) === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'self_remarks' => ['nullable', 'string', 'max:5000'],
            'scores' => ['required', 'array'],
            'scores.*.id' => ['required', 'integer'],
            'scores.*.self_rating' => ['required', 'integer', 'between:1,5'],
            'scores.*.self_remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'scores.*.self_rating.required' => 'Rate every KPI before submitting — this cannot be changed afterwards.',
            'scores.*.self_rating.between' => 'A rating runs from 1 to 5.',
        ];
    }
}
