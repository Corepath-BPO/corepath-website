<?php

use App\Enums\LeaveCreditType;
use App\Enums\LeaveDayPortion;
use App\Enums\LeaveStatus;
use App\Models\Employee;
use App\Models\LeaveCredit;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

/**
 * A staff member with a leave balance, ready to file.
 *
 * @return array{0: User, 1: Employee}
 */
function staffWithCredits(float $balance = 10.0): array
{
    $staff = User::factory()->staff()->create();
    $employee = Employee::factory()->for($staff)->create(['leave_balance' => $balance]);

    return [$staff, $employee];
}

/*
|--------------------------------------------------------------------------
| Filing half a day
|--------------------------------------------------------------------------
*/

test('a staff member can file a half day', function () {
    Notification::fake();

    [$staff] = staffWithCredits();

    $this->actingAs($staff)
        ->post(route('leaves.store'), [
            'leave_type' => 'sick',
            'start_date' => '2026-07-01',
            'end_date' => '2026-07-01',
            'day_portion' => 'morning',
            'reason' => 'Clinic appointment',
        ])
        ->assertRedirect(route('leaves.index'));

    $leave = LeaveRequest::where('user_id', $staff->id)->firstOrFail();

    expect($leave->days)->toBe(0.5)
        ->and($leave->day_portion)->toBe(LeaveDayPortion::Morning)
        ->and($leave->status)->toBe(LeaveStatus::Pending);
});

test('a whole day filed on one date is still a whole day', function () {
    Notification::fake();

    [$staff] = staffWithCredits();

    $this->actingAs($staff)->post(route('leaves.store'), [
        'leave_type' => 'vacation',
        'start_date' => '2026-07-01',
        'end_date' => '2026-07-01',
        'day_portion' => 'whole_day',
        'reason' => 'Errand',
    ]);

    expect(LeaveRequest::where('user_id', $staff->id)->firstOrFail()->days)->toBe(1.0);
});

// The column was an unsigned smallint, which stored 0.5 as 0 -- a leave that
// deducted nothing. Half a day has to survive the round trip through MySQL,
// not just the request.
test('half a day survives being stored', function () {
    $leave = LeaveRequest::factory()->halfDay()->create();

    expect($leave->fresh()->days)->toBe(0.5);
});

test('a half day cannot span a date range', function () {
    [$staff] = staffWithCredits();

    $this->actingAs($staff)
        ->post(route('leaves.store'), [
            'leave_type' => 'vacation',
            'start_date' => '2026-07-01',
            'end_date' => '2026-07-03',
            'day_portion' => 'afternoon',
            'reason' => 'Trip',
        ])
        ->assertSessionHasErrors('day_portion');

    expect(LeaveRequest::where('user_id', $staff->id)->count())->toBe(0);
});

// Every leave filed before half days existed is a whole one, and so is a
// request from anything that has not learned about the field.
test('a request with no portion is filed as whole days', function () {
    Notification::fake();

    [$staff] = staffWithCredits();

    $this->actingAs($staff)->post(route('leaves.store'), [
        'leave_type' => 'vacation',
        'start_date' => '2026-07-01',
        'end_date' => '2026-07-02',
        'reason' => 'Trip',
    ]);

    $leave = LeaveRequest::where('user_id', $staff->id)->firstOrFail();

    expect($leave->day_portion)->toBe(LeaveDayPortion::WholeDay)
        ->and($leave->days)->toBe(2.0);
});

test('HR filing on behalf of staff can file a half day too', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    [$staff] = staffWithCredits();

    $this->actingAs($admin)
        ->post(route('admin.leave-requests.store'), [
            'user_id' => $staff->id,
            'leave_type' => 'emergency',
            'start_date' => '2026-07-01',
            'end_date' => '2026-07-01',
            'day_portion' => 'afternoon',
            'reason' => 'Family matter',
        ])
        ->assertRedirect(route('admin.leave-requests.index'));

    expect(LeaveRequest::where('user_id', $staff->id)->firstOrFail()->days)->toBe(0.5);
});

// The half-day rules have to hold identically on both filing screens, or the
// same leave costs two different balances depending on who typed it in.
test('HR filing is held to the same single-date rule', function () {
    $admin = User::factory()->admin()->create();
    [$staff] = staffWithCredits();

    $this->actingAs($admin)
        ->post(route('admin.leave-requests.store'), [
            'user_id' => $staff->id,
            'leave_type' => 'vacation',
            'start_date' => '2026-07-01',
            'end_date' => '2026-07-03',
            'day_portion' => 'morning',
            'reason' => 'Trip',
        ])
        ->assertSessionHasErrors('day_portion');
});

/*
|--------------------------------------------------------------------------
| What half a day costs
|--------------------------------------------------------------------------
*/

test('approving a half day with pay deducts half a credit', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    [$staff, $employee] = staffWithCredits(4.0);
    $leave = LeaveRequest::factory()->for($staff)->halfDay()->create();

    $this->actingAs($admin)
        ->post(route('admin.leave-requests.approve', $leave), ['pay_status' => 'with_pay'])
        ->assertRedirect(route('admin.leave-requests.index'));

    expect($employee->fresh()->leave_balance)->toBe(3.5);

    $credit = LeaveCredit::query()->latest('id')->firstOrFail();
    expect($credit->type)->toBe(LeaveCreditType::LeaveTaken)
        ->and((float) $credit->days)->toBe(-0.5)
        ->and((float) $credit->balance_after)->toBe(3.5);
});

/*
|--------------------------------------------------------------------------
| HR changing the days charged
|--------------------------------------------------------------------------
*/

test('HR can charge fewer days than were filed', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    [$staff, $employee] = staffWithCredits(7.5);
    $leave = LeaveRequest::factory()->for($staff)->create([
        'start_date' => '2026-07-14',
        'end_date' => '2026-07-18',
        'days' => 5,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.leave-requests.approve', $leave), [
            'pay_status' => 'with_pay',
            'charged_days' => 4,
            'review_note' => 'Jul 16 was a holiday.',
        ])
        ->assertRedirect(route('admin.leave-requests.index'));

    $leave->refresh();

    // The filed days are never rewritten: the application keeps saying what
    // was asked for, and charged_days says what it cost.
    expect($leave->days)->toBe(5.0)
        ->and($leave->charged_days)->toBe(4.0)
        ->and($employee->fresh()->leave_balance)->toBe(3.5)
        ->and((float) $leave->leave_balance_before)->toBe(7.5)
        ->and((float) $leave->leave_balance_after)->toBe(3.5);

    expect((float) LeaveCredit::query()->latest('id')->firstOrFail()->days)->toBe(-4.0);
});

// The ledger row has to carry the difference: a five-day leave sitting
// against a four-day deduction reads as a bug otherwise, and the reason lives
// in remarks the ledger does not link to.
test('a shortened charge says so in the ledger note', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    [$staff] = staffWithCredits(7.5);
    $leave = LeaveRequest::factory()->for($staff)->create([
        'start_date' => '2026-07-14',
        'end_date' => '2026-07-18',
        'days' => 5,
    ]);

    $this->actingAs($admin)->post(route('admin.leave-requests.approve', $leave), [
        'pay_status' => 'with_pay',
        'charged_days' => 4,
    ]);

    expect(LeaveCredit::query()->latest('id')->firstOrFail()->note)
        ->toContain('charged 4.00 of 5 days filed');
});

test('charging the days as filed leaves the note alone', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    [$staff] = staffWithCredits(7.5);
    $leave = LeaveRequest::factory()->for($staff)->create(['days' => 3]);

    $this->actingAs($admin)->post(route('admin.leave-requests.approve', $leave), [
        'pay_status' => 'with_pay',
        'charged_days' => 3,
    ]);

    expect(LeaveCredit::query()->latest('id')->firstOrFail()->note)
        ->not->toContain('charged');
});

// A leave entirely covered by holidays is approved with pay and costs
// nothing. LeaveLedger writes no row for a zero movement, so the balance and
// the history both have to stay untouched.
test('charging nothing approves the leave without touching the balance', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    [$staff, $employee] = staffWithCredits(6.0);
    $leave = LeaveRequest::factory()->for($staff)->create(['days' => 2]);

    $this->actingAs($admin)->post(route('admin.leave-requests.approve', $leave), [
        'pay_status' => 'with_pay',
        'charged_days' => 0,
    ]);

    $leave->refresh();

    expect($leave->status)->toBe(LeaveStatus::Approved)
        ->and($leave->charged_days)->toBe(0.0)
        ->and($employee->fresh()->leave_balance)->toBe(6.0)
        ->and(LeaveCredit::query()->count())->toBe(0);
});

test('omitting the charge charges the days filed', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    [$staff, $employee] = staffWithCredits(6.0);
    $leave = LeaveRequest::factory()->for($staff)->create(['days' => 2]);

    $this->actingAs($admin)->post(route('admin.leave-requests.approve', $leave), [
        'pay_status' => 'with_pay',
    ]);

    expect($leave->fresh()->charged_days)->toBe(2.0)
        ->and($employee->fresh()->leave_balance)->toBe(4.0);
});

// Clearing the field in the browser posts an empty string, not a missing
// key. It has to mean "as filed" like an omitted one, never zero.
test('a cleared charge field charges the days filed', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    [$staff, $employee] = staffWithCredits(6.0);
    $leave = LeaveRequest::factory()->for($staff)->create(['days' => 2]);

    $this->actingAs($admin)->post(route('admin.leave-requests.approve', $leave), [
        'pay_status' => 'with_pay',
        'charged_days' => '',
    ]);

    expect($leave->fresh()->charged_days)->toBe(2.0)
        ->and($employee->fresh()->leave_balance)->toBe(4.0);
});

// Unpaid leave charges nothing and says so with a null, rather than a zero
// that would read as "HR decided to waive it".
test('approving without pay records no charge', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    [$staff, $employee] = staffWithCredits(6.0);
    $leave = LeaveRequest::factory()->for($staff)->create(['days' => 2]);

    $this->actingAs($admin)->post(route('admin.leave-requests.approve', $leave), [
        'pay_status' => 'without_pay',
        'charged_days' => 2,
    ]);

    expect($leave->fresh()->charged_days)->toBeNull()
        ->and($employee->fresh()->leave_balance)->toBe(6.0);
});

// Overdrawing is a deliberate path (see LeaveLedger's floor): charging more
// than the balance holds leaves the employee owing rather than clipping the
// deduction to what was there.
test('charging more than the balance holds leaves the employee owing', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    [$staff, $employee] = staffWithCredits(1.0);
    $leave = LeaveRequest::factory()->for($staff)->create(['days' => 3]);

    $this->actingAs($admin)->post(route('admin.leave-requests.approve', $leave), [
        'pay_status' => 'with_pay',
        'charged_days' => 3,
    ]);

    expect($employee->fresh()->leave_balance)->toBe(-2.0);
});

test('a negative charge is rejected', function () {
    $admin = User::factory()->admin()->create();
    [$staff] = staffWithCredits();
    $leave = LeaveRequest::factory()->for($staff)->create(['days' => 2]);

    $this->actingAs($admin)
        ->post(route('admin.leave-requests.approve', $leave), [
            'pay_status' => 'with_pay',
            'charged_days' => -1,
        ])
        ->assertSessionHasErrors('charged_days');

    expect($leave->fresh()->status)->toBe(LeaveStatus::Pending);
});

// Changing what a leave costs is HR's call. The supervisor queue offers pay
// status and remarks and nothing else, so a charged_days posted at that route
// is a hand-built request and must be ignored rather than honoured.
test('a supervisor cannot change the days charged', function () {
    Notification::fake();

    $supervisor = User::factory()->staff()->create();
    $staff = User::factory()->staff()->create();
    $employee = Employee::factory()->for($staff)->create([
        'supervisor_id' => $supervisor->id,
        'leave_balance' => 6.0,
    ]);
    $leave = LeaveRequest::factory()->for($staff)->create(['days' => 3]);

    $this->actingAs($supervisor)
        ->post(route('leave-approvals.approve', $leave), [
            'pay_status' => 'with_pay',
            'charged_days' => 1,
        ])
        ->assertRedirect(route('leave-approvals.index'));

    expect($leave->fresh()->charged_days)->toBe(3.0)
        ->and($employee->fresh()->leave_balance)->toBe(3.0);
});
