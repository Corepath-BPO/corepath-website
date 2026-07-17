<?php

namespace Database\Factories;

use App\Enums\AccountSystem;
use App\Models\Account;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Account>
 */
class AccountFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'issuance_id' => null,
            'system' => fake()->randomElement(AccountSystem::cases()),
            'label' => null,
            'username_or_email' => fake()->userName().'@corepath.test',
            'date_granted' => fake()->dateTimeBetween('-6 months', 'now'),
            'date_revoked' => null,
            'notes' => null,
        ];
    }

    public function revoked(): static
    {
        return $this->state(fn (): array => ['date_revoked' => now()]);
    }
}
