<?php

use App\Models\Employee;
use App\Models\EmployeeChild;
use App\Models\User;
use App\Support\EmployeeFilePayload;

/**
 * The 201 form binds these values straight into native date inputs, which only
 * accept Y-m-d. A Carbon JSON-encodes to a UTC ISO string that the input
 * rejects outright -- and because the app runs in Asia/Manila (UTC+8), the
 * conversion also lands on the previous day.
 */
it('exposes the pds birthdate as Y-m-d, not a UTC ISO string', function (): void {
    $employee = Employee::factory()->create();
    $employee->pdsRecord()->update(['date_of_birth' => '1990-05-12']);

    $payload = EmployeeFilePayload::for($employee->fresh(), true);

    expect($payload['pds']['date_of_birth'])->toBe('1990-05-12');
});

it('keeps the birthdate intact through a full JSON encode', function (): void {
    $employee = Employee::factory()->create();
    $employee->pdsRecord()->update(['date_of_birth' => '1990-05-12']);

    $payload = EmployeeFilePayload::for($employee->fresh(), true);
    $encoded = json_decode(json_encode($payload), true);

    expect($encoded['pds']['date_of_birth'])->toBe('1990-05-12');
});

it('leaves a null birthdate null rather than formatting it', function (): void {
    $employee = Employee::factory()->create();
    $employee->pdsRecord()->update(['date_of_birth' => null]);

    $payload = EmployeeFilePayload::for($employee->fresh(), true);

    expect($payload['pds']['date_of_birth'])->toBeNull();
});

it('still returns a Carbon when the attribute is read directly', function (): void {
    $employee = Employee::factory()->create();
    $pds = $employee->pdsRecord();
    $pds->update(['date_of_birth' => '1990-05-12']);

    expect($pds->fresh()->date_of_birth)->toBeInstanceOf(DateTimeInterface::class)
        ->and($pds->fresh()->date_of_birth->format('Y-m-d'))->toBe('1990-05-12');
});

it('serializes repeating-section dates as Y-m-d too', function (): void {
    $employee = Employee::factory()->create();
    EmployeeChild::factory()->for($employee)->create(['date_of_birth' => '2015-01-01']);

    $payload = EmployeeFilePayload::for($employee->fresh(), true);
    $encoded = json_decode(json_encode($payload), true);

    expect($encoded['children'][0]['date_of_birth'])->toBe('2015-01-01');
});

/**
 * The birthdate is stored twice -- employees.birthdate, which HR set and which
 * the birthday calendar and the age report read, and employee_pds.date_of_birth
 * on the 201 File. The PDS is seeded from the employee record once and then
 * edited on its own, so without a sync the two drift and whichever page you are
 * not looking at shows the old date.
 */
it('lets an admin set a birthdate from the staff form', function (): void {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['birthdate' => null]);

    $this
        ->actingAs($admin)
        ->put(route('admin.staff.update', $employee), [
            'name' => $employee->user->name,
            'email' => $employee->user->email,
            'employment_status' => $employee->employment_status->value,
            'birthdate' => '1990-05-12',
        ])
        ->assertRedirect();

    expect($employee->refresh()->birthdate?->toDateString())->toBe('1990-05-12');
});

it('writes an admin birthdate through to the 201 file', function (): void {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['birthdate' => null]);
    $employee->pdsRecord();

    $this
        ->actingAs($admin)
        ->put(route('admin.staff.update', $employee), [
            'name' => $employee->user->name,
            'email' => $employee->user->email,
            'employment_status' => $employee->employment_status->value,
            'birthdate' => '1990-05-12',
        ]);

    expect($employee->pds()->sole()->date_of_birth?->toDateString())->toBe('1990-05-12');
});

it('writes a 201 file birthdate back to the employee record', function (): void {
    $employee = Employee::factory()->create(['birthdate' => '1980-01-01']);

    $employee->pdsRecord()->update(['date_of_birth' => '1990-05-12']);

    expect($employee->refresh()->birthdate?->toDateString())->toBe('1990-05-12');
});

it('clears both sides when a birthdate is removed', function (): void {
    $employee = Employee::factory()->create(['birthdate' => '1990-05-12']);
    $employee->pdsRecord();

    $employee->update(['birthdate' => null]);

    expect($employee->refresh()->birthdate)->toBeNull()
        ->and($employee->pds()->sole()->date_of_birth)->toBeNull();
});

it('does not start a 201 file just because a birthdate was saved', function (): void {
    $employee = Employee::factory()->create(['birthdate' => null]);

    $employee->update(['birthdate' => '1990-05-12']);

    expect($employee->pds()->exists())->toBeFalse();
});

it('rejects a birthdate in the future', function (): void {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();

    $this
        ->actingAs($admin)
        ->put(route('admin.staff.update', $employee), [
            'name' => $employee->user->name,
            'email' => $employee->user->email,
            'employment_status' => $employee->employment_status->value,
            'birthdate' => now()->addDay()->toDateString(),
        ])
        ->assertSessionHasErrors('birthdate');
});
