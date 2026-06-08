<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Position;
use Illuminate\Database\Seeder;

class HrSeeder extends Seeder
{
    /**
     * Seed a starter set of BPO departments and positions.
     */
    public function run(): void
    {
        $structure = [
            'Operations' => ['Operations Manager', 'Team Leader', 'Customer Support Specialist'],
            'Human Resources' => ['HR Manager', 'HR Officer', 'Recruiter'],
            'Finance' => ['Finance Manager', 'Accountant', 'Payroll Specialist'],
            'Information Technology' => ['IT Manager', 'Systems Administrator', 'Technical Support'],
            'Quality Assurance' => ['QA Manager', 'QA Analyst'],
        ];

        foreach ($structure as $departmentName => $positions) {
            $department = Department::firstOrCreate(['name' => $departmentName]);

            foreach ($positions as $title) {
                Position::firstOrCreate([
                    'title' => $title,
                    'department_id' => $department->id,
                ]);
            }
        }
    }
}
