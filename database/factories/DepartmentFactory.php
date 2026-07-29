<?php

namespace Database\Factories;

use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // Only the number is drawn uniquely. Marking the eight-name pool
            // unique too capped the factory at eight departments per process:
            // the ninth call retried ten thousand times and then threw, which
            // surfaced as an unrelated-looking failure in whichever test
            // happened to cross the line.
            'name' => fake()->randomElement([
                'Operations', 'Customer Support', 'Human Resources', 'Finance',
                'Information Technology', 'Quality Assurance', 'Sales', 'Training',
            ]).' '.fake()->unique()->numberBetween(1, 9999),
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
