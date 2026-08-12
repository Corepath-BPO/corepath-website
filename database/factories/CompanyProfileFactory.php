<?php

namespace Database\Factories;

use App\Models\CompanyProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompanyProfile>
 */
class CompanyProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'mission' => '<p>'.fake()->sentence(12).'</p>',
            'vision' => '<p>'.fake()->sentence(12).'</p>',
            'core_values' => '<ul><li>'.fake()->word().'</li><li>'.fake()->word().'</li></ul>',
        ];
    }

    /**
     * A profile nobody has filled in yet.
     */
    public function empty(): static
    {
        return $this->state(fn (array $attributes) => [
            'mission' => null,
            'vision' => null,
            'core_values' => null,
        ]);
    }
}
