<?php

use App\Models\Employee;
use App\Models\User;
use App\Support\Declaration;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * A fully accepted set of consents for the current declaration version.
 *
 * @return array<string, mixed>
 */
function acceptedDeclaration(?string $version = null): array
{
    return [
        'version' => $version ?? Declaration::VERSION,
        'consents' => collect(Declaration::requiredConsents())
            ->mapWithKeys(fn (string $key): array => [$key => true])
            ->all(),
    ];
}

test('a staff member can edit their 201 file before submitting', function () {
    $employee = Employee::factory()->create(['file_submitted_at' => null]);

    $this->actingAs($employee->user)
        ->put(route('my.pds.update'), ['surname' => 'Reyes'])
        ->assertSessionHasNoErrors();

    expect($employee->pdsRecord()->fresh()->surname)->toBe('Reyes');
});

test('submitting records the declaration and locks the file', function () {
    $employee = Employee::factory()->create(['file_submitted_at' => null]);

    $this->actingAs($employee->user)
        ->post(route('my.pds.submit'), acceptedDeclaration())
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('my.pds.show'));

    $employee->refresh();
    $declaration = $employee->declarations()->sole();

    expect($employee->hasSubmittedFile())->toBeTrue()
        ->and($declaration->version)->toBe(Declaration::VERSION)
        ->and($declaration->accepted_by)->toBe($employee->user_id)
        ->and($declaration->context)->toBe('onboarding')
        ->and($declaration->accepted_at)->not->toBeNull()
        ->and(array_keys($declaration->consents))
        ->toEqualCanonicalizing(Declaration::requiredConsents());
});

test('a staff member cannot edit their 201 file once submitted', function () {
    $employee = Employee::factory()->create(['file_submitted_at' => now()]);
    $employee->pdsRecord()->update(['surname' => 'Original']);

    $this->actingAs($employee->user)
        ->put(route('my.pds.update'), ['surname' => 'Changed'])
        ->assertForbidden();

    expect($employee->pdsRecord()->fresh()->surname)->toBe('Original');
});

test('the lock covers the related 201 sections, not just the personal details', function () {
    $employee = Employee::factory()->create(['file_submitted_at' => now()]);

    $this->actingAs($employee->user)
        ->post(route('my.educations.store'), [
            'level' => 'college',
            'school_name' => 'Somewhere State University',
        ])
        ->assertForbidden();

    expect($employee->educations()->count())->toBe(0);
});

test('an admin can still edit a submitted file', function () {
    $employee = Employee::factory()->create(['file_submitted_at' => now()]);
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->put(route('admin.staff.pds.update', $employee), ['surname' => 'Corrected'])
        ->assertSessionHasNoErrors();

    expect($employee->pdsRecord()->fresh()->surname)->toBe('Corrected');
});

test('every consent must be accepted', function () {
    $employee = Employee::factory()->create(['file_submitted_at' => null]);

    $payload = acceptedDeclaration();
    $payload['consents']['data_privacy'] = false;

    $this->actingAs($employee->user)
        ->post(route('my.pds.submit'), $payload)
        ->assertSessionHasErrors('consents.data_privacy');

    expect($employee->fresh()->hasSubmittedFile())->toBeFalse()
        ->and($employee->declarations()->count())->toBe(0);
});

test('a submission against outdated declaration wording is rejected', function () {
    $employee = Employee::factory()->create(['file_submitted_at' => null]);

    $this->actingAs($employee->user)
        ->post(route('my.pds.submit'), acceptedDeclaration('1999-01-01'))
        ->assertSessionHasErrors('version');

    expect($employee->fresh()->hasSubmittedFile())->toBeFalse();
});

test('a file cannot be submitted twice', function () {
    $employee = Employee::factory()->create(['file_submitted_at' => now()]);

    $this->actingAs($employee->user)
        ->post(route('my.pds.submit'), acceptedDeclaration())
        ->assertForbidden();

    expect($employee->declarations()->count())->toBe(0);
});

test('the 201 payload exposes submission state and the declaration text', function () {
    $employee = Employee::factory()->create(['file_submitted_at' => null]);

    $this->actingAs($employee->user)
        ->get(route('my.pds.show'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('canEdit', true)
            ->where('submission.isSubmitted', false)
            ->where('declaration.version', Declaration::VERSION)
            ->has('declaration.blocks.truthfulness')
            ->has('declaration.blocks.background_investigation')
            ->has('declaration.blocks.data_privacy')
            ->has('declaration.acknowledgment.points', 4)
            ->etc()
        );
});
