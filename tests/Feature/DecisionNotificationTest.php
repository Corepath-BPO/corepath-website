<?php

use App\Enums\AttendanceRequestStatus;
use App\Models\AttendanceChangeRequest;
use App\Models\LeaveRequest;
use App\Models\TimeEntry;
use App\Models\User;
use App\Notifications\AttendanceRequestReviewed;
use App\Notifications\DisciplinaryReplyReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('an approved leave appears in the staff member\'s bell', function () {
    $admin = User::factory()->admin()->create();
    $leave = LeaveRequest::factory()->create([
        'leave_type' => 'vacation',
        'start_date' => '2026-07-01',
        'end_date' => '2026-07-02',
    ]);

    $this->actingAs($admin)->post(route('admin.leave-requests.approve', $leave), [
        'pay_status' => 'with_pay',
    ]);

    $this->actingAs($leave->user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('unreadDecisions', 1)
            ->where('decisionFeed.0.approved', true)
            ->where('decisionFeed.0.message', 'Your Vacation Leave for Jul 1 – Jul 2, 2026 was approved.'));
});

test('a declined attendance correction notifies the staff member in the bell', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();
    $entry = TimeEntry::factory()->for($staff)->create(['work_date' => '2026-06-02']);
    $correction = AttendanceChangeRequest::factory()->for($staff)->create([
        'time_entry_id' => $entry->id,
        'work_date' => '2026-06-02',
    ]);

    $this->actingAs($admin)
        ->put(route('admin.attendance-requests.update', $correction), [
            'status' => AttendanceRequestStatus::Declined->value,
        ])
        ->assertSessionHasNoErrors();

    $notification = $staff->unreadNotifications()->sole();

    expect($notification->type)->toBe(AttendanceRequestReviewed::class)
        ->and($notification->data['approved'])->toBeFalse()
        ->and($notification->data['message'])->toBe('Your attendance correction for Tue, Jun 2 was declined.');
});

test('opening a decision marks it read and goes to the page it is about', function () {
    $staff = User::factory()->staff()->create();
    $correction = AttendanceChangeRequest::factory()->for($staff)->create([
        'status' => AttendanceRequestStatus::Approved,
    ]);
    $staff->notify(new AttendanceRequestReviewed($correction));
    $notification = $staff->notifications()->sole();

    $this->actingAs($staff)
        ->post(route('decision-notifications.open', $notification->id))
        ->assertRedirect(route('my-time'));

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('a staff member cannot open someone else\'s decision', function () {
    $owner = User::factory()->staff()->create();
    $other = User::factory()->staff()->create();
    $owner->notify(new AttendanceRequestReviewed(AttendanceChangeRequest::factory()->for($owner)->create()));
    $notification = $owner->notifications()->sole();

    $this->actingAs($other)
        ->post(route('decision-notifications.open', $notification->id))
        ->assertNotFound();

    expect($notification->fresh()->read_at)->toBeNull();
});

test('a stored destination outside the allowed pages redirects to the dashboard', function () {
    $staff = User::factory()->staff()->create();
    $notification = $staff->notifications()->create([
        'id' => (string) str()->uuid(),
        'type' => AttendanceRequestReviewed::class,
        'data' => ['message' => 'x', 'approved' => true, 'route' => 'admin.staff.index'],
    ]);

    $this->actingAs($staff)
        ->post(route('decision-notifications.open', $notification->id))
        ->assertRedirect(route('dashboard'));
});

test('marking all read clears decisions but leaves other notifications unread', function () {
    $staff = User::factory()->staff()->create();
    $staff->notify(new AttendanceRequestReviewed(AttendanceChangeRequest::factory()->for($staff)->create()));
    $other = $staff->notifications()->create([
        'id' => (string) str()->uuid(),
        'type' => DisciplinaryReplyReceived::class,
        'data' => [],
    ]);

    $this->actingAs($staff)
        ->post(route('decision-notifications.read-all'))
        ->assertRedirect();

    expect($staff->unreadNotifications()->pluck('id')->all())->toBe([$other->id]);
});
