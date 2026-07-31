<?php

namespace Database\Factories;

use App\Models\PageView;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PageView>
 */
class PageViewFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'path' => '/'.fake()->slug(),
            'route_name' => null,
            'referer' => null,
            'referer_host' => null,
            // Distinct per row by default: a shared value would collapse any
            // unique-visitor count to one without the test asking for it.
            'ip_hash' => hash('sha256', fake()->unique()->uuid()),
            'user_agent' => fake()->userAgent(),
            'created_at' => now(),
        ];
    }
}
