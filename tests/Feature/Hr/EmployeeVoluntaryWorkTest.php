<?php

use App\Models\Employee;
use App\Models\User;

function voluntaryWorkPayload(array $overrides = []): array
{
    return array_merge([
        'organization_name_address' => 'Red Cross — 123 Manila St, Manila',
        'date_from' => '2020-01-01',
        'date_to' => '2020-06-01',
        'hours' => 40,
        'position_nature' => 'Volunteer',
    ], $overrides);
}

it('lets the owner add a voluntary work row', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.voluntary-works.store'), voluntaryWorkPayload())
        ->assertRedirect();

    expect($employee->voluntaryWorks()->count())->toBe(1);
});

it('lets an admin add a voluntary work row for any employee', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.staff.voluntary-works.store', $employee), voluntaryWorkPayload())
        ->assertRedirect();

    expect($employee->voluntaryWorks()->count())->toBe(1);
});

it('forbids a stranger from editing another employee voluntary work', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $stranger = User::factory()->staff()->create();

    $this->actingAs($stranger)
        ->post(route('admin.staff.voluntary-works.store', $employee), voluntaryWorkPayload())
        ->assertForbidden();

    expect($employee->voluntaryWorks()->count())->toBe(0);
});

it('validates required voluntary work fields', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.voluntary-works.store'), voluntaryWorkPayload(['organization_name_address' => '']))
        ->assertSessionHasErrors(['organization_name_address']);
});
