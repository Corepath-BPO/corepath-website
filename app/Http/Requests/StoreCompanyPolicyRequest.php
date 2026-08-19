<?php

namespace App\Http\Requests;

use App\Enums\Module;
use App\Enums\PolicyCategory;
use App\Support\PolicyBodyRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCompanyPolicyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessModule(Module::Company) === true;
    }

    /**
     * An editor left untouched posts its empty markup rather than nothing at
     * all, which would satisfy `required_without` and let a policy be saved
     * with neither text nor a document.
     */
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
            // Either the policy is written out or it arrives as a document.
            'body' => ['nullable', 'string', 'max:200000', 'required_without:document'],
            'document' => ['nullable', ...PolicyBodyRules::DOCUMENT],
            'document_title' => ['nullable', 'string', 'max:255'],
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
            'body.required_without' => __('Write the policy or upload the document it lives in.'),
        ];
    }
}
