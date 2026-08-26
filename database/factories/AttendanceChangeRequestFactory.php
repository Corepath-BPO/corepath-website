<?php

namespace Database\Factories;

use App\Enums\AttendanceRequestStatus;
use App\Models\AttendanceChangeRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<AttendanceChangeRequest>
 */
class AttendanceChangeRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $date = Carbon::parse(fake()->dateTimeBetween('-30 days', 'now'))->startOfDay();

        return [
            'user_id' => User::factory()->staff(),
            'time_entry_id' => null,
            'work_date' => $date->toDateString(),
            'requested_clock_in_at' => $date->copy()->setTime(9, 0),
            'requested_meal_break_start_at' => $date->copy()->setTime(12, 0),
            'requested_meal_break_end_at' => $date->copy()->setTime(13, 0),
            'requested_clock_out_at' => $date->copy()->setTime(18, 0),
            'reason' => fake()->sentence(12),
            'status' => AttendanceRequestStatus::Pending,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AttendanceRequestStatus::Approved,
            'reviewed_by' => User::factory()->admin(),
            'reviewed_at' => now(),
        ]);
    }

    public function declined(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AttendanceRequestStatus::Declined,
            'reviewed_by' => User::factory()->admin(),
            'reviewed_at' => now(),
        ]);
    }
}
