<?php

namespace Database\Factories;

use App\Enums\LdType;
use App\Models\Employee;
use App\Models\EmployeeTraining;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeTraining>
 */
class EmployeeTrainingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'title' => fake()->sentence(3),
            'ld_type' => fake()->randomElement(LdType::cases()),
            'conducted_by' => fake()->company(),
        ];
    }
}
