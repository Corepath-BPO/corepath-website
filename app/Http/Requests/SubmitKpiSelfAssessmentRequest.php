<?php

namespace App\Http\Requests;

use App\Models\KpiReview;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The employee's side of the month: the external app's report covering every
 * KPI, and the final score it shows. Nothing else -- the KPIs themselves are
 * rated by HR.
 *
 * Submitted once and then locked, so both are required: the score and the
 * report arrive together, since a number with no evidence is a claim and a
 * report with no number is unread.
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
            'external_score' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'external_report' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'external_score.required' => 'Enter the final score shown in the report.',
            'external_report.required' => 'Upload the PDF report the score comes from.',
            'external_report.mimes' => 'The report must be a PDF.',
            'external_report.mimetypes' => 'The report must be a PDF.',
            'external_report.max' => 'The report must be 5 MB or smaller.',
        ];
    }
}
