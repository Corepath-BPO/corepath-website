<?php

namespace Database\Factories;

use App\Models\JobApplication;
use App\Models\JobApplicationNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobApplicationNote>
 */
class JobApplicationNoteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'job_application_id' => JobApplication::factory(),
            'user_id' => User::factory(),
            'body' => fake()->sentence(),
        ];
    }
}
