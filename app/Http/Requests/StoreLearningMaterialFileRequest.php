<?php

namespace App\Http\Requests;

use App\Enums\Module;
use App\Support\LearningFileRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreLearningMaterialFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessModule(Module::Hr) === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'files' => ['required', 'array', 'max:10'],
            'files.*' => LearningFileRules::FILE,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return LearningFileRules::messages('files.*');
    }
}
