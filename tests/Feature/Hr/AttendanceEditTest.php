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
