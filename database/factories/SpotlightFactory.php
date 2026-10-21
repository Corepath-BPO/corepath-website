<?php

namespace Database\Factories;

use App\Models\Spotlight;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Spotlight>
 */
class SpotlightFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'employee_id' => null,
            'image_path' => '/storage/spotlights/'.fake()->uuid().'.webp',
            'thumb_path' => '/storage/spotlight-thumbs/'.fake()->uuid().'.webp',
            'thumb_width' => 640,
            'thumb_height' => 800,
            'featured_on' => fake()->dateTimeBetween('-1 year')->format('Y-m-d'),
            'is_published' => true,
        ];
    }

    /**
     * A spotlight still being prepared, not on the public site.
     */
    public function draft(): static
    {
        return $this->state(fn (): array => ['is_published' => false]);
    }
}
