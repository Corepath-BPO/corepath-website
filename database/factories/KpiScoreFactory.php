<?php

namespace Database\Factories;

use App\Models\KpiReview;
use App\Models\KpiScore;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KpiScore>
 */
class KpiScoreFactory extends Factory
{
    protected $model = KpiScore::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kpi_review_id' => KpiReview::factory(),
            'kpi_id' => null,
            'kpi_name' => fake()->randomElement([
                'Customer Satisfaction',
                'Quality Assurance Score',
                'Schedule Adherence',
            ]),
            'kpi_target' => '95% or higher',
            'kpi_weight' => 25,
            'rating' => null,
            'remarks' => null,
            'self_rating' => null,
            'self_remarks' => null,
        ];
    }

    /**
     * A row carrying a given weight and HR's rating, for scoring arithmetic.
     */
    public function scored(float $weight, ?int $rating): static
    {
        return $this->state(fn (array $attributes) => [
            'kpi_weight' => $weight,
            'rating' => $rating,
        ]);
    }
}
