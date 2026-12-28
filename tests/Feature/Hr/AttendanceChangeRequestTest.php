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

test('a request naming no shift is bound to the one already on that day', function () {
    $staff = User::factory()->staff()->create();
    $entry = TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-06-02',
        'clock_out_at' => null,
        'worked_minutes' => null,
    ]);

    // The correction form opened from the page header carries the date alone.
    $this->actingAs($staff)
        ->post(route('attendance-requests.store'), [
            'work_date' => '2026-06-02',
            'clock_in' => '09:00',
            'clock_out' => '18:00',
            'reason' => 'I forgot to punch out. I left the office at 6:00 PM.',
        ])
        ->assertSessionHasNoErrors();

    expect($staff->attendanceChangeRequests()->sole()->time_entry_id)->toBe($entry->id);
});

test('an approved day-level request corrects the shift instead of adding a second one', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();
    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-06-02',
        'clock_in_at' => '2026-06-02 21:00:00',
        'meal_break_start_at' => null,
        'meal_break_end_at' => null,
        // The forgotten punch-out, closed a whole day late.
        'clock_out_at' => '2026-06-03 20:00:00',
        'worked_minutes' => 1380,
    ]);

    $this->actingAs($staff)
        ->post(route('attendance-requests.store'), [
            'work_date' => '2026-06-02',
            'clock_in' => '21:00',
            'clock_out' => '06:00',
            'reason' => 'I forgot to punch out. The shift ended at 6:00 AM.',
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($admin)
        ->put(route('admin.attendance-requests.update', $staff->attendanceChangeRequests()->sole()), [
            'status' => AttendanceRequestStatus::Approved->value,
        ])
        ->assertSessionHasNoErrors();

    $entry = $staff->timeEntries()->sole();

    expect($entry->clock_out_at->toDateTimeString())->toBe('2026-06-03 06:00:00')
        ->and($entry->worked_minutes)->toBe(540);
});

test('a correction filed on the morning a night shift ended lands on that shift', function () {
    $staff = User::factory()->staff()->create();
    $entry = TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-06-01',
        'clock_in_at' => '2026-06-01 21:00:00',
        'meal_break_start_at' => null,
        'meal_break_end_at' => null,
        // Punched out a whole shift late, the morning after.
        'clock_out_at' => '2026-06-02 20:00:00',
        'worked_minutes' => 1380,
    ]);

    // The shift ran into 2 June and that is the date she picks, but the shift
    // is recorded against the evening it began.
    $this->actingAs($staff)
        ->post(route('attendance-requests.store'), [
            'work_date' => '2026-06-02',
            'clock_in' => '21:00',
            'clock_out' => '06:00',
            'reason' => 'I forgot to punch out. The shift ended at 6:00 AM.',
        ])
        ->assertSessionHasNoErrors();

    $correction = $staff->attendanceChangeRequests()->sole();

    expect($correction->time_entry_id)->toBe($entry->id)
        // Re-anchored, so the punches describe the shift being corrected
        // rather than the same clock times a day later.
        ->and($correction->work_date->toDateString())->toBe('2026-06-01')
        ->and($correction->requested_clock_in_at->toDateTimeString())->toBe('2026-06-01 21:00:00')
        ->and($correction->requested_clock_out_at->toDateTimeString())->toBe('2026-06-02 06:00:00');
});

test('a missed night shift can be filed when the night before ended that morning', function (array $punches) {
    $this->travelTo('2026-12-29 10:00:00');
    $staff = User::factory()->staff()->create();
    $nightBefore = TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-12-16',
        'clock_in_at' => '2026-12-16 22:00:00',
        'clock_out_at' => '2026-12-17 07:00:00',
    ]);

    $this->actingAs($staff)
        ->post(route('attendance-requests.store'), [
            'time_entry_id' => null,
            'work_date' => '2026-12-17',
            'clock_in_date' => '2026-12-17',
            'clock_out_date' => '2026-12-18',
            'reason' => 'forgot to punch-in and out',
            ...$punches,
        ])
        ->assertSessionHasNoErrors();

    $changeRequest = AttendanceChangeRequest::sole();

    expect($changeRequest->time_entry_id)->toBeNull()
        ->and($changeRequest->work_date->toDateString())->toBe('2026-12-17');

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.attendance-requests.update', $changeRequest), ['status' => 'approved'])
        ->assertRedirect();

    expect($nightBefore->fresh()->clock_out_at->toDateTimeString())->toBe('2026-12-17 07:00:00')
        ->and(TimeEntry::whereDate('work_date', '2026-12-17')->sole()->clock_out_at->toDateTimeString())->toBe('2026-12-18 07:00:00');
})->with([
    'both punches missed' => [['clock_in' => '22:00', 'clock_out' => '07:00']],
    'only the punch-out given, dated the morning after' => [['clock_in' => '', 'clock_out' => '07:00']],
]);

test('a shift begun on the chosen date is preferred to one that merely ended on it', function () {
    $staff = User::factory()->staff()->create();
    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-06-01',
        'clock_in_at' => '2026-06-01 21:00:00',
        'meal_break_start_at' => null,
        'meal_break_end_at' => null,
        'clock_out_at' => '2026-06-02 06:00:00',
        'worked_minutes' => 540,
    ]);
    $tonight = TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-06-02',
        'clock_in_at' => '2026-06-02 21:00:00',
        'meal_break_start_at' => null,
        'meal_break_end_at' => null,
        'clock_out_at' => null,
        'worked_minutes' => null,
    ]);

    $this->actingAs($staff)
        ->post(route('attendance-requests.store'), [
            'work_date' => '2026-06-02',
            'clock_in' => '20:30',
            'reason' => 'I started half an hour early to cover the handover.',
        ])
        ->assertSessionHasNoErrors();

    $correction = $staff->attendanceChangeRequests()->sole();

    expect($correction->time_entry_id)->toBe($tonight->id)
        ->and($correction->work_date->toDateString())->toBe('2026-06-02');
});

test('a request for a day holding several shifts must name the one to correct', function () {
    $staff = User::factory()->staff()->create();
    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-06-02',
        'clock_in_at' => '2026-06-02 09:00:00',
        'clock_out_at' => '2026-06-02 18:00:00',
    ]);
    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-06-02',
        'clock_in_at' => '2026-06-02 21:00:00',
        'clock_out_at' => '2026-06-03 01:00:00',
    ]);

    $this->actingAs($staff)
        ->post(route('attendance-requests.store'), [
            'work_date' => '2026-06-02',
            'clock_out' => '19:00',
            'reason' => 'The evening call-in ran an hour longer than recorded.',
        ])
        ->assertSessionHasErrors('time_entry_id');

    expect($staff->attendanceChangeRequests()->count())->toBe(0);
});

test('approving cannot place an unbound request on a day that grew several shifts', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    // Filed while the day was still unpunched.
    $correction = AttendanceChangeRequest::factory()->for($staff)->create([
        'time_entry_id' => null,
        'work_date' => '2026-06-02',
        'requested_clock_in_at' => '2026-06-02 09:00:00',
        'requested_clock_out_at' => '2026-06-02 17:00:00',
    ]);

    TimeEntry::factory()->count(2)->for($staff)->create(['work_date' => '2026-06-02']);

    $this->actingAs($admin)
        ->put(route('admin.attendance-requests.update', $correction), [
            'status' => AttendanceRequestStatus::Approved->value,
        ])
        ->assertSessionHasNoErrors();

    expect($staff->timeEntries()->count())->toBe(2)
        ->and($correction->fresh()->status)->toBe(AttendanceRequestStatus::Pending);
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

test('approving an unbound request corrects a shift punched after it was filed', function () {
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

    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-06-02',
        'clock_in_at' => '2026-06-02 09:05:00',
        'meal_break_start_at' => null,
        'meal_break_end_at' => null,
        'clock_out_at' => null,
        'worked_minutes' => null,
    ]);

    $this->actingAs($admin)
        ->put(route('admin.attendance-requests.update', $correction), [
            'status' => AttendanceRequestStatus::Approved->value,
        ])
        ->assertSessionHasNoErrors();

    $entry = $staff->timeEntries()->sole();

    expect($entry->clock_in_at->toDateTimeString())->toBe('2026-06-02 09:00:00')
        ->and($entry->worked_minutes)->toBe(480)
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

test('approving keeps what the shift said before the correction', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();
    $entry = TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-06-02',
        'clock_in_at' => '2026-06-02 21:00:00',
        'meal_break_start_at' => '2026-06-03 01:00:00',
        'meal_break_end_at' => '2026-06-03 02:00:00',
        'clock_out_at' => '2026-06-03 20:00:00',
        'worked_minutes' => 1320,
    ]);

    $correction = AttendanceChangeRequest::factory()->for($staff)->create([
        'time_entry_id' => $entry->id,
        'work_date' => '2026-06-02',
        'requested_clock_in_at' => '2026-06-02 21:00:00',
        'requested_meal_break_start_at' => '2026-06-03 01:00:00',
        'requested_meal_break_end_at' => '2026-06-03 02:00:00',
        'requested_clock_out_at' => '2026-06-03 06:00:00',
    ]);

    $this->actingAs($admin)
        ->put(route('admin.attendance-requests.update', $correction), [
            'status' => AttendanceRequestStatus::Approved->value,
        ])
        ->assertSessionHasNoErrors();

    $correction->refresh();

    // The punches are gone from the shift; the record of them is not.
    expect($entry->fresh()->clock_out_at->toDateTimeString())->toBe('2026-06-03 06:00:00')
        ->and($correction->keptPreviousPunches())->toBeTrue()
        ->and($correction->previous_clock_in_at->toDateTimeString())->toBe('2026-06-02 21:00:00')
        ->and($correction->previous_meal_break_start_at->toDateTimeString())->toBe('2026-06-03 01:00:00')
        ->and($correction->previous_meal_break_end_at->toDateTimeString())->toBe('2026-06-03 02:00:00')
        ->and($correction->previous_clock_out_at->toDateTimeString())->toBe('2026-06-03 20:00:00')
        ->and($correction->previous_worked_minutes)->toBe(1320);
});

test('a correction that creates the shift records that it replaced nothing', function () {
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

    $correction->refresh();

    // Captured, and empty: told apart from a request decided before any of
    // this was kept, which has no capture at all.
    expect($correction->keptPreviousPunches())->toBeTrue()
        ->and($correction->previousPunches())->each->toBeNull()
        ->and($correction->previous_worked_minutes)->toBeNull();
});

test('declining keeps no before-and-after, having changed nothing', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();
    $entry = TimeEntry::factory()->for($staff)->create(['work_date' => '2026-06-02']);

    $correction = AttendanceChangeRequest::factory()->for($staff)->create([
        'time_entry_id' => $entry->id,
        'work_date' => '2026-06-02',
        'requested_clock_out_at' => '2026-06-02 22:00:00',
    ]);

    $this->actingAs($admin)
        ->put(route('admin.attendance-requests.update', $correction), [
            'status' => AttendanceRequestStatus::Declined->value,
        ])
        ->assertSessionHasNoErrors();

    expect($correction->fresh()->keptPreviousPunches())->toBeFalse();
});

test('the queue reads a decided request against the punches it replaced', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();
    $entry = TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-06-02',
        'clock_in_at' => '2026-06-02 09:00:00',
        'meal_break_start_at' => null,
        'meal_break_end_at' => null,
        'clock_out_at' => '2026-06-02 23:00:00',
        'worked_minutes' => 840,
    ]);

    $correction = AttendanceChangeRequest::factory()->for($staff)->create([
        'time_entry_id' => $entry->id,
        'work_date' => '2026-06-02',
        'requested_clock_in_at' => '2026-06-02 09:00:00',
        'requested_meal_break_start_at' => null,
        'requested_meal_break_end_at' => null,
        'requested_clock_out_at' => '2026-06-02 18:00:00',
    ]);

    $this->actingAs($admin)
        ->put(route('admin.attendance-requests.update', $correction), [
            'status' => AttendanceRequestStatus::Approved->value,
        ]);

    $this->actingAs($admin)
        ->get(route('admin.attendance-requests.index', ['status' => 'approved']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            // 'current' is the shift as it now reads -- the approved times --
            // so the card has to show 'previous' or it compares 11:00 PM
            // against itself.
            ->where('requests.data.0.current.clock_out', '6:00 PM')
            ->where('requests.data.0.previous.clock_out', '11:00 PM')
            ->where('requests.data.0.previous.worked_minutes', 840)
            ->where('requests.data.0.createdTheShift', false)
            ->etc()
        );
});

test('the admin queue lists pending requests beside the shift as it stands', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();
    $entry = TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-06-02',
        'clock_in_at' => '2026-06-02 09:00:00',
        'meal_break_start_at' => null,
        'meal_break_end_at' => null,
        'clock_out_at' => '2026-06-02 18:00:00',
    ]);

    AttendanceChangeRequest::factory()->for($staff)->create([
        'time_entry_id' => $entry->id,
        'work_date' => '2026-06-02',
        'requested_clock_in_at' => '2026-06-02 21:00:00',
        'requested_clock_out_at' => '2026-06-03 06:00:00',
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
            // A punch off the work date says which day it lands on.
            ->where('requests.data.0.requested.clock_in', '9:00 PM')
            ->where('requests.data.0.requested.clock_out', '6:00 AM · Wed, Jun 3')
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

test('a staff member can date the punches of a correction within the shift', function () {
    $staff = User::factory()->staff()->create();
    $entry = TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-10-07',
        'clock_in_at' => '2026-10-07 20:59:00',
        'clock_out_at' => null,
        'worked_minutes' => null,
    ]);

    // Out at 10 PM the next day reads later than the 9 PM punch-in, so no
    // roll would put it there; only the date can.
    $this->actingAs($staff)
        ->post(route('attendance-requests.store'), [
            'time_entry_id' => $entry->id,
            'work_date' => '2026-10-07',
            'clock_in_date' => '2026-10-07',
            'clock_in' => '21:00',
            'clock_out_date' => '2026-10-08',
            'clock_out' => '22:00',
            'reason' => 'I covered a double shift and punched out late.',
        ])
        ->assertSessionHasNoErrors();

    $correction = $staff->attendanceChangeRequests()->sole();

    expect($correction->requested_clock_in_at->toDateTimeString())->toBe('2026-10-07 21:00:00')
        ->and($correction->requested_clock_out_at->toDateTimeString())->toBe('2026-10-08 22:00:00');
});

test('a staff correction cannot move punches off the shift or out of order', function (array $dates, string $field) {
    $staff = User::factory()->staff()->create();
    $entry = TimeEntry::factory()->for($staff)->create(['work_date' => '2026-10-07']);

    $this->actingAs($staff)
        ->post(route('attendance-requests.store'), [
            'time_entry_id' => $entry->id,
            'work_date' => '2026-10-07',
            'clock_in' => '21:00',
            'clock_out' => '06:00',
            'reason' => 'Trying to move my shift to another day.',
            ...$dates,
        ])
        ->assertSessionHasErrors($field);

    expect($staff->attendanceChangeRequests()->count())->toBe(0);
})->with([
    'punch-in moved to another day' => [['clock_in_date' => '2026-10-06', 'clock_out_date' => '2026-10-07'], 'clock_in_date'],
    'punch-out two days later' => [['clock_in_date' => '2026-10-07', 'clock_out_date' => '2026-10-09'], 'clock_out_date'],
    'punch-out before punch-in' => [['clock_in_date' => '2026-10-07', 'clock_out_date' => '2026-10-07'], 'clock_out_date'],
]);

test('approving a correction that would overlap another shift is refused', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    // The night already on record.
    $existing = TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-10-06',
        'clock_in_at' => '2026-10-06 20:56:00',
        'meal_break_start_at' => null,
        'meal_break_end_at' => null,
        'clock_out_at' => '2026-10-07 06:04:00',
    ]);

    // A missed Monday night filed against the Tuesday it ended on, and so
    // dated a day late onto the very night above. Bound to nothing: the
    // existing shift had not been punched when it was asked for.
    $correction = AttendanceChangeRequest::factory()->for($staff)->create([
        'time_entry_id' => null,
        'work_date' => '2026-10-07',
        'requested_clock_in_at' => '2026-10-06 21:00:00',
        'requested_meal_break_start_at' => null,
        'requested_meal_break_end_at' => null,
        'requested_clock_out_at' => '2026-10-07 06:00:00',
    ]);

    $this->actingAs($admin)
        ->put(route('admin.attendance-requests.update', $correction), ['status' => 'approved'])
        ->assertRedirect();

    expect($correction->refresh()->status)->toBe(AttendanceRequestStatus::Pending)
        ->and(TimeEntry::query()->where('user_id', $staff->id)->count())->toBe(1)
        ->and($existing->refresh()->clock_in_at->toDateTimeString())->toBe('2026-10-06 20:56:00');
});

test('a correction beside another shift that does not overlap it is still approved', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-10-06',
        'clock_in_at' => '2026-10-06 20:56:00',
        'meal_break_start_at' => null,
        'meal_break_end_at' => null,
        'clock_out_at' => '2026-10-07 06:04:00',
    ]);

    // The Monday night, dated correctly: it ends before Tuesday's begins.
    $correction = AttendanceChangeRequest::factory()->for($staff)->create([
        'time_entry_id' => null,
        'work_date' => '2026-10-05',
        'requested_clock_in_at' => '2026-10-05 21:00:00',
        'requested_meal_break_start_at' => null,
        'requested_meal_break_end_at' => null,
        'requested_clock_out_at' => '2026-10-06 06:00:00',
    ]);

    $this->actingAs($admin)
        ->put(route('admin.attendance-requests.update', $correction), ['status' => 'approved'])
        ->assertRedirect();

    expect($correction->refresh()->status)->toBe(AttendanceRequestStatus::Approved)
        ->and(TimeEntry::query()->where('user_id', $staff->id)->count())->toBe(2);
});

test('a staff member can ask for a shift to be moved to another date', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    // The missed Monday night that landed on Tuesday.
    $entry = TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-10-06',
        'clock_in_at' => '2026-10-06 21:00:00',
        'meal_break_start_at' => null,
        'meal_break_end_at' => null,
        'clock_out_at' => '2026-10-07 06:00:00',
    ]);

    $this->actingAs($staff)
        ->post(route('attendance-requests.store'), [
            'time_entry_id' => $entry->id,
            'work_date' => '2026-10-05',
            'clock_in_date' => '2026-10-05',
            'clock_in' => '21:00',
            'clock_out_date' => '2026-10-06',
            'clock_out' => '06:00',
            'reason' => 'This was my Monday night shift, not Tuesday.',
        ])
        ->assertSessionHasNoErrors();

    $correction = $staff->attendanceChangeRequests()->sole();

    expect($correction->time_entry_id)->toBe($entry->id)
        ->and($correction->work_date->toDateString())->toBe('2026-10-05')
        ->and($correction->requested_clock_in_at->toDateTimeString())->toBe('2026-10-05 21:00:00')
        ->and($correction->requested_clock_out_at->toDateTimeString())->toBe('2026-10-06 06:00:00');

    $this->actingAs($admin)
        ->put(route('admin.attendance-requests.update', $correction), ['status' => 'approved'])
        ->assertSessionHasNoErrors();

    $entry->refresh();

    expect($entry->work_date->toDateString())->toBe('2026-10-05')
        ->and($entry->clock_in_at->toDateTimeString())->toBe('2026-10-05 21:00:00')
        ->and($entry->clock_out_at->toDateTimeString())->toBe('2026-10-06 06:00:00');
});
