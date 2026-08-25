<?php

namespace App\Http\Requests;

use App\Enums\ConsultationIndustry;
use App\Enums\EngagementType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The staffing enquiry on a role landing page.
 *
 * The longest form on the site, and deliberately the least demanding: six
 * required answers, everything else optional. A visitor on a role page has
 * already told us most of what matters by being there.
 */
class StoreRoleStaffingRequest extends FormRequest
{
    /** Matches the ceiling applied to a job applicant's resume. */
    public const MAX_FILE_KILOBYTES = 5120;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'company' => ['required', 'string', 'max:255'],
            'company_website' => ['nullable', 'string', 'max:255'],
            'industry' => ['required', Rule::enum(ConsultationIndustry::class)],
            'position_wanted' => ['required', 'string', 'max:255'],
            'headcount_wanted' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'engagement_type' => ['nullable', Rule::enum(EngagementType::class)],
            'years_experience' => ['nullable', 'integer', 'min:0', 'max:60'],
            'required_skills' => ['nullable', 'string', 'max:2000'],
            'required_systems' => ['nullable', 'string', 'max:2000'],
            'preferred_schedule' => ['nullable', 'string', 'max:255'],
            'target_start_date' => ['nullable', 'date'],
            'budget_note' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:'.self::MAX_FILE_KILOBYTES],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'first_name' => 'first name',
            'last_name' => 'last name',
            'email' => 'work email',
            'company' => 'company name',
            'company_website' => 'company website',
            'position_wanted' => 'position needed',
            'headcount_wanted' => 'number of employees needed',
            'engagement_type' => 'full-time or part-time',
            'years_experience' => 'required years of experience',
            'required_skills' => 'required skills',
            'required_systems' => 'required systems or software',
            'preferred_schedule' => 'preferred work schedule',
            'target_start_date' => 'target start date',
            'budget_note' => 'estimated budget',
            'message' => 'additional responsibilities',
            'attachment' => 'job description',
        ];
    }

    public function displayName(): string
    {
        return trim($this->string('first_name').' '.$this->string('last_name'));
    }
}
