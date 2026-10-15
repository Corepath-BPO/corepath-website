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
            // Capped so the reports below fit one request: 30 KPIs x 5MB is
            // 150MB and 30 files, inside post_max_size and max_file_uploads.
            'scores' => ['required', 'array', 'max:30'],
            'scores.*.id' => ['required', 'integer'],
            // A KPI is scored either here or by an external app, so a row
            // carrying an external score need not be self-rated as well.
            'scores.*.self_rating' => ['required_without:scores.*.external_score', 'nullable', 'integer', 'between:1,5'],
            'scores.*.self_remarks' => ['nullable', 'string', 'max:2000'],
            // The score and the app's report arrive together: a number with
            // no evidence is a claim, and a report with no number is unread.
            'scores.*.external_score' => ['nullable', 'required_with:scores.*.external_report', 'numeric', 'min:0', 'max:9999999999.99'],
            'scores.*.external_report' => ['nullable', 'required_with:scores.*.external_score', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'scores.*.self_rating.required_without' => 'Rate every KPI, or add its external score, before submitting — this cannot be changed afterwards.',
            'scores.*.self_rating.between' => 'A rating runs from 1 to 5.',
            'scores.*.external_score.required_with' => 'Enter the score shown in the uploaded report.',
            'scores.*.external_report.required_with' => 'Upload the PDF report this score comes from.',
            'scores.*.external_report.mimes' => 'The report must be a PDF.',
            'scores.*.external_report.mimetypes' => 'The report must be a PDF.',
            'scores.*.external_report.max' => 'The report must be 5 MB or smaller.',
        ];
    }
}
