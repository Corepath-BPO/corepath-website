<?php

use App\Enums\LdType;
use App\Models\Employee;
use App\Models\User;

function trainingPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Leadership Bootcamp',
        'date_from' => '2023-01',
        'date_to' => '2023-03',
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

it('stores the period to the month, pinned to the first', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.trainings.store'), trainingPayload([
            'date_from' => '2023-01',
            'date_to' => '2023-03',
        ]))
        ->assertRedirect();

    $training = $employee->trainings()->first();

    // The day is not part of the record, so it is always the first.
    expect($training->date_from->toDateString())->toBe('2023-01-01');
    expect($training->date_to->toDateString())->toBe('2023-03-01');
});

it('serialises the period as month and year, never a day', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.trainings.store'), trainingPayload(['date_from' => '2023-01']));

    // What the month input on the 201 File receives. A plain date cast would
    // send 2022-12-31T16:00Z here, and the form would show December.
    expect($employee->trainings()->first()->toArray()['date_from'])->toBe('2023-01');
});

it('pins a full date handed in by a seeder or import to the first of its month', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $training = $employee->trainings()->create([
        'title' => 'Safety Orientation',
        'date_from' => '2019-07-22',
    ]);

    expect($training->fresh()->toArray()['date_from'])->toBe('2019-07');
});

it('leaves an unanswered training period null rather than pinning it to a month', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.trainings.store'), trainingPayload([
            'date_from' => '',
            'date_to' => '',
        ]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $training = $employee->trainings()->first();

    expect($training->date_from)->toBeNull();
    expect($training->date_to)->toBeNull();
});

it('rejects a full date where a month is expected', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.trainings.store'), trainingPayload(['date_from' => '2023-01-15']))
        ->assertSessionHasErrors('date_from');
});

it('rejects a month typo', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.trainings.store'), trainingPayload(['date_from' => '2023-13']))
        ->assertSessionHasErrors('date_from');
});

it('rejects an end month before the start month', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.trainings.store'), trainingPayload([
            'date_from' => '2023-06',
            'date_to' => '2023-03',
        ]))
        ->assertSessionHasErrors('date_to');
});

it('accepts a training that started and ended in the same month', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.trainings.store'), trainingPayload([
            'date_from' => '2023-06',
            'date_to' => '2023-06',
        ]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($employee->trainings()->count())->toBe(1);
});
