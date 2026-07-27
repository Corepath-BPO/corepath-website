<?php

use App\Models\Employee;
use App\Models\User;

function referencePayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Juan Dela Cruz',
        'address' => '123 Manila St, Manila',
        'telephone' => '0917-123-4567',
    ], $overrides);
}

it('lets the owner add a reference row', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.references.store'), referencePayload())
        ->assertRedirect();

    expect($employee->references()->count())->toBe(1);
});

it('lets an admin add a reference row for any employee', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.staff.references.store', $employee), referencePayload())
        ->assertRedirect();

    expect($employee->references()->count())->toBe(1);
});

it('forbids a stranger from editing another employee reference', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $stranger = User::factory()->staff()->create();

    $this->actingAs($stranger)
        ->post(route('admin.staff.references.store', $employee), referencePayload())
        ->assertForbidden();

    expect($employee->references()->count())->toBe(0);
});

it('validates required reference fields', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.references.store'), referencePayload(['name' => '']))
        ->assertSessionHasErrors(['name']);
});
