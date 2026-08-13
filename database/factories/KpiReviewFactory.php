<?php

namespace Database\Factories;

use App\Enums\KpiReviewStatus;
use App\Models\Employee;
use App\Models\KpiReview;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KpiReview>
 */
class KpiReviewFactory extends Factory
{
    protected $model = KpiReview::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'period' => now()->startOfMonth()->toDateString(),
            'status' => KpiReviewStatus::Draft,
            'overall_score' => null,
            'overall_remarks' => null,
            'self_remarks' => null,
            'scored_by' => null,
        ];
    }

    /**
     * The month the review covers.
     */
    public function forPeriod(string $period): static
    {
        return $this->state(fn (array $attributes) => ['period' => $period]);
    }

    /**
     * The employee has submitted their side of it.
     */
    public function selfAssessed(): static
    {
        return $this->afterCreating(fn (KpiReview $review) => $review->markSelfAssessed());
    }

    /**
     * Scored and shown to the employee.
     */
    public function released(float $overallScore = 4.0): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => KpiReviewStatus::Released,
            'overall_score' => $overallScore,
        ])->afterCreating(fn (KpiReview $review) => $review->forceFill(['released_at' => now()])->save());
    }

    /**
     * Released and confirmed read.
     */
    public function acknowledged(float $overallScore = 4.0): static
    {
        return $this->released($overallScore)
            ->afterCreating(fn (KpiReview $review) => $review->acknowledge());
    }
}
