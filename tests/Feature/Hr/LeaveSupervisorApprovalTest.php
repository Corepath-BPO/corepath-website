<?php

use App\Enums\LeaveStatus;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Notifications\LeaveRequestSubmitted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/**
 * A staff member reporting to a supervisor, ready to file leave.
 *
 * @return array{0: User, 1: User}
 */
function staffReportingTo(User $supervisor): array
{
    $staff = User::factory()->staff()->create();
    Employee::factory()->for($staff)->create(['supervisor_id' => $supervisor->id]);

    return [$staff, $supervisor];
}

/*
|--------------------------------------------------------------------------
| Where an application goes
|--------------------------------------------------------------------------
*/

test('an application goes to the supervisor, not to every admin', function () {
    Notification::fake();

    $supervisor = User::factory()->staff()->create();
    $unrelatedAdmin = User::factory()->withModules(['recruitment'])->create();
    [$staff] = staffReportingTo($supervisor);

    $this->actingAs($staff)->post(route('leaves.store'), [
        'leave_type' => 'vacation',
        'start_date' => '2026-07-01',
        'end_date' => '2026-07-02',
        'reason' => 'Trip',
    ]);

    Notification::assertSentTo($supervisor, LeaveRequestSubmitted::class);
    Notification::assertNotSentTo($unrelatedAdmin, LeaveRequestSubmitted::class);
});

test('HR is copied on an application even when a supervisor decides it', function () {
    Notification::fake();

    $supervisor = User::factory()->staff()->create();
    $hr = User::factory()->withModules(['hr'])->create();
    [$staff] = staffReportingTo($supervisor);

    $this->actingAs($staff)->post(route('leaves.store'), [
        'leave_type' => 'vacation',
        'start_date' => '2026-07-01',
        'end_date' => '2026-07-02',
        'reason' => 'Trip',
    ]);

    Notification::assertSentTo([$supervisor, $hr], LeaveRequestSubmitted::class);
});

/**
 * The five staff placed with a client have no supervisor inside CorePath.
 * Nothing about their applications should change.
 */
test('staff with no supervisor still reach every admin', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();
    Employee::factory()->for($staff)->create(['supervisor_id' => null]);

    $this->actingAs($staff)->post(route('leaves.store'), [
        'leave_type' => 'vacation',
        'start_date' => '2026-07-01',
        'end_date' => '2026-07-02',
        'reason' => 'Trip',
    ]);

    Notification::assertSentTo([$admin, $otherAdmin], LeaveRequestSubmitted::class);
});

test('a supervisor who is also HR is emailed once, not twice', function () {
    Notification::fake();

    $supervisor = User::factory()->withModules(['hr'])->create();
    [$staff] = staffReportingTo($supervisor);

    $this->actingAs($staff)->post(route('leaves.store'), [
        'leave_type' => 'vacation',
        'start_date' => '2026-07-01',
        'end_date' => '2026-07-02',
        'reason' => 'Trip',
    ]);

    Notification::assertSentToTimes($supervisor, LeaveRequestSubmitted::class, 1);
});

/*
|--------------------------------------------------------------------------
| The supervisor's own screen
|--------------------------------------------------------------------------
*/

test('a supervisor sees only their own reports', function () {
    $supervisor = User::factory()->staff()->create();
    [$mine] = staffReportingTo($supervisor);
    $theirs = User::factory()->staff()->create();
    Employee::factory()->for($theirs)->create();

    LeaveRequest::factory()->for($mine)->create();
    LeaveRequest::factory()->for($theirs)->create();

    $this->actingAs($supervisor)
        ->get(route('leave-approvals.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('leaves/Approvals')
            ->has('leaveRequests', 1)
            ->where('leaveRequests.0.employee_name', $mine->name));
});

test('staff who supervise nobody cannot open the approvals screen', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->get(route('leave-approvals.index'))
        ->assertForbidden();
});

test('a supervisor who is not an admin can approve their own report', function () {
    $supervisor = User::factory()->staff()->create();
    [$staff] = staffReportingTo($supervisor);
    $leave = LeaveRequest::factory()->for($staff)->create(['days' => 2]);

    $this->actingAs($supervisor)
        ->post(route('leave-approvals.approve', $leave), ['pay_status' => 'with_pay'])
        ->assertRedirect(route('leave-approvals.index'));

    expect($leave->refresh()->status)->toBe(LeaveStatus::Approved)
        // The decision is credited to whoever made it, not to HR.
        ->and($leave->reviewed_by)->toBe($supervisor->id);
});

test('approving from the supervisor screen draws the credits down', function () {
    $supervisor = User::factory()->staff()->create();
    $staff = User::factory()->staff()->create();
    $employee = Employee::factory()->for($staff)->create([
        'supervisor_id' => $supervisor->id,
        'leave_balance' => 10,
    ]);
    $leave = LeaveRequest::factory()->for($staff)->create(['days' => 3]);

    $this->actingAs($supervisor)
        ->post(route('leave-approvals.approve', $leave), ['pay_status' => 'with_pay']);

    expect((float) $employee->refresh()->leave_balance)->toBe(7.0)
        ->and((float) $leave->refresh()->leave_balance_after)->toBe(7.0);
});

test('unpaid leave approved by a supervisor leaves the balance alone', function () {
    $supervisor = User::factory()->staff()->create();
    $staff = User::factory()->staff()->create();
    $employee = Employee::factory()->for($staff)->create([
        'supervisor_id' => $supervisor->id,
        'leave_balance' => 10,
    ]);
    $leave = LeaveRequest::factory()->for($staff)->create(['days' => 3]);

    $this->actingAs($supervisor)
        ->post(route('leave-approvals.approve', $leave), ['pay_status' => 'without_pay']);

    expect((float) $employee->refresh()->leave_balance)->toBe(10.0);
});

test('a supervisor can disapprove their own report', function () {
    $supervisor = User::factory()->staff()->create();
    [$staff] = staffReportingTo($supervisor);
    $leave = LeaveRequest::factory()->for($staff)->create();

    $this->actingAs($supervisor)
        ->post(route('leave-approvals.reject', $leave), ['review_note' => 'Peak season.']);

    expect($leave->refresh()->status)->toBe(LeaveStatus::Rejected)
        ->and($leave->review_note)->toBe('Peak season.');
});

test('a supervisor cannot decide someone else\'s report', function () {
    $supervisor = User::factory()->staff()->create();
    staffReportingTo($supervisor);

    $stranger = User::factory()->staff()->create();
    Employee::factory()->for($stranger)->create();
    $leave = LeaveRequest::factory()->for($stranger)->create();

    $this->actingAs($supervisor)
        ->post(route('leave-approvals.approve', $leave), ['pay_status' => 'with_pay'])
        ->assertForbidden();

    expect($leave->refresh()->status)->toBe(LeaveStatus::Pending);
});

/**
 * The buttons disappear once a decision is made, but a stale tab still posts.
 * Approving twice would draw the balance down twice for one leave.
 */
test('an already-decided application cannot be decided again', function () {
    $supervisor = User::factory()->staff()->create();
    [$staff] = staffReportingTo($supervisor);
    $leave = LeaveRequest::factory()->for($staff)->create(['status' => LeaveStatus::Approved]);

    $this->actingAs($supervisor)
        ->post(route('leave-approvals.approve', $leave), ['pay_status' => 'with_pay'])
        ->assertForbidden();
});

/*
|--------------------------------------------------------------------------
| HR keeps the override
|--------------------------------------------------------------------------
*/

test('HR can still approve an application routed to a supervisor', function () {
    $supervisor = User::factory()->staff()->create();
    $hr = User::factory()->withModules(['hr'])->create();
    [$staff] = staffReportingTo($supervisor);
    $leave = LeaveRequest::factory()->for($staff)->create();

    $this->actingAs($hr)
        ->post(route('admin.leave-requests.approve', $leave), ['pay_status' => 'with_pay'])
        ->assertRedirect(route('admin.leave-requests.index'));

    expect($leave->refresh()->status)->toBe(LeaveStatus::Approved)
        ->and($leave->reviewed_by)->toBe($hr->id);
});

test('the admin queue shows who an application was routed to', function () {
    $supervisor = User::factory()->staff()->create(['name' => 'Team Lead']);
    $hr = User::factory()->withModules(['hr'])->create();
    [$staff] = staffReportingTo($supervisor);
    LeaveRequest::factory()->for($staff)->create();

    $this->actingAs($hr)
        ->get(route('admin.leave-requests.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('leaveRequests.0.approver_name', 'Team Lead'));
});

/*
|--------------------------------------------------------------------------
| Naming a supervisor
|--------------------------------------------------------------------------
*/

test('an admin can name a supervisor on a staff record', function () {
    $admin = User::factory()->admin()->create();
    $supervisor = User::factory()->staff()->create();
    $employee = Employee::factory()->create();

    $this->actingAs($admin)
        ->put(route('admin.staff.update', $employee), [
            'name' => $employee->user->name,
            'email' => $employee->user->email,
            'employment_status' => 'active',
            'supervisor_id' => $supervisor->id,
        ])
        ->assertSessionHasNoErrors();

    expect($employee->refresh()->supervisor_id)->toBe($supervisor->id);
});

test('nobody can be made their own supervisor', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();

    $this->actingAs($admin)
        ->put(route('admin.staff.update', $employee), [
            'name' => $employee->user->name,
            'email' => $employee->user->email,
            'employment_status' => 'active',
            'supervisor_id' => $employee->user_id,
        ])
        ->assertSessionHasErrors('supervisor_id');

    expect($employee->refresh()->supervisor_id)->toBeNull();
});

test('separated staff are not offered as supervisors', function () {
    $admin = User::factory()->admin()->create();
    $gone = User::factory()->staff()->create(['name' => 'Departed Lead']);
    Employee::factory()->for($gone)->create(['employment_status' => 'resigned']);

    $this->actingAs($admin)
        ->get(route('admin.staff.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('supervisors', fn ($options) => collect($options)
                ->doesntContain(fn ($option) => $option['name'] === 'Departed Lead')));
});
