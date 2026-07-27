<?php

use App\Models\Employee;
use App\Models\User;

function childPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Jamie Doe',
        'date_of_birth' => '2015-06-01',
    ], $overrides);
}

it('lets the owner add a child row', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.children.store'), childPayload())
        ->assertRedirect();

    expect($employee->children()->count())->toBe(1);
});

it('lets an admin add a child row for any employee', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.staff.children.store', $employee), childPayload())
        ->assertRedirect();

    expect($employee->children()->count())->toBe(1);
});

it('forbids a stranger from editing another employee child', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $stranger = User::factory()->staff()->create();

    $this->actingAs($stranger)
        ->post(route('admin.staff.children.store', $employee), childPayload())
        ->assertForbidden();

    expect($employee->children()->count())->toBe(0);
});

it('validates required child fields', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.children.store'), childPayload(['name' => '']))
        ->assertSessionHasErrors(['name']);
});
