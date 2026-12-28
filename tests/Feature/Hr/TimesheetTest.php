<?php

use App\Models\Employee;
use App\Models\TimeEntry;
use App\Models\User;
use App\Models\WorkShift;
use App\Models\WorkShiftAssignment;
use App\Support\Timesheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

/**
 * The figures below are taken from the timesheet this report reproduces, so a
 * change to the duration or decimal-hour formatting shows up as a diff against
 * a real document rather than against numbers invented for the test.
 */
function shift(User $user, string $date, string $in, string $out, ?string $breakOut = null, ?string $breakIn = null): TimeEntry
{
    return TimeEntry::factory()->for($user)->create([
        'work_date' => $date,
        'clock_in_at' => "{$date} {$in}",
        'meal_break_start_at' => $breakOut ? "{$date} {$breakOut}" : null,
        'meal_break_end_at' => $breakIn ? "{$date} {$breakIn}" : null,
        'clock_out_at' => "{$date} {$out}",
    ]);
}

it('heads the timesheet with the uppercase legal name', function (): void {
    $employee = Employee::factory()->create();
    $employee->pds()->create(['surname' => 'Dela Cruz', 'first_name' => 'Juan', 'middle_name' => 'Santos', 'name_extension' => 'Sr']);

    $sheet = Timesheet::forUser($employee->user, Carbon::parse('2026-07-12'), Carbon::parse('2026-07-25'));

    expect($sheet['employee']['name'])->toBe('DELA CRUZ, JUAN SANTOS SR');
});

it('falls back to the uppercase account name without a legal name on file', function (): void {
    $user = User::factory()->staff()->create(['name' => 'Ana Reyes']);

    $sheet = Timesheet::forUser($user, Carbon::parse('2026-07-12'), Carbon::parse('2026-07-25'));

    expect($sheet['employee']['name'])->toBe('ANA REYES');
});

it('formats a shift without a break', function (): void {
    $user = User::factory()->staff()->create();
    shift($user, '2026-07-13', '08:15:24', '16:17:25');

    $sheet = Timesheet::forUser($user, Carbon::parse('2026-07-12'), Carbon::parse('2026-07-25'));
    $s = $sheet['weeks'][0]['shifts'][0];

    expect($s['heading'])->toBe('Mon Jul-13-2026 - Unscheduled Shift')
        ->and($s['shift'])->toBe('8h 2m 1s')
        ->and($s['break'])->toBe('0m')
        ->and($s['net'])->toBe('8h 2m 1s')
        ->and($s['net_hours'])->toBe('8.034hrs')
        ->and($s['punch_integrity'])->toBe('100%')
        ->and($s['punches'])->toHaveCount(2)
        ->and($s['punches'][0])->toBe(['at' => 'Mon Jul-13-26 08:15:24AM', 'label' => 'Punched In'])
        ->and($s['punches'][1])->toBe(['at' => 'Mon Jul-13-26 04:17:25PM', 'label' => 'Punched Out']);
});

it('formats a shift with a break', function (): void {
    $user = User::factory()->staff()->create();
    shift($user, '2026-07-14', '09:21:47', '17:03:07', '12:09:33', '13:04:01');

    $sheet = Timesheet::forUser($user, Carbon::parse('2026-07-12'), Carbon::parse('2026-07-25'));
    $s = $sheet['weeks'][0]['shifts'][0];

    expect($s['shift'])->toBe('7h 41m 20s')
        ->and($s['break'])->toBe('54m 28s')
        ->and($s['net'])->toBe('6h 46m 52s')
        ->and($s['net_hours'])->toBe('6.781hrs')
        ->and($s['punches'])->toHaveCount(4)
        ->and($s['punches'][1]['label'])->toBe('Meal Break')
        ->and($s['punches'][2]['label'])->toBe('Meal Break Ended');
});

it('drops zero units from a duration', function (): void {
    $user = User::factory()->staff()->create();
    // 8h 0m 3s -- the template prints this as "8h 3s".
    shift($user, '2026-07-22', '08:20:55', '17:05:27', '11:52:02', '12:36:31');

    $sheet = Timesheet::forUser($user, Carbon::parse('2026-07-12'), Carbon::parse('2026-07-25'));

    expect($sheet['weeks'][0]['shifts'][0]['net'])->toBe('8h 3s')
        ->and($sheet['weeks'][0]['shifts'][0]['net_hours'])->toBe('8.001hrs');
});

it('itemizes a broken shift as one row with the break docked', function (): void {
    $user = User::factory()->staff()->create();
    shift($user, '2026-07-14', '09:21:47', '17:03:07', '12:09:33', '13:04:01');

    $sheet = Timesheet::forUser($user, Carbon::parse('2026-07-12'), Carbon::parse('2026-07-25'));

    expect($sheet['itemized'])->toHaveCount(1)
        ->and($sheet['itemized'][0]['date'])->toBe('Tue Jul-14-26')
        ->and($sheet['itemized'][0]['in'])->toBe('9:21 AM')
        ->and($sheet['itemized'][0]['out'])->toBe('5:03 PM')
        ->and($sheet['itemized'][0]['break'])->toBe('54m 28s')
        ->and($sheet['itemized'][0]['duration'])->toBe('6h 46m 52s')
        ->and($sheet['itemized'][0]['hours'])->toBe('6.78hrs');
});

it('totals the itemized rows to the grand total', function (): void {
    $user = User::factory()->staff()->create();
    shift($user, '2026-07-13', '08:15:24', '16:17:25');
    shift($user, '2026-07-14', '09:21:47', '17:03:07', '12:09:33', '13:04:01');

    $sheet = Timesheet::forUser($user, Carbon::parse('2026-07-12'), Carbon::parse('2026-07-25'));

    expect($sheet['itemized_totals']['label'])->toBe('Regular Hours · 2 shifts')
        ->and($sheet['itemized_totals']['break'])->toBe('54m 28s')
        ->and($sheet['itemized_totals']['duration'])->toBe($sheet['grand_total'])
        ->and($sheet['itemized_totals']['duration'])->toBe('14h 48m 53s');
});

it('itemizes a day that was never punched out of, without crediting hours', function (): void {
    $user = User::factory()->staff()->create();
    TimeEntry::factory()->for($user)->create([
        'work_date' => '2026-07-13',
        'clock_in_at' => '2026-07-13 08:15:24',
        'meal_break_start_at' => null,
        'meal_break_end_at' => null,
        'clock_out_at' => null,
    ]);

    $sheet = Timesheet::forUser($user, Carbon::parse('2026-07-12'), Carbon::parse('2026-07-25'));

    expect($sheet['itemized'])->toHaveCount(1)
        ->and($sheet['itemized'][0]['in'])->toBe('8:15 AM')
        ->and($sheet['itemized'][0]['out'])->toBe('—')
        ->and($sheet['itemized'][0]['duration'])->toBe('—')
        ->and($sheet['itemized'][0]['hours'])->toBe('—')
        ->and($sheet['itemized_totals']['duration'])->toBe('0m');
});

it('dates the punch out of a shift that ran past midnight', function (): void {
    $user = User::factory()->staff()->create();
    TimeEntry::factory()->for($user)->create([
        'work_date' => '2026-07-13',
        'clock_in_at' => '2026-07-13 22:00:00',
        'meal_break_start_at' => null,
        'meal_break_end_at' => null,
        'clock_out_at' => '2026-07-14 06:00:00',
    ]);

    $sheet = Timesheet::forUser($user, Carbon::parse('2026-07-12'), Carbon::parse('2026-07-25'));

    expect($sheet['itemized'][0]['out'])->toBe('6:00 AM (Jul-14)')
        ->and($sheet['itemized'][0]['duration'])->toBe('8h');
});

it('totals the overview across shifts', function (): void {
    $user = User::factory()->staff()->create();
    shift($user, '2026-07-13', '08:15:24', '16:17:25');
    shift($user, '2026-07-14', '09:21:47', '17:03:07', '12:09:33', '13:04:01');

    $sheet = Timesheet::forUser($user, Carbon::parse('2026-07-12'), Carbon::parse('2026-07-25'));

    // 8h2m1s + 7h41m20s worked; one 54m28s break.
    expect($sheet['overview']['worked'])->toBe('15h 43m 21s')
        ->and($sheet['overview']['break'])->toBe('54m 28s')
        ->and($sheet['overview']['net'])->toBe('14h 48m 53s')
        ->and($sheet['overview']['scheduled'])->toBe('0m');
});

it('separates calendar weeks and their totals', function (): void {
    $user = User::factory()->staff()->create();
    shift($user, '2026-07-13', '08:00:00', '16:00:00');
    shift($user, '2026-07-20', '08:00:00', '16:00:00');

    $sheet = Timesheet::forUser($user, Carbon::parse('2026-07-12'), Carbon::parse('2026-07-25'));

    expect($sheet['weeks'])->toHaveCount(2)
        ->and($sheet['weeks'][0]['total'])->toBe('8h')
        ->and($sheet['weeks'][1]['total'])->toBe('8h')
        ->and($sheet['grand_total'])->toBe('16h');
});

it('reports scheduling and break statistics', function (): void {
    $user = User::factory()->staff()->create();
    shift($user, '2026-07-13', '08:15:24', '16:17:25');
    shift($user, '2026-07-14', '09:21:47', '17:03:07', '12:09:33', '13:04:01');

    $sheet = Timesheet::forUser($user, Carbon::parse('2026-07-12'), Carbon::parse('2026-07-25'));

    expect($sheet['stats']['break']['Break Count'])->toBe(1)
        ->and($sheet['stats']['break']['Orphaned Break Count'])->toBe(0)
        ->and($sheet['stats']['scheduling']['Unscheduled Shifts Count'])->toBe(2)
        ->and($sheet['stats']['scheduling']['Scheduled Shifts Count'])->toBe(0);
});

it('labels the period and counts its days', function (): void {
    $user = User::factory()->staff()->create();

    $sheet = Timesheet::forUser($user, Carbon::parse('2026-07-12'), Carbon::parse('2026-07-25'));

    expect($sheet['period']['label'])->toBe('July 12th to July 25th 2026')
        ->and($sheet['period']['days'])->toBe(14);
});

it('streams a timesheet pdf containing the new sections', function (): void {
    $user = User::factory()->staff()->create();
    shift($user, '2026-07-14', '09:21:47', '17:03:07', '12:09:33', '13:04:01');

    $response = $this->actingAs($user)->get(
        route('my-time.report', ['from' => '2026-07-12', 'to' => '2026-07-25'])
    );

    $response->assertOk()->assertHeader('content-type', 'application/pdf');
    expect(strlen($response->getContent()))->toBeGreaterThan(1000);
});

/**
 * This report predates the roster and used to call every shift unscheduled and
 * report 0:00 scheduled, whoever was working. Now that a shift can be in force
 * on the work date, it says which one and what the punches cost against it.
 */
it('names the shift in force and judges the punches against it', function (): void {
    $user = User::factory()->staff()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);

    $nightShift = WorkShift::factory()->create([
        'name' => '1st Shift',
        'starts_at' => '21:00:00',
        'ends_at' => '06:00:00',
        'break_minutes' => 60,
    ]);
    WorkShiftAssignment::factory()->create([
        'employee_id' => $employee->id,
        'work_shift_id' => $nightShift->id,
        'effective_from' => '2026-07-01',
    ]);

    // In six minutes late, and eighty minutes of a sixty minute break.
    $entry = shift($user, '2026-07-13', '21:06:00', '21:06:00');
    $entry->update([
        'meal_break_start_at' => '2026-07-14 01:00:00',
        'meal_break_end_at' => '2026-07-14 02:20:00',
        'clock_out_at' => '2026-07-14 06:00:00',
    ]);

    $sheet = Timesheet::forUser($user, Carbon::parse('2026-07-12'), Carbon::parse('2026-07-25'));
    $s = $sheet['weeks'][0]['shifts'][0];

    expect($s['heading'])->toBe('Mon Jul-13-2026 - 1st Shift (9:00 PM – 6:00 AM)')
        ->and($s['against_schedule'])->toBe('6m late · 20m over break')
        // Nine hours rostered, break included, instead of the old flat zero.
        ->and($s['scheduled'])->toBe('9h')
        ->and($sheet['overview']['scheduled'])->toBe('9h')
        // The same verdict on the itemized line, so the table that lists every
        // day can be read on its own.
        ->and($sheet['itemized'][0]['against_schedule'])->toBe('6m late · 20m over break');
});

it('still calls a day with no assignment unscheduled', function (): void {
    $user = User::factory()->staff()->create();
    Employee::factory()->create(['user_id' => $user->id]);

    shift($user, '2026-07-13', '08:15:24', '16:17:25');

    $sheet = Timesheet::forUser($user, Carbon::parse('2026-07-12'), Carbon::parse('2026-07-25'));

    expect($sheet['weeks'][0]['shifts'][0]['heading'])
        ->toBe('Mon Jul-13-2026 - Unscheduled Shift')
        ->and($sheet['weeks'][0]['shifts'][0]['against_schedule'])->toBe('Unscheduled')
        ->and($sheet['itemized'][0]['against_schedule'])->toBe('Unscheduled')
        // No roster, no scheduled time -- not a day worked perfectly.
        ->and($sheet['overview']['scheduled'])->toBe('0m');
});
