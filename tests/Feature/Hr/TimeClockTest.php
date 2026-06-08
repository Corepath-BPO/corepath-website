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
