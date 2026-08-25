<?php

namespace App\Http\Requests;

use App\Enums\ConsultationIndustry;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A request for representative candidate profiles for a specific role.
 *
 * The longest of the contact page's forms, because a profile that does not
 * match the role is worse than no profile: the required fields are the ones
 * recruitment cannot shortlist without.
 */
class StoreSampleProfileRequest extends FormRequest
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
            'years_experience' => ['nullable', 'integer', 'min:0', 'max:60'],
            'required_skills' => ['required', 'string', 'max:2000'],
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
            'position_wanted' => 'position title',
            'headcount_wanted' => 'number of employees needed',
            'years_experience' => 'required years of experience',
            'required_skills' => 'required skills',
            'required_systems' => 'required systems or software',
            'preferred_schedule' => 'preferred work schedule',
            'target_start_date' => 'target start date',
            'budget_note' => 'estimated budget or hourly rate',
            'message' => 'additional role information',
            'attachment' => 'resume or job description',
        ];
    }

    public function displayName(): string
    {
        return trim($this->string('first_name').' '.$this->string('last_name'));
    }
}
