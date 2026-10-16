<?php

use App\Enums\LeaveCreditType;
use App\Enums\LeaveStatus;
use App\Models\Employee;
use App\Models\LeaveCredit;
use App\Models\LeaveMonetization;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Support\LeaveAccrual;
use App\Support\LeaveCreditPayload;
use App\Support\LeaveLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('an admin can grant leave credits by hand', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['leave_balance' => 5]);

    $this->actingAs($admin)
        ->post(route('admin.leave-credits.store', $employee), [
            'type' => 'grant',
            'days' => 2.5,
            'note' => 'Perfect attendance incentive',
        ])
        ->assertRedirect();

    expect($employee->fresh()->leave_balance)->toBe(7.5);

    $credit = LeaveCredit::query()->latest('id')->first();
    expect($credit->type)->toBe(LeaveCreditType::Grant);
    expect((float) $credit->days)->toBe(2.5);
    expect((float) $credit->balance_before)->toBe(5.0);
    expect((float) $credit->balance_after)->toBe(7.5);
    expect($credit->note)->toBe('Perfect attendance incentive');
    expect($credit->recorded_by)->toBe($admin->id);
});

test('an admin can deduct leave credits by hand', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['leave_balance' => 5]);

    $this->actingAs($admin)
        ->post(route('admin.leave-credits.store', $employee), [
            'type' => 'deduction',
            'days' => 1.83,
        ]);

    expect($employee->fresh()->leave_balance)->toBe(3.17);

    $credit = LeaveCredit::query()->latest('id')->first();
    expect($credit->type)->toBe(LeaveCreditType::Deduction);
    expect((float) $credit->days)->toBe(-1.83);
});

test('a manual deduction may leave the employee owing leave', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['leave_balance' => 2]);

    $this->actingAs($admin)
        ->post(route('admin.leave-credits.store', $employee), [
            'type' => 'deduction',
            'days' => 5,
            'note' => 'Leave taken in advance',
        ]);

    // HR deciding somebody owes leave is the one thing allowed past the
    // ledger's floor, so the full five days are posted rather than clipped
    // to the two that were there.
    expect($employee->fresh()->leave_balance)->toBe(-3.0);
    expect((float) LeaveCredit::query()->latest('id')->first()->days)->toBe(-5.0);
});

test('an admin can correct a balance to a negative figure', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['leave_balance' => 1]);

    $this->actingAs($admin)
        ->post(route('admin.leave-credits.store', $employee), [
            'type' => 'correction',
            'days' => -2.5,
            'note' => 'Advanced against next year',
        ])
        ->assertSessionHasNoErrors();

    expect($employee->fresh()->leave_balance)->toBe(-2.5);
    expect((float) LeaveCredit::query()->latest('id')->first()->days)->toBe(-3.5);
});

test('the monthly accrual pays a negative balance down rather than wiping it', function () {
    $employee = Employee::factory()->create([
        'leave_balance' => -2.0,
        'leave_accrued_ytd' => 0,
        'leave_accrual_year' => 2026,
    ]);

    LeaveAccrual::accrue($employee, 2026, 7);

    // 0.83 off the debt, not a jump back to zero: the employee still owes the
    // rest and earns it back a month at a time.
    expect($employee->fresh()->leave_balance)->toBe(-1.17);
});

test('a paid leave approved while already owing deepens the debt', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['leave_balance' => -2]);
    $leave = LeaveRequest::factory()->create([
        'user_id' => $employee->user_id,
        'days' => 1,
    ]);

    $this->actingAs($admin)->post(route('admin.leave-requests.approve', $leave), [
        'pay_status' => 'with_pay',
    ]);

    expect($employee->fresh()->leave_balance)->toBe(-3.0);
});

test('a cash-out cannot be paid out of credits that are not there', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['leave_balance' => -2]);
    $monetization = LeaveMonetization::factory()->create([
        'user_id' => $employee->user_id,
        'days' => 1,
        'status' => LeaveStatus::Pending,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.leave-monetizations.approve', $monetization));

    // Leave taken is a fact to be recorded; a cash-out is credits being turned
    // into money, and there are none to turn. The floor holds here, and a flat
    // zero would have *raised* this balance and paid out two days nobody had.
    expect($employee->fresh()->leave_balance)->toBe(-2.0);
});

test('an admin can correct a balance to an exact figure', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['leave_balance' => 5]);

    $this->actingAs($admin)
        ->post(route('admin.leave-credits.store', $employee), [
            'type' => 'correction',
            'days' => 9.17,
            'note' => 'Payroll reconciliation',
        ]);

    expect($employee->fresh()->leave_balance)->toBe(9.17);

    $credit = LeaveCredit::query()->latest('id')->first();
    expect($credit->type)->toBe(LeaveCreditType::Correction);
    expect((float) $credit->days)->toBe(4.17);
});

test('staff cannot adjust leave credits', function () {
    $staff = User::factory()->staff()->create();
    $employee = Employee::factory()->create(['leave_balance' => 5]);

    $this->actingAs($staff)
        ->post(route('admin.leave-credits.store', $employee), [
            'type' => 'grant',
            'days' => 99,
        ])
        ->assertForbidden();

    expect($employee->fresh()->leave_balance)->toBe(5.0);
    expect(LeaveCredit::query()->count())->toBe(0);
});

test('a grant of zero days is rejected', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['leave_balance' => 5]);

    $this->actingAs($admin)
        ->post(route('admin.leave-credits.store', $employee), [
            'type' => 'grant',
            'days' => 0,
        ])
        ->assertSessionHasErrors('days');
});

test('negative days are rejected — direction comes from the movement type', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['leave_balance' => 5]);

    $this->actingAs($admin)
        ->post(route('admin.leave-credits.store', $employee), [
            'type' => 'deduction',
            'days' => -3,
        ])
        ->assertSessionHasErrors('days');

    expect($employee->fresh()->leave_balance)->toBe(5.0);
});

test('the system movement types cannot be posted by hand', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['leave_balance' => 5]);

    $this->actingAs($admin)
        ->post(route('admin.leave-credits.store', $employee), [
            'type' => 'accrual',
            'days' => 3,
        ])
        ->assertSessionHasErrors('type');
});

test('approving a paid leave deducts from the employee balance and logs it', function () {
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

    $credit = LeaveCredit::query()->latest('id')->first();
    expect($credit->type)->toBe(LeaveCreditType::LeaveTaken);
    expect((float) $credit->days)->toBe(-3.0);
    expect($credit->source_id)->toBe($leave->id);
    expect($credit->source_type)->toBe(LeaveRequest::class);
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
    expect(LeaveCredit::query()->count())->toBe(0);
});

test('a paid leave beyond the balance leaves the employee owing the rest', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['leave_balance' => 2]);
    $leave = LeaveRequest::factory()->create([
        'user_id' => $employee->user_id,
        'days' => 5,
    ]);

    $this->actingAs($admin)->post(route('admin.leave-requests.approve', $leave), [
        'pay_status' => 'with_pay',
    ]);

    // Five days were taken, so five days are deducted. Clipping this to the
    // two on hand left the record claiming the whole leave was paid from
    // credits that never existed.
    expect($employee->fresh()->leave_balance)->toBe(-3.0);
    expect((float) $leave->fresh()->leave_balance_after)->toBe(-3.0);
    expect((float) LeaveCredit::query()->latest('id')->first()->days)->toBe(-5.0);
});

test('a day of paid leave against an empty balance leaves one owed', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['leave_balance' => 0]);
    $leave = LeaveRequest::factory()->create([
        'user_id' => $employee->user_id,
        'days' => 1,
    ]);

    $this->actingAs($admin)->post(route('admin.leave-requests.approve', $leave), [
        'pay_status' => 'with_pay',
    ]);

    expect($employee->fresh()->leave_balance)->toBe(-1.0);
});

test('an unpaid leave is still how a shortfall is settled without debt', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['leave_balance' => 0]);
    $leave = LeaveRequest::factory()->create([
        'user_id' => $employee->user_id,
        'days' => 3,
    ]);

    $this->actingAs($admin)->post(route('admin.leave-requests.approve', $leave), [
        'pay_status' => 'without_pay',
    ]);

    expect($employee->fresh()->leave_balance)->toBe(0.0);
});

test('owed leave is earned back by the monthly accrual', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create([
        'leave_balance' => 0,
        'leave_accrued_ytd' => 0,
        'leave_accrual_year' => 2026,
    ]);
    $leave = LeaveRequest::factory()->create([
        'user_id' => $employee->user_id,
        'days' => 2,
    ]);

    $this->actingAs($admin)->post(route('admin.leave-requests.approve', $leave), [
        'pay_status' => 'with_pay',
    ]);

    expect($employee->fresh()->leave_balance)->toBe(-2.0);

    LeaveAccrual::accrue($employee->fresh(), 2026, 7);

    expect($employee->fresh()->leave_balance)->toBe(-1.17);
});

test('the credits page lists every balance and the recent movements', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['leave_balance' => 4.17]);
    LeaveCredit::factory()->create(['employee_id' => $employee->id]);

    $this->actingAs($admin)
        ->get(route('admin.leave-credits.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/leaves/Credits')
            ->where('staff.0.leave_balance', 4.17)
            // The table dropped its "Last movement" column, and with it the
            // withMax subquery that fed it -- an aggregate on every row is not
            // worth paying for once nothing renders it.
            ->missing('staff.0.last_movement_at')
            ->has('recentActivity', 1)
            ->has('adjustmentTypes', 3)
            ->where('policy.monthly_rate', 0.83)
        );
});

test('an employee sees their own credit history', function () {
    $employee = Employee::factory()->create(['leave_balance' => 4.17]);
    LeaveCredit::factory()->create([
        'employee_id' => $employee->id,
        'note' => 'Monthly accrual for June 2026',
    ]);

    $this->actingAs($employee->user)
        ->get(route('leaves.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('leaveCredits', 1)
            ->where('leaveCredits.0.note', 'Monthly accrual for June 2026')
            ->where('leaveBalance', 4.17)
        );
});

test('approving an already-approved leave does not deduct a second time', function () {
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

    // A double-submit, a stale tab, or a replayed request must not draw the
    // balance down twice for one leave.
    $this->actingAs($admin)->post(route('admin.leave-requests.approve', $leave), [
        'pay_status' => 'with_pay',
    ])->assertForbidden();

    expect($employee->fresh()->leave_balance)->toBe(7.0);
    expect(LeaveCredit::query()->where('type', LeaveCreditType::LeaveTaken)->count())->toBe(1);
});

test('an approved leave cannot be flipped to rejected, which would strand its deduction', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['leave_balance' => 10]);
    $leave = LeaveRequest::factory()->create([
        'user_id' => $employee->user_id,
        'days' => 3,
    ]);

    $this->actingAs($admin)->post(route('admin.leave-requests.approve', $leave), [
        'pay_status' => 'with_pay',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.leave-requests.reject', $leave))
        ->assertForbidden();

    expect($leave->fresh()->status)->toBe(LeaveStatus::Approved);
    expect($employee->fresh()->leave_balance)->toBe(7.0);
});

test('an employee history runs newest date first and still chains its balances', function () {
    $employee = Employee::factory()->create(['leave_balance' => 0]);

    // The real shape of the problem: an accrual and its reversal posted last
    // week and dated to a month end, then a sick day recorded today but dated
    // to 31 August. The sick day sorts below the pair, so its stored balances
    // no longer line up with its neighbours' and have to be restated.
    LeaveLedger::post($employee, LeaveCreditType::Opening, 0.90, effectiveDate: '2026-08-10');
    $accrual = LeaveLedger::post($employee, LeaveCreditType::Accrual, 0.80, effectiveDate: '2026-09-30');
    LeaveLedger::post($employee, LeaveCreditType::Correction, -0.80, source: $accrual, effectiveDate: '2026-09-30');
    LeaveLedger::post($employee, LeaveCreditType::LeaveTaken, -0.90, effectiveDate: '2026-08-31');

    $rows = LeaveCreditPayload::forEmployee($employee->fresh());

    expect(array_column($rows, 'effective_date'))
        ->toBe(['2026-09-30', '2026-09-30', '2026-08-31', '2026-08-10']);

    // The top row is the balance as it stands.
    expect($rows[0]['balance_after'])->toBe((float) $employee->fresh()->leave_balance);
    expect($rows[0]['balance_after'])->toBe(0.0);

    // And every row hands its opening figure to the one above it.
    foreach (array_slice($rows, 0, -1) as $index => $row) {
        expect($row['balance_before'])->toBe($rows[$index + 1]['balance_after']);
    }
});

test('no credit is dated later than the day it was written', function () {
    $employee = Employee::factory()->create(['leave_balance' => 0]);

    // A credit is earned by working the month, so it cannot be dated to a day
    // that has not arrived. The September 2026 run stamped every row 30
    // September while it was still August.
    LeaveLedger::post($employee, LeaveCreditType::Accrual, 0.83, effectiveDate: '2026-08-31');

    $offenders = LeaveCredit::query()
        ->whereRaw('effective_date > DATE(created_at)')
        ->count();

    expect($offenders)->toBe(0);
});

test('the credits page lists staff and recent movements by uppercase legal name, A to Z', function () {
    $admin = User::factory()->admin()->create();
    $zamora = Employee::factory()->create();
    $zamora->pds()->create(['surname' => 'Zamora', 'first_name' => 'Ana', 'middle_name' => 'Reyes']);
    $delaCruz = Employee::factory()->create();
    $delaCruz->pds()->create(['surname' => 'Dela Cruz', 'first_name' => 'Juan', 'middle_name' => 'Santos', 'name_extension' => 'Jr']);
    LeaveLedger::post($zamora, LeaveCreditType::Opening, 1.00);

    $this->actingAs($admin)
        ->get(route('admin.leave-credits.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('staff.0.name', 'DELA CRUZ, JUAN SANTOS JR')
            ->where('staff.1.name', 'ZAMORA, ANA REYES')
            ->where('recentActivity.0.employee_name', 'ZAMORA, ANA REYES'));
});
