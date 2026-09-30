<?php

use App\Models\Employee;
use App\Models\TimeEntry;
use App\Models\User;
use App\Models\WorkShift;
use App\Models\WorkShiftAssignment;
use App\Support\PunchSequence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

afterEach(fn () => Carbon::setTestNow());

it('creates a shift that runs past midnight', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.shifts.store'), [
            'name' => 'Graveyard 9PM',
            'starts_at' => '21:00',
            'ends_at' => '06:00',
            'break_minutes' => 60,
            'is_active' => true,
        ])
        ->assertRedirect();

    $shift = WorkShift::firstWhere('name', 'Graveyard 9PM');

    // A shift ending earlier than it starts ends the next morning. There is
    // no separate flag for it -- the times say so themselves.
    expect($shift->isOvernight())->toBeTrue()
        ->and($shift->spanMinutes())->toBe(540)
        ->and($shift->window())->toBe('9:00 PM – 6:00 AM');
});

it('rejects a second shift with the same name', function (): void {
    $admin = User::factory()->admin()->create();
    WorkShift::factory()->create(['name' => 'Graveyard 9PM']);

    $this->actingAs($admin)
        ->post(route('admin.shifts.store'), [
            'name' => 'Graveyard 9PM',
            'starts_at' => '22:00',
            'ends_at' => '07:00',
            'break_minutes' => 60,
            'is_active' => true,
        ])
        ->assertSessionHasErrors('name');
});

it('refuses to delete a shift that has already judged somebody', function (): void {
    $admin = User::factory()->admin()->create();
    $shift = WorkShift::factory()->create();
    WorkShiftAssignment::factory()->create(['work_shift_id' => $shift->id]);

    // Deleting it would take the schedule off every day it has covered, and
    // those days would silently stop reporting lateness.
    $this->actingAs($admin)
        ->delete(route('admin.shifts.destroy', $shift))
        ->assertRedirect();

    expect(WorkShift::whereKey($shift->id)->exists())->toBeTrue();

    // Retiring it is the way out: the history stays, the picker loses it.
    $this->actingAs($admin)
        ->put(route('admin.shifts.update', $shift), [
            'name' => $shift->name,
            'starts_at' => '21:00',
            'ends_at' => '06:00',
            'break_minutes' => 60,
            'is_active' => false,
        ])
        ->assertRedirect();

    expect($shift->fresh()->is_active)->toBeFalse();
});

it('deletes a shift nobody has ever been put on', function (): void {
    $admin = User::factory()->admin()->create();
    $shift = WorkShift::factory()->create();

    $this->actingAs($admin)
        ->delete(route('admin.shifts.destroy', $shift))
        ->assertRedirect();

    expect(WorkShift::whereKey($shift->id)->exists())->toBeFalse();
});

it('assigns a shift from a date, keeping the one before it', function (): void {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();
    $nine = WorkShift::factory()->create(['starts_at' => '21:00:00', 'ends_at' => '06:00:00']);
    $ten = WorkShift::factory()->create(['starts_at' => '22:00:00', 'ends_at' => '07:00:00']);

    WorkShiftAssignment::factory()->create([
        'employee_id' => $employee->id,
        'work_shift_id' => $nine->id,
        'effective_from' => '2026-03-08',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.staff.shifts.store', $employee), [
            'work_shift_id' => $ten->id,
            'effective_from' => '2026-11-01',
        ])
        ->assertRedirect();

    $employee->refresh();

    // A change is a new row, so October still resolves to the 9 PM shift.
    expect($employee->shiftOn('2026-10-14')->id)->toBe($nine->id)
        ->and($employee->shiftOn('2026-11-14')->id)->toBe($ten->id)
        ->and($employee->shiftAssignments)->toHaveCount(2);
});

it('refuses two schedules starting on the same day', function (): void {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();
    $shift = WorkShift::factory()->create();

    WorkShiftAssignment::factory()->create([
        'employee_id' => $employee->id,
        'work_shift_id' => $shift->id,
        'effective_from' => '2026-11-01',
    ]);

    // Two rows on one date makes "which shift was in force" unanswerable.
    $this->actingAs($admin)
        ->post(route('admin.staff.shifts.store', $employee), [
            'work_shift_id' => $shift->id,
            'effective_from' => '2026-11-01',
        ])
        ->assertSessionHasErrors('effective_from');
});

it('will not put anybody new on a retired shift', function (): void {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();
    $retired = WorkShift::factory()->retired()->create();

    $this->actingAs($admin)
        ->post(route('admin.staff.shifts.store', $employee), [
            'work_shift_id' => $retired->id,
            'effective_from' => '2026-11-01',
        ])
        ->assertSessionHasErrors('work_shift_id');
});

it('will not remove an assignment through another employee', function (): void {
    $admin = User::factory()->admin()->create();
    $mine = Employee::factory()->create();
    $theirs = Employee::factory()->create();
    $assignment = WorkShiftAssignment::factory()->create(['employee_id' => $theirs->id]);

    $this->actingAs($admin)
        ->delete(route('admin.staff.shifts.destroy', [$mine, $assignment]))
        ->assertNotFound();

    expect(WorkShiftAssignment::whereKey($assignment->id)->exists())->toBeTrue();
});

it('reports late, over-break and undertime on the attendance report', function (): void {
    Carbon::setTestNow('2026-07-10');

    $admin = User::factory()->admin()->create();
    $shift = WorkShift::factory()->create(['starts_at' => '21:00:00', 'ends_at' => '06:00:00', 'break_minutes' => 60]);

    $user = User::factory()->staff()->create(['name' => 'Night Owl']);
    $employee = Employee::factory()->create(['user_id' => $user->id]);
    WorkShiftAssignment::factory()->create([
        'employee_id' => $employee->id,
        'work_shift_id' => $shift->id,
        'effective_from' => '2026-01-01',
    ]);

    // In five late, an hour and twelve on break, out two minutes early.
    [$in, $breakStart, $breakEnd, $out] = PunchSequence::build(
        Carbon::parse('2026-07-06'),
        ['21:05', '01:00', '02:12', '05:58'],
    );

    TimeEntry::factory()->create([
        'user_id' => $user->id,
        'work_date' => '2026-07-06',
        'clock_in_at' => $in,
        'meal_break_start_at' => $breakStart,
        'meal_break_end_at' => $breakEnd,
        'clock_out_at' => $out,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.attendance.report', ['from' => '2026-07-01', 'to' => '2026-07-10']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/attendance/Report')
            ->where('rows.0.employee_name', 'NIGHT OWL')
            ->where('rows.0.late_minutes', 5)
            ->where('rows.0.over_break_minutes', 12)
            ->where('rows.0.undertime_minutes', 2)
            ->where('rows.0.scheduled_days', 1)
            ->where('rows.0.days_late', 1)
            ->where('totals.late_minutes', 5)
            ->etc()
        );
});

it('reports an unscheduled day as unscheduled rather than as perfect', function (): void {
    Carbon::setTestNow('2026-07-10');

    $admin = User::factory()->admin()->create();
    $user = User::factory()->staff()->create();
    Employee::factory()->create(['user_id' => $user->id]);

    [$in, , , $out] = PunchSequence::build(Carbon::parse('2026-07-06'), ['21:45', null, null, '06:00']);

    TimeEntry::factory()->create([
        'user_id' => $user->id,
        'work_date' => '2026-07-06',
        'clock_in_at' => $in,
        'clock_out_at' => $out,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.attendance.index'))
        ->assertOk()
        // Null, not zeros: nobody was late because nothing said when to start.
        ->assertInertia(fn (Assert $page) => $page->where('entries.0.schedule', null)->etc());

    $this->actingAs($admin)
        ->get(route('admin.attendance.report', ['from' => '2026-07-01', 'to' => '2026-07-10']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('rows.0.scheduled_days', 0)
            ->where('rows.0.late_minutes', 0)
            ->etc()
        );
});

it('shows a staff member their own figures', function (): void {
    Carbon::setTestNow('2026-07-10');

    $shift = WorkShift::factory()->create(['starts_at' => '21:00:00', 'ends_at' => '06:00:00']);
    $user = User::factory()->staff()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);
    WorkShiftAssignment::factory()->create([
        'employee_id' => $employee->id,
        'work_shift_id' => $shift->id,
        'effective_from' => '2026-01-01',
    ]);

    [$in, , , $out] = PunchSequence::build(Carbon::parse('2026-07-06'), ['21:09', null, null, '06:00']);

    TimeEntry::factory()->create([
        'user_id' => $user->id,
        'work_date' => '2026-07-06',
        'clock_in_at' => $in,
        'clock_out_at' => $out,
    ]);

    // A figure somebody is measured by should not be one they have to ask for.
    $this->actingAs($user)
        ->get(route('my-time'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('days.0.schedule.late_minutes', 9)
            ->where('days.0.schedule.shift_name', $shift->name)
            ->etc()
        );
});

it('keeps staff out of shift management', function (): void {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)->get(route('admin.shifts.index'))->assertForbidden();
    $this->actingAs($staff)
        ->post(route('admin.shifts.store'), [
            'name' => 'Mine', 'starts_at' => '09:00', 'ends_at' => '18:00',
            'break_minutes' => 60, 'is_active' => true,
        ])
        ->assertForbidden();
});
