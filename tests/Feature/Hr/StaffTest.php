<?php

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use App\Notifications\StaffWelcomeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

test('admin can add staff and a welcome email is sent', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $department = Department::factory()->create();
    $position = Position::factory()->create(['department_id' => $department->id]);

    $this->actingAs($admin)
        ->post(route('admin.staff.store'), [
            'name' => 'Jane Dela Cruz',
            'email' => 'jane@example.com',
            'employee_number' => 'EMP-2001',
            'department_id' => $department->id,
            'position_id' => $position->id,
            'hire_date' => '2026-06-01',
            'phone' => '0917-000-0000',
        ])
        ->assertRedirect(route('admin.staff.index'));

    $user = User::firstWhere('email', 'jane@example.com');

    expect($user)->not->toBeNull()
        ->and($user->role)->toBe(UserRole::Staff)
        ->and($user->is_admin)->toBeFalse()
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->onboarded_at)->toBeNull()
        ->and($user->employee)->not->toBeNull()
        ->and($user->employee->employee_number)->toBe('EMP-2001');

    Notification::assertSentTo($user, StaffWelcomeNotification::class);
});

test('employee number is optional when adding staff', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.staff.store'), [
            'name' => 'No Number',
            'email' => 'nonumber@example.com',
        ])
        ->assertRedirect(route('admin.staff.index'));

    expect(User::firstWhere('email', 'nonumber@example.com')->employee->employee_number)
        ->toBeNull();
});

test('admin can update a staff member', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();

    $this->actingAs($admin)
        ->put(route('admin.staff.update', $employee), [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'employment_status' => 'inactive',
        ])
        ->assertRedirect(route('admin.staff.index'));

    expect($employee->user->fresh()->name)->toBe('Updated Name')
        ->and($employee->fresh()->employment_status->value)->toBe('inactive');
});

test('deleting a staff member removes their user account', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();
    $userId = $employee->user_id;

    $this->actingAs($admin)
        ->delete(route('admin.staff.destroy', $employee))
        ->assertRedirect(route('admin.staff.index'));

    expect(User::find($userId))->toBeNull()
        ->and(Employee::find($employee->id))->toBeNull();
});

test('staff cannot manage other staff', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->get(route('admin.staff.index'))
        ->assertForbidden();
});
