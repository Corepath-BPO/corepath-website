<?php

namespace Database\Factories;

use App\Models\CompanyPolicy;
use App\Models\CompanyPolicyAttachment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompanyPolicyAttachment>
 */
class CompanyPolicyAttachmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->slug(3).'.pdf';

        return [
            'company_policy_id' => CompanyPolicy::factory(),
            'title' => fake()->sentence(3),
            'file_path' => 'company-policies/'.$name,
            'original_name' => $name,
            'mime_type' => 'application/pdf',
            'size' => fake()->numberBetween(1000, 500000),
        ];
    }
}
