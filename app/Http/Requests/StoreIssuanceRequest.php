<?php

namespace App\Http\Requests;

use App\Enums\AccountSystem;
use App\Enums\AssetStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class StoreIssuanceRequest extends FormRequest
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
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')],
            'issued_date' => ['required', 'date'],
            'supervisor_id' => ['nullable', 'integer', Rule::exists('employees', 'id')],
            'notes' => ['nullable', 'string', 'max:2000'],
            'finalize' => ['boolean'],
            'request_id' => ['nullable', 'integer', Rule::exists('asset_requests', 'id')],

            'asset_ids' => ['array'],
            'asset_ids.*' => ['integer', Rule::exists('assets', 'id')->where('status', AssetStatus::Available->value)],

            'accounts' => ['array'],
            'accounts.*.system' => ['required', new Enum(AccountSystem::class)],
            'accounts.*.label' => ['nullable', 'string', 'max:255'],
            'accounts.*.username_or_email' => ['required', 'string', 'max:255'],

            'issuer_signature' => ['nullable', 'string'],
        ];
    }
}
