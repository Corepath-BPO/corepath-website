<?php

use App\Models\Employee;
use App\Models\User;

it('authorizes own employee or any admin, denies other staff', function (): void {
    $owner = User::factory()->staff()->create();
    $employee = Employee::factory()->newHire()->for($owner)->create();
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
    $employee = Employee::factory()->certified()->for($owner)->create();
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

it('lets the owner update their profile even after the 201 file is locked', function (): void {
    $employee = Employee::factory()->certified()->create();

    expect($employee->user->can('update', $employee))->toBeFalse()
        ->and($employee->user->can('updateProfile', $employee))->toBeTrue();
});

it('lets an admin update any profile', function (): void {
    $employee = Employee::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    expect($admin->can('updateProfile', $employee))->toBeTrue();
});

it('forbids a stranger from updating someone else profile', function (): void {
    $employee = Employee::factory()->create();
    $stranger = User::factory()->staff()->create();

    expect($stranger->can('updateProfile', $employee))->toBeFalse();
});

it('casts interests to a list and skill level to an integer', function (): void {
    $employee = Employee::factory()->create(['interests' => ['Travel', 'Music']]);
    $skill = $employee->skills()->create(['value' => 'Excel', 'level' => '4']);

    expect($employee->fresh()->interests)->toBe(['Travel', 'Music'])
        ->and($skill->fresh()->level)->toBe(4);
});
