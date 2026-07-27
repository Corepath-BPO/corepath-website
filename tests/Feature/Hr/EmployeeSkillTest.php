<?php

use App\Models\Employee;
use App\Models\User;

function skillPayload(array $overrides = []): array
{
    return array_merge([
        'value' => 'Public speaking',
    ], $overrides);
}

it('lets the owner add a skill row', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.skills.store'), skillPayload())
        ->assertRedirect();

    expect($employee->skills()->count())->toBe(1);
});

it('lets an admin add a skill row for any employee', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.staff.skills.store', $employee), skillPayload())
        ->assertRedirect();

    expect($employee->skills()->count())->toBe(1);
});

it('forbids a stranger from editing another employee skill', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $stranger = User::factory()->staff()->create();

    $this->actingAs($stranger)
        ->post(route('admin.staff.skills.store', $employee), skillPayload())
        ->assertForbidden();

    expect($employee->skills()->count())->toBe(0);
});

it('validates required skill fields', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.skills.store'), skillPayload(['value' => '']))
        ->assertSessionHasErrors(['value']);
});
