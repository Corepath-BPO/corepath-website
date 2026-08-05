<?php

namespace Database\Factories;

use App\Enums\ConsultationStatus;
use App\Models\Consultation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Consultation>
 */
class ConsultationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->optional()->phoneNumber(),
            'company' => fake()->optional()->company(),
            'position_wanted' => fake()->optional()->jobTitle(),
            'message' => fake()->paragraph(),
            'status' => ConsultationStatus::New,
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
        ];
    }

    /**
     * A lead someone owns and owes a follow-up on, already past its date.
     */
    public function overdue(): self
    {
        return $this->state([
            'status' => ConsultationStatus::Contacted,
            'assigned_to' => User::factory(),
            'follow_up_at' => today()->subDays(3),
        ]);
    }
}
