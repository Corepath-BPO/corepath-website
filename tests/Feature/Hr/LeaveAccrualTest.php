<?php

use App\Enums\EmploymentStatus;
use App\Enums\LeaveCreditType;
use App\Models\Employee;
use App\Models\LeaveCredit;
use App\Models\User;
use App\Support\LeaveAccrual;
use App\Support\LeaveLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

test('the year-to-date target counts whole months at the monthly rate', function () {
    // 0.83 a month, not 0.8: rounding to one place lost most of a day a year.
    expect(LeaveAccrual::targetForMonth(1))->toBe(0.83);
    expect(LeaveAccrual::targetForMonth(6))->toBe(4.98);
    expect(LeaveAccrual::targetForMonth(11))->toBe(9.13);
});

test('the year-to-date target lands on exactly the annual entitlement in december', function () {
    // Eleven months at 0.83 leave 0.87 for December to true up with.
    expect(LeaveAccrual::targetForMonth(12))->toBe(10.0);
    expect(round(LeaveAccrual::targetForMonth(12) - LeaveAccrual::targetForMonth(11), 2))->toBe(0.87);
});

test('every month but the last grants exactly the rate the screens promise', function () {
    $granted = [];

    foreach (range(1, 12) as $month) {
        $granted[] = round(LeaveAccrual::targetForMonth($month) - LeaveAccrual::targetForMonth($month - 1), 2);
    }

    // No month reads 0.84 or 0.80 beside a header that says 0.83.
    expect(array_slice($granted, 0, 11))->toBe(array_fill(0, 11, 0.83));
    expect($granted[11])->toBe(0.87);
    expect(round(array_sum($granted), 2))->toBe(10.0);
});

test('the monthly rate is reported to two decimal places', function () {
    expect(LeaveAccrual::monthlyRate())->toBe(0.83);
});

test('running the accrual command grants the month that has just ended', function () {
    Carbon::setTestNow('2026-06-01 00:30:00');

    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 2,
        'leave_accrued_ytd' => 0,
        'leave_accrual_year' => 2026,
    ]);

    $this->artisan('leave:accrue-credits')->assertSuccessful();

    $employee->refresh();
    // Running on 1 June pays for May, and a month is a flat 0.83 -- the run
    // grants the month it is paying for, never a catch-up for months behind.
    expect($employee->leave_balance)->toBe(2.83);
    expect($employee->leave_accrued_ytd)->toBe(0.83);

    Carbon::setTestNow();
});

test('an accrual is written to the credit ledger', function () {
    Carbon::setTestNow('2026-02-01 00:30:00');

    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 0,
        'leave_accrued_ytd' => 0,
        'leave_accrual_year' => 2026,
    ]);

    $this->artisan('leave:accrue-credits')->assertSuccessful();

    $credit = LeaveCredit::query()->where('employee_id', $employee->id)->latest('id')->first();

    expect($credit->type)->toBe(LeaveCreditType::Accrual);
    expect((float) $credit->days)->toBe(0.83);
    // The run on 1 February pays for January, the month behind it.
    expect($credit->note)->toBe('Monthly accrual for January 2026');
    // Dated to the last day of the month earned, which has already passed --
    // never to a date still in the future.
    expect($credit->effective_date->toDateString())->toBe('2026-01-31');

    Carbon::setTestNow();
});

test('twelve months of accrual add up to the full annual entitlement', function () {
    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 0,
        'leave_accrued_ytd' => 0,
        'leave_accrual_year' => 2026,
    ]);

    // February 2026 through January 2027: twelve runs, each paying for the
    // month behind it, so the twelve months of 2026 are all earned.
    foreach (range(2, 13) as $run) {
        $on = $run <= 12 ? "2026-{$run}-15 00:30:00" : '2027-01-15 00:30:00';
        Carbon::setTestNow($on);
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

    // The ledger is what makes the second run harmless: May is already paid.
    expect($employee->fresh()->leave_balance)->toBe(0.83);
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

test('the accrual reported for the year is what the ledger granted, not where the clock sits', function () {
    Carbon::setTestNow('2026-08-11 09:00:00');

    // A new hire: the clock starts at the target for the months already gone
    // -- July, seven months, 5.81 -- so they do not earn retroactively, but
    // nothing has been credited to them yet.
    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 0,
        'leave_accrued_ytd' => 5.81,
        'leave_accrual_year' => 2026,
    ]);

    expect(LeaveAccrual::accruedThisYear($employee))->toBe(0.0);
    expect(LeaveAccrual::pendingFor($employee))->toBe(0.0);

    Carbon::setTestNow('2026-09-01 00:30:00');
    $this->artisan('leave:accrue-credits')->assertSuccessful();

    expect(LeaveAccrual::accruedThisYear($employee->fresh()))->toBe(0.83);

    Carbon::setTestNow();
});

test('accrual granted in a previous year is not counted as this year', function () {
    Carbon::setTestNow('2026-01-15 09:00:00');

    $employee = Employee::factory()->create(['leave_balance' => 0]);
    LeaveCredit::factory()->create([
        'employee_id' => $employee->id,
        'type' => LeaveCreditType::Accrual,
        'days' => 10,
        'effective_date' => '2025-12-31',
    ]);

    expect(LeaveAccrual::accruedThisYear($employee))->toBe(0.0);

    Carbon::setTestNow();
});

test('an employee still on last year clock is reported as owed the whole prorated target', function () {
    Carbon::setTestNow('2026-08-11 09:00:00');

    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 0,
        'leave_accrued_ytd' => 10,
        'leave_accrual_year' => 2025,
    ]);

    // The run resets the stale 2025 figure before granting. What lands is one
    // month, not the year behind them: months nobody granted are not back-paid
    // by the next run, they are granted deliberately.
    expect(LeaveAccrual::pendingFor($employee))->toBe(0.83);

    $this->artisan('leave:accrue-credits')->assertSuccessful();

    expect($employee->fresh()->leave_balance)->toBe(0.83);
    // July is now in the ledger, so nothing further is owed for it.
    expect(LeaveAccrual::pendingFor($employee->fresh()))->toBe(0.0);

    Carbon::setTestNow();
});

test('the staff record reports accrual from the ledger beside the balance', function () {
    Carbon::setTestNow('2026-08-11 09:00:00');

    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create([
        'leave_balance' => 0,
        'leave_accrued_ytd' => 5.81,
        'leave_accrual_year' => 2026,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.staff.show', $employee))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('staff.leave_balance', 0)
            // Not 6.67: the balance is zero because nothing was ever credited.
            ->where('leavePolicy.accrued_ytd', 0)
            ->where('leavePolicy.pending_accrual', 0)
            ->where('leavePolicy.next_accrual_on', 'Sep 1, 2026'),
        );

    Carbon::setTestNow();
});

test('an employee sees their own accrual read off the ledger', function () {
    Carbon::setTestNow('2026-08-11 09:00:00');

    $staff = User::factory()->staff()->create();
    $employee = $staff->employee()->create([
        'leave_balance' => 2,
        'leave_accrued_ytd' => 5.81,
        'leave_accrual_year' => 2026,
    ]);

    LeaveCredit::factory()->create([
        'employee_id' => $employee->id,
        'type' => LeaveCreditType::Accrual,
        'days' => 0.83,
        'effective_date' => '2026-07-31',
    ]);

    $this->actingAs($staff)
        ->get(route('leaves.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('leavePolicy.accrued_ytd', 0.83)
            ->where('leavePolicy.next_accrual_on', 'Sep 1, 2026'),
        );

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
    // Hired in June, so the clock starts on the five months already earned.
    expect($employee->leave_accrued_ytd)->toBe(4.15);

    // The starting balance is a movement someone can point at, not a bare number.
    $opening = LeaveCredit::query()->where('employee_id', $employee->id)->first();
    expect($opening->type)->toBe(LeaveCreditType::Opening);
    expect((float) $opening->days)->toBe(3.0);

    // Running accrual the same month grants nothing extra.
    $this->artisan('leave:accrue-credits')->assertSuccessful();
    expect($employee->fresh()->leave_balance)->toBe(3.0);

    Carbon::setTestNow();
});

test('a drifted accrual clock still grants exactly the monthly rate', function () {
    // October, so the period is September: the clock reads 6.70, past
    // August's 6.64 but short of September's 7.47, so the month is unpaid.
    Carbon::setTestNow('2026-10-01 00:30:00');

    // 6.70 is the shape of a real production clock: 6.67 rounded by the
    // one-decimal column this schedule used to live in. Measuring the grant
    // against a target turned that stale 0.03 into a month worth 0.80.
    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 0.90,
        'leave_accrued_ytd' => 6.70,
        'leave_accrual_year' => 2026,
    ]);

    $this->artisan('leave:accrue-credits')->assertSuccessful();

    $credit = LeaveCredit::query()->where('employee_id', $employee->id)->latest('id')->first();

    expect((float) $credit->days)->toBe(0.83);
    expect($credit->note)->toBe('Monthly accrual for September 2026');
    expect((float) $employee->fresh()->leave_balance)->toBe(1.73);

    Carbon::setTestNow();
});

test('december grants the true-up that lands the year on the entitlement', function () {
    Carbon::setTestNow('2027-01-01 00:30:00');

    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 0,
        'leave_accrued_ytd' => 9.13,
        'leave_accrual_year' => 2026,
    ]);

    $this->artisan('leave:accrue-credits')->assertSuccessful();

    $credit = LeaveCredit::query()->where('employee_id', $employee->id)->latest('id')->first();

    // Eleven months at 0.83 leave 0.87 to reach exactly 10.00.
    expect((float) $credit->days)->toBe(0.87);
    expect($credit->note)->toBe('Monthly accrual for December 2026');
    expect($credit->effective_date->toDateString())->toBe('2026-12-31');

    Carbon::setTestNow();
});

test('a reversed accrual lets the period be granted again', function () {
    Carbon::setTestNow('2026-09-01 00:30:00');

    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 0,
        'leave_accrued_ytd' => 0,
        'leave_accrual_year' => 2026,
    ]);

    $this->artisan('leave:accrue-credits')->assertSuccessful();
    $granted = LeaveCredit::query()->where('employee_id', $employee->id)->latest('id')->first();

    // A correction pointing at the accrual undoes it, so August is unpaid
    // again and the next run may grant it. Without this the guard would read
    // a movement that no longer stands. Posted the way the correction command
    // posts it -- source_type is not fillable, so a factory would drop it.
    // fresh(): the command wrote 0.83 straight to the database, so the model
    // still held here reads a balance of 0. Posting against that stale figure
    // floors the movement to nothing and post() returns null, leaving no
    // reversal at all -- and the period looking paid.
    LeaveLedger::post(
        $employee->fresh(),
        LeaveCreditType::Correction,
        -0.83,
        note: 'Reversal',
        source: $granted,
    );

    $this->artisan('leave:accrue-credits')->assertSuccessful();

    expect(LeaveCredit::query()
        ->where('employee_id', $employee->id)
        ->where('type', LeaveCreditType::Accrual)
        ->count())->toBe(2);

    Carbon::setTestNow();
});
