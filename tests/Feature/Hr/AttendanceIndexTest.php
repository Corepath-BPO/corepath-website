<?php

use App\Models\Employee;
use App\Models\TimeEntry;
use App\Models\User;
use App\Models\WorkShift;
use App\Models\WorkShiftAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->withoutVite());

test('the attendance index does not filter by date by default', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    TimeEntry::factory()->for($staff)->create(['work_date' => '2026-07-08']);
    TimeEntry::factory()->for($staff)->create(['work_date' => '2026-07-09']);

    $this->actingAs($admin)
        ->get(route('admin.attendance.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/attendance/Index')
            ->where('date', '')
            ->has('entries', 2)
        );
});

test('the attendance index filters to a single day when a date is given', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    TimeEntry::factory()->for($staff)->create(['work_date' => '2026-07-08']);
    TimeEntry::factory()->for($staff)->create(['work_date' => '2026-07-09']);

    $this->actingAs($admin)
        ->get(route('admin.attendance.index', ['date' => '2026-07-08']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/attendance/Index')
            ->where('date', '2026-07-08')
            ->has('entries', 1)
            ->where('entries.0.work_date', '2026-07-08')
        );
});

/**
 * Three screens report the same lateness: the attendance list, the report,
 * and the staff member's own Attendance tab. One employee's six minutes must
 * not read three different ways depending on where HR looked.
 */
test('the staff attendance tab judges each shift against its schedule', function () {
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
        'meal_break_end_at' => '2026-09-10 02:00:00',
        'clock_out_at' => '2026-09-10 06:00:00',
    ]);

    // Before the assignment began, so there is no schedule to judge it by.
    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-08-20',
        'clock_in_at' => '2026-08-20 21:30:00',
        'clock_out_at' => '2026-08-21 06:00:00',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.staff.show', $employee))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('recentAttendance.0.work_date', '2026-09-09')
            ->where('recentAttendance.0.schedule.late_minutes', 6)
            ->where('recentAttendance.0.schedule.shift_name', $shift->name)
            // Unscheduled, and said so rather than shown as zeros.
            ->where('recentAttendance.1.work_date', '2026-08-20')
            ->where('recentAttendance.1.schedule', null)
            ->etc(),
        );
});
