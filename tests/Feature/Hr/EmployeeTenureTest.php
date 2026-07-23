<?php

use App\Models\Employee;
use Illuminate\Support\Carbon;

it('computes whole years of service and a human tenure from the hire date', function () {
    Carbon::setTestNow('2026-07-09');

    $employee = Employee::factory()->make(['hire_date' => '2024-04-09']);

    expect($employee->yearsOfService())->toBe(2)
        ->and($employee->tenureForHumans())->toBe('2 years 3 months');
});

it('reports under a year without rounding up to a year', function () {
    Carbon::setTestNow('2026-07-09');

    $employee = Employee::factory()->make(['hire_date' => '2026-01-09']);

    expect($employee->yearsOfService())->toBe(0)
        ->and($employee->tenureForHumans())->toBe('6 months');
});

it('returns null tenure when the hire date is unknown', function () {
    $employee = Employee::factory()->make(['hire_date' => null]);

    expect($employee->yearsOfService())->toBeNull()
        ->and($employee->tenureForHumans())->toBeNull();
});
