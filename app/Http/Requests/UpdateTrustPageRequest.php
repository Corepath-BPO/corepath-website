<?php

namespace App\Http\Requests;

use App\Enums\Module;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTrustPageRequest extends FormRequest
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
            'heading' => ['required', 'string', 'max:120'],
            'heading_highlight' => ['nullable', 'string', 'max:60'],
            // Markup, not prose: the editor's tags count toward the length.
            'intro' => ['nullable', 'string', 'max:20000'],
        ];
    }
}
