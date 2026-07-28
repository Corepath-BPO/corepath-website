<?php

namespace Database\Factories;

use App\Enums\SalaryChangeType;
use App\Models\Employee;
use App\Models\EmployeeSalary;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeSalary>
 */
class EmployeeSalaryFactory extends Factory
{
    protected $model = EmployeeSalary::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'effective_date' => fake()->dateTimeBetween('-3 years', 'now')->format('Y-m-d'),
            'amount' => fake()->numberBetween(18000, 90000),
            'change_type' => fake()->randomElement(SalaryChangeType::cases()),
            'note' => null,
            'recorded_by' => null,
        ];
    }
}
