<?php

namespace App\Http\Requests;

use App\Models\PerformanceEvaluation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The employee's own rating of their half.
 *
 * Submitted once and then locked, so unlike HR's partial saves every
 * competency has to carry a rating: this is the whole of their side of the
 * appraisal, not a draft they can come back to.
 */
class SubmitEvaluationSelfAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $evaluation = $this->route('evaluation');

        return $evaluation instanceof PerformanceEvaluation
            && $this->user()?->can('selfAssess', $evaluation) === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'self_remarks' => ['nullable', 'string', 'max:5000'],
            'competencies' => ['required', 'array'],
            'competencies.*.id' => ['required', 'integer'],
            'competencies.*.self_rating' => ['required', 'integer', 'between:1,5'],
            'competencies.*.self_remarks' => ['nullable', 'string', 'max:2000'],
            'competencies.*.development_self_rating' => ['required', 'integer', 'between:1,5'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'competencies.*.self_rating.required' => 'Rate every competency before submitting — this cannot be changed afterwards.',
            'competencies.*.self_rating.between' => 'A rating runs from 1 to 5.',
            'competencies.*.development_self_rating.required' => 'Give every competency a development level before submitting.',
            'competencies.*.development_self_rating.between' => 'A rating runs from 1 to 5.',
        ];
    }
}
