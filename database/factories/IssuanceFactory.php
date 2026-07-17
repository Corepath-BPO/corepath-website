<?php

namespace Database\Factories;

use App\Enums\IssuanceStatus;
use App\Models\Employee;
use App\Models\Issuance;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Issuance>
 */
class IssuanceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'issued_date' => fake()->dateTimeBetween('-6 months', 'now'),
            'supervisor_id' => null,
            'issued_by_user_id' => User::factory(),
            'status' => IssuanceStatus::Pending,
            'notes' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['status' => IssuanceStatus::Draft]);
    }

    public function acknowledged(): static
    {
        return $this->state(fn (): array => [
            'status' => IssuanceStatus::Acknowledged,
            'employee_signature_path' => 'signatures/employee-'.fake()->uuid().'.png',
            'employee_signed_at' => now(),
        ]);
    }

    public function returned(): static
    {
        return $this->state(fn (): array => ['status' => IssuanceStatus::Returned]);
    }
}
