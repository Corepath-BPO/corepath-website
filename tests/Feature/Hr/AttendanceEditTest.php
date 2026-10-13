<?php

use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('an admin can edit a time entry and worked minutes are recomputed', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();
    $entry = TimeEntry::factory()->for($staff)->create(['work_date' => '2026-06-02']);

    $this->actingAs($admin)
        ->put(route('admin.attendance.update', $entry), [
            'clock_in' => '09:00',
            'meal_break_start' => '12:00',
            'meal_break_end' => '13:00',
            'clock_out' => '18:00',
        ])
        ->assertRedirect();

    $entry->refresh();
    expect($entry->worked_minutes)->toBe(480)
        ->and($entry->clock_in_at->format('H:i'))->toBe('09:00')
        ->and($entry->clock_out_at->format('H:i'))->toBe('18:00');
});

test('clearing the clock out leaves worked minutes empty', function () {
    $admin = User::factory()->admin()->create();
    $entry = TimeEntry::factory()->create(['work_date' => '2026-06-02']);

    $this->actingAs($admin)
        ->put(route('admin.attendance.update', $entry), [
            'clock_in' => '09:00',
            'clock_out' => '',
        ])
        ->assertRedirect();

    $entry->refresh();
    expect($entry->clock_out_at)->toBeNull()
        ->and($entry->worked_minutes)->toBeNull();
});

test('an admin can reset (delete) a time entry', function () {
    $admin = User::factory()->admin()->create();
    $entry = TimeEntry::factory()->create();

    $this->actingAs($admin)
        ->delete(route('admin.attendance.destroy', $entry))
        ->assertRedirect();

    expect(TimeEntry::find($entry->id))->toBeNull();
});

test('staff cannot edit or delete attendance', function () {
    $staff = User::factory()->staff()->create();
    $entry = TimeEntry::factory()->create();

    $this->actingAs($staff)
        ->put(route('admin.attendance.update', $entry), ['clock_in' => '09:00'])
        ->assertForbidden();

    $this->actingAs($staff)
        ->delete(route('admin.attendance.destroy', $entry))
        ->assertForbidden();
});

test('an admin can move punches onto other dates', function () {
    $admin = User::factory()->admin()->create();
    $entry = TimeEntry::factory()->create([
        'work_date' => '2026-10-07',
        'clock_in_at' => '2026-10-07 20:59:19',
        'clock_out_at' => '2026-10-08 17:50:08',
    ]);

    $this->actingAs($admin)
        ->put(route('admin.attendance.update', $entry), [
            'clock_in_date' => '2026-10-06',
            'clock_in' => '21:00',
            'clock_out_date' => '2026-10-07',
            'clock_out' => '07:00',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $entry->refresh();
    expect($entry->work_date->toDateString())->toBe('2026-10-06')
        ->and($entry->clock_in_at->toDateTimeString())->toBe('2026-10-06 21:00:00')
        ->and($entry->clock_out_at->toDateTimeString())->toBe('2026-10-07 07:00:00')
        ->and($entry->worked_minutes)->toBe(600);
});

test('a dated punch out can land more than a day after the punch in', function () {
    $admin = User::factory()->admin()->create();
    $entry = TimeEntry::factory()->create(['work_date' => '2026-10-07']);

    $this->actingAs($admin)
        ->put(route('admin.attendance.update', $entry), [
            'clock_in_date' => '2026-10-07',
            'clock_in' => '09:00',
            'clock_out_date' => '2026-10-08',
            'clock_out' => '10:00',
        ])
        ->assertSessionHasNoErrors();

    expect($entry->refresh()->clock_out_at->toDateTimeString())->toBe('2026-10-08 10:00:00');
});

test('dated punches out of order are rejected', function () {
    $admin = User::factory()->admin()->create();
    $entry = TimeEntry::factory()->create([
        'work_date' => '2026-10-07',
        'clock_in_at' => '2026-10-07 09:00:00',
        'clock_out_at' => '2026-10-07 18:00:00',
    ]);

    $this->actingAs($admin)
        ->put(route('admin.attendance.update', $entry), [
            'clock_in_date' => '2026-10-07',
            'clock_in' => '09:00',
            'clock_out_date' => '2026-10-06',
            'clock_out' => '18:00',
        ])
        ->assertSessionHasErrors('clock_out');

    expect($entry->refresh()->clock_out_at->toDateTimeString())->toBe('2026-10-07 18:00:00');
});
