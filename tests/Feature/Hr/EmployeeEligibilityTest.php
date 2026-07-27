<?php

use App\Models\Employee;
use App\Models\User;

function eligibilityPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Career Service Professional',
        'rating' => '85',
        'exam_date' => '2023-01-01',
        'exam_place' => 'Manila',
        'license_number' => '123456',
        'validity_date' => '2028-01-01',
    ], $overrides);
}

it('lets the owner add an eligibility row', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.eligibilities.store'), eligibilityPayload())
        ->assertRedirect();

    expect($employee->eligibilities()->count())->toBe(1);
});

it('lets an admin add an eligibility row for any employee', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.staff.eligibilities.store', $employee), eligibilityPayload())
        ->assertRedirect();

    expect($employee->eligibilities()->count())->toBe(1);
});

it('forbids a stranger from editing another employee eligibility', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $stranger = User::factory()->staff()->create();

    $this->actingAs($stranger)
        ->post(route('admin.staff.eligibilities.store', $employee), eligibilityPayload())
        ->assertForbidden();

    expect($employee->eligibilities()->count())->toBe(0);
});

it('validates required eligibility fields', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.eligibilities.store'), eligibilityPayload(['title' => '']))
        ->assertSessionHasErrors(['title']);
});
