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

    /**
     * Long enough for ArticleBody::split() to find a mid-article break.
     */
    public function longBody(): static
    {
        return $this->state(fn (array $attributes): array => [
            'body' => '<p>'.implode('</p><p>', fake()->paragraphs(10)).'</p>',
        ]);
    }

    /**
     * Carrying the links and the offer that turn a reader into a lead.
     *
     * @param  list<string>  $serviceLinks
     */
    public function converting(
        array $serviceLinks = ['roles.offshore-bookkeeper'],
        ?string $checklistKey = 'offshore-readiness',
    ): static {
        return $this->state(fn (array $attributes): array => [
            'service_links' => $serviceLinks,
            'checklist_key' => $checklistKey,
        ]);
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
