<?php

namespace Database\Factories;

use App\Models\GalleryAlbum;
use App\Models\GalleryImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GalleryImage>
 */
class GalleryImageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->uuid();

        return [
            'gallery_album_id' => GalleryAlbum::factory(),
            'path' => "/storage/gallery/{$name}.webp",
            'thumb_path' => "/storage/gallery-thumbs/{$name}.webp",
            'caption' => fake()->boolean(40) ? fake()->sentence(4) : null,
            'width' => 640,
            'height' => 480,
            'sort_order' => 0,
        ];
    }
}
