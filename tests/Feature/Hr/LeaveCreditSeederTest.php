<?php

use App\Enums\EmploymentStatus;
use App\Enums\LeaveCreditType;
use App\Models\Employee;
use App\Models\LeaveCredit;
use App\Models\User;
use App\Support\LeaveAccrual;
use Database\Seeders\LeaveCreditSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2026-08-10 09:00:00');
    User::factory()->admin()->create();
});

afterEach(function () {
    Carbon::setTestNow();
});

test('the seeded ledger reconciles with every running balance', function () {
    Employee::factory()->count(8)->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 0,
        'leave_accrued_ytd' => 0,
    ]);

    $this->seed(LeaveCreditSeeder::class);

    Employee::all()->each(function (Employee $employee): void {
        $credits = LeaveCredit::query()
            ->where('employee_id', $employee->id)
            ->orderBy('id')
            ->get();

        expect($credits)->not->toBeEmpty();

        // The rows have to add up to the number on the employee record, and
        // each row has to start where the one before it ended.
        $running = 0.0;

        foreach ($credits as $credit) {
            expect((float) $credit->balance_before)->toBe($running);
            $running = round($running + (float) $credit->days, 2);
            expect((float) $credit->balance_after)->toBe($running);
        }

        expect($employee->leave_balance)->toBe($running);
    });
});

test('the seeded ledger also reads correctly in date order', function () {
    // Reconciling is not enough. The history is shown oldest-to-newest by
    // effective date, so a back-dated movement posted after the accruals would
    // display a balance the row above it has not reached yet.
    Employee::factory()->count(8)->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 0,
        'leave_accrued_ytd' => 0,
    ]);

    $this->seed(LeaveCreditSeeder::class);

    Employee::all()->each(function (Employee $employee): void {
        $running = 0.0;

        LeaveCredit::query()
            ->where('employee_id', $employee->id)
            ->orderBy('effective_date')
            ->orderBy('id')
            ->get()
            ->each(function (LeaveCredit $credit) use (&$running): void {
                expect((float) $credit->balance_before)->toBe($running);
                $running = round($running + (float) $credit->days, 2);
            });
    });
});

test('seeded accruals follow the real monthly schedule', function () {
    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 0,
        'leave_accrued_ytd' => 0,
    ]);

    $this->seed(LeaveCreditSeeder::class);

    $accruals = LeaveCredit::query()
        ->where('employee_id', $employee->id)
        ->where('type', LeaveCreditType::Accrual)
        ->get();

    // One per month earned -- January through July, August not being over --
    // summing to July's year-to-date target.
    expect($accruals)->toHaveCount(7);
    expect(round($accruals->sum(fn (LeaveCredit $c): float => (float) $c->days), 2))
        ->toBe(LeaveAccrual::targetForMonth(7));
    // Every seeded month is the flat rate, the same figure the screens quote.
    expect($accruals->pluck('days')->map(fn ($d): float => (float) $d)->unique()->values()->all())
        ->toBe([0.83]);
});

test('seeding leaves the accrual clock caught up so the command does not double-grant', function () {
    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 0,
        'leave_accrued_ytd' => 0,
    ]);

    $this->seed(LeaveCreditSeeder::class);

    $balance = $employee->fresh()->leave_balance;

    $this->artisan('leave:accrue-credits')->assertSuccessful();

    expect($employee->fresh()->leave_balance)->toBe($balance);
});

test('seeding twice does not stack a second year of history', function () {
    Employee::factory()->count(3)->create([
        'employment_status' => EmploymentStatus::Active,
        'leave_balance' => 0,
        'leave_accrued_ytd' => 0,
    ]);

    $this->seed(LeaveCreditSeeder::class);
    $after = LeaveCredit::query()->count();

    $this->seed(LeaveCreditSeeder::class);

    expect(LeaveCredit::query()->count())->toBe($after);
});

test('inactive staff are not given seeded credits', function () {
    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Inactive,
        'leave_balance' => 0,
    ]);

    $this->seed(LeaveCreditSeeder::class);

    expect(LeaveCredit::query()->where('employee_id', $employee->id)->count())->toBe(0);
    expect($employee->fresh()->leave_balance)->toBe(0.0);
});
