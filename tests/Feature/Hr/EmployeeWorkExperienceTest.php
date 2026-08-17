<?php

use App\Enums\AppointmentStatus;
use App\Models\Employee;
use App\Models\User;

function workExperiencePayload(array $overrides = []): array
{
    return array_merge([
        'date_from' => '2018-03',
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

it('stores the period to the month, pinned to the first', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.work-experiences.store'), workExperiencePayload([
            'date_from' => '2018-03',
            'date_to' => '2021-11',
        ]))
        ->assertRedirect();

    $experience = $employee->workExperiences()->first();

    // The day is not part of the record, so it is always the first.
    expect($experience->date_from->toDateString())->toBe('2018-03-01');
    expect($experience->date_to->toDateString())->toBe('2021-11-01');
});

it('serialises the period as month and year, never a day', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.work-experiences.store'), workExperiencePayload(['date_from' => '2018-03']));

    // What the month input on the 201 File receives. A plain date cast would
    // send 2018-02-28T16:00Z here, and the form would show February.
    expect($employee->workExperiences()->first()->toArray()['date_from'])->toBe('2018-03');
});

it('pins a full date handed in by a seeder or import to the first of its month', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $experience = $employee->workExperiences()->create([
        'date_from' => '2019-07-22',
        'position_title' => 'Analyst',
        'organization' => 'Acme',
    ]);

    expect($experience->fresh()->toArray()['date_from'])->toBe('2019-07');
});

it('rejects a full date where a month is expected', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.work-experiences.store'), workExperiencePayload(['date_from' => '2018-03-15']))
        ->assertSessionHasErrors('date_from');
});

it('rejects a bare year where a month is expected', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.work-experiences.store'), workExperiencePayload(['date_from' => '2018']))
        ->assertSessionHasErrors('date_from');
});

it('rejects a month typo', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.work-experiences.store'), workExperiencePayload(['date_from' => '2018-13']))
        ->assertSessionHasErrors('date_from');
});

it('rejects an end month before the start month', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.work-experiences.store'), workExperiencePayload([
            'date_from' => '2020-06',
            'date_to' => '2020-03',
        ]))
        ->assertSessionHasErrors('date_to');
});

it('accepts a role that started and ended in the same month', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.work-experiences.store'), workExperiencePayload([
            'date_from' => '2020-06',
            'date_to' => '2020-06',
        ]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($employee->workExperiences()->count())->toBe(1);
});

it('ignores the retired salary and government service fields', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.work-experiences.store'), workExperiencePayload([
            'monthly_salary' => 50000,
            'salary_grade_step' => '15-1',
            'is_government_service' => true,
        ]))
        ->assertRedirect();

    $experience = $employee->workExperiences()->first();

    // The columns survive for the sake of answers already given, but nothing
    // may write to them through the form any more.
    expect($experience->monthly_salary)->toBeNull();
    expect($experience->salary_grade_step)->toBeNull();
    expect($experience->is_government_service)->toBeFalse();
});

it('lets an admin edit a work experience row for any employee', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $admin = User::factory()->create(['is_admin' => true]);
    $experience = $employee->workExperiences()->create(workExperiencePayload());

    $this->actingAs($admin)
        ->put(
            route('admin.staff.work-experiences.update', [$employee, $experience]),
            workExperiencePayload(['position_title' => 'Principal Engineer']),
        )
        ->assertRedirect();

    expect($experience->fresh()->position_title)->toBe('Principal Engineer');
});
