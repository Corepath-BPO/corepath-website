<?php

use App\Enums\OvertimeStatus;
use App\Models\OvertimeRequest;
use App\Models\TimeEntry;
use App\Models\User;
use App\Support\ShiftOvertime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/**
 * A shift with no meal break, punched in and out at the given times.
 */
function shiftPunched(User $user, string $in, string $out): TimeEntry
{
    return TimeEntry::factory()->for($user)->create([
        'work_date' => substr($in, 0, 10),
        'clock_in_at' => $in,
        'meal_break_start_at' => null,
        'meal_break_end_at' => null,
        'clock_out_at' => $out,
    ]);
}

/**
 * Overtime filed for the given window.
 */
function overtimeFiled(User $user, string $from, string $to, OvertimeStatus $status = OvertimeStatus::Pending): OvertimeRequest
{
    return OvertimeRequest::factory()->for($user)->create([
        'work_date' => substr($from, 0, 10),
        'started_at' => $from,
        'ended_at' => $to,
        'status' => $status,
    ]);
}

test('a shift punched inside a filed overtime window is marked, and the regular shift is not', function () {
    $staff = User::factory()->staff()->create();
    $regular = shiftPunched($staff, '2026-07-13 09:00:00', '2026-07-13 18:00:00');
    $extra = shiftPunched($staff, '2026-07-13 20:00:00', '2026-07-13 22:00:00');
    overtimeFiled($staff, '2026-07-13 20:00:00', '2026-07-13 22:00:00', OvertimeStatus::Approved);

    $marks = ShiftOvertime::forEntries(collect([$regular, $extra]));

    expect($marks)->toHaveKeys([$extra->id])->not->toHaveKey($regular->id)
        ->and($marks[$extra->id])->toMatchArray([
            'status' => 'approved',
            'minutes' => 120,
            'label' => 'Overtime 2h · Approved',
        ]);
});

test('staying on past the regular shift marks only the hours inside the window', function () {
    $staff = User::factory()->staff()->create();
    $shift = shiftPunched($staff, '2026-07-13 09:00:00', '2026-07-13 20:30:00');
    overtimeFiled($staff, '2026-07-13 18:00:00', '2026-07-13 21:00:00');

    expect(ShiftOvertime::forEntries(collect([$shift]))[$shift->id])->toMatchArray([
        'status' => 'pending',
        'minutes' => 150,
        'label' => 'Overtime 2h 30m · Pending',
    ]);
});

test('overtime punched after midnight is matched to the request dated the day before', function () {
    $staff = User::factory()->staff()->create();
    $shift = shiftPunched($staff, '2026-07-14 01:00:00', '2026-07-14 03:00:00');
    overtimeFiled($staff, '2026-07-14 01:00:00', '2026-07-14 03:00:00')->update(['work_date' => '2026-07-13']);

    expect(ShiftOvertime::forEntries(collect([$shift])))->toHaveKey($shift->id);
});

test('a shift is not overtime on the strength of somebody else\'s request, a late punch-out, or an open shift', function () {
    $staff = User::factory()->staff()->create();
    $colleague = User::factory()->staff()->create();

    $unfiled = shiftPunched($staff, '2026-07-13 20:00:00', '2026-07-13 22:00:00');
    overtimeFiled($colleague, '2026-07-13 20:00:00', '2026-07-13 22:00:00');

    // Punched out thirty seconds into the window that follows the shift.
    $sliver = shiftPunched($staff, '2026-07-14 09:00:00', '2026-07-14 18:00:30');
    overtimeFiled($staff, '2026-07-14 18:00:00', '2026-07-14 20:00:00');

    $open = shiftPunched($staff, '2026-07-15 18:00:00', '2026-07-15 20:00:00');
    $open->update(['clock_out_at' => null]);
    overtimeFiled($staff, '2026-07-15 18:00:00', '2026-07-15 20:00:00');

    expect(ShiftOvertime::forEntries(collect([$unfiled, $sliver, $open])))->toBe([]);
});

test('the attendance list carries the overtime mark on the shift it belongs to', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();
    shiftPunched($staff, '2026-07-13 20:00:00', '2026-07-13 22:00:00');
    overtimeFiled($staff, '2026-07-13 20:00:00', '2026-07-13 22:00:00', OvertimeStatus::Rejected);

    $this->actingAs($admin)->get(route('admin.attendance.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('entries.0.overtime.label', 'Overtime 2h · Disapproved')
        );
});
