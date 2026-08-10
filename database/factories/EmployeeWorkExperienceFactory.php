<?php

namespace Database\Factories;

use App\Enums\AppointmentStatus;
use App\Models\Employee;
use App\Models\EmployeeWorkExperience;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeWorkExperience>
 */
class EmployeeWorkExperienceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            // First of the month: the day is not part of the record.
            'date_from' => fake()->dateTimeBetween('-8 years', '-1 year')->format('Y-m-01'),
            'position_title' => fake()->jobTitle(),
            'organization' => fake()->company(),
            'appointment_status' => fake()->randomElement(AppointmentStatus::cases()),
        ];
    }
}
