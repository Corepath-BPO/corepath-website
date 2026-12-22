<?php

namespace App\Http\Requests;

use App\Enums\EvaluationRecommendation;
use App\Models\PerformanceEvaluation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * HR's competency ratings and written outcome for a half.
 *
 * Ratings are nullable even though release requires all of them: an appraisal
 * is written over more than one sitting, and refusing a partial save would
 * mean losing what has already been typed. Completeness is checked at release,
 * which is the moment it matters.
 */
class StoreEvaluationRatingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $evaluation = $this->route('evaluation');

        return $evaluation instanceof PerformanceEvaluation
            && $this->user()?->can('score', $evaluation) === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'overall_remarks' => ['nullable', 'string', 'max:5000'],
            'development_notes' => ['nullable', 'string', 'max:5000'],
            'training_needs' => ['nullable', 'string', 'max:5000'],
            'recommendation' => ['nullable', Rule::enum(EvaluationRecommendation::class)],
            'competencies' => ['required', 'array'],
            'competencies.*.id' => ['required', 'integer'],
            'competencies.*.rating' => ['nullable', 'integer', 'between:1,5'],
            'competencies.*.remarks' => ['nullable', 'string', 'max:2000'],
            'competencies.*.development_rating' => ['nullable', 'integer', 'between:1,5'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'competencies.*.rating.between' => 'A rating runs from 1 to 5.',
            'competencies.*.development_rating.between' => 'A rating runs from 1 to 5.',
        ];
    }
}
