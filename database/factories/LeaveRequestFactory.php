<?php

namespace Database\Factories;

use App\Enums\LeaveDayPortion;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<LeaveRequest>
 */
class LeaveRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = Carbon::parse(fake()->dateTimeBetween('now', '+30 days'))->startOfDay();
        $end = $start->copy()->addDays(fake()->numberBetween(0, 4));

        return [
            'user_id' => User::factory()->staff(),
            'leave_type' => fake()->randomElement(LeaveType::cases()),
            'leave_type_other' => null,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'day_portion' => LeaveDayPortion::WholeDay,
            'days' => $start->diffInDays($end) + 1,
            'reason' => fake()->sentence(),
            'work_covered_by' => fake()->name(),
            'status' => LeaveStatus::Pending,
        ];
    }

    /**
     * A half day, which is only ever a single date.
     */
    public function halfDay(LeaveDayPortion $portion = LeaveDayPortion::Morning): static
    {
        return $this->state(function (array $attributes) use ($portion): array {
            $date = Carbon::parse($attributes['start_date'])->toDateString();

            return [
                'start_date' => $date,
                'end_date' => $date,
                'day_portion' => $portion,
                'days' => $portion->dayValue(),
            ];
        });
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => LeaveStatus::Approved,
            'reviewed_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => LeaveStatus::Rejected,
            'reviewed_at' => now(),
        ]);
    }
}
