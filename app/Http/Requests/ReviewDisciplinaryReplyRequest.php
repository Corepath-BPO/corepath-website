<?php

namespace App\Http\Requests;

use App\Enums\ReplyOutcome;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewDisciplinaryReplyRequest extends FormRequest
{
    /**
     * Authorised against the record in the controller, after it is confirmed
     * to belong to the employee in the URL.
     */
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
            'outcome' => ['required', Rule::enum(ReplyOutcome::class)],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'outcome.required' => 'Choose what was concluded.',
        ];
    }
}
