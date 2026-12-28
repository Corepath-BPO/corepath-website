<?php

use App\Enums\AttendanceRequestStatus;
use App\Enums\RestBreak;
use App\Models\AttendanceChangeRequest;
use App\Models\TimeEntry;
use App\Models\User;
use App\Models\WorkShift;
use App\Support\AttendanceReport;
use App\Support\PunchSummary;
use App\Support\ShiftVariance;
use App\Support\Timesheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

afterEach(fn () => Carbon::setTestNow());

/**
 * A 9-to-6 shift with an hour's meal break at noon.
 *
 * @param  array<string, mixed>  $punches
 */
function dayShift(User $staff, array $punches = []): TimeEntry
{
    return TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-06-04',
        'clock_in_at' => '2026-06-04 09:00:00',
        'meal_break_start_at' => '2026-06-04 12:00:00',
        'meal_break_end_at' => '2026-06-04 13:00:00',
        'clock_out_at' => '2026-06-04 18:00:00',
        ...$punches,
    ]);
}

it('records both rest breaks and keeps them in the paid hours', function (): void {
    $staff = User::factory()->staff()->create();

    foreach ([
        ['2026-06-04 09:00:00', route('time-clock.punch-in')],
        ['2026-06-04 10:00:00', route('time-clock.rest-break.start', RestBreak::Morning)],
        ['2026-06-04 10:15:00', route('time-clock.rest-break.end', RestBreak::Morning)],
        ['2026-06-04 12:00:00', route('time-clock.break-start')],
        ['2026-06-04 13:00:00', route('time-clock.break-end')],
        ['2026-06-04 15:00:00', route('time-clock.rest-break.start', RestBreak::Afternoon)],
        ['2026-06-04 15:20:00', route('time-clock.rest-break.end', RestBreak::Afternoon)],
        ['2026-06-04 18:00:00', route('time-clock.punch-out')],
    ] as [$at, $url]) {
        Carbon::setTestNow($at);
        $this->actingAs($staff)->post($url)->assertRedirect();
    }

    $entry = TimeEntry::where('user_id', $staff->id)->sole();

    expect($entry->restBreakSpan(RestBreak::Morning))->toBe('10:00 AM – 10:15 AM')
        ->and($entry->restBreakSpan(RestBreak::Afternoon))->toBe('3:00 PM – 3:20 PM')
        // Nine hours less the meal break only, five minutes over included.
        ->and($entry->worked_minutes)->toBe(480)
        ->and(PunchSummary::forEntries(collect([$entry]))['totals']['hours'])->toBe('8')
        ->and($entry->overRestBreakMinutes())->toBe(5);
});

it('leaves a shift without rest breaks complete', function (): void {
    $entry = dayShift(User::factory()->staff()->create());

    expect($entry->status())->toBe('completed')
        ->and($entry->punchIntegrity())->toBe(100)
        ->and($entry->restBreakSpan(RestBreak::Morning))->toBeNull()
        ->and($entry->overRestBreakMinutes())->toBe(0);
});

it('allows one break at a time and each rest break once', function (): void {
    $staff = User::factory()->staff()->create();
    $entry = dayShift($staff, [
        'meal_break_start_at' => null,
        'meal_break_end_at' => null,
        'clock_out_at' => null,
        'morning_break_start_at' => '2026-06-04 10:00:00',
    ]);

    Carbon::setTestNow('2026-06-04 10:05:00');
    $this->actingAs($staff)->post(route('time-clock.rest-break.start', RestBreak::Afternoon));
    $this->actingAs($staff)->post(route('time-clock.break-start'));
    // Ending the break that is not the one running does nothing either.
    $this->actingAs($staff)->post(route('time-clock.rest-break.end', RestBreak::Afternoon));

    expect($entry->fresh())
        ->afternoon_break_start_at->toBeNull()
        ->afternoon_break_end_at->toBeNull()
        ->meal_break_start_at->toBeNull();

    $this->actingAs($staff)->post(route('time-clock.rest-break.end', RestBreak::Morning));
    Carbon::setTestNow('2026-06-04 11:00:00');
    $this->actingAs($staff)->post(route('time-clock.rest-break.start', RestBreak::Morning));

    expect($entry->fresh()->restBreakSpan(RestBreak::Morning))->toBe('10:00 AM – 10:05 AM');
});

it('refuses a rest break during the meal break or without a punch-in', function (): void {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)->post(route('time-clock.rest-break.start', RestBreak::Morning))->assertRedirect();
    expect(TimeEntry::count())->toBe(0);

    $entry = dayShift($staff, ['meal_break_end_at' => null, 'clock_out_at' => null]);
    Carbon::setTestNow('2026-06-04 12:10:00');
    $this->actingAs($staff)->post(route('time-clock.rest-break.start', RestBreak::Morning));

    expect($entry->fresh()->morning_break_start_at)->toBeNull();
});

it('offers the morning break for four hours from punch-in, then the afternoon break', function (string $clockIn, string $lastMorningMoment, string $switch): void {
    $staff = User::factory()->staff()->create();
    $entry = TimeEntry::create(['user_id' => $staff->id, 'work_date' => substr($clockIn, 0, 10), 'clock_in_at' => $clockIn]);
    $start = fn (RestBreak $restBreak) => $this->actingAs($staff)->post(route('time-clock.rest-break.start', $restBreak));

    Carbon::setTestNow($lastMorningMoment);
    $start(RestBreak::Afternoon);
    expect($entry->fresh()->afternoon_break_start_at)->toBeNull()
        ->and($entry->offersRestBreak(RestBreak::Morning))->toBeTrue();

    Carbon::setTestNow($switch);
    $start(RestBreak::Morning);
    expect($entry->fresh()->morning_break_start_at)->toBeNull();

    $start(RestBreak::Afternoon);
    expect($entry->fresh()->afternoon_break_start_at?->toDateTimeString())->toBe($switch);
})->with([
    'day shift' => ['2026-06-04 09:00:00', '2026-06-04 12:59:59', '2026-06-04 13:00:00'],
    'night shift' => ['2026-06-04 21:00:00', '2026-06-05 00:59:59', '2026-06-05 01:00:00'],
]);

it('swaps the morning break for the afternoon one once the meal break ends', function (): void {
    $staff = User::factory()->staff()->create();
    $entry = dayShift($staff, [
        'meal_break_start_at' => '2026-06-04 11:00:00',
        'meal_break_end_at' => '2026-06-04 12:00:00',
        'clock_out_at' => null,
    ]);

    Carbon::setTestNow('2026-06-04 12:05:00');
    $this->actingAs($staff)->post(route('time-clock.rest-break.start', RestBreak::Morning));
    expect($entry->fresh()->morning_break_start_at)->toBeNull();

    $this->actingAs($staff)->post(route('time-clock.rest-break.start', RestBreak::Afternoon));
    expect($entry->fresh()->afternoon_break_start_at?->toDateTimeString())->toBe('2026-06-04 12:05:00');
});

it('opens the afternoon break at the fourth hour when the meal break ends later', function (): void {
    $entry = dayShift(User::factory()->staff()->create(), [
        'meal_break_start_at' => '2026-06-04 14:00:00',
        'meal_break_end_at' => '2026-06-04 15:00:00',
    ]);

    expect($entry->restBreakSwitchAt()->toDateTimeString())->toBe('2026-06-04 13:00:00');
});

it('lets a morning break already running finish after the fourth hour', function (): void {
    $staff = User::factory()->staff()->create();
    $entry = TimeEntry::create([
        'user_id' => $staff->id,
        'work_date' => '2026-06-04',
        'clock_in_at' => '2026-06-04 09:00:00',
        'morning_break_start_at' => '2026-06-04 12:55:00',
    ]);

    Carbon::setTestNow('2026-06-04 13:10:00');
    $this->actingAs($staff)->post(route('time-clock.rest-break.end', RestBreak::Morning));

    expect($entry->fresh()->restBreakSpan(RestBreak::Morning))->toBe('12:55 PM – 1:10 PM');
});

it('takes the second click of a double-click as the same tap', function (): void {
    $staff = User::factory()->staff()->create();
    $entry = dayShift($staff, ['clock_out_at' => null]);

    Carbon::setTestNow('2026-06-04 15:00:00');
    $this->actingAs($staff)->post(route('time-clock.rest-break.start', RestBreak::Afternoon));
    Carbon::setTestNow('2026-06-04 15:00:01');
    $this->actingAs($staff)->post(route('time-clock.rest-break.end', RestBreak::Afternoon));

    expect($entry->fresh()->activeRestBreak())->toBe(RestBreak::Afternoon);
});

it('ends a running rest break at punch-out', function (): void {
    $staff = User::factory()->staff()->create();
    $entry = dayShift($staff, ['clock_out_at' => null, 'afternoon_break_start_at' => '2026-06-04 17:50:00']);

    Carbon::setTestNow('2026-06-04 18:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-out'));

    expect($entry->fresh())
        ->afternoon_break_end_at->toDateTimeString()->toBe('2026-06-04 18:00:00')
        ->worked_minutes->toBe(480);
});

it('gives the page the running rest break and its fifteen minutes', function (): void {
    $staff = User::factory()->staff()->create();
    dayShift($staff, ['clock_out_at' => null, 'afternoon_break_start_at' => '2026-06-04 15:00:00']);
    Carbon::setTestNow('2026-06-04 15:05:00');

    $this->actingAs($staff)->get(route('my-time'))->assertInertia(fn (Assert $page) => $page
        ->where('timeClock.status', 'on_break')
        ->where('timeClock.rest_break.key', 'afternoon')
        ->where('timeClock.rest_break.started_at', Carbon::parse('2026-06-04 15:00:00')->getTimestampMs())
        ->where('timeClock.rest_break.allowed_minutes', 15)
        ->missing('timeClock.meal_break')
        ->where('today.rest_breaks.0.span', null)
        ->where('today.rest_breaks.1.active', true)
        ->where('today.rest_breaks.0.closes_at', Carbon::parse('2026-06-04 13:00:00')->getTimestampMs())
        ->where('today.rest_breaks.1.opens_at', Carbon::parse('2026-06-04 13:00:00')->getTimestampMs())
        ->where('today.meal_break', '12:00 PM – 1:00 PM'));
});

it('reports rest-break overage apart from the meal break and never as lost time', function (): void {
    $shift = WorkShift::factory()->create(['starts_at' => '09:00:00', 'ends_at' => '18:00:00', 'break_minutes' => 60]);
    $entry = dayShift(User::factory()->staff()->create(), [
        // A short morning break does not buy a longer afternoon one.
        'morning_break_start_at' => '2026-06-04 10:00:00',
        'morning_break_end_at' => '2026-06-04 10:05:00',
        'afternoon_break_start_at' => '2026-06-04 15:00:00',
        'afternoon_break_end_at' => '2026-06-04 15:22:59',
    ]);

    $variance = ShiftVariance::for($entry, $shift);

    expect($variance->overRestBreakMinutes)->toBe(7)
        ->and($variance->overBreakMinutes)->toBe(0)
        ->and($variance->lostMinutes())->toBe(0)
        ->and($variance->summary())->toBe('7m over rest break');

    $entry->afternoon_break_end_at = null;
    expect(ShiftVariance::for($entry, $shift)->overRestBreakMinutes)->toBeNull();
});

it('lists rest breaks on the timesheet and report in the order taken', function (): void {
    $staff = User::factory()->staff()->create();
    dayShift($staff, [
        'morning_break_start_at' => '2026-06-04 10:00:00',
        'morning_break_end_at' => '2026-06-04 10:15:00',
    ]);
    $range = [Carbon::parse('2026-06-01'), Carbon::parse('2026-06-30')];

    $shift = Timesheet::forUser($staff, ...$range)['weeks'][0]['shifts'][0];
    $row = AttendanceReport::forUser($staff->id, ...$range)['rows'][0];

    expect(array_column($shift['punches'], 'label'))->toBe([
        'Punched In', 'Morning Break', 'Morning Break Ended', 'Meal Break', 'Meal Break Ended', 'Punched Out',
    ])
        ->and($shift['rest_break'])->toBe('15m')
        ->and($shift['net'])->toBe('8h')
        ->and($row['morning_break'])->toBe('10:00 AM – 10:15 AM')
        ->and($row['meal_break'])->toBe('12:00 PM – 1:00 PM')
        ->and($row['afternoon_break'])->toBeNull();
});

it('carries rest breaks through a correction and keeps what it replaced', function (): void {
    $staff = User::factory()->staff()->create();
    $entry = dayShift($staff, [
        'morning_break_start_at' => '2026-06-04 10:00:00',
        'morning_break_end_at' => '2026-06-04 10:40:00',
    ]);

    $this->actingAs($staff)->post(route('attendance-requests.store'), [
        'time_entry_id' => $entry->id,
        'work_date' => '2026-06-04',
        'clock_in' => '09:00',
        'morning_break_start' => '10:00',
        'morning_break_end' => '10:15',
        'meal_break_start' => '12:00',
        'meal_break_end' => '13:00',
        'clock_out' => '18:00',
        'reason' => 'I forgot to end my morning break on time.',
    ])->assertSessionHasNoErrors();

    $correction = AttendanceChangeRequest::sole();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.attendance-requests.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('requests.data.0.current.morning_break_end', '10:40 AM')
            ->where('requests.data.0.requested.morning_break_end', '10:15 AM'));

    $this->actingAs($admin)->put(route('admin.attendance-requests.update', $correction), [
        'status' => AttendanceRequestStatus::Approved->value,
    ])->assertSessionHasNoErrors();

    expect($entry->fresh())
        ->morning_break_end_at->format('H:i')->toBe('10:15')
        ->worked_minutes->toBe(480)
        ->and($correction->fresh()->previous_morning_break_end_at->format('H:i'))->toBe('10:40');
});

it('refuses a correction whose rest break does not fit the shift', function (array $punches, string $field): void {
    $this->actingAs(User::factory()->staff()->create())->post(route('attendance-requests.store'), [
        'work_date' => '2026-06-04',
        'clock_in' => '09:00',
        'meal_break_start' => '12:00',
        'meal_break_end' => '13:00',
        'clock_out' => '18:00',
        'reason' => 'I forgot to punch my breaks that day.',
        ...$punches,
    ])->assertSessionHasErrors($field);

    expect(AttendanceChangeRequest::count())->toBe(0);
})->with([
    'overlaps the meal break' => [['morning_break_start' => '11:50', 'morning_break_end' => '12:05'], 'morning_break_start'],
    'overlaps the other rest break' => [[
        'morning_break_start' => '10:00', 'morning_break_end' => '10:15',
        'afternoon_break_start' => '10:10', 'afternoon_break_end' => '10:20',
    ], 'afternoon_break_start'],
    'ends after the shift' => [['afternoon_break_start' => '17:55', 'afternoon_break_end' => '18:10'], 'afternoon_break_end'],
    'never ended' => [['morning_break_start' => '10:00'], 'morning_break_end'],
    'never started' => [['morning_break_end' => '10:15'], 'morning_break_start'],
    'dated before the shift' => [[
        'morning_break_start' => '10:00', 'morning_break_start_date' => '2026-06-03',
        'morning_break_end' => '10:15', 'morning_break_end_date' => '2026-06-03',
    ], 'morning_break_start_date'],
]);

it('lets an admin edit rest breaks on a night shift, in either order', function (): void {
    $entry = dayShift(User::factory()->staff()->create());

    $this->actingAs(User::factory()->admin()->create())->put(route('admin.attendance.update', $entry), [
        'clock_in' => '21:00',
        // Taken before the meal break, which must not roll it a day on.
        'afternoon_break_start' => '23:55',
        'afternoon_break_end' => '00:10',
        'meal_break_start' => '01:00',
        'meal_break_end' => '02:00',
        'morning_break_start' => '04:00',
        'morning_break_end' => '04:15',
        'clock_out' => '06:00',
    ])->assertSessionHasNoErrors();

    expect($entry->fresh())
        ->afternoon_break_start_at->toDateTimeString()->toBe('2026-06-04 23:55:00')
        ->afternoon_break_end_at->toDateTimeString()->toBe('2026-06-05 00:10:00')
        ->morning_break_start_at->toDateTimeString()->toBe('2026-06-05 04:00:00')
        ->worked_minutes->toBe(480);
});

it('refuses an admin edit with a rest break outside the shift', function (): void {
    $entry = dayShift(User::factory()->staff()->create());

    $this->actingAs(User::factory()->admin()->create())->put(route('admin.attendance.update', $entry), [
        'clock_in' => '09:00',
        'morning_break_start' => '18:30',
        'morning_break_end' => '18:45',
        'clock_out' => '18:00',
    ])->assertSessionHasErrors('morning_break_end');

    expect($entry->fresh()->morning_break_start_at)->toBeNull();
});
