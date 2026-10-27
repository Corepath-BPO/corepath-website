<?php

namespace App\Http\Requests;

use App\Enums\ConsultationIndustry;
use App\Enums\EngagementType;
use App\Enums\HiringTimeline;
use App\Enums\PreferredContactMethod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreConsultationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Six answers are required, and they are the six that decide whether a
     * lead can be worked at all: who they are, how to reach them, what company
     * they are, what industry, and what role they need. Everything else sharpens
     * the call rather than making it possible, so nothing else is compulsory --
     * a longer required list buys detail at the price of submissions.
     *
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
            'employee_count' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'position_wanted' => ['required', 'string', 'max:255'],
            'headcount_wanted' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'engagement_type' => ['nullable', Rule::enum(EngagementType::class)],
            'hiring_timeline' => ['nullable', Rule::enum(HiringTimeline::class)],
            'preferred_contact_method' => ['nullable', Rule::enum(PreferredContactMethod::class)],
            // A meeting in the past is a typo, not a request.
            'preferred_meeting_at' => ['nullable', 'date', 'after:now'],
            'heard_about_us' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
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
            'employee_count' => 'number of employees',
            'position_wanted' => 'role or department',
            'headcount_wanted' => 'number of employees you are considering',
            'engagement_type' => 'preferred staffing arrangement',
            'hiring_timeline' => 'start timeline',
            'preferred_contact_method' => 'preferred contact method',
            'preferred_meeting_at' => 'preferred meeting date and time',
            'heard_about_us' => 'how you heard about us',
            'message' => 'staffing needs',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'preferred_meeting_at.after' => __('Choose a meeting time in the future.'),
        ];
    }

    /**
     * The display name the queue, the emails, and the timeline all read.
     *
     * Composed once here rather than joined at each of the places that show a
     * lead, so every one of them says the same thing.
     */
    public function displayName(): string
    {
        return trim($this->string('first_name').' '.$this->string('last_name'));
    }
}
