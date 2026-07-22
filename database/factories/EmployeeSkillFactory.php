<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\EmployeeSkill;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeSkill>
 */
class EmployeeSkillFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'value' => fake()->word(),
        ];
    }
}
