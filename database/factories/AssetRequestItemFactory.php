<?php

namespace Database\Factories;

use App\Enums\AccountSystem;
use App\Enums\AssetType;
use App\Enums\RequestItemKind;
use App\Models\AssetRequest;
use App\Models\AssetRequestItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssetRequestItem>
 */
class AssetRequestItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'asset_request_id' => AssetRequest::factory(),
            'kind' => RequestItemKind::Asset,
            'asset_type' => fake()->randomElement(AssetType::cases()),
            'account_system' => null,
            'note' => null,
        ];
    }

    public function account(): static
    {
        return $this->state(fn (): array => [
            'kind' => RequestItemKind::Account,
            'asset_type' => null,
            'account_system' => fake()->randomElement(AccountSystem::cases()),
        ]);
    }
}
