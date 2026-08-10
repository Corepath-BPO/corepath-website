<?php

use App\Models\Employee;
use App\Models\User;

function voluntaryWorkPayload(array $overrides = []): array
{
    return array_merge([
        'organization_name_address' => 'Red Cross — 123 Manila St, Manila',
        'date_from' => '2020-01',
        'date_to' => '2020-06',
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

it('stores the period to the month, pinned to the first', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.voluntary-works.store'), voluntaryWorkPayload([
            'date_from' => '2020-01',
            'date_to' => '2020-06',
        ]))
        ->assertRedirect();

    $work = $employee->voluntaryWorks()->first();

    // The day is not part of the record, so it is always the first.
    expect($work->date_from->toDateString())->toBe('2020-01-01');
    expect($work->date_to->toDateString())->toBe('2020-06-01');
});

it('serialises the period as month and year, never a day', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.voluntary-works.store'), voluntaryWorkPayload(['date_from' => '2020-01']));

    // What the month input on the 201 File receives. A plain date cast would
    // send 2019-12-31T16:00Z here, and the form would show December.
    expect($employee->voluntaryWorks()->first()->toArray()['date_from'])->toBe('2020-01');
});

it('pins a full date handed in by a seeder or import to the first of its month', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $work = $employee->voluntaryWorks()->create([
        'organization_name_address' => 'Red Cross — Manila',
        'date_from' => '2019-07-22',
    ]);

    expect($work->fresh()->toArray()['date_from'])->toBe('2019-07');
});

it('leaves an unanswered voluntary work period null rather than pinning it to a month', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.voluntary-works.store'), voluntaryWorkPayload([
            'date_from' => '',
            'date_to' => '',
        ]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $work = $employee->voluntaryWorks()->first();

    expect($work->date_from)->toBeNull();
    expect($work->date_to)->toBeNull();
});

it('rejects a full date where a month is expected', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.voluntary-works.store'), voluntaryWorkPayload(['date_from' => '2020-01-15']))
        ->assertSessionHasErrors('date_from');
});

it('rejects a month typo', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.voluntary-works.store'), voluntaryWorkPayload(['date_from' => '2020-13']))
        ->assertSessionHasErrors('date_from');
});

it('rejects an end month before the start month', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.voluntary-works.store'), voluntaryWorkPayload([
            'date_from' => '2020-06',
            'date_to' => '2020-03',
        ]))
        ->assertSessionHasErrors('date_to');
});

it('accepts voluntary work that started and ended in the same month', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.voluntary-works.store'), voluntaryWorkPayload([
            'date_from' => '2020-06',
            'date_to' => '2020-06',
        ]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($employee->voluntaryWorks()->count())->toBe(1);
});
