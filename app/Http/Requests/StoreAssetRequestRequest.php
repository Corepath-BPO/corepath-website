<?php

namespace App\Http\Requests;

use App\Enums\AccountSystem;
use App\Enums\AssetType;
use App\Enums\RequestItemKind;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreAssetRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->employee !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.kind' => ['required', new Enum(RequestItemKind::class)],
            'items.*.asset_type' => ['nullable', 'required_if:items.*.kind,asset', new Enum(AssetType::class)],
            'items.*.account_system' => ['nullable', 'required_if:items.*.kind,account', new Enum(AccountSystem::class)],
            'items.*.note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
