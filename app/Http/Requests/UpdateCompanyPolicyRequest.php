<?php

namespace App\Http\Requests;

use App\Enums\Module;
use App\Enums\PolicyCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompanyPolicyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessModule(Module::Company) === true;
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
            'body' => ['required', 'string', 'max:200000'],
            'effective_date' => ['nullable', 'date'],
            'is_published' => ['boolean'],
        ];
    }
}
