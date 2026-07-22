<?php

use App\Models\Employee;
use App\Models\EmployeePds;

it('creates and casts a pds record for an employee', function (): void {
    $employee = Employee::factory()->create();

    $pds = $employee->pdsRecord();
    $pds->update(['first_name' => 'Juan', 'perm_same_as_residential' => true]);

    expect($pds)->toBeInstanceOf(EmployeePds::class)
        ->and($pds->employee->is($employee))->toBeTrue()
        ->and($pds->fresh()->perm_same_as_residential)->toBeTrue()
        ->and($employee->pds()->count())->toBe(1);

    // Calling again is idempotent.
    expect($employee->pdsRecord()->id)->toBe($pds->id);
});
