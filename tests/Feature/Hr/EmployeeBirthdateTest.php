<?php

use App\Models\Employee;
use App\Models\EmployeeChild;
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
