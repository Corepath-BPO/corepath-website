<?php

namespace Database\Factories;

use App\Enums\LeaveCreditType;
use App\Models\Employee;
use App\Models\LeaveCredit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaveCredit>
 */
class LeaveCreditFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $before = fake()->randomFloat(2, 0, 20);
        $days = fake()->randomFloat(2, 0.83, 5);

        return [
            'employee_id' => Employee::factory(),
            'type' => LeaveCreditType::Accrual,
            'days' => $days,
            'balance_before' => $before,
            'balance_after' => round($before + $days, 2),
            'effective_date' => fake()->dateTimeBetween('-1 year')->format('Y-m-d'),
            'note' => null,
            'recorded_by' => null,
        ];
    }
}
