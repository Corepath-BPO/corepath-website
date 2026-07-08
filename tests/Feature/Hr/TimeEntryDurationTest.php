<?php

use App\Models\TimeEntry;
use Illuminate\Support\Carbon;

it('keeps sub-minute worked time instead of rounding it away', function () {
    // Punch in and out a few seconds apart, straddling a clock-minute boundary.
    $entry = TimeEntry::factory()->make([
        'clock_in_at' => Carbon::parse('2026-07-08 06:32:58'),
        'meal_break_start_at' => null,
        'meal_break_end_at' => null,
        'clock_out_at' => Carbon::parse('2026-07-08 06:33:04'),
        'worked_minutes' => 0,
    ]);

    expect($entry->workedSeconds())->toBe(6)
        ->and($entry->shiftSeconds())->toBe(6)
        ->and($entry->breakSeconds())->toBe(0);
});

it('subtracts the meal break from worked seconds', function () {
    $entry = TimeEntry::factory()->make([
        'clock_in_at' => Carbon::parse('2026-07-08 09:00:00'),
        'meal_break_start_at' => Carbon::parse('2026-07-08 12:00:00'),
        'meal_break_end_at' => Carbon::parse('2026-07-08 12:30:30'),
        'clock_out_at' => Carbon::parse('2026-07-08 18:00:00'),
    ]);

    expect($entry->shiftSeconds())->toBe(9 * 3600)
        ->and($entry->breakSeconds())->toBe(30 * 60 + 30)
        ->and($entry->workedSeconds())->toBe(9 * 3600 - (30 * 60 + 30));
});

it('returns null seconds when the shift is not complete', function () {
    $entry = TimeEntry::factory()->inProgress()->make([
        'clock_in_at' => Carbon::parse('2026-07-08 09:00:00'),
    ]);

    expect($entry->workedSeconds())->toBeNull()
        ->and($entry->shiftSeconds())->toBeNull()
        ->and($entry->breakSeconds())->toBe(0);
});

it('includes seconds in the formatted punch times', function () {
    $entry = TimeEntry::factory()->make([
        'clock_in_at' => Carbon::parse('2026-07-08 06:32:58'),
        'meal_break_start_at' => null,
        'meal_break_end_at' => null,
        'clock_out_at' => Carbon::parse('2026-07-08 06:33:04'),
    ]);

    expect($entry->punches())->toBe([
        ['label' => 'Punch In', 'at' => '06:32:58 AM'],
        ['label' => 'Punch Out', 'at' => '06:33:04 AM'],
    ]);
});
