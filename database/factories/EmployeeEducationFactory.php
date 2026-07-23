<?php

namespace Database\Factories;

use App\Enums\EducationLevel;
use App\Models\Employee;
use App\Models\EmployeeEducation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeEducation>
 */
class EmployeeEducationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'level' => fake()->randomElement(EducationLevel::cases()),
            'school_name' => fake()->company().' University',
            'degree_course' => 'BS '.fake()->word(),
            'year_graduated' => (string) fake()->numberBetween(2000, 2022),
        ];
    }
}
