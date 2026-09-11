<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\WorkShift;
use App\Models\WorkShiftAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkShiftAssignment>
 */
class WorkShiftAssignmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'work_shift_id' => WorkShift::factory(),
            'effective_from' => now()->subYear()->toDateString(),
        ];
    }
}
