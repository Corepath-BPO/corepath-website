<?php

use App\Models\Employee;
use App\Models\User;

it('shows the 201 file payload on the admin staff page', function (): void {
    $employee = Employee::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->get(route('admin.staff.show', $employee))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/staff/Show')
            ->where('file201.canEdit', true)
            ->has('file201.endpoints.pds')
            ->has('file201.pds')
            ->has('accounts')
            ->has('assets')
        );
});

it('lets an admin update a staff 201 personal record', function (): void {
    $employee = Employee::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->put(route('admin.staff.pds.update', $employee), [
            'surname' => 'Reyes',
            'sss_number' => '11-2233',
            'religion' => 'Roman Catholic',
        ])
        ->assertRedirect();

    $pds = $employee->pdsRecord();

    expect($pds->surname)->toBe('Reyes')
        ->and($pds->sss_number)->toBe('11-2233')
        ->and($pds->religion)->toBe('Roman Catholic');
});

it('saves the full 201 personal payload echoed back by the form', function (): void {
    $employee = Employee::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    // The Vue form posts back every fillable PDS field, including null booleans.
    $pds = $employee->pdsRecord();
    $payload = collect($pds->getFillable())
        ->mapWithKeys(fn (string $field): array => [$field => $pds->{$field}])
        ->put('surname', 'Bautista')
        ->all();

    $this->actingAs($admin)
        ->put(route('admin.staff.pds.update', $employee), $payload)
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($employee->pdsRecord()->surname)->toBe('Bautista');
});

it('seeds a new pds record from the employee HR fields', function (): void {
    $employee = Employee::factory()->create([
        'gender' => 'Female',
        'sss_number' => '34-5678901-2',
        'emergency_contact_name' => 'Jane Dela Cruz',
    ]);

    $pds = $employee->pdsRecord();

    expect($pds->sex)->toBe('Female')
        ->and($pds->sss_number)->toBe('34-5678901-2')
        ->and($pds->emergency_contact_name)->toBe('Jane Dela Cruz');
});

it('forbids a non-admin from updating another staff 201', function (): void {
    $employee = Employee::factory()->create();
    $stranger = User::factory()->staff()->create();

    $this->actingAs($stranger)
        ->put(route('admin.staff.pds.update', $employee), ['surname' => 'Hack'])
        ->assertForbidden();
});
