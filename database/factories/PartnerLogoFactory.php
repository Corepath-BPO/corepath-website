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
            'website_url' => null,
            'is_active' => true,
        ];
    }

    /**
     * A partner whose logo links out to their site.
     */
    public function linked(?string $url = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'website_url' => $url ?? fake()->url(),
        ]);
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
