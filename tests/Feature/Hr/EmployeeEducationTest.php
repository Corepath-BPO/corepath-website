<?php

use App\Enums\EducationLevel;
use App\Models\Employee;
use App\Models\User;

function educationPayload(array $overrides = []): array
{
    return array_merge([
        'level' => EducationLevel::College->value,
        'school_name' => 'State University',
        'degree_course' => 'BS Accountancy',
        'year_graduated' => '2018',
    ], $overrides);
}

it('lets the owner add an education row', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.educations.store'), educationPayload())
        ->assertRedirect();

    expect($employee->educations()->count())->toBe(1);
});

it('lets an admin add an education row for any employee', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.staff.educations.store', $employee), educationPayload())
        ->assertRedirect();

    expect($employee->educations()->count())->toBe(1);
});

it('forbids a stranger from editing another employee education', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $stranger = User::factory()->staff()->create();

    $this->actingAs($stranger)
        ->post(route('admin.staff.educations.store', $employee), educationPayload())
        ->assertForbidden();

    expect($employee->educations()->count())->toBe(0);
});

it('validates required education fields', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.educations.store'), educationPayload(['school_name' => '', 'level' => 'nope']))
        ->assertSessionHasErrors(['school_name', 'level']);
});

it('stores attendance as years, not dates', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)->post(route('my.educations.store'), [
        'level' => 'college',
        'school_name' => 'University of San Carlos',
        'period_from' => 2017,
        'period_to' => 2021,
    ])->assertSessionHasNoErrors();

    $education = $employee->educations()->sole();

    expect($education->period_from)->toBe(2017)
        ->and($education->period_to)->toBe(2021);
});

it('rejects a period that is not a four digit year, or that ends before it starts', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)->post(route('my.educations.store'), [
        'level' => 'college',
        'school_name' => 'Somewhere',
        'period_from' => '2017-06-01',
    ])->assertSessionHasErrors('period_from');

    $this->actingAs($employee->user)->post(route('my.educations.store'), [
        'level' => 'college',
        'school_name' => 'Somewhere',
        'period_from' => 2021,
        'period_to' => 2017,
    ])->assertSessionHasErrors('period_to');

    expect($employee->educations()->count())->toBe(0);
});
