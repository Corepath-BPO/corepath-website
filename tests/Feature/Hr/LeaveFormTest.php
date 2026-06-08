<?php

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('an admin can download the leave form as a pdf', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();
    $leave = LeaveRequest::factory()->for($employee->user)->create();

    $response = $this->actingAs($admin)->get(route('leaves.form', $leave));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf');
});

test('a staff member can download their own leave form pdf', function () {
    $staff = User::factory()->staff()->create();
    $leave = LeaveRequest::factory()->for($staff)->create();

    $response = $this->actingAs($staff)->get(route('leaves.form', $leave));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf');
});

test('a staff member cannot open another staff member leave form', function () {
    $staff = User::factory()->staff()->create();
    $other = LeaveRequest::factory()->create();

    $this->actingAs($staff)
        ->get(route('leaves.form', $other))
        ->assertForbidden();
});
