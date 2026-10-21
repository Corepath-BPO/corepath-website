<?php

namespace Database\Factories;

use App\Models\EmployeeTraining;
use App\Models\EmployeeTrainingCertificate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeTrainingCertificate>
 */
class EmployeeTrainingCertificateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_training_id' => EmployeeTraining::factory(),
            'employee_id' => fn (array $attributes): int => EmployeeTraining::query()->findOrFail($attributes['employee_training_id'])->employee_id,
            'file_path' => 'training-certificates/'.fake()->uuid().'.pdf',
            'original_name' => fake()->slug().'.pdf',
            'mime_type' => 'application/pdf',
            'size' => fake()->numberBetween(1000, 5_000_000),
        ];
    }
}
