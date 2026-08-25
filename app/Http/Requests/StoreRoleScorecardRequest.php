<?php

namespace App\Http\Requests;

use App\Enums\ConsultationIndustry;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The short form gating the downloadable role scorecard.
 *
 * Shorter than the consultation form, but every field on it is required: a
 * scorecard sent without knowing the role or the industry cannot be tailored
 * to either, which is most of what makes it worth sending.
 */
class StoreRoleScorecardRequest extends FormRequest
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
            'company' => ['required', 'string', 'max:255'],
            'position_wanted' => ['required', 'string', 'max:255'],
            'industry' => ['required', Rule::enum(ConsultationIndustry::class)],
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
            'position_wanted' => 'role you are planning to hire',
        ];
    }

    public function displayName(): string
    {
        return trim($this->string('first_name').' '.$this->string('last_name'));
    }
}
