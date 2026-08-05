<?php

namespace App\Http\Requests;

use App\Enums\ConsultationStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateConsultationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * Every field is `sometimes`, because the queue sets a status from a
     * dropdown without knowing or touching the lead's owner and follow-up
     * date. Requiring all three would make the list overwrite the two fields
     * it never showed.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'required', Rule::enum(ConsultationStatus::class)],
            'assigned_to' => ['sometimes', 'nullable', Rule::exists('users', 'id')],
            'follow_up_at' => ['sometimes', 'nullable', 'date'],
        ];
    }
}
