<?php

use App\Enums\EmploymentStatus;
use App\Enums\LeaveCreditType;
use App\Models\Employee;
use App\Models\LeaveCredit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

/**
 * Reproduces the production state of 1 September 2026: the run fired before
 * the fix reached the server, credited the month it was standing in at the old
 * prorated rate, and dated the row to a day that had not arrived.
 */
function employeeWithPrematureAccrual(float $ytd = 7.50, float $balance = 1.70): Employee
{
    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => $balance,
        'leave_accrued_ytd' => $ytd,
        'leave_accrual_year' => 2026,
    ]);

    LeaveCredit::factory()->create([
        'employee_id' => $employee->id,
        'type' => LeaveCreditType::Accrual,
        'days' => 0.80,
        'balance_before' => round($balance - 0.80, 2),
        'balance_after' => $balance,
        'effective_date' => '2026-09-30',
        'note' => 'Monthly accrual for September 2026',
    ]);

    return $employee;
}

test('it reverses an accrual dated to a month that has not ended', function () {
    Carbon::setTestNow('2026-09-02 09:00:00');

    $employee = employeeWithPrematureAccrual();

    $this->artisan('leave:correct-premature-accrual')->assertSuccessful();

    $reversal = LeaveCredit::query()
        ->where('employee_id', $employee->id)
        ->where('type', LeaveCreditType::Correction)
        ->latest('id')
        ->first();

    expect((float) $reversal->days)->toBe(-0.80);
    expect($reversal->note)->toContain('September 2026');
    // Dated to the row it undoes, not to today: a history sorted by date
    // otherwise puts the reversal above the accrual it reverses.
    expect($reversal->effective_date->toDateString())->toBe('2026-09-30');
    expect((float) $employee->fresh()->leave_balance)->toBe(0.90);

    Carbon::setTestNow();
});

test('it winds the accrual clock back to the last month that ended', function () {
    Carbon::setTestNow('2026-09-02 09:00:00');

    $employee = employeeWithPrematureAccrual();

    $this->artisan('leave:correct-premature-accrual')->assertSuccessful();

    // August is the month behind 2 September, and 0.83 x 8 = 6.64.
    expect((float) $employee->fresh()->leave_accrued_ytd)->toBe(6.64);

    Carbon::setTestNow();
});

test('the next scheduled run then grants the month normally', function () {
    Carbon::setTestNow('2026-09-02 09:00:00');

    $employee = employeeWithPrematureAccrual();
    $this->artisan('leave:correct-premature-accrual')->assertSuccessful();

    // The whole point: left uncorrected, October computes 7.47 - 7.50 and
    // grants nothing, so the month disappears.
    Carbon::setTestNow('2026-10-01 00:30:00');
    $this->artisan('leave:accrue-credits')->assertSuccessful();

    $credit = LeaveCredit::query()
        ->where('employee_id', $employee->id)
        ->where('type', LeaveCreditType::Accrual)
        ->latest('id')
        ->first();

    expect((float) $credit->days)->toBe(0.83);
    expect($credit->note)->toBe('Monthly accrual for September 2026');
    expect($credit->effective_date->toDateString())->toBe('2026-09-30');

    Carbon::setTestNow();
});

test('running it twice does not reverse the same accrual again', function () {
    Carbon::setTestNow('2026-09-02 09:00:00');

    $employee = employeeWithPrematureAccrual();

    $this->artisan('leave:correct-premature-accrual')->assertSuccessful();
    $balanceAfterFirstRun = (float) $employee->fresh()->leave_balance;

    // The reversal keeps the original row, so it stays in range of the query
    // that finds it. A rerun that reverses it again deducts the credit twice.
    $this->artisan('leave:correct-premature-accrual')
        ->expectsOutputToContain('No accruals are dated')
        ->assertSuccessful();

    expect((float) $employee->fresh()->leave_balance)->toBe($balanceAfterFirstRun);
    expect(LeaveCredit::query()->where('type', LeaveCreditType::Correction)->count())->toBe(1);

    Carbon::setTestNow();
});

test('a dry run writes nothing', function () {
    Carbon::setTestNow('2026-09-02 09:00:00');

    $employee = employeeWithPrematureAccrual();

    $this->artisan('leave:correct-premature-accrual', ['--dry-run' => true])
        ->assertSuccessful();

    expect((float) $employee->fresh()->leave_balance)->toBe(1.70);
    expect((float) $employee->fresh()->leave_accrued_ytd)->toBe(7.50);
    expect(LeaveCredit::query()->where('type', LeaveCreditType::Correction)->count())->toBe(0);

    Carbon::setTestNow();
});

test('it leaves a correctly dated accrual alone', function () {
    Carbon::setTestNow('2026-09-02 09:00:00');

    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 1.73,
        'leave_accrued_ytd' => 6.64,
        'leave_accrual_year' => 2026,
    ]);

    LeaveCredit::factory()->create([
        'employee_id' => $employee->id,
        'type' => LeaveCreditType::Accrual,
        'days' => 0.83,
        'balance_before' => 0.90,
        'balance_after' => 1.73,
        'effective_date' => '2026-08-31',
        'note' => 'Monthly accrual for August 2026',
    ]);

    $this->artisan('leave:correct-premature-accrual')->assertSuccessful();

    expect((float) $employee->fresh()->leave_balance)->toBe(1.73);
    expect(LeaveCredit::query()->where('type', LeaveCreditType::Correction)->count())->toBe(0);

    Carbon::setTestNow();
});

test('it reports what a spent credit cannot give back', function () {
    Carbon::setTestNow('2026-09-02 09:00:00');

    // Rayneson's case: 0.90 opening, granted 0.80 in error, then 1.00 of sick
    // leave approved against the inflated balance, leaving 0.70.
    $employee = employeeWithPrematureAccrual(ytd: 7.50, balance: 0.70);

    $this->artisan('leave:correct-premature-accrual')
        ->expectsOutputToContain('floors at zero')
        ->assertSuccessful();

    expect((float) $employee->fresh()->leave_balance)->toBe(0.0);

    Carbon::setTestNow();
});
