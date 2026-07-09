<?php

namespace Database\Factories;

use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<JobPosting>
 */
class JobPostingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->jobTitle();

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 100000),
            'department_id' => null,
            'location' => fake()->randomElement(['Remote', 'Manila', 'Cebu']),
            'employment_type' => 'Full-time',
            'description' => '<p>'.fake()->paragraph().'</p>',
            'banner_path' => null,
            'is_published' => true,
            'published_at' => now(),
            'closes_at' => null,
            'created_by' => User::factory(),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['is_published' => false, 'published_at' => null]);
    }

    public function closed(): static
    {
        return $this->state(fn (): array => ['closes_at' => now()->subDay()->toDateString()]);
    }
}
