<?php

use App\Enums\AppointmentStatus;
use App\Models\Employee;
use App\Models\User;

function workExperiencePayload(array $overrides = []): array
{
    return array_merge([
        'date_from' => '2018-01-01',
        'position_title' => 'Software Engineer',
        'organization' => 'Acme Corp',
        'appointment_status' => AppointmentStatus::Permanent->value,
    ], $overrides);
}

it('lets the owner add a work experience row', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.work-experiences.store'), workExperiencePayload())
        ->assertRedirect();

    expect($employee->workExperiences()->count())->toBe(1);
});

it('lets an admin add a work experience row for any employee', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.staff.work-experiences.store', $employee), workExperiencePayload())
        ->assertRedirect();

    expect($employee->workExperiences()->count())->toBe(1);
});

it('forbids a stranger from editing another employee work experience', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $stranger = User::factory()->staff()->create();

    $this->actingAs($stranger)
        ->post(route('admin.staff.work-experiences.store', $employee), workExperiencePayload())
        ->assertForbidden();

    expect($employee->workExperiences()->count())->toBe(0);
});

it('validates required work experience fields', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.work-experiences.store'), workExperiencePayload(['position_title' => '', 'date_from' => '']))
        ->assertSessionHasErrors(['position_title', 'date_from']);
});
