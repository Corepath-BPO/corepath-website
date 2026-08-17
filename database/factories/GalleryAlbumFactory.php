<?php

namespace Database\Factories;

use App\Enums\GalleryCategory;
use App\Models\GalleryAlbum;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<GalleryAlbum>
 */
class GalleryAlbumFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(3);

        return [
            'title' => rtrim($title, '.'),
            'category' => GalleryCategory::Life,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 99999),
            'description' => fake()->paragraph(),
            'event_date' => fake()->dateTimeBetween('-2 years')->format('Y-m-d'),
            'is_published' => true,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['is_published' => false]);
    }

    /**
     * An outreach album, which belongs to the public Community Services page.
     */
    public function csr(): static
    {
        return $this->state(fn (): array => ['category' => GalleryCategory::Csr]);
    }
}
