<?php

namespace Database\Factories;

use App\Enums\AssetCondition;
use App\Models\Asset;
use App\Models\Issuance;
use App\Models\IssuanceItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IssuanceItem>
 */
class IssuanceItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'issuance_id' => Issuance::factory(),
            'asset_id' => Asset::factory()->assigned(),
            'condition_on_issuance' => fake()->randomElement(AssetCondition::cases()),
            'returned_at' => null,
            'condition_on_return' => null,
            'return_notes' => null,
        ];
    }

    public function returned(): static
    {
        return $this->state(fn (): array => [
            'returned_at' => now(),
            'condition_on_return' => AssetCondition::Good,
        ]);
    }
}
