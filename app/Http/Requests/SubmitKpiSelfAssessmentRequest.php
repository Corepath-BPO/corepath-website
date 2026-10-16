<?php

namespace App\Http\Requests;

use App\Models\KpiReview;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The employee's side of the month, one of two ways: a rating for every KPI
 * assigned to them, or an external app's report covering all of them with the
 * final score it shows.
 *
 * Submitted once and then locked, so whichever path is taken has to be
 * complete. The score and the report arrive together: a number with no
 * evidence is a claim, and a report with no number is unread.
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
            'scores' => ['required_without:external_report', 'array', 'max:30'],
            'scores.*.id' => ['required', 'integer'],
            'scores.*.self_rating' => ['required_without:external_report', 'nullable', 'integer', 'between:1,5'],
            'scores.*.self_remarks' => ['nullable', 'string', 'max:2000'],
            'external_score' => ['nullable', 'required_with:external_report', 'numeric', 'min:0', 'max:9999999999.99'],
            'external_report' => ['nullable', 'required_with:external_score', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'scores.required_without' => 'Rate your KPIs, or upload your external report.',
            'scores.*.self_rating.required_without' => 'Rate every KPI before submitting — this cannot be changed afterwards.',
            'scores.*.self_rating.between' => 'A rating runs from 1 to 5.',
            'external_score.required_with' => 'Enter the final score shown in the report.',
            'external_report.required_with' => 'Upload the PDF report the score comes from.',
            'external_report.mimes' => 'The report must be a PDF.',
            'external_report.mimetypes' => 'The report must be a PDF.',
            'external_report.max' => 'The report must be 5 MB or smaller.',
        ];
    }
}
