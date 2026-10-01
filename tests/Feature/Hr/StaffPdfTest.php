<?php

use App\Models\Employee;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('an admin can download a staff profile pdf', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();

    $response = $this->actingAs($admin)->get(route('admin.staff.pdf', $employee));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf');
});

test('an admin can download a staff attendance pdf', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();
    TimeEntry::factory()->for($employee->user)->create(['worked_minutes' => 480]);

    $response = $this->actingAs($admin)->get(route('admin.staff.attendance-pdf', $employee));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf');
});

test('staff cannot download staff pdfs from the admin endpoints', function () {
    $staff = User::factory()->staff()->create();
    $employee = Employee::factory()->create();

    $this->actingAs($staff)->get(route('admin.staff.pdf', $employee))->assertForbidden();
    $this->actingAs($staff)->get(route('admin.staff.attendance-pdf', $employee))->assertForbidden();
});

test('a staff member can download their own attendance report pdf', function () {
    $staff = User::factory()->staff()->create();
    $staff->employee()->create([]);
    TimeEntry::factory()->for($staff)->create(['worked_minutes' => 480]);

    $response = $this->actingAs($staff)->get(route('my-time.report'));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf');
});

test('staff pdfs are named by the uppercase legal name', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();
    $employee->pds()->create(['surname' => 'Dela Cruz', 'first_name' => 'Juan', 'middle_name' => 'Santos', 'name_extension' => 'Jr']);

    $profile = $this->actingAs($admin)->get(route('admin.staff.pdf', $employee))->assertOk();
    expect($profile->headers->get('content-disposition'))->toContain('Employee-Profile-dela-cruz-juan-santos-jr.pdf');

    $timesheet = $this->get(route('admin.staff.attendance-pdf', $employee))->assertOk();
    expect($timesheet->headers->get('content-disposition'))->toContain('Timesheet-dela-cruz-juan-santos-jr.pdf');
});
