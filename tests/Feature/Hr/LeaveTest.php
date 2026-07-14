<?php

use App\Enums\LeavePayStatus;
use App\Enums\LeaveStatus;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('a staff member can submit a leave application with computed days', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->post(route('leaves.store'), [
            'leave_type' => 'vacation',
            'start_date' => '2026-07-01',
            'end_date' => '2026-07-03',
            'reason' => 'Family trip',
            'work_covered_by' => 'A colleague',
        ])
        ->assertRedirect(route('leaves.index'));

    $leave = LeaveRequest::where('user_id', $staff->id)->firstOrFail();

    expect($leave->days)->toBe(3)
        ->and($leave->status)->toBe(LeaveStatus::Pending);
});

test('others leave type requires a specification', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->post(route('leaves.store'), [
            'leave_type' => 'others',
            'start_date' => '2026-07-01',
            'end_date' => '2026-07-01',
            'reason' => 'Personal matter',
        ])
        ->assertSessionHasErrors('leave_type_other');
});

test('a staff member can withdraw a pending leave but not an approved one', function () {
    $staff = User::factory()->staff()->create();
    $pending = LeaveRequest::factory()->for($staff)->create();
    $approved = LeaveRequest::factory()->for($staff)->approved()->create();

    $this->actingAs($staff)
        ->delete(route('leaves.destroy', $pending))
        ->assertRedirect(route('leaves.index'));
    expect(LeaveRequest::find($pending->id))->toBeNull();

    $this->actingAs($staff)
        ->delete(route('leaves.destroy', $approved))
        ->assertForbidden();
});

test('a staff member cannot withdraw another staff leave', function () {
    $staff = User::factory()->staff()->create();
    $other = LeaveRequest::factory()->create();

    $this->actingAs($staff)
        ->delete(route('leaves.destroy', $other))
        ->assertForbidden();
});

test('an admin can approve a leave request with pay status', function () {
    $admin = User::factory()->admin()->create();
    $leave = LeaveRequest::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.leave-requests.approve', $leave), [
            'pay_status' => 'with_pay',
            'review_note' => 'Enjoy!',
            'leave_balance_before' => 12,
            'leave_balance_after' => 9,
        ])
        ->assertRedirect(route('admin.leave-requests.index'));

    $leave->refresh();
    expect($leave->status)->toBe(LeaveStatus::Approved)
        ->and($leave->pay_status)->toBe(LeavePayStatus::WithPay)
        ->and($leave->reviewed_by)->toBe($admin->id)
        ->and($leave->reviewed_at)->not->toBeNull();
});

test('an admin can disapprove a leave request', function () {
    $admin = User::factory()->admin()->create();
    $leave = LeaveRequest::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.leave-requests.reject', $leave), [
            'review_note' => 'Insufficient coverage',
        ])
        ->assertRedirect(route('admin.leave-requests.index'));

    expect($leave->fresh()->status)->toBe(LeaveStatus::Rejected);
});

test('staff cannot approve leave requests', function () {
    $staff = User::factory()->staff()->create();
    $leave = LeaveRequest::factory()->create();

    $this->actingAs($staff)
        ->post(route('admin.leave-requests.approve', $leave), ['pay_status' => 'with_pay'])
        ->assertForbidden();
});

test('the leave calendar renders for staff', function () {
    $staff = User::factory()->staff()->create();
    LeaveRequest::factory()->for($staff)->create();

    $this->actingAs($staff)
        ->get(route('leave-calendar'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('LeaveCalendar')
            ->has('events'),
        );
});

test('staff only see their own leaves on the calendar, not other employees', function () {
    $staff = User::factory()->staff()->create();
    $coworker = User::factory()->staff()->create();

    $today = now()->toDateString();

    LeaveRequest::factory()->for($staff)->create([
        'status' => LeaveStatus::Approved,
        'start_date' => $today,
        'end_date' => $today,
    ]);
    LeaveRequest::factory()->for($coworker)->create([
        'status' => LeaveStatus::Approved,
        'start_date' => $today,
        'end_date' => $today,
    ]);

    $this->actingAs($staff)
        ->get(route('leave-calendar'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('events', 1)
            ->where('events.0.employee_name', $staff->name)
            ->where('events.0.is_own', true),
        );
});
