<?php

use App\Models\TimeEntry;
use App\Models\User;
use App\Support\AttendanceReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/**
 * A time entry is a shift, not a day. Overtime and emergency call-ins mean a
 * staff member can work more than one in a calendar day, so anything that
 * summarises attendance has to separate "days present" from "shifts worked".
 */
function twoShiftsOn(User $staff, string $date): void
{
    // No meal break on either: four hours is too short to take one, and the
    // factory's default 12-1 break would otherwise sit outside the morning
    // shift and before the evening one, making both durations disagree with
    // the punches they are built from.
    TimeEntry::factory()->for($staff)->create([
        'work_date' => $date,
        'clock_in_at' => "{$date} 08:00:00",
        'meal_break_start_at' => null,
        'meal_break_end_at' => null,
        'clock_out_at' => "{$date} 12:00:00",
        'worked_minutes' => 240,
    ]);

    TimeEntry::factory()->for($staff)->create([
        'work_date' => $date,
        'clock_in_at' => "{$date} 18:00:00",
        'meal_break_start_at' => null,
        'meal_break_end_at' => null,
        'clock_out_at' => "{$date} 22:00:00",
        'worked_minutes' => 240,
    ]);
}

it('stores two shifts for the same user on the same date', function (): void {
    $staff = User::factory()->staff()->create();

    twoShiftsOn($staff, '2026-06-01');

    expect(TimeEntry::where('user_id', $staff->id)->count())->toBe(2);
});

it('counts a twice-worked day as one day present but sums both shifts', function (): void {
    $staff = User::factory()->staff()->create();
    twoShiftsOn($staff, '2026-06-01');

    $report = AttendanceReport::forUser(
        $staff->id,
        Carbon::parse('2026-06-01'),
        Carbon::parse('2026-06-30'),
    );

    expect($report['rows'])->toHaveCount(2)
        ->and($report['totals']['days'])->toBe(1)
        ->and($report['totals']['minutes'])->toBe(480);
});

it('reports one day present per date in the admin summary', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    twoShiftsOn($staff, '2026-06-01');

    $this->actingAs($admin)
        ->get(route('admin.attendance.report', ['from' => '2026-06-01', 'to' => '2026-06-30']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/attendance/Report')
            ->where('rows.0.days_present', 1)
            ->where('rows.0.total_minutes', 480)
            // Averaged over the day worked, not over each shift.
            ->where('rows.0.avg_minutes', 480),
        );
});

it('counts a staff member called back in as one person present', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    twoShiftsOn($staff, Carbon::today()->toDateString());

    $this->actingAs($admin)
        ->get(route('admin.hr.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('hr.presentToday', 1));
});

it('lists both shifts for the day in the admin attendance index', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    twoShiftsOn($staff, '2026-06-01');

    $this->actingAs($admin)
        ->get(route('admin.attendance.index', ['date' => '2026-06-01']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('entries', 2));
});

it('keeps separate days separate', function (): void {
    $staff = User::factory()->staff()->create();

    twoShiftsOn($staff, '2026-06-01');
    twoShiftsOn($staff, '2026-06-02');

    $report = AttendanceReport::forUser(
        $staff->id,
        Carbon::parse('2026-06-01'),
        Carbon::parse('2026-06-30'),
    );

    expect($report['rows'])->toHaveCount(4)
        ->and($report['totals']['days'])->toBe(2)
        ->and($report['totals']['minutes'])->toBe(960);
});
