<?php

use App\Models\Employee;
use App\Support\Declaration;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * A new hire who has finished the profile step but not certified their file.
 */
function newHire(): Employee
{
    $employee = Employee::factory()->newHire()->create();

    $employee->user->update(['must_change_password' => false, 'onboarded_at' => now()]);

    return $employee;
}

test('a new hire is held on the 201 file until it is certified', function () {
    $employee = newHire();

    $this->actingAs($employee->user)
        ->get(route('dashboard'))
        ->assertRedirect(route('my.pds.show'));
});

test('the 201 file itself stays reachable so it can be completed over time', function () {
    $employee = newHire();

    $this->actingAs($employee->user)->get(route('my.pds.show'))->assertOk();

    // Saving one section and coming back later is the whole point of the gate
    // allowing every 201 endpoint through.
    $this->actingAs($employee->user)
        ->post(route('my.educations.store'), [
            'level' => 'college',
            'school_name' => 'University of San Carlos',
        ])
        ->assertSessionHasNoErrors();

    expect($employee->educations()->count())->toBe(1);
});

test('certifying releases the rest of the app', function () {
    $employee = newHire();

    $this->actingAs($employee->user)
        ->post(route('my.pds.submit'), [
            'version' => Declaration::VERSION,
            'consents' => collect(Declaration::requiredConsents())
                ->mapWithKeys(fn (string $key): array => [$key => true])
                ->all(),
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($employee->user->fresh())
        ->get(route('dashboard'))
        ->assertOk();
});

test('staff who predate the declaration are never held on the 201 file', function () {
    $employee = Employee::factory()->create([
        'declaration_required' => false,
        'file_submitted_at' => null,
    ]);
    $employee->user->update(['must_change_password' => false, 'onboarded_at' => now()]);

    $this->actingAs($employee->user)
        ->get(route('dashboard'))
        ->assertOk();
});

test('logout stays reachable while the file is incomplete', function () {
    $employee = newHire();

    $this->actingAs($employee->user)
        ->post(route('logout'))
        ->assertRedirect();
});
