<?php

use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('an admin can view the attendance report summarised per employee', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-06-01',
        'clock_in_at' => '2026-06-01 09:00:00',
        'meal_break_start_at' => '2026-06-01 12:00:00',
        'meal_break_end_at' => '2026-06-01 13:00:00',
        'clock_out_at' => '2026-06-01 18:00:00',
        'worked_minutes' => 480,
    ]);
    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-06-02',
        'clock_in_at' => '2026-06-02 09:00:00',
        'meal_break_start_at' => '2026-06-02 12:00:00',
        'meal_break_end_at' => '2026-06-02 13:00:00',
        'clock_out_at' => '2026-06-02 17:00:00',
        'worked_minutes' => 420,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.attendance.report', ['from' => '2026-06-01', 'to' => '2026-06-30']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/attendance/Report')
            ->has('rows', 1)
            ->where('rows.0.days_present', 2)
            ->where('rows.0.total_minutes', 900)
            ->where('totals.total_minutes', 900),
        );
});

test('the summary hours are the punch detail\'s own total', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    // Back from the meal break and still working: the four hours before the
    // break are settled and the punch detail lists them, so the summary must
    // not report the shift as nothing until the punch-out lands.
    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-06-01',
        'clock_in_at' => '2026-06-01 21:00:00',
        'meal_break_start_at' => '2026-06-02 01:00:00',
        'meal_break_end_at' => '2026-06-02 02:00:00',
        'clock_out_at' => null,
        'worked_minutes' => null,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.attendance.report', ['from' => '2026-06-01', 'to' => '2026-06-30']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('rows.0.total_minutes', 240)
            ->where('rows.0.punch_totals.duration', '4:00:00')
            ->where('totals.total_minutes', 240),
        );
});

test('an admin can download the attendance report as a pdf', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->get(route('admin.attendance.report.pdf'));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf');
});

test('staff cannot access the attendance report', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->get(route('admin.attendance.report'))
        ->assertForbidden();
});
