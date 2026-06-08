<?php

namespace Database\Factories;

use App\Enums\EmploymentStatus;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->staff(),
            'employee_number' => 'EMP-'.fake()->unique()->numberBetween(1000, 9999),
            'department_id' => Department::factory(),
            'position_id' => Position::factory(),
            'hire_date' => fake()->dateTimeBetween('-3 years', 'now'),
            'phone' => fake()->phoneNumber(),
            'employment_status' => EmploymentStatus::Active,
            'leave_balance' => fake()->randomElement([0, 5, 10, 15]),
        ];
    }
}
