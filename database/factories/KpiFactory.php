<?php

namespace Database\Factories;

use App\Models\Kpi;
use App\Models\Position;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kpi>
 */
class KpiFactory extends Factory
{
    protected $model = Kpi::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'position_id' => Position::factory(),
            'name' => fake()->randomElement([
                'Customer Satisfaction',
                'Quality Assurance Score',
                'Average Handle Time',
                'Schedule Adherence',
                'First Contact Resolution',
            ]),
            'description' => fake()->sentence(12),
            'target' => fake()->randomElement(['95% or higher', '≤ 2 escalations', '90% adherence']),
            'weight' => fake()->randomElement([10, 15, 20, 25, 50]),
            'created_by' => null,
        ];
    }

    /**
     * A KPI carrying a specific share of the scorecard.
     */
    public function weighing(float $weight): static
    {
        return $this->state(fn (array $attributes) => [
            'weight' => $weight,
        ]);
    }
}
