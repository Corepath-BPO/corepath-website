<?php

use App\Models\LeaveRequest;
use App\Models\User;
use App\Notifications\LeaveRequestSubmitted;
use App\Notifications\LeaveReviewed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

test('admins are notified when a staff member submits a leave request', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)->post(route('leaves.store'), [
        'leave_type' => 'vacation',
        'start_date' => '2026-07-01',
        'end_date' => '2026-07-02',
        'reason' => 'Trip',
    ]);

    Notification::assertSentTo([$admin, $otherAdmin], LeaveRequestSubmitted::class);
    Notification::assertNotSentTo($staff, LeaveRequestSubmitted::class);
});

test('the staff member is notified when their leave is approved', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $leave = LeaveRequest::factory()->create();

    $this->actingAs($admin)->post(route('admin.leave-requests.approve', $leave), [
        'pay_status' => 'with_pay',
    ]);

    Notification::assertSentTo($leave->user, LeaveReviewed::class);
});

test('the staff member is notified when their leave is disapproved', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $leave = LeaveRequest::factory()->create();

    $this->actingAs($admin)->post(route('admin.leave-requests.reject', $leave), [
        'review_note' => 'No coverage',
    ]);

    Notification::assertSentTo($leave->user, LeaveReviewed::class);
});
