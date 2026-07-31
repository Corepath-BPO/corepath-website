<?php

namespace Database\Factories;

use App\Models\JobApplication;
use App\Models\JobApplicationReference;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobApplicationReference>
 */
class JobApplicationReferenceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'job_application_id' => JobApplication::factory(),
            'name' => fake()->name(),
            'relationship' => fake()->randomElement([
                'Former Supervisor',
                'Former Manager',
                'Colleague',
                'Client',
                'Professor',
            ]),
            'company' => fake()->company(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'position' => 0,
        ];
    }
}
