<?php

namespace App\Http\Requests;

use App\Enums\AwardType;
use App\Enums\Module;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAwardRequest extends FormRequest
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
            // Either an employee on file or a name typed by hand -- a team or
            // a colleague who has since left has no employee record to point at.
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'recipient_name' => ['required_without:employee_id', 'nullable', 'string', 'max:255'],
            'recipient_title' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::enum(AwardType::class)],
            'custom_title' => [
                Rule::requiredIf(fn (): bool => $this->input('type') === AwardType::Other->value),
                'nullable',
                'string',
                'max:255',
            ],
            'awarded_on' => ['required', 'date'],
            'citation' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_photo' => ['boolean'],
            'consent_confirmed' => ['boolean'],
            'is_published' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'recipient_name.required_without' => 'Pick a staff member or type who this award is for.',
            'custom_title.required' => 'Name the award.',
        ];
    }
}
