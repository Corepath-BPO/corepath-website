<?php

namespace Database\Factories;

use App\Models\WorkShift;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkShift>
 */
class WorkShiftFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Shift '.fake()->unique()->numberBetween(1, 9999),
            'starts_at' => '21:00:00',
            'ends_at' => '06:00:00',
            'break_minutes' => 60,
            'is_active' => true,
        ];
    }

    /**
     * A daytime shift, which finishes on the day it starts.
     */
    public function day(): static
    {
        return $this->state(fn (): array => [
            'starts_at' => '09:00:00',
            'ends_at' => '18:00:00',
        ]);
    }

    public function retired(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
