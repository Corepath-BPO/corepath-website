<?php

use App\Enums\AttendanceRequestStatus;
use App\Models\AttendanceChangeRequest;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a staff member can ask for a shift to be corrected', function () {
    $staff = User::factory()->staff()->create();
    $entry = TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-06-02',
        'clock_out_at' => null,
        'worked_minutes' => null,
    ]);

    $this->actingAs($staff)
        ->post(route('attendance-requests.store'), [
            'time_entry_id' => $entry->id,
            'work_date' => '2026-06-02',
            'clock_in' => '09:00',
            'meal_break_start' => '12:00',
            'meal_break_end' => '13:00',
            'clock_out' => '18:00',
            'reason' => 'I forgot to punch out. I left the office at 6:00 PM.',
        ])
        ->assertSessionHasNoErrors();

    $correction = $staff->attendanceChangeRequests()->sole();

    expect($correction->status)->toBe(AttendanceRequestStatus::Pending)
        ->and($correction->time_entry_id)->toBe($entry->id)
        ->and($correction->requested_clock_out_at->format('H:i'))->toBe('18:00');

    // Asking must not move the punches; only an admin's approval does that.
    expect($entry->fresh()->clock_out_at)->toBeNull();
});

test('a request must carry a reason and at least one time', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->post(route('attendance-requests.store'), [
            'work_date' => '2026-06-02',
            'clock_in' => '09:00',
            'reason' => 'oops',
        ])
        ->assertSessionHasErrors('reason');

    $this->actingAs($staff)
        ->post(route('attendance-requests.store'), [
            'work_date' => '2026-06-02',
            'reason' => 'Please correct this day, the times are all wrong.',
        ])
        ->assertSessionHasErrors('clock_in');

    expect($staff->attendanceChangeRequests()->count())->toBe(0);
});

test('a staff member cannot raise a request against someone else\'s shift', function () {
    $staff = User::factory()->staff()->create();
    $colleague = User::factory()->staff()->create();
    $entry = TimeEntry::factory()->for($colleague)->create(['work_date' => '2026-06-02']);

    $this->actingAs($staff)
        ->post(route('attendance-requests.store'), [
            'time_entry_id' => $entry->id,
            'work_date' => '2026-06-02',
            'clock_out' => '18:00',
            'reason' => 'Please extend this shift by two hours of overtime.',
        ])
        ->assertSessionHasErrors('time_entry_id');

    expect(AttendanceChangeRequest::count())->toBe(0);
});

test('a second request on the same shift is refused while the first is open', function () {
    $staff = User::factory()->staff()->create();
    $entry = TimeEntry::factory()->for($staff)->create(['work_date' => '2026-06-02']);

    AttendanceChangeRequest::factory()->for($staff)->create([
        'time_entry_id' => $entry->id,
        'work_date' => '2026-06-02',
    ]);

    $this->actingAs($staff)
        ->post(route('attendance-requests.store'), [
            'time_entry_id' => $entry->id,
            'work_date' => '2026-06-02',
            'clock_out' => '19:00',
            'reason' => 'Actually it was seven in the evening, not six.',
        ])
        ->assertSessionHasErrors('time_entry_id');

    expect($staff->attendanceChangeRequests()->count())->toBe(1);
});

test('an overnight correction rolls the punch out onto the next day', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->post(route('attendance-requests.store'), [
            'work_date' => '2026-06-02',
            'clock_in' => '22:00',
            'clock_out' => '06:00',
            'reason' => 'The night shift was never recorded at all.',
        ])
        ->assertSessionHasNoErrors();

    $correction = $staff->attendanceChangeRequests()->sole();

    expect($correction->requested_clock_in_at->toDateTimeString())->toBe('2026-06-02 22:00:00')
        ->and($correction->requested_clock_out_at->toDateTimeString())->toBe('2026-06-03 06:00:00');
});

test('approving a request writes the times onto the shift and recomputes the hours', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();
    $entry = TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-06-02',
        'clock_out_at' => null,
        'worked_minutes' => null,
    ]);

    $correction = AttendanceChangeRequest::factory()->for($staff)->create([
        'time_entry_id' => $entry->id,
        'work_date' => '2026-06-02',
        'requested_clock_in_at' => '2026-06-02 09:00:00',
        'requested_meal_break_start_at' => '2026-06-02 12:00:00',
        'requested_meal_break_end_at' => '2026-06-02 13:00:00',
        'requested_clock_out_at' => '2026-06-02 18:00:00',
    ]);

    $this->actingAs($admin)
        ->put(route('admin.attendance-requests.update', $correction), [
            'status' => AttendanceRequestStatus::Approved->value,
            'review_note' => 'Confirmed with the team lead.',
        ])
        ->assertSessionHasNoErrors();

    $entry->refresh();
    $correction->refresh();

    expect($entry->clock_out_at->format('H:i'))->toBe('18:00')
        ->and($entry->worked_minutes)->toBe(480)
        ->and($correction->status)->toBe(AttendanceRequestStatus::Approved)
        ->and($correction->reviewed_by)->toBe($admin->id)
        ->and($correction->reviewed_at)->not->toBeNull();
});

test('approving a request for a day that was never punched creates the shift', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    $correction = AttendanceChangeRequest::factory()->for($staff)->create([
        'time_entry_id' => null,
        'work_date' => '2026-06-02',
        'requested_clock_in_at' => '2026-06-02 09:00:00',
        'requested_meal_break_start_at' => null,
        'requested_meal_break_end_at' => null,
        'requested_clock_out_at' => '2026-06-02 17:00:00',
    ]);

    $this->actingAs($admin)
        ->put(route('admin.attendance-requests.update', $correction), [
            'status' => AttendanceRequestStatus::Approved->value,
        ])
        ->assertSessionHasNoErrors();

    $entry = $staff->timeEntries()->sole();

    expect($entry->work_date->toDateString())->toBe('2026-06-02')
        ->and($entry->worked_minutes)->toBe(480)
        // The request now points at the shift it created.
        ->and($correction->fresh()->time_entry_id)->toBe($entry->id);
});

test('declining a request leaves the shift untouched', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();
    $entry = TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-06-02',
        'clock_out_at' => '2026-06-02 18:00:00',
        'worked_minutes' => 480,
    ]);

    $correction = AttendanceChangeRequest::factory()->for($staff)->create([
        'time_entry_id' => $entry->id,
        'work_date' => '2026-06-02',
        'requested_clock_out_at' => '2026-06-02 22:00:00',
    ]);

    $this->actingAs($admin)
        ->put(route('admin.attendance-requests.update', $correction), [
            'status' => AttendanceRequestStatus::Declined->value,
            'review_note' => 'No overtime was approved for that day.',
        ])
        ->assertSessionHasNoErrors();

    $entry->refresh();

    expect($entry->clock_out_at->format('H:i'))->toBe('18:00')
        ->and($entry->worked_minutes)->toBe(480)
        ->and($correction->fresh()->status)->toBe(AttendanceRequestStatus::Declined);
});

test('the admin queue lists pending requests beside the shift as it stands', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();
    $entry = TimeEntry::factory()->for($staff)->create(['work_date' => '2026-06-02']);

    AttendanceChangeRequest::factory()->for($staff)->create([
        'time_entry_id' => $entry->id,
        'work_date' => '2026-06-02',
        'requested_clock_out_at' => '2026-06-02 20:00:00',
    ]);

    AttendanceChangeRequest::factory()->for($staff)->declined()->create();

    $this->actingAs($admin)
        ->get(route('admin.attendance-requests.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/attendance-requests/Index')
            ->where('pendingCount', 1)
            ->has('requests.data', 1)
            ->where('requests.data.0.current.clock_out', '6:00 PM')
            ->where('requests.data.0.requested.clock_out', '8:00 PM')
            ->etc()
        );
});

test('staff cannot reach the review queue or rule on a request', function () {
    $staff = User::factory()->staff()->create();
    $correction = AttendanceChangeRequest::factory()->for($staff)->create();

    $this->actingAs($staff)
        ->get(route('admin.attendance-requests.index'))
        ->assertForbidden();

    $this->actingAs($staff)
        ->put(route('admin.attendance-requests.update', $correction), [
            'status' => AttendanceRequestStatus::Approved->value,
        ])
        ->assertForbidden();

    expect($correction->fresh()->status)->toBe(AttendanceRequestStatus::Pending);
});

test('a staff member can withdraw an open request but not a decided one', function () {
    $staff = User::factory()->staff()->create();
    $open = AttendanceChangeRequest::factory()->for($staff)->create();
    $decided = AttendanceChangeRequest::factory()->for($staff)->approved()->create();

    $this->actingAs($staff)
        ->delete(route('attendance-requests.destroy', $open))
        ->assertRedirect();

    $this->actingAs($staff)
        ->delete(route('attendance-requests.destroy', $decided))
        ->assertForbidden();

    expect(AttendanceChangeRequest::find($open->id))->toBeNull()
        ->and(AttendanceChangeRequest::find($decided->id))->not->toBeNull();
});

test('a staff member cannot withdraw a colleague\'s request', function () {
    $staff = User::factory()->staff()->create();
    $colleague = User::factory()->staff()->create();
    $correction = AttendanceChangeRequest::factory()->for($colleague)->create();

    $this->actingAs($staff)
        ->delete(route('attendance-requests.destroy', $correction))
        ->assertForbidden();

    expect(AttendanceChangeRequest::find($correction->id))->not->toBeNull();
});

test('the attendance screen shows a staff member their own requests only', function () {
    $staff = User::factory()->staff()->create();
    $colleague = User::factory()->staff()->create();

    AttendanceChangeRequest::factory()->for($staff)->create();
    AttendanceChangeRequest::factory()->for($colleague)->create();

    $this->actingAs($staff)
        ->get(route('my-time'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('MyTime')
            ->has('corrections', 1)
            ->etc()
        );
});
