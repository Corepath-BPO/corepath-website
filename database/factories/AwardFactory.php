<?php

namespace Database\Factories;

use App\Enums\AwardType;
use App\Models\Award;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Award>
 */
class AwardFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => null,
            'recipient_name' => fake()->name(),
            'recipient_title' => fake()->jobTitle(),
            'type' => AwardType::EmployeeOfTheMonth,
            'custom_title' => null,
            'awarded_on' => fake()->dateTimeBetween('-3 years', 'now')->format('Y-m-01'),
            'citation' => fake()->sentence(14),
            'photo_path' => null,
            'consent_confirmed' => true,
            'is_published' => true,
            'published_at' => now(),
        ];
    }

    /**
     * Recognised inside the company, but not shown to visitors.
     */
    public function internal(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_published' => false,
            'published_at' => null,
        ]);
    }

    public function withoutConsent(): static
    {
        return $this->state(fn (array $attributes) => [
            'consent_confirmed' => false,
            'is_published' => false,
            'published_at' => null,
        ]);
    }

    public function type(AwardType $type): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => $type,
        ]);
    }
}
