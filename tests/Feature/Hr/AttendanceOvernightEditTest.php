<?php

use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * The edit form collects H:i with no date. Pinning every punch to the shift's
 * work_date put an overnight punch-out before its own punch-in and zeroed the
 * hours, so punches are placed relative to the one before them instead.
 */
it('rolls an overnight punch out to the next morning', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    $entry = TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-07-08',
        'clock_in_at' => '2026-07-08 22:00:00',
        'clock_out_at' => '2026-07-09 06:00:00',
        'meal_break_start_at' => null,
        'meal_break_end_at' => null,
    ]);

    $this->actingAs($admin)->put(route('admin.attendance.update', $entry), [
        'clock_in' => '22:00',
        'clock_out' => '06:30',
    ]);

    $entry->refresh();

    expect($entry->clock_in_at->toDateTimeString())->toBe('2026-07-08 22:00:00')
        ->and($entry->clock_out_at->toDateTimeString())->toBe('2026-07-09 06:30:00')
        ->and($entry->worked_minutes)->toBe(510);
});

it('rolls a break taken after midnight', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    $entry = TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-07-08',
        'clock_in_at' => '2026-07-08 22:00:00',
        'clock_out_at' => '2026-07-09 06:00:00',
    ]);

    // In 10PM, break 02:00-02:30, out 06:00 -- all three after midnight.
    $this->actingAs($admin)->put(route('admin.attendance.update', $entry), [
        'clock_in' => '22:00',
        'meal_break_start' => '02:00',
        'meal_break_end' => '02:30',
        'clock_out' => '06:00',
    ]);

    $entry->refresh();

    expect($entry->meal_break_start_at->toDateTimeString())->toBe('2026-07-09 02:00:00')
        ->and($entry->meal_break_end_at->toDateTimeString())->toBe('2026-07-09 02:30:00')
        ->and($entry->clock_out_at->toDateTimeString())->toBe('2026-07-09 06:00:00')
        // 8h span less a 30m break.
        ->and($entry->worked_minutes)->toBe(450);
});

it('leaves an ordinary daytime shift on its own date', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    $entry = TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-07-10',
        'clock_in_at' => '2026-07-10 08:00:00',
        'clock_out_at' => '2026-07-10 17:00:00',
    ]);

    $this->actingAs($admin)->put(route('admin.attendance.update', $entry), [
        'clock_in' => '08:00',
        'meal_break_start' => '12:00',
        'meal_break_end' => '13:00',
        'clock_out' => '17:00',
    ]);

    $entry->refresh();

    expect($entry->clock_in_at->toDateTimeString())->toBe('2026-07-10 08:00:00')
        ->and($entry->meal_break_start_at->toDateTimeString())->toBe('2026-07-10 12:00:00')
        ->and($entry->clock_out_at->toDateTimeString())->toBe('2026-07-10 17:00:00')
        ->and($entry->worked_minutes)->toBe(480);
});

it('still accepts a partially filled shift', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    $entry = TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-07-10',
        'clock_in_at' => '2026-07-10 08:00:00',
        'clock_out_at' => '2026-07-10 17:00:00',
    ]);

    // Punch-out cleared: the shift is left open, with no worked total.
    $this->actingAs($admin)->put(route('admin.attendance.update', $entry), [
        'clock_in' => '08:00',
        'clock_out' => '',
    ]);

    $entry->refresh();

    expect($entry->clock_in_at->toDateTimeString())->toBe('2026-07-10 08:00:00')
        ->and($entry->clock_out_at)->toBeNull()
        ->and($entry->worked_minutes)->toBeNull();
});
