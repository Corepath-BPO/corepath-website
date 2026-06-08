<?php

use App\Enums\EmploymentStatus;
use App\Models\Employee;
use App\Models\User;
use App\Support\LeaveAccrual;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

test('the year-to-date target lands on exactly the annual entitlement in december', function () {
    expect(LeaveAccrual::targetForMonth(1))->toBe(0.8);
    expect(LeaveAccrual::targetForMonth(6))->toBe(5.0);
    expect(LeaveAccrual::targetForMonth(12))->toBe(10.0);
});

test('running the accrual command grants the prorated monthly credit', function () {
    Carbon::setTestNow('2026-06-01 00:30:00');

    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 2,
        'leave_accrued_ytd' => 0,
        'leave_accrual_year' => 2026,
    ]);

    $this->artisan('leave:accrue-credits')->assertSuccessful();

    $employee->refresh();
    // June target is 5.0; nothing accrued yet, so balance gains the full 5.0.
    expect($employee->leave_balance)->toBe(7.0);
    expect($employee->leave_accrued_ytd)->toBe(5.0);

    Carbon::setTestNow();
});

test('accrual never double-grants within the same month', function () {
    Carbon::setTestNow('2026-06-01 00:30:00');

    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 0,
        'leave_accrued_ytd' => 0,
        'leave_accrual_year' => 2026,
    ]);

    $this->artisan('leave:accrue-credits')->assertSuccessful();
    $this->artisan('leave:accrue-credits')->assertSuccessful();

    expect($employee->fresh()->leave_balance)->toBe(5.0);

    Carbon::setTestNow();
});

test('inactive staff do not accrue credits', function () {
    Carbon::setTestNow('2026-06-01 00:30:00');

    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Inactive,
        'leave_balance' => 1,
        'leave_accrued_ytd' => 0,
        'leave_accrual_year' => 2026,
    ]);

    $this->artisan('leave:accrue-credits')->assertSuccessful();

    expect($employee->fresh()->leave_balance)->toBe(1.0);

    Carbon::setTestNow();
});

test('a new staff member is created already caught up so accrual does not lump retroactively', function () {
    Carbon::setTestNow('2026-06-15 09:00:00');

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.staff.store'), [
        'name' => 'New Hire',
        'email' => 'new.hire@corepathbpo.com',
        'leave_balance' => 3,
    ]);

    $employee = Employee::query()->whereHas('user', fn ($q) => $q->where('email', 'new.hire@corepathbpo.com'))->first();

    expect($employee->leave_balance)->toBe(3.0);
    expect($employee->leave_accrued_ytd)->toBe(5.0);

    // Running accrual the same month grants nothing extra.
    $this->artisan('leave:accrue-credits')->assertSuccessful();
    expect($employee->fresh()->leave_balance)->toBe(3.0);

    Carbon::setTestNow();
});
