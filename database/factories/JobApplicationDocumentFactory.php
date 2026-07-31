<?php

namespace Database\Factories;

use App\Enums\ApplicationDocumentType;
use App\Models\JobApplication;
use App\Models\JobApplicationDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobApplicationDocument>
 */
class JobApplicationDocumentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'job_application_id' => JobApplication::factory(),
            'type' => fake()->randomElement(ApplicationDocumentType::cases()),
            'path' => 'application-documents/'.fake()->uuid().'.pdf',
            'original_name' => fake()->word().'.pdf',
            'size' => fake()->numberBetween(20_000, 2_000_000),
            'mime_type' => 'application/pdf',
        ];
    }
}
