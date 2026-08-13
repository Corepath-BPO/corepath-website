<?php

namespace Database\Factories;

use App\Models\Competency;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Competency>
 */
class CompetencyFactory extends Factory
{
    protected $model = Competency::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement([
                'Ownership',
                'Candour',
                'Craft',
                'Respect',
                'Dependability',
                'Job Knowledge',
            ]),
            'description' => fake()->sentence(12),
            'weight' => 25,
            'created_by' => null,
        ];
    }

    /**
     * A competency carrying a specific share of the appraisal.
     */
    public function weighing(float $weight): static
    {
        return $this->state(fn (array $attributes) => ['weight' => $weight]);
    }
}
