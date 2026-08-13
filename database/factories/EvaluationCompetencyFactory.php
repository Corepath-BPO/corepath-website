<?php

namespace Database\Factories;

use App\Models\EvaluationCompetency;
use App\Models\PerformanceEvaluation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EvaluationCompetency>
 */
class EvaluationCompetencyFactory extends Factory
{
    protected $model = EvaluationCompetency::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'performance_evaluation_id' => PerformanceEvaluation::factory(),
            'competency_id' => null,
            'competency_name' => fake()->randomElement(['Ownership', 'Candour', 'Craft']),
            'competency_weight' => 25,
            'rating' => null,
            'remarks' => null,
            'self_rating' => null,
            'self_remarks' => null,
        ];
    }

    /**
     * A row carrying a given weight and HR's rating, for scoring arithmetic.
     */
    public function rated(float $weight, ?int $rating): static
    {
        return $this->state(fn (array $attributes) => [
            'competency_weight' => $weight,
            'rating' => $rating,
        ]);
    }
}
