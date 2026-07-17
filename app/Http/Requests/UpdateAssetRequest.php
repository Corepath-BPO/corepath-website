<?php

namespace App\Http\Requests;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\AssetType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateAssetRequest extends FormRequest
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
            'asset_tag' => [
                'nullable', 'string', 'max:255',
                Rule::unique('assets', 'asset_tag')->ignore($this->route('asset')),
            ],
            'type' => ['required', new Enum(AssetType::class)],
            'name' => ['required', 'string', 'max:255'],
            'brand_model' => ['nullable', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'condition' => ['required', new Enum(AssetCondition::class)],
            'status' => ['required', new Enum(AssetStatus::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
