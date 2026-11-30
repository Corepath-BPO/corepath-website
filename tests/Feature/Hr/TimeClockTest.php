<?php

use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

afterEach(function () {
    Carbon::setTestNow();
});

test('a full punch cycle records times and computes worked minutes', function () {
    $staff = User::factory()->staff()->create();

    Carbon::setTestNow('2026-06-04 09:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-in'))->assertRedirect();

    Carbon::setTestNow('2026-06-04 12:00:00');
    $this->actingAs($staff)->post(route('time-clock.break-start'))->assertRedirect();

    Carbon::setTestNow('2026-06-04 13:00:00');
    $this->actingAs($staff)->post(route('time-clock.break-end'))->assertRedirect();

    Carbon::setTestNow('2026-06-04 18:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-out'))->assertRedirect();

    $entry = TimeEntry::where('user_id', $staff->id)->firstOrFail();

    expect($entry->clock_in_at)->not->toBeNull()
        ->and($entry->meal_break_start_at)->not->toBeNull()
        ->and($entry->meal_break_end_at)->not->toBeNull()
        ->and($entry->clock_out_at)->not->toBeNull()
        // 9 hours minus a 1 hour meal break = 480 minutes.
        ->and($entry->worked_minutes)->toBe(480)
        ->and($entry->status())->toBe('completed');
});

test('a night shift can be punched out after midnight without losing the punch in', function () {
    $staff = User::factory()->staff()->create();

    // Punch in late on the 8th.
    Carbon::setTestNow('2026-07-08 22:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-in'))->assertRedirect();

    // Clock rolls past midnight into the next calendar day, then they punch out.
    Carbon::setTestNow('2026-07-09 07:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-out'))->assertRedirect();

    $entries = TimeEntry::where('user_id', $staff->id)->get();

    // The same shift is closed — no stray second-day row is created.
    expect($entries)->toHaveCount(1);
    expect($entries->first()->work_date->toDateString())->toBe('2026-07-08')
        ->and($entries->first()->clock_out_at)->not->toBeNull()
        ->and($entries->first()->status())->toBe('completed')
        // 22:00 to 07:00 the next day = 9 hours.
        ->and($entries->first()->worked_minutes)->toBe(540);
});

test('an open shift is the active shift after midnight', function () {
    $staff = User::factory()->staff()->create();

    Carbon::setTestNow('2026-07-08 22:00:00');
    TimeEntry::create([
        'user_id' => $staff->id,
        'work_date' => '2026-07-08',
        'clock_in_at' => now(),
    ]);

    Carbon::setTestNow('2026-07-09 02:00:00');

    expect(TimeEntry::openShiftFor($staff)?->work_date->toDateString())->toBe('2026-07-08');
});

test('a shift stays open past 24 hours instead of being abandoned', function () {
    $staff = User::factory()->staff()->create();

    // Punched in two nights ago and never punched out.
    TimeEntry::create([
        'user_id' => $staff->id,
        'work_date' => '2026-07-07',
        'clock_in_at' => '2026-07-07 22:00:00',
    ]);

    Carbon::setTestNow('2026-07-09 22:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-in'))->assertRedirect();

    // The old cutoff silently wrote the shift off after a day and opened a new
    // one. A long shift is real work, so it stays open and blocks the punch-in
    // rather than being discarded; HR closes it from the attendance editor.
    expect(TimeEntry::where('user_id', $staff->id)->count())->toBe(1)
        ->and(TimeEntry::openShiftFor($staff)?->work_date->toDateString())->toBe('2026-07-07');
});

test('a staff member cannot punch in while already punched in', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)->post(route('time-clock.punch-in'));
    $this->actingAs($staff)->post(route('time-clock.punch-in'));

    expect(TimeEntry::where('user_id', $staff->id)->count())->toBe(1);
});

test('a staff member can work a second shift on the same day', function () {
    $staff = User::factory()->staff()->create();

    // Regular shift.
    Carbon::setTestNow('2026-07-10 08:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-in'))->assertRedirect();
    Carbon::setTestNow('2026-07-10 12:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-out'))->assertRedirect();

    // Called back in the same evening for overtime.
    Carbon::setTestNow('2026-07-10 18:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-in'))->assertRedirect();
    Carbon::setTestNow('2026-07-10 22:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-out'))->assertRedirect();

    $entries = TimeEntry::where('user_id', $staff->id)->orderBy('clock_in_at')->get();

    expect($entries)->toHaveCount(2)
        ->and($entries->every(fn ($e) => $e->work_date->toDateString() === '2026-07-10'))->toBeTrue()
        ->and($entries[0]->worked_minutes)->toBe(240)
        ->and($entries[1]->worked_minutes)->toBe(240)
        ->and($entries->sum('worked_minutes'))->toBe(480);
});

test('a completed shift frees the clock for the next punch in', function () {
    $staff = User::factory()->staff()->create();

    Carbon::setTestNow('2026-07-10 08:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-in'));
    Carbon::setTestNow('2026-07-10 12:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-out'));

    // Nothing is open, so the widget offers Punch In again rather than
    // showing the finished shift as the current one.
    expect(TimeEntry::openShiftFor($staff))->toBeNull();
});

test('each shift keeps its own meal break', function () {
    $staff = User::factory()->staff()->create();

    Carbon::setTestNow('2026-07-10 08:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-in'));
    Carbon::setTestNow('2026-07-10 10:00:00');
    $this->actingAs($staff)->post(route('time-clock.break-start'));
    Carbon::setTestNow('2026-07-10 10:30:00');
    $this->actingAs($staff)->post(route('time-clock.break-end'));
    Carbon::setTestNow('2026-07-10 12:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-out'));

    Carbon::setTestNow('2026-07-10 18:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-in'));
    Carbon::setTestNow('2026-07-10 22:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-out'));

    $entries = TimeEntry::where('user_id', $staff->id)->orderBy('clock_in_at')->get();

    // 4h less a 30m break, then a clean 4h.
    expect($entries[0]->worked_minutes)->toBe(210)
        ->and($entries[1]->meal_break_start_at)->toBeNull()
        ->and($entries[1]->worked_minutes)->toBe(240);
});

test('an overnight shift reports the date it ended', function () {
    $staff = User::factory()->staff()->create();

    Carbon::setTestNow('2026-07-08 22:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-in'));
    Carbon::setTestNow('2026-07-09 07:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-out'));

    $entry = TimeEntry::where('user_id', $staff->id)->firstOrFail();

    expect($entry->work_date->toDateString())->toBe('2026-07-08')
        ->and($entry->endDate())->toBe('2026-07-09');
});

test('a shift within one day reports no end date', function () {
    $staff = User::factory()->staff()->create();

    Carbon::setTestNow('2026-07-10 08:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-in'));
    Carbon::setTestNow('2026-07-10 17:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-out'));

    expect(TimeEntry::where('user_id', $staff->id)->firstOrFail()->endDate())->toBeNull();
});

test('a meal break cannot start before punching in', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)->post(route('time-clock.break-start'))->assertRedirect();

    $entry = TimeEntry::where('user_id', $staff->id)->first();
    expect($entry?->meal_break_start_at)->toBeNull();
});

test('punching out auto-closes an open meal break', function () {
    $staff = User::factory()->staff()->create();

    Carbon::setTestNow('2026-06-04 09:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-in'));

    Carbon::setTestNow('2026-06-04 12:00:00');
    $this->actingAs($staff)->post(route('time-clock.break-start'));

    Carbon::setTestNow('2026-06-04 17:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-out'));

    $entry = TimeEntry::where('user_id', $staff->id)->firstOrFail();

    expect($entry->meal_break_end_at)->not->toBeNull()
        ->and($entry->clock_out_at)->not->toBeNull();
});

test('a double-click on start meal break does not end the break it just started', function () {
    $staff = User::factory()->staff()->create();

    Carbon::setTestNow('2026-07-10 08:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-in'));

    // The button swaps to End Meal Break under the pointer, so the second
    // click of the double-click posts to break-end a second later.
    Carbon::setTestNow('2026-07-10 12:00:00');
    $this->actingAs($staff)->post(route('time-clock.break-start'));
    Carbon::setTestNow('2026-07-10 12:00:01');
    $this->actingAs($staff)->post(route('time-clock.break-end'))
        ->assertInertiaFlash('toast.type', 'info');

    $entry = TimeEntry::where('user_id', $staff->id)->firstOrFail();

    expect($entry->meal_break_start_at->format('H:i:s'))->toBe('12:00:00')
        ->and($entry->meal_break_end_at)->toBeNull()
        ->and($entry->status())->toBe('on_break');
});

test('a double-click on end meal break does not punch out', function () {
    $staff = User::factory()->staff()->create();

    Carbon::setTestNow('2026-07-10 08:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-in'));
    Carbon::setTestNow('2026-07-10 12:00:00');
    $this->actingAs($staff)->post(route('time-clock.break-start'));

    Carbon::setTestNow('2026-07-10 13:00:00');
    $this->actingAs($staff)->post(route('time-clock.break-end'));
    Carbon::setTestNow('2026-07-10 13:00:01');
    $this->actingAs($staff)->post(route('time-clock.punch-out'));

    expect(TimeEntry::openShiftFor($staff)?->status())->toBe('working');
});

test('a double-click on punch in does not start a meal break or punch out', function (string $secondClick) {
    $staff = User::factory()->staff()->create();

    Carbon::setTestNow('2026-07-10 08:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-in'));
    Carbon::setTestNow('2026-07-10 08:00:01');
    $this->actingAs($staff)->post(route($secondClick));

    $entry = TimeEntry::where('user_id', $staff->id)->sole();

    expect($entry->meal_break_start_at)->toBeNull()
        ->and($entry->clock_out_at)->toBeNull();
})->with(['time-clock.break-start', 'time-clock.punch-out']);

test('a double-click on punch out does not open another shift', function () {
    $staff = User::factory()->staff()->create();

    Carbon::setTestNow('2026-07-10 08:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-in'));
    Carbon::setTestNow('2026-07-10 17:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-out'));
    Carbon::setTestNow('2026-07-10 17:00:01');
    $this->actingAs($staff)->post(route('time-clock.punch-in'));

    expect(TimeEntry::where('user_id', $staff->id)->count())->toBe(1)
        ->and(TimeEntry::openShiftFor($staff))->toBeNull();
});

test('a punch a minute after the last one is recorded', function () {
    $staff = User::factory()->staff()->create();

    Carbon::setTestNow('2026-07-10 08:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-in'));
    Carbon::setTestNow('2026-07-10 12:00:00');
    $this->actingAs($staff)->post(route('time-clock.break-start'));
    Carbon::setTestNow('2026-07-10 12:01:00');
    $this->actingAs($staff)->post(route('time-clock.break-end'));

    expect(TimeEntry::openShiftFor($staff)?->meal_break_end_at?->format('H:i:s'))->toBe('12:01:00');
});

test('the clock on the card reads the time a punch would be stamped with', function () {
    $staff = User::factory()->staff()->create();

    Carbon::setTestNow('2026-06-04 10:02:40');

    $this->actingAs($staff)
        ->getJson(route('time-clock.now'))
        ->assertOk()
        ->assertExactJson([
            'now' => Carbon::parse('2026-06-04 10:02:40')->getTimestampMs(),
            'timezone' => config('app.timezone'),
        ]);
});

test('the punch clock is not readable without signing in', function () {
    $this->getJson(route('time-clock.now'))->assertUnauthorized();
});
