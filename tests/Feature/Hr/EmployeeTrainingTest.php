<?php

use App\Enums\LdType;
use App\Models\Employee;
use App\Models\User;

function trainingPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Leadership Bootcamp',
        'date_from' => '2023-01-01',
        'date_to' => '2023-01-05',
        'hours' => 40,
        'ld_type' => LdType::Managerial->value,
        'conducted_by' => 'Civil Service Commission',
    ], $overrides);
}

it('lets the owner add a training row', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.trainings.store'), trainingPayload())
        ->assertRedirect();

    expect($employee->trainings()->count())->toBe(1);
});

it('lets an admin add a training row for any employee', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.staff.trainings.store', $employee), trainingPayload())
        ->assertRedirect();

    expect($employee->trainings()->count())->toBe(1);
});

it('forbids a stranger from editing another employee training', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $stranger = User::factory()->staff()->create();

    $this->actingAs($stranger)
        ->post(route('admin.staff.trainings.store', $employee), trainingPayload())
        ->assertForbidden();

    expect($employee->trainings()->count())->toBe(0);
});

it('validates required training fields', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.trainings.store'), trainingPayload(['title' => '']))
        ->assertSessionHasErrors(['title']);
});
