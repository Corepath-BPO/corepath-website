<?php

namespace Database\Factories;

use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<TimeEntry>
 */
class TimeEntryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $date = Carbon::parse(fake()->dateTimeBetween('-30 days', 'now'))->startOfDay();
        $clockIn = $date->copy()->setTime(9, 0);
        $breakStart = $date->copy()->setTime(12, 0);
        $breakEnd = $date->copy()->setTime(13, 0);
        $clockOut = $date->copy()->setTime(18, 0);

        return [
            'user_id' => User::factory()->staff(),
            'work_date' => $date->toDateString(),
            'clock_in_at' => $clockIn,
            'meal_break_start_at' => $breakStart,
            'meal_break_end_at' => $breakEnd,
            'clock_out_at' => $clockOut,
            'worked_minutes' => 480,
        ];
    }

    /**
     * A shift that is currently in progress (clocked in, not out).
     */
    public function inProgress(): static
    {
        return $this->state(fn (array $attributes) => [
            'meal_break_start_at' => null,
            'meal_break_end_at' => null,
            'clock_out_at' => null,
            'worked_minutes' => null,
        ]);
    }
}
