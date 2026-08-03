<?php

namespace Database\Factories;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->sentence(6);

        return [
            'user_id' => User::factory()->admin(),
            'author_name' => null,
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->randomNumber(5),
            'excerpt' => fake()->sentence(15),
            'body' => '<p>'.implode('</p><p>', fake()->paragraphs(4)).'</p>',
            'cover_path' => null,
            'cover_alt' => null,
            'status' => PostStatus::Published,
            'published_at' => now()->subDay(),
            'is_featured' => false,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PostStatus::Draft,
            'published_at' => null,
        ]);
    }

    /**
     * Published, but dated in the future -- visible to admins, hidden publicly.
     */
    public function scheduled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PostStatus::Published,
            'published_at' => now()->addWeek(),
        ]);
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes): array => ['is_featured' => true]);
    }

    /**
     * Credited to someone who has no account here.
     */
    public function guestAuthored(string $name = 'Jane Dela Cruz'): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => null,
            'author_name' => $name,
        ]);
    }

    /**
     * Credited to nobody -- the article is the company's own.
     */
    public function unattributed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => null,
            'author_name' => null,
        ]);
    }
}
