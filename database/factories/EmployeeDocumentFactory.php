<?php

namespace Database\Factories;

use App\Enums\DocumentCategory;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeDocument>
 */
class EmployeeDocumentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->slug().'.pdf';

        return [
            'employee_id' => Employee::factory(),
            'category' => fake()->randomElement(DocumentCategory::cases()),
            'title' => fake()->optional()->sentence(3),
            'file_path' => 'employee-documents/'.fake()->uuid().'.pdf',
            'original_name' => $name,
            'mime_type' => 'application/pdf',
            'size' => fake()->numberBetween(1000, 5_000_000),
        ];
    }
}
