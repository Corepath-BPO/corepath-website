<?php

use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/**
 * Figures are taken from the punch summary this reproduces, so a formatting
 * change shows up as a diff against a real report.
 */
it('splits a shift with a meal break into two rows', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    // Francisco, Jul-14: in 09:21, break 12:09, back 13:04, out 17:03.
    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-07-14',
        'clock_in_at' => '2026-07-14 09:21:47',
        'meal_break_start_at' => '2026-07-14 12:09:33',
        'meal_break_end_at' => '2026-07-14 13:04:01',
        'clock_out_at' => '2026-07-14 17:03:07',
        'worked_minutes' => 406,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.attendance.report', ['from' => '2026-07-12', 'to' => '2026-07-25']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('rows.0.punches', 2)
            // The first stretch ends because the break started.
            ->where('rows.0.punches.0.type', 'Meal Break')
            ->where('rows.0.punches.0.punch_in', '2026-07-14 09:21AM')
            ->where('rows.0.punches.0.punch_out', '2026-07-14 12:09PM')
            ->where('rows.0.punches.0.duration', '2:47:46')
            ->where('rows.0.punches.0.hours', '2.7961')
            ->where('rows.0.punches.1.type', 'Punched Out')
            ->where('rows.0.punches.1.duration', '3:59:06')
            ->where('rows.0.punches.1.hours', '3.985')
        );
});

it('keeps a shift without a break as a single row', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    // Jennifer, Jul-13: in 08:59, out 17:03 -- 8:04:26 / 8.0739.
    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-07-13',
        'clock_in_at' => '2026-07-13 08:59:00',
        'meal_break_start_at' => null,
        'meal_break_end_at' => null,
        'clock_out_at' => '2026-07-13 17:03:26',
        'worked_minutes' => 484,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.attendance.report', ['from' => '2026-07-12', 'to' => '2026-07-25']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('rows.0.punches', 1)
            ->where('rows.0.punches.0.type', 'Punched Out')
            ->where('rows.0.punches.0.duration', '8:04:26')
            ->where('rows.0.punches.0.hours', '8.0739')
        );
});

it('totals the punch durations for the employee', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    foreach (['2026-07-13', '2026-07-14'] as $date) {
        TimeEntry::factory()->for($staff)->create([
            'work_date' => $date,
            'clock_in_at' => "{$date} 09:00:00",
            'meal_break_start_at' => null,
            'meal_break_end_at' => null,
            'clock_out_at' => "{$date} 17:00:00",
            'worked_minutes' => 480,
        ]);
    }

    $this->actingAs($admin)
        ->get(route('admin.attendance.report', ['from' => '2026-07-12', 'to' => '2026-07-25']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('rows.0.punch_totals.duration', '16:00:00')
            ->where('rows.0.punch_totals.hours', '16')
        );
});

it('shows the device the shift was clocked on', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-07-13',
        'clock_in_at' => '2026-07-13 09:00:00',
        'clock_out_at' => '2026-07-13 17:00:00',
        'clock_in_device_type' => 'Mobile',
        'clock_in_device' => 'Safari on iOS',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.attendance.report', ['from' => '2026-07-12', 'to' => '2026-07-25']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('rows.0.punches.0.clock', 'Mobile - Safari on iOS')
        );
});

it('says so when a punch predates device capture', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-07-13',
        'clock_in_at' => '2026-07-13 09:00:00',
        'clock_out_at' => '2026-07-13 17:00:00',
        'clock_in_device_type' => null,
        'clock_in_device' => null,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.attendance.report', ['from' => '2026-07-12', 'to' => '2026-07-25']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('rows.0.punches.0.clock', 'Not recorded')
        );
});

it('omits a shift that is still running', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-07-13',
        'clock_in_at' => '2026-07-13 09:00:00',
        'meal_break_start_at' => null,
        'meal_break_end_at' => null,
        'clock_out_at' => null,
        'worked_minutes' => null,
    ]);

    // Nothing has settled yet, so there is no duration to report.
    $this->actingAs($admin)
        ->get(route('admin.attendance.report', ['from' => '2026-07-12', 'to' => '2026-07-25']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('rows.0.punches', 0));
});
