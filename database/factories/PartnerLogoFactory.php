<?php

namespace Database\Factories;

use App\Models\PartnerLogo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PartnerLogo>
 */
class PartnerLogoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'logo_path' => '/logo.png',
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the logo should be inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
