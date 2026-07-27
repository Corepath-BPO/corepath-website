<?php

use App\Models\Employee;
use App\Models\User;

it('shows the owner their 201 file page with edit access', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->get(route('my.pds.show'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('employee-201/Show')
            ->where('canEdit', true)
            ->where('employee.id', $employee->id)
            ->has('pds')
            ->has('options.educationLevels')
        );
});

it('creates the pds record on first view', function (): void {
    $employee = Employee::factory()->newHire()->create();

    expect($employee->pds()->exists())->toBeFalse();

    $this->actingAs($employee->user)->get(route('my.pds.show'))->assertOk();

    expect($employee->pds()->exists())->toBeTrue();
});

it('lets the owner update their personal details', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->put(route('my.pds.update'), [
            'surname' => 'Dela Cruz',
            'first_name' => 'Juan',
            'mobile' => '09171234567',
            'perm_same_as_residential' => true,
            'is_pwd' => false,
        ])
        ->assertRedirect();

    $pds = $employee->pdsRecord();

    expect($pds->surname)->toBe('Dela Cruz')
        ->and($pds->first_name)->toBe('Juan')
        ->and($pds->mobile)->toBe('09171234567')
        ->and($pds->perm_same_as_residential)->toBeTrue();
});

it('validates personal detail input', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->put(route('my.pds.update'), [
            'personal_email' => 'not-an-email',
            'height_m' => 99,
        ])
        ->assertSessionHasErrors(['personal_email', 'height_m']);
});

it('requires authentication to view the 201 file', function (): void {
    $this->get(route('my.pds.show'))->assertRedirect(route('login'));
});

it('returns 404 when the signed-in user has no employee record', function (): void {
    $user = User::factory()->create(['is_admin' => false]);

    $this->actingAs($user)->get(route('my.pds.show'))->assertNotFound();
});
