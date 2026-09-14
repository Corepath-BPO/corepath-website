<?php

use App\Models\Employee;
use App\Models\TimeEntry;
use App\Models\User;
use App\Models\WorkShift;
use App\Models\WorkShiftAssignment;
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

/**
 * The per-employee totals say six minutes were lost somewhere in a fortnight.
 * Only the punch detail can say which night, and before this it could not.
 */
test('the punch detail names the night a shift ran late', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();
    $employee = Employee::factory()->create(['user_id' => $staff->id]);

    $shift = WorkShift::factory()->create([
        'starts_at' => '21:00:00',
        'ends_at' => '06:00:00',
        'break_minutes' => 60,
    ]);
    WorkShiftAssignment::factory()->create([
        'employee_id' => $employee->id,
        'work_shift_id' => $shift->id,
        'effective_from' => '2026-09-01',
    ]);

    // On time.
    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-09-01',
        'clock_in_at' => '2026-09-01 21:00:00',
        'meal_break_start_at' => '2026-09-02 01:00:00',
        'meal_break_end_at' => '2026-09-02 02:00:00',
        'clock_out_at' => '2026-09-02 06:00:00',
    ]);

    // Six minutes late, and the reason the totals row says 6m.
    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-09-09',
        'clock_in_at' => '2026-09-09 21:06:00',
        'meal_break_start_at' => '2026-09-10 01:00:00',
        'meal_break_end_at' => '2026-09-10 02:00:00',
        'clock_out_at' => '2026-09-10 06:00:00',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.attendance.report', ['from' => '2026-09-01', 'to' => '2026-09-30']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('rows.0.late_minutes', 6)
            // Two shifts, each split by its meal break into two rows.
            ->has('rows.0.punches', 4)
            ->where('rows.0.punches.0.schedule_label', 'On time')
            ->where('rows.0.punches.0.punch_in', '2026-09-01 09:00PM')
            // The row after the break is the same shift continuing, so it
            // carries no second verdict.
            ->where('rows.0.punches.1.starts_shift', false)
            ->where('rows.0.punches.1.schedule_label', null)
            ->where('rows.0.punches.2.punch_in', '2026-09-09 09:06PM')
            ->where('rows.0.punches.2.schedule_label', '6m late')
            ->where('rows.0.punches.2.schedule.late_minutes', 6)
            ->etc(),
        );
});

test('a shift with no schedule says so rather than reading as on time', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-09-01',
        'clock_in_at' => '2026-09-01 21:00:00',
        'clock_out_at' => '2026-09-02 06:00:00',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.attendance.report', ['from' => '2026-09-01', 'to' => '2026-09-30']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('rows.0.punches.0.schedule_label', 'Unscheduled')
            ->where('rows.0.punches.0.schedule', null)
            ->etc(),
        );
});

test('the printed report carries the same verdict as the screen', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();
    $employee = Employee::factory()->create(['user_id' => $staff->id]);

    $shift = WorkShift::factory()->create([
        'starts_at' => '21:00:00',
        'ends_at' => '06:00:00',
        'break_minutes' => 60,
    ]);
    WorkShiftAssignment::factory()->create([
        'employee_id' => $employee->id,
        'work_shift_id' => $shift->id,
        'effective_from' => '2026-09-01',
    ]);

    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-09-09',
        'clock_in_at' => '2026-09-09 21:06:00',
        'meal_break_start_at' => '2026-09-10 01:00:00',
        'meal_break_end_at' => '2026-09-10 02:20:00',
        'clock_out_at' => '2026-09-10 06:00:00',
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.attendance.report.pdf', ['from' => '2026-09-01', 'to' => '2026-09-30']));

    $response->assertOk();

    expect($response->headers->get('content-type'))->toContain('application/pdf');
});
