<?php

namespace App\Http\Requests;

use App\Enums\AssetCondition;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class ReturnIssuanceItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'returned_at' => ['required', 'date'],
            'condition_on_return' => ['required', new Enum(AssetCondition::class)],
            'return_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
