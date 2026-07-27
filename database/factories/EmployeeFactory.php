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
            // An established employee, which is what most tests want. New
            // hires who must complete and certify their 201 File opt in with
            // the newHire() state -- otherwise every test's staff member would
            // be held on the 201 page by the onboarding gate.
            'declaration_required' => false,
        ];
    }

    /**
     * A new hire who still has to complete and certify their 201 File.
     */
    public function newHire(): static
    {
        return $this->state(fn (): array => [
            'declaration_required' => true,
            'declaration_blocks_app' => true,
            'file_submitted_at' => null,
        ]);
    }

    /**
     * An employee who has certified their 201 File, so it is locked.
     */
    public function certified(): static
    {
        return $this->state(fn (): array => [
            'declaration_required' => true,
            'file_submitted_at' => now(),
        ]);
    }
}
