<?php

namespace App\Http\Requests;

use App\Enums\ConsultationIndustry;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The staffing enquiry on an industry landing page.
 *
 * Six answers are required and they are the six a recruiter cannot start
 * without: who you are, how to reach you, what company, what industry, and
 * what role. The rest sharpens the shortlist rather than making it possible.
 */
class StoreIndustryStaffingRequest extends FormRequest
{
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
            'required_systems' => ['nullable', 'string', 'max:2000'],
            'preferred_schedule' => ['nullable', 'string', 'max:255'],
            'target_start_date' => ['nullable', 'date'],
            'message' => ['nullable', 'string', 'max:5000'],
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
            'position_wanted' => 'role needed',
            'headcount_wanted' => 'number of employees needed',
            'required_systems' => 'required systems or software',
            'preferred_schedule' => 'preferred work schedule',
            'target_start_date' => 'target start date',
            'message' => 'additional information',
        ];
    }

    public function displayName(): string
    {
        return trim($this->string('first_name').' '.$this->string('last_name'));
    }
}
