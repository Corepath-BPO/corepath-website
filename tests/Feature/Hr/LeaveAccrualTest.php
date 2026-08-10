<?php

use App\Enums\EmploymentStatus;
use App\Enums\LeaveCreditType;
use App\Models\Employee;
use App\Models\LeaveCredit;
use App\Models\User;
use App\Support\LeaveAccrual;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

test('the year-to-date target lands on exactly the annual entitlement in december', function () {
    // 0.83 a month, not 0.8: rounding to one place lost most of a day a year.
    expect(LeaveAccrual::targetForMonth(1))->toBe(0.83);
    expect(LeaveAccrual::targetForMonth(6))->toBe(5.0);
    expect(LeaveAccrual::targetForMonth(12))->toBe(10.0);
});

test('the monthly rate is reported to two decimal places', function () {
    expect(LeaveAccrual::monthlyRate())->toBe(0.83);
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

test('an accrual is written to the credit ledger', function () {
    Carbon::setTestNow('2026-02-01 00:30:00');

    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 0,
        'leave_accrued_ytd' => 0.83,
        'leave_accrual_year' => 2026,
    ]);

    $this->artisan('leave:accrue-credits')->assertSuccessful();

    $credit = LeaveCredit::query()->where('employee_id', $employee->id)->latest('id')->first();

    expect($credit->type)->toBe(LeaveCreditType::Accrual);
    expect((float) $credit->days)->toBe(0.84);
    expect($credit->note)->toBe('Monthly accrual for February 2026');
    // Dated to the period it belongs to, not to the day the job happened to run.
    expect($credit->effective_date->toDateString())->toBe('2026-02-28');

    Carbon::setTestNow();
});

test('twelve months of accrual add up to the full annual entitlement', function () {
    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 0,
        'leave_accrued_ytd' => 0,
        'leave_accrual_year' => 2026,
    ]);

    foreach (range(1, 12) as $month) {
        Carbon::setTestNow("2026-{$month}-15 00:30:00");
        $this->artisan('leave:accrue-credits')->assertSuccessful();
    }

    expect($employee->fresh()->leave_balance)->toBe(10.0);
    expect(LeaveCredit::query()->where('employee_id', $employee->id)->count())->toBe(12);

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
    expect(LeaveCredit::query()->where('employee_id', $employee->id)->count())->toBe(1);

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

    // The starting balance is a movement someone can point at, not a bare number.
    $opening = LeaveCredit::query()->where('employee_id', $employee->id)->first();
    expect($opening->type)->toBe(LeaveCreditType::Opening);
    expect((float) $opening->days)->toBe(3.0);

    // Running accrual the same month grants nothing extra.
    $this->artisan('leave:accrue-credits')->assertSuccessful();
    expect($employee->fresh()->leave_balance)->toBe(3.0);

    Carbon::setTestNow();
});
