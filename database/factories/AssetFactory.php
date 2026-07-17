<?php

namespace Database\Factories;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\AssetType;
use App\Models\Asset;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Asset>
 */
class AssetFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(AssetType::cases());

        return [
            'asset_tag' => 'CP-'.fake()->unique()->numberBetween(10000, 99999),
            'type' => $type,
            'name' => $type->label(),
            'brand_model' => fake()->randomElement(['Dell Latitude 5540', 'MacBook Pro 14', 'Logitech MX', 'HP EliteBook']),
            'serial_number' => strtoupper(fake()->bothify('SN-####-????')),
            'condition' => fake()->randomElement(AssetCondition::cases()),
            'status' => AssetStatus::Available,
            'notes' => null,
        ];
    }

    public function assigned(): static
    {
        return $this->state(fn (): array => ['status' => AssetStatus::Assigned]);
    }

    public function retired(): static
    {
        return $this->state(fn (): array => ['status' => AssetStatus::Retired]);
    }
}
