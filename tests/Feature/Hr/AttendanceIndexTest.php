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

test('attendance names use full uppercase legal names in the list and report', function () {
    $admin = User::factory()->admin()->create();
    foreach (['Zamora', 'de la Cruz'] as $surname) {
        $employee = Employee::factory()->create();
        $employee->pds()->create(['surname' => $surname, 'first_name' => 'Juan', 'middle_name' => 'Santos', 'name_extension' => 'Jr']);
        TimeEntry::factory()->for($employee->user)->create(['work_date' => '2026-07-08']);
        TimeEntry::factory()->for($employee->user)->create(['work_date' => '2026-07-09', 'clock_in_at' => '2026-07-09 08:00:00', 'clock_out_at' => null]);
    }

    $this->actingAs($admin)->get(route('admin.attendance.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('open.0.employee_name', 'DE LA CRUZ, JUAN SANTOS JR')
            ->where('open.1.employee_name', 'ZAMORA, JUAN SANTOS JR')
            ->where('entries.0.employee_name', 'DE LA CRUZ, JUAN SANTOS JR')
            ->where('entries.1.employee_name', 'ZAMORA, JUAN SANTOS JR'));

    $this->get(route('admin.attendance.report', ['from' => '2026-07-01', 'to' => '2026-07-31']))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('rows.0.employee_name', 'DE LA CRUZ, JUAN SANTOS JR')
            ->where('rows.1.employee_name', 'ZAMORA, JUAN SANTOS JR'));
});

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

test('the attendance index filters by employee and by open or completed shifts', function () {
    $admin = User::factory()->admin()->create();
    $ana = Employee::factory()->create(['employee_number' => 'CP00001']);
    $ana->pds()->create(['surname' => 'Reyes', 'first_name' => 'Ana']);
    $ben = Employee::factory()->create(['employee_number' => 'CP00002']);
    $ben->pds()->create(['surname' => 'Santos', 'first_name' => 'Ben']);

    foreach ([$ana, $ben] as $employee) {
        TimeEntry::factory()->for($employee->user)->create(['work_date' => '2026-07-08']);
        TimeEntry::factory()->for($employee->user)->create(['work_date' => '2026-07-09', 'clock_in_at' => '2026-07-09 08:00:00', 'clock_out_at' => null]);
    }

    $this->actingAs($admin)->get(route('admin.attendance.index', ['search' => 'reyes']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.search', 'reyes')
            ->has('open', 1)
            ->has('entries', 1)
            ->where('entries.0.employee_number', 'CP00001'));

    $this->get(route('admin.attendance.index', ['search' => 'CP00002', 'status' => 'open']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('open', 1)
            ->where('open.0.employee_number', 'CP00002')
            ->has('entries', 0));

    $this->get(route('admin.attendance.index', ['status' => 'completed']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.status', 'completed')
            ->has('open', 0)
            ->has('entries', 2));
});
