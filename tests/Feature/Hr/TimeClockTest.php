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

test('a shift left open for over a day no longer blocks a new punch in', function () {
    $staff = User::factory()->staff()->create();

    // A forgotten punch-out from two nights ago.
    TimeEntry::create([
        'user_id' => $staff->id,
        'work_date' => '2026-07-07',
        'clock_in_at' => '2026-07-07 22:00:00',
    ]);

    Carbon::setTestNow('2026-07-09 22:00:00');
    $this->actingAs($staff)->post(route('time-clock.punch-in'))->assertRedirect();

    // The stale shift is ignored; a fresh shift for today is started.
    expect(TimeEntry::where('user_id', $staff->id)->count())->toBe(2)
        ->and(TimeEntry::openShiftFor($staff)?->work_date->toDateString())->toBe('2026-07-09');
});

test('a staff member cannot punch in twice in one day', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)->post(route('time-clock.punch-in'));
    $this->actingAs($staff)->post(route('time-clock.punch-in'));

    expect(TimeEntry::where('user_id', $staff->id)->count())->toBe(1);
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
