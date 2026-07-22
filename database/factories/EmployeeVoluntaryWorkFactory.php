<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\EmployeeVoluntaryWork;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeVoluntaryWork>
 */
class EmployeeVoluntaryWorkFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'organization_name_address' => fake()->company().' — '.fake()->address(),
            'position_nature' => fake()->jobTitle(),
        ];
    }
}
