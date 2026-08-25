<?php

namespace Database\Factories;

use App\Enums\MarketingTool;
use App\Models\ToolUsage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ToolUsage>
 */
class ToolUsageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $score = fake()->numberBetween(0, 20);

        return [
            'token' => (string) Str::uuid(),
            'tool' => MarketingTool::ReadinessAssessment,
            'score' => $score,
            'band' => match (true) {
                $score >= 16 => 'Ready to Build',
                $score >= 10 => 'Nearly Ready',
                default => 'Preparation Recommended',
            },
            'results' => ['answers' => fake()->randomElements(['yes', 'partly', 'no'], 10, true)],
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
        ];
    }

    /**
     * A run of the savings calculator instead.
     */
    public function savings(): static
    {
        return $this->state(fn (array $attributes): array => [
            'tool' => MarketingTool::SavingsCalculator,
            'score' => null,
            'band' => null,
            'estimated_annual_savings' => fake()->randomFloat(2, 10000, 120000),
            'results' => [
                'role' => fake()->jobTitle(),
                'wage' => 28,
                'hours_per_week' => 40,
                'corepath_rate' => 12,
            ],
        ]);
    }
}
