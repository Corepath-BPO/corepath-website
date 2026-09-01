<?php

namespace Database\Factories;

use App\Enums\CashAdvanceStatus;
use App\Models\CashAdvance;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashAdvance>
 */
class CashAdvanceFactory extends Factory
{
    protected $model = CashAdvance::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'amount' => fake()->randomFloat(2, 1000, 20000),
            'reason' => fake()->sentence(),
            'needed_on' => fake()->dateTimeBetween('now', '+1 month')->format('Y-m-d'),
            'status' => CashAdvanceStatus::Pending,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (): array => [
            'status' => CashAdvanceStatus::Approved,
            'reviewed_by' => User::factory(),
            'reviewed_at' => now(),
        ]);
    }

    public function declined(): static
    {
        return $this->state(fn (): array => [
            'status' => CashAdvanceStatus::Declined,
            'reviewed_by' => User::factory(),
            'reviewed_at' => now(),
        ]);
    }
}
