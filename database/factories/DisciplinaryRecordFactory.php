<?php

namespace Database\Factories;

use App\Enums\DisciplinaryAction;
use App\Enums\DisciplinaryOffense;
use App\Enums\OffenseLevel;
use App\Enums\SuspensionLength;
use App\Models\DisciplinaryRecord;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DisciplinaryRecord>
 */
class DisciplinaryRecordFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'incident_date' => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'offense' => DisciplinaryOffense::Attendance,
            'offense_level' => OffenseLevel::First,
            'action' => DisciplinaryAction::WrittenWarning,
            'suspension_length' => null,
            'description' => fake()->paragraph(),
            'corrective_action' => fake()->sentence(),
            'effective_on' => fake()->dateTimeBetween('now', '+1 month')->format('Y-m-d'),
            'issued_by' => User::factory()->withModules(['hr']),
            'acknowledged_at' => null,
        ];
    }

    /**
     * Seen and confirmed by the employee.
     */
    public function acknowledged(): static
    {
        return $this->state(fn (array $attributes) => [
            'acknowledged_at' => now(),
        ]);
    }

    public function suspension(SuspensionLength $length = SuspensionLength::OneToThreeDays): static
    {
        return $this->state(fn (array $attributes) => [
            'action' => DisciplinaryAction::Suspension,
            'suspension_length' => $length,
        ]);
    }
}
