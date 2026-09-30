<?php

namespace Database\Factories;

use App\Models\LearningMaterial;
use App\Models\LearningMaterialAttachment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LearningMaterialAttachment>
 */
class LearningMaterialAttachmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->slug(3).'.pdf';

        return [
            'learning_material_id' => LearningMaterial::factory(),
            'file_path' => 'learning-materials/'.$name,
            'original_name' => $name,
            'mime_type' => 'application/pdf',
            'size' => fake()->numberBetween(1000, 500000),
            'sort_order' => 0,
        ];
    }
}
