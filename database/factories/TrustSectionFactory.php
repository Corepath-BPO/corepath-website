<?php

namespace Database\Factories;

use App\Enums\TrustIcon;
use App\Models\TrustSection;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TrustSection>
 */
class TrustSectionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = Str::title(fake()->unique()->words(3, true));

        return [
            'slug' => Str::slug($title),
            'icon' => fake()->randomElement(TrustIcon::cases()),
            'title' => $title,
            'summary' => fake()->sentence(12),
            'items' => fake()->sentences(4),
            'sort_order' => fake()->numberBetween(1, 20),
            'is_published' => true,
        ];
    }

    /**
     * A section written but not yet shown on the public page.
     */
    public function unpublished(): static
    {
        return $this->state(fn (array $attributes): array => ['is_published' => false]);
    }
}
