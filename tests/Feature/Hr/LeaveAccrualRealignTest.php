<?php

use App\Enums\EmploymentStatus;
use App\Enums\LeaveCreditType;
use App\Models\Employee;
use App\Models\LeaveCredit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    // August: the one-decimal target was 6.7 and the prorated one 6.67, both
    // against a flat-schedule 6.64 of eight months at 0.83.
    Carbon::setTestNow('2026-08-10 09:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

test('realigning moves an accrual figure from an older schedule onto the current one', function () {
    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 6.7,
        'leave_accrued_ytd' => 6.7,
        'leave_accrual_year' => 2026,
    ]);

    $this->artisan('leave:realign-accrual')->assertSuccessful();

    $employee->refresh();
    expect($employee->leave_accrued_ytd)->toBe(6.64);
    // The balance follows, so the two figures do not drift apart.
    expect($employee->leave_balance)->toBe(6.64);

    $credit = LeaveCredit::query()->latest('id')->first();
    expect($credit->type)->toBe(LeaveCreditType::Correction);
    expect((float) $credit->days)->toBe(-0.06);
});

test('after realigning, the next month accrues an even 0.83', function () {
    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 6.7,
        'leave_accrued_ytd' => 6.7,
        'leave_accrual_year' => 2026,
    ]);

    $this->artisan('leave:realign-accrual')->assertSuccessful();

    Carbon::setTestNow('2026-09-01 00:30:00');
    $this->artisan('leave:accrue-credits')->assertSuccessful();

    $accrual = LeaveCredit::query()
        ->where('type', LeaveCreditType::Accrual)
        ->latest('id')
        ->first();

    // Without realigning first this would have been one last 0.80.
    expect((float) $accrual->days)->toBe(0.83);
    expect($employee->fresh()->leave_accrued_ytd)->toBe(7.47);
});

test('a figure left on the prorated schedule is realigned to the flat one', function () {
    // 6.67 was right while the entitlement was prorated across the year. On
    // the flat schedule it is 0.03 ahead, which would make September 0.80.
    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 6.67,
        'leave_accrued_ytd' => 6.67,
        'leave_accrual_year' => 2026,
    ]);

    $this->artisan('leave:realign-accrual')->assertSuccessful();

    expect($employee->fresh()->leave_accrued_ytd)->toBe(6.64);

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
        'leave_balance' => 6.7,
        'leave_accrued_ytd' => 6.7,
        'leave_accrual_year' => 2026,
    ]);

    $this->artisan('leave:realign-accrual', ['--dry-run' => true])->assertSuccessful();

    $employee->refresh();
    expect($employee->leave_accrued_ytd)->toBe(6.7);
    expect($employee->leave_balance)->toBe(6.7);
    expect(LeaveCredit::query()->count())->toBe(0);
});

test('realigning twice is harmless', function () {
    Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 6.7,
        'leave_accrued_ytd' => 6.7,
        'leave_accrual_year' => 2026,
    ]);

    $this->artisan('leave:realign-accrual')->assertSuccessful();
    $this->artisan('leave:realign-accrual')->assertSuccessful();

    expect(LeaveCredit::query()->where('type', LeaveCreditType::Correction)->count())->toBe(1);
});

test('staff who have genuinely not accrued yet are left to the accrual command', function () {
    // 6.64 behind is not a rounding artefact, it is a year of accrual nobody
    // has granted yet. Sweeping it up here would post it as a correction and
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

    // The accrual command still grants it, once, under its own label.
    $this->artisan('leave:accrue-credits')->assertSuccessful();

    expect($employee->fresh()->leave_balance)->toBe(6.64);
    expect(LeaveCredit::query()->latest('id')->first()->type)->toBe(LeaveCreditType::Accrual);
});

test('staff already on the current schedule are left alone', function () {
    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 6.64,
        'leave_accrued_ytd' => 6.64,
        'leave_accrual_year' => 2026,
    ]);

    $this->artisan('leave:realign-accrual')->assertSuccessful();

    expect($employee->fresh()->leave_balance)->toBe(6.64);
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
        'leave_balance' => 6.7,
        'leave_accrued_ytd' => 6.7,
        'leave_accrual_year' => 2026,
    ]);

    $this->artisan('leave:realign-accrual')->assertSuccessful();

    expect($employee->fresh()->leave_accrued_ytd)->toBe(6.7);
});
