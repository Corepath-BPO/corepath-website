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

test('an existing staff member who has not certified is prompted, not locked out', function () {
    // What the backfill migration produces: an established employee who must
    // certify, but whose work is not withheld while they get round to it.
    $employee = Employee::factory()->create([
        'declaration_required' => true,
        'declaration_blocks_app' => false,
        'file_submitted_at' => null,
    ]);
    $employee->user->update(['must_change_password' => false, 'onboarded_at' => now()]);

    // The whole app stays open -- the time clock especially, since blocking it
    // over a consent form would stop someone starting their shift.
    $this->actingAs($employee->user)->get(route('dashboard'))->assertOk();
    $this->actingAs($employee->user)->get(route('my-time'))->assertOk();
    $this->actingAs($employee->user)->get(route('leaves.index'))->assertOk();

    // They are told, via a shared prop the layout renders as a banner.
    $this->actingAs($employee->user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('pendingDeclaration', true)->etc());

    // And their file stays editable until they submit, so they can correct it
    // before certifying rather than signing something they cannot change.
    $this->actingAs($employee->user)
        ->put(route('my.pds.update'), ['surname' => 'Corrected'])
        ->assertSessionHasNoErrors();
});

test('the prompt disappears once they certify', function () {
    $employee = Employee::factory()->create([
        'declaration_required' => true,
        'declaration_blocks_app' => false,
        'file_submitted_at' => null,
    ]);
    $employee->user->update(['must_change_password' => false, 'onboarded_at' => now()]);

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
        ->assertInertia(fn ($page) => $page->where('pendingDeclaration', false)->etc());
});

test('the certification prompt is shared on every page, not just the sheet', function () {
    $employee = Employee::factory()->create([
        'declaration_required' => true,
        'declaration_blocks_app' => false,
        'file_submitted_at' => null,
    ]);
    $employee->user->update(['must_change_password' => false, 'onboarded_at' => now()]);

    // The banner renders from a shared prop, so it has to be present on pages
    // that know nothing about the declaration.
    foreach (['dashboard', 'my-time', 'my-assets'] as $route) {
        $this->actingAs($employee->user)
            ->get(route($route))
            ->assertInertia(fn ($page) => $page->where('pendingDeclaration', true)->etc());
    }
});

test('nobody else is prompted', function () {
    // Certified.
    $certified = Employee::factory()->certified()->create();
    $certified->user->update(['must_change_password' => false, 'onboarded_at' => now()]);

    // Exempt: employed before the declaration existed.
    $exempt = Employee::factory()->create(['declaration_required' => false]);
    $exempt->user->update(['must_change_password' => false, 'onboarded_at' => now()]);

    foreach ([$certified, $exempt] as $employee) {
        $this->actingAs($employee->user)
            ->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->where('pendingDeclaration', false)->etc());
    }
});
