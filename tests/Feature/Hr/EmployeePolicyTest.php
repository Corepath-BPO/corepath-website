<?php

use App\Models\Employee;
use App\Models\User;

it('authorizes own employee or any admin, denies other staff', function (): void {
    $owner = User::factory()->staff()->create();
    $employee = Employee::factory()->for($owner)->create();
    $admin = User::factory()->create(['is_admin' => true]);
    $stranger = User::factory()->staff()->create();

    expect($owner->can('view', $employee))->toBeTrue()
        ->and($owner->can('update', $employee))->toBeTrue()
        ->and($admin->can('view', $employee))->toBeTrue()
        ->and($admin->can('update', $employee))->toBeTrue()
        ->and($stranger->can('view', $employee))->toBeFalse()
        ->and($stranger->can('update', $employee))->toBeFalse();
});

it('stops a staff member editing their own 201 file once it is submitted', function (): void {
    $owner = User::factory()->staff()->create();
    $employee = Employee::factory()->for($owner)->create(['file_submitted_at' => now()]);
    $admin = User::factory()->create(['is_admin' => true]);

    expect($owner->can('view', $employee))->toBeTrue()
        ->and($owner->can('update', $employee))->toBeFalse()
        // HR still has to be able to correct a declared record.
        ->and($admin->can('update', $employee))->toBeTrue();
});

it('keeps staff who predate the declaration read-only without asking them to certify', function (): void {
    $owner = User::factory()->staff()->create();
    $employee = Employee::factory()->for($owner)->create([
        'declaration_required' => false,
        'file_submitted_at' => null,
    ]);

    expect($owner->can('update', $employee))->toBeFalse()
        ->and($owner->can('submitFile', $employee))->toBeFalse()
        ->and($owner->can('requestFileChange', $employee))->toBeTrue();
});
