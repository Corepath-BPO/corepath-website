<?php

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('an admin can set a staff member leave credits', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['leave_balance' => 5]);

    $this->actingAs($admin)
        ->post(route('admin.staff.leave-credits', $employee), [
            'leave_balance' => 12.5,
        ])
        ->assertRedirect(route('admin.staff.show', $employee));

    expect($employee->fresh()->leave_balance)->toBe(12.5);
});

test('staff cannot set leave credits', function () {
    $staff = User::factory()->staff()->create();
    $employee = Employee::factory()->create(['leave_balance' => 5]);

    $this->actingAs($staff)
        ->post(route('admin.staff.leave-credits', $employee), [
            'leave_balance' => 99,
        ])
        ->assertForbidden();

    expect($employee->fresh()->leave_balance)->toBe(5.0);
});

test('leave credits cannot be negative', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['leave_balance' => 5]);

    $this->actingAs($admin)
        ->post(route('admin.staff.leave-credits', $employee), [
            'leave_balance' => -3,
        ])
        ->assertSessionHasErrors('leave_balance');
});

test('approving a paid leave deducts from the employee balance', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['leave_balance' => 10]);
    $leave = LeaveRequest::factory()->create([
        'user_id' => $employee->user_id,
        'days' => 3,
    ]);

    $this->actingAs($admin)->post(route('admin.leave-requests.approve', $leave), [
        'pay_status' => 'with_pay',
    ]);

    expect($employee->fresh()->leave_balance)->toBe(7.0);

    $leave->refresh();
    expect((float) $leave->leave_balance_before)->toBe(10.0);
    expect((float) $leave->leave_balance_after)->toBe(7.0);
});

test('approving an unpaid leave does not change the employee balance', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['leave_balance' => 10]);
    $leave = LeaveRequest::factory()->create([
        'user_id' => $employee->user_id,
        'days' => 3,
    ]);

    $this->actingAs($admin)->post(route('admin.leave-requests.approve', $leave), [
        'pay_status' => 'without_pay',
    ]);

    expect($employee->fresh()->leave_balance)->toBe(10.0);
});

test('a paid leave never drives the balance below zero', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['leave_balance' => 2]);
    $leave = LeaveRequest::factory()->create([
        'user_id' => $employee->user_id,
        'days' => 5,
    ]);

    $this->actingAs($admin)->post(route('admin.leave-requests.approve', $leave), [
        'pay_status' => 'with_pay',
    ]);

    expect($employee->fresh()->leave_balance)->toBe(0.0);
});
