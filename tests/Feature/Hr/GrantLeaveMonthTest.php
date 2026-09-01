<?php

use App\Enums\EmploymentStatus;
use App\Enums\LeaveCreditType;
use App\Models\Employee;
use App\Models\LeaveCredit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

/**
 * The state the September 2026 reversal left behind: the clock wound back to
 * August's target, so August reads as paid, while the ledger has no row to
 * show for it and the scheduled run will never write one.
 */
function employeeMissingAugust(): Employee
{
    return Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 0.90,
        'leave_accrued_ytd' => 6.64,
        'leave_accrual_year' => 2026,
    ]);
}

test('it grants a month the scheduled run never recorded', function () {
    Carbon::setTestNow('2026-09-02 09:00:00');

    $employee = employeeMissingAugust();

    $this->artisan('leave:grant-month', ['period' => '2026-08'])->assertSuccessful();

    $credit = LeaveCredit::query()->where('employee_id', $employee->id)->latest('id')->first();

    expect((float) $credit->days)->toBe(0.83);
    expect($credit->type)->toBe(LeaveCreditType::Accrual);
    expect($credit->note)->toBe('Monthly accrual for August 2026');
    expect($credit->effective_date->toDateString())->toBe('2026-08-31');
    expect((float) $employee->fresh()->leave_balance)->toBe(1.73);

    Carbon::setTestNow();
});

test('it reconciles the clock rather than advancing it past the month', function () {
    Carbon::setTestNow('2026-09-02 09:00:00');

    $employee = employeeMissingAugust();

    $this->artisan('leave:grant-month', ['period' => '2026-08'])->assertSuccessful();

    // Advancing 6.64 by the grant would read 7.47 -- September's target --
    // and the October run would then skip September entirely.
    expect((float) $employee->fresh()->leave_accrued_ytd)->toBe(6.64);

    Carbon::setTestNow();
});

test('september still lands on the next scheduled run', function () {
    Carbon::setTestNow('2026-09-02 09:00:00');

    $employee = employeeMissingAugust();
    $this->artisan('leave:grant-month', ['period' => '2026-08'])->assertSuccessful();

    Carbon::setTestNow('2026-10-01 00:30:00');
    $this->artisan('leave:accrue-credits')->assertSuccessful();

    $credit = LeaveCredit::query()->where('employee_id', $employee->id)->latest('id')->first();

    expect($credit->note)->toBe('Monthly accrual for September 2026');
    expect((float) $credit->days)->toBe(0.83);
    expect((float) $employee->fresh()->leave_balance)->toBe(2.56);

    Carbon::setTestNow();
});

test('running it twice grants the month once', function () {
    Carbon::setTestNow('2026-09-02 09:00:00');

    $employee = employeeMissingAugust();

    $this->artisan('leave:grant-month', ['period' => '2026-08'])->assertSuccessful();
    $this->artisan('leave:grant-month', ['period' => '2026-08'])->assertSuccessful();

    expect(LeaveCredit::query()->where('employee_id', $employee->id)->count())->toBe(1);
    expect((float) $employee->fresh()->leave_balance)->toBe(1.73);

    Carbon::setTestNow();
});

test('a dry run writes nothing', function () {
    Carbon::setTestNow('2026-09-02 09:00:00');

    $employee = employeeMissingAugust();

    $this->artisan('leave:grant-month', ['period' => '2026-08', '--dry-run' => true])
        ->assertSuccessful();

    expect(LeaveCredit::query()->count())->toBe(0);
    expect((float) $employee->fresh()->leave_balance)->toBe(0.90);

    Carbon::setTestNow();
});

test('it refuses a month that has not ended', function () {
    Carbon::setTestNow('2026-09-02 09:00:00');

    employeeMissingAugust();

    $this->artisan('leave:grant-month', ['period' => '2026-09'])
        ->expectsOutputToContain('has not ended yet')
        ->assertFailed();

    expect(LeaveCredit::query()->count())->toBe(0);

    Carbon::setTestNow();
});

test('inactive staff are not granted', function () {
    Carbon::setTestNow('2026-09-02 09:00:00');

    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Inactive,
        'leave_balance' => 1,
        'leave_accrued_ytd' => 6.64,
        'leave_accrual_year' => 2026,
    ]);

    $this->artisan('leave:grant-month', ['period' => '2026-08'])->assertSuccessful();

    expect((float) $employee->fresh()->leave_balance)->toBe(1.0);

    Carbon::setTestNow();
});
