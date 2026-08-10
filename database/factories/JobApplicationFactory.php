<?php

namespace Database\Factories;

use App\Enums\ApplicationSource;
use App\Enums\ApplicationStatus;
use App\Enums\PreferredContactMethod;
use App\Models\JobApplication;
use App\Models\JobPosting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobApplication>
 */
class JobApplicationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'job_posting_id' => JobPosting::factory(),
            'source' => fake()->randomElement(ApplicationSource::cases()),
            'source_detail' => null,
            'full_name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'current_address' => fake()->address(),
            'preferred_contact' => fake()->randomElement(PreferredContactMethod::cases()),
            'linkedin_url' => null,
            'portfolio_url' => null,
            'expected_salary' => fake()->numerify('##,###'),
            'available_from' => now()->addWeek()->toDateString(),
            'resume_path' => 'resumes/'.fake()->uuid().'.pdf',
            'status' => ApplicationStatus::New,
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'certified_information_true' => true,
            'authorized_background_check' => true,
            'certified_documents_authentic' => true,
            'consented_to_communications' => true,
            'consented_to_data_privacy' => true,
            'consented_to_drug_testing' => true,
            'signature_name' => fn (array $attributes): string => $attributes['full_name'],
            'signed_at' => now(),
        ];
    }

    /**
     * An application captured before the Electronic Employment Application form
     * existed: no source, no declarations, no signature.
     */
    public function legacy(): static
    {
        return $this->state(fn (): array => [
            'source' => null,
            'current_address' => null,
            'preferred_contact' => null,
            'certified_information_true' => false,
            'authorized_background_check' => false,
            'certified_documents_authentic' => false,
            'consented_to_communications' => false,
            'consented_to_data_privacy' => false,
            'consented_to_drug_testing' => false,
            'signature_name' => null,
            'signed_at' => null,
        ]);
    }
}
