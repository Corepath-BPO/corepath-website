<?php

namespace Database\Factories;

use App\Models\Consultation;
use App\Models\CoreSchedBooking;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CoreSchedBooking>
 */
class CoreSchedBookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'consultation_id' => Consultation::factory(),
            'uid' => fake()->unique()->uuid(),
            'sequence' => 1,
        ];
    }
}
