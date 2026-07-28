<?php

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('editing personal details is recorded with who changed what', function () {
    $employee = Employee::factory()->newHire()->create();
    $employee->pdsRecord()->update(['surname' => 'Original']);

    $this->actingAs($employee->user)
        ->put(route('my.pds.update'), ['surname' => 'Reyes'])
        ->assertSessionHasNoErrors();

    $log = $employee->fileLogs()->where('action', 'updated')->first();

    expect($log)->not->toBeNull()
        ->and($log->section)->toBe('EmployeePds')
        ->and($log->user_id)->toBe($employee->user_id)
        // MySQL's JSON type normalises object key order, so compare by content.
        ->and($log->changes['surname'])->toEqualCanonicalizing(['from' => 'Original', 'to' => 'Reyes']);
});

test('admin edits are attributed to the admin, not the employee', function () {
    $employee = Employee::factory()->certified()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->put(route('admin.staff.pds.update', $employee), ['surname' => 'Corrected'])
        ->assertSessionHasNoErrors();

    $log = $employee->fileLogs()->where('action', 'updated')->first();

    expect($log->user_id)->toBe($admin->id);
});

test('adding and removing a section row is recorded', function () {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)->post(route('my.educations.store'), [
        'level' => 'college',
        'school_name' => 'Cebu Institute of Technology',
    ])->assertSessionHasNoErrors();

    $education = $employee->educations()->sole();

    $created = $employee->fileLogs()->where('action', 'created')->where('section', 'EmployeeEducation')->first();

    expect($created)->not->toBeNull()
        ->and($created->subject)->toBe('Cebu Institute of Technology');

    $this->actingAs($employee->user)
        ->delete(route('my.educations.destroy', $education))
        ->assertSessionHasNoErrors();

    $deleted = $employee->fileLogs()->where('action', 'deleted')->first();

    expect($deleted)->not->toBeNull()
        ->and($deleted->section)->toBe('EmployeeEducation')
        // The row is gone, so the label is the only way to tell what was removed.
        ->and($deleted->subject)->toBe('Cebu Institute of Technology');
});

test('a save that changes nothing is not recorded as history', function () {
    $employee = Employee::factory()->newHire()->create();
    $employee->pdsRecord()->update(['surname' => 'Same']);

    $before = $employee->fileLogs()->count();

    $this->actingAs($employee->user)
        ->put(route('my.pds.update'), ['surname' => 'Same'])
        ->assertSessionHasNoErrors();

    expect($employee->fileLogs()->count())->toBe($before);
});

test('the 201 payload exposes the history', function () {
    $employee = Employee::factory()->newHire()->create();
    $employee->pdsRecord()->update(['surname' => 'Logged']);

    $this->actingAs($employee->user)
        ->get(route('my.pds.show'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('history')->etc());
});
