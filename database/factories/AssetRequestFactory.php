<?php

namespace Database\Factories;

use App\Enums\RequestStatus;
use App\Models\AssetRequest;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssetRequest>
 */
class AssetRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'status' => RequestStatus::Pending,
            'note' => fake()->optional()->sentence(),
            'reviewed_by_user_id' => null,
            'reviewed_at' => null,
            'decision_reason' => null,
            'issuance_id' => null,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (): array => [
            'status' => RequestStatus::Approved,
            'reviewed_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (): array => [
            'status' => RequestStatus::Rejected,
            'reviewed_at' => now(),
            'decision_reason' => fake()->sentence(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (): array => ['status' => RequestStatus::Cancelled]);
    }

    public function fulfilled(): static
    {
        return $this->state(fn (): array => [
            'status' => RequestStatus::Fulfilled,
            'reviewed_at' => now(),
        ]);
    }
}
