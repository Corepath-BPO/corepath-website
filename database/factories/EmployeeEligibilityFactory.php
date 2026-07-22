<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\EmployeeEligibility;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeEligibility>
 */
class EmployeeEligibilityFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'title' => fake()->randomElement(['Career Service Professional', 'Career Service Subprofessional', 'RA 1080 (Bar)', 'RA 1080 (Board)']),
            'rating' => (string) fake()->numberBetween(80, 95),
        ];
    }
}
