<?php

namespace Database\Factories;

use App\Models\LearningMaterial;
use App\Models\LearningMaterialLink;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LearningMaterialLink>
 */
class LearningMaterialLinkFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'learning_material_id' => LearningMaterial::factory(),
            'label' => fake()->sentence(3),
            'url' => 'https://'.fake()->domainName().'/'.fake()->slug(2),
            'sort_order' => 0,
        ];
    }
}
