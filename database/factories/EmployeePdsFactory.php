<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\EmployeePds;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeePds>
 */
class EmployeePdsFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'surname' => fake()->lastName(),
            'first_name' => fake()->firstName(),
            'citizenship' => 'Filipino',
        ];
    }
}
