<?php

namespace Database\Factories;

use App\Enums\JobDescriptionFileKind;
use App\Models\Employee;
use App\Models\JobDescriptionFile;
use App\Models\Position;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobDescriptionFile>
 */
class JobDescriptionFileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'owner_type' => (new Employee)->getMorphClass(),
            'owner_id' => Employee::factory(),
            'file_path' => 'job-descriptions/'.fake()->uuid().'.pdf',
            'original_name' => fake()->slug().'.pdf',
            'mime_type' => 'application/pdf',
            'size' => fake()->numberBetween(1000, 5_000_000),
        ];
    }

    public function addendum(): static
    {
        return $this->state(fn (): array => ['kind' => JobDescriptionFileKind::Addendum]);
    }

    public function forPosition(?Position $position = null): static
    {
        return $this->state(fn (): array => [
            'owner_type' => (new Position)->getMorphClass(),
            'owner_id' => $position ?? Position::factory(),
        ]);
    }
}
