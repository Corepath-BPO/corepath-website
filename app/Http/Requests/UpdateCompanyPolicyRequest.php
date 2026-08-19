<?php

namespace App\Http\Requests;

use App\Enums\Module;
use App\Enums\PolicyCategory;
use App\Models\CompanyPolicy;
use App\Support\PolicyBodyRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompanyPolicyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessModule(Module::Company) === true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['body' => PolicyBodyRules::normalize($this->input('body'))]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::enum(PolicyCategory::class)],
            'summary' => ['nullable', 'string', 'max:500'],
            // A document policy has no body to write. Emptying the editor on
            // one that has no file left either would leave staff a title and
            // nothing to read, so the file stands in for the text or the text
            // is required back.
            'body' => ['nullable', 'string', 'max:200000', Rule::requiredIf(
                fn (): bool => $this->policy()?->attachments()->doesntExist() ?? true,
            )],
            'effective_date' => ['nullable', 'date'],
            'is_published' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'body.required' => __('Write the policy, or attach the document it lives in first.'),
        ];
    }

    private function policy(): ?CompanyPolicy
    {
        $policy = $this->route('companyPolicy');

        return $policy instanceof CompanyPolicy ? $policy : null;
    }
}
