<?php

use App\Enums\EmploymentStatus;
use App\Enums\LeaveCreditType;
use App\Models\Employee;
use App\Models\LeaveCredit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    // 10 August: the last month earned is July. The one-decimal target for it
    // was 5.8 and the prorated one 5.83, both against a flat-schedule 5.81 of
    // seven months at 0.83.
    Carbon::setTestNow('2026-08-10 09:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

test('realigning moves an accrual figure from an older schedule onto the current one', function () {
    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 5.8,
        'leave_accrued_ytd' => 5.8,
        'leave_accrual_year' => 2026,
    ]);

    $this->artisan('leave:realign-accrual')->assertSuccessful();

    $employee->refresh();
    expect($employee->leave_accrued_ytd)->toBe(5.81);
    // The balance follows, so the two figures do not drift apart.
    expect($employee->leave_balance)->toBe(5.81);

    $credit = LeaveCredit::query()->latest('id')->first();
    expect($credit->type)->toBe(LeaveCreditType::Correction);
    expect((float) $credit->days)->toBe(0.01);
});

test('after realigning, the next month accrues an even 0.83', function () {
    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 5.8,
        'leave_accrued_ytd' => 5.8,
        'leave_accrual_year' => 2026,
    ]);

    $this->artisan('leave:realign-accrual')->assertSuccessful();

    Carbon::setTestNow('2026-09-01 00:30:00');
    $this->artisan('leave:accrue-credits')->assertSuccessful();

    $accrual = LeaveCredit::query()
        ->where('type', LeaveCreditType::Accrual)
        ->latest('id')
        ->first();

    // Without realigning first this would have been one last uneven month.
    expect((float) $accrual->days)->toBe(0.83);
    expect($employee->fresh()->leave_accrued_ytd)->toBe(6.64);
});

test('a figure left on the prorated schedule is realigned to the flat one', function () {
    // 5.83 was right while the entitlement was prorated across the year. On
    // the flat schedule it is 0.02 ahead, which would make the next month
    // 0.81 rather than a clean 0.83.
    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 5.83,
        'leave_accrued_ytd' => 5.83,
        'leave_accrual_year' => 2026,
    ]);

    $this->artisan('leave:realign-accrual')->assertSuccessful();

    expect($employee->fresh()->leave_accrued_ytd)->toBe(5.81);

    Carbon::setTestNow('2026-09-01 00:30:00');
    $this->artisan('leave:accrue-credits')->assertSuccessful();

    $accrual = LeaveCredit::query()
        ->where('type', LeaveCreditType::Accrual)
        ->latest('id')
        ->first();

    expect((float) $accrual->days)->toBe(0.83);
});

test('a dry run reports the change without writing it', function () {
    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 5.8,
        'leave_accrued_ytd' => 5.8,
        'leave_accrual_year' => 2026,
    ]);

    $this->artisan('leave:realign-accrual', ['--dry-run' => true])->assertSuccessful();

    $employee->refresh();
    expect($employee->leave_accrued_ytd)->toBe(5.8);
    expect($employee->leave_balance)->toBe(5.8);
    expect(LeaveCredit::query()->count())->toBe(0);
});

test('realigning twice is harmless', function () {
    Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 5.8,
        'leave_accrued_ytd' => 5.8,
        'leave_accrual_year' => 2026,
    ]);

    $this->artisan('leave:realign-accrual')->assertSuccessful();
    $this->artisan('leave:realign-accrual')->assertSuccessful();

    expect(LeaveCredit::query()->where('type', LeaveCreditType::Correction)->count())->toBe(1);
});

test('staff who have genuinely not accrued yet are left to the accrual command', function () {
    // 5.81 behind is not a rounding artefact, it is most of a year of accrual
    // nobody has granted yet. Sweeping it up here would post it as a correction and
    // then leave:accrue-credits would grant it a second time.
    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 0,
        'leave_accrued_ytd' => 0,
        'leave_accrual_year' => 2026,
    ]);

    $this->artisan('leave:realign-accrual')->assertSuccessful();

    expect($employee->fresh()->leave_accrued_ytd)->toBe(0.0);
    expect($employee->fresh()->leave_balance)->toBe(0.0);
    expect(LeaveCredit::query()->count())->toBe(0);

    // The accrual command still grants it, once, under its own label -- one
    // month at the flat rate, not the months nobody granted before it.
    $this->artisan('leave:accrue-credits')->assertSuccessful();

    expect($employee->fresh()->leave_balance)->toBe(0.83);
    expect(LeaveCredit::query()->latest('id')->first()->type)->toBe(LeaveCreditType::Accrual);
});

test('staff already on the current schedule are left alone', function () {
    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 5.81,
        'leave_accrued_ytd' => 5.81,
        'leave_accrual_year' => 2026,
    ]);

    $this->artisan('leave:realign-accrual')->assertSuccessful();

    expect($employee->fresh()->leave_balance)->toBe(5.81);
    expect(LeaveCredit::query()->count())->toBe(0);
});

test('staff still on a previous year clock are left for the next accrual to reset', function () {
    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 4.0,
        'leave_accrued_ytd' => 10.0,
        'leave_accrual_year' => 2025,
    ]);

    $this->artisan('leave:realign-accrual')->assertSuccessful();

    expect($employee->fresh()->leave_accrued_ytd)->toBe(10.0);
    expect(LeaveCredit::query()->count())->toBe(0);
});

test('inactive staff are not realigned', function () {
    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Inactive,
        'leave_balance' => 5.8,
        'leave_accrued_ytd' => 5.8,
        'leave_accrual_year' => 2026,
    ]);

    $this->artisan('leave:realign-accrual')->assertSuccessful();

    expect($employee->fresh()->leave_accrued_ytd)->toBe(5.8);
});
