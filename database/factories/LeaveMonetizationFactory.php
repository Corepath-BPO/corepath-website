<?php

namespace Database\Factories;

use App\Enums\LeaveStatus;
use App\Models\LeaveMonetization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaveMonetization>
 */
class LeaveMonetizationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->staff(),
            'days' => fake()->randomElement([1, 2, 3, 5]),
            'reason' => fake()->sentence(),
            'status' => LeaveStatus::Pending,
        ];
    }
}
