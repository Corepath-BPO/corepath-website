<?php

namespace Database\Factories;

use App\Enums\OvertimeStatus;
use App\Models\OvertimeRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<OvertimeRequest>
 */
class OvertimeRequestFactory extends Factory
{
    protected $model = OvertimeRequest::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $workDate = Carbon::parse(fake()->dateTimeBetween('-1 month', 'now')->format('Y-m-d'));
        $startedAt = $workDate->copy()->setTime(18, 0);
        $endedAt = $startedAt->copy()->addHours(2);

        return [
            'user_id' => User::factory()->staff(),
            'work_date' => $workDate->toDateString(),
            'started_at' => $startedAt,
            'ended_at' => $endedAt,
            'hours' => 2,
            'reason' => fake()->sentence(),
            'status' => OvertimeStatus::Pending,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (): array => [
            'status' => OvertimeStatus::Approved,
            'reviewed_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (): array => [
            'status' => OvertimeStatus::Rejected,
            'reviewed_at' => now(),
        ]);
    }
}
