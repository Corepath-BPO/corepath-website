<?php

namespace App\Http\Requests;

use App\Enums\Module;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCompanyProfileRequest extends FormRequest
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
            'mission' => ['nullable', 'string', 'max:20000'],
            'vision' => ['nullable', 'string', 'max:20000'],
            'core_values' => ['nullable', 'string', 'max:20000'],
        ];
    }
}
