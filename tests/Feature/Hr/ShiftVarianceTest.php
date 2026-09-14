<?php

use App\Models\Employee;
use App\Models\TimeEntry;
use App\Models\User;
use App\Models\WorkShift;
use App\Models\WorkShiftAssignment;
use App\Support\PunchSequence;
use App\Support\ShiftSchedule;
use App\Support\ShiftVariance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

afterEach(fn () => Carbon::setTestNow());

/**
 * A punched shift for one employee on one date.
 */
function punch(User $user, string $date, ?string $in, ?string $breakStart = null, ?string $breakEnd = null, ?string $out = null): TimeEntry
{
    [$clockIn, $mealStart, $mealEnd, $clockOut] = PunchSequence::build(
        Carbon::parse($date),
        [$in, $breakStart, $breakEnd, $out],
    );

    return TimeEntry::factory()->create([
        'user_id' => $user->id,
        'work_date' => $date,
        'clock_in_at' => $clockIn,
        'meal_break_start_at' => $mealStart,
        'meal_break_end_at' => $mealEnd,
        'clock_out_at' => $clockOut,
    ]);
}

it('counts minutes late from the scheduled start', function (): void {
    $shift = WorkShift::factory()->create(['starts_at' => '21:00:00', 'ends_at' => '06:00:00']);
    $user = User::factory()->staff()->create();

    // 9:05 PM against a 9 PM shift is five minutes late.
    $variance = ShiftVariance::for(punch($user, '2026-07-06', '21:05', '01:00', '02:00', '06:00'), $shift);

    expect($variance->lateMinutes)->toBe(5)
        ->and($variance->undertimeMinutes)->toBe(0)
        ->and($variance->overBreakMinutes)->toBe(0)
        ->and($variance->lostMinutes())->toBe(5);
});

it('floors a part minute rather than rounding it up', function (): void {
    $shift = WorkShift::factory()->create(['starts_at' => '21:00:00', 'ends_at' => '06:00:00']);
    $user = User::factory()->staff()->create();

    $entry = punch($user, '2026-07-06', '21:05');
    $entry->update(['clock_in_at' => Carbon::parse('2026-07-06 21:05:59')]);

    // Time is counted once it has passed, not once it has started.
    expect(ShiftVariance::for($entry->fresh(), $shift)->lateMinutes)->toBe(5);
});

it('does not read an early punch-in as negative lateness', function (): void {
    $shift = WorkShift::factory()->create(['starts_at' => '21:00:00', 'ends_at' => '06:00:00']);
    $user = User::factory()->staff()->create();

    expect(ShiftVariance::for(punch($user, '2026-07-06', '20:40', null, null, '06:00'), $shift)->lateMinutes)
        ->toBe(0);
});

it('counts undertime from an early punch-out on the morning after', function (): void {
    $shift = WorkShift::factory()->create(['starts_at' => '21:00:00', 'ends_at' => '06:00:00']);
    $user = User::factory()->staff()->create();

    // Out at 5:58 against a 6 AM finish is two minutes short -- and the
    // finish is on the following date, not the date the shift began.
    $variance = ShiftVariance::for(punch($user, '2026-07-06', '21:00', '01:00', '02:00', '05:58'), $shift);

    expect($variance->undertimeMinutes)->toBe(2)
        ->and($variance->scheduledEnd->toDateTimeString())->toBe('2026-07-07 06:00:00');
});

it('treats work past the scheduled end as neither undertime nor a credit', function (): void {
    $shift = WorkShift::factory()->create(['starts_at' => '21:00:00', 'ends_at' => '06:00:00']);
    $user = User::factory()->staff()->create();

    // Overtime is filed and approved, never inferred from a punch.
    $variance = ShiftVariance::for(punch($user, '2026-07-06', '21:10', '01:00', '02:00', '07:30'), $shift);

    expect($variance->undertimeMinutes)->toBe(0)
        ->and($variance->lateMinutes)->toBe(10);
});

it('counts only the minutes a break ran over the one the shift allows', function (): void {
    $shift = WorkShift::factory()->create(['starts_at' => '21:00:00', 'ends_at' => '06:00:00', 'break_minutes' => 60]);
    $user = User::factory()->staff()->create();

    $long = ShiftVariance::for(punch($user, '2026-07-06', '21:00', '01:00', '02:12', '06:00'), $shift);
    $short = ShiftVariance::for(punch($user, '2026-07-07', '21:00', '01:00', '01:45', '06:00'), $shift);

    // Over-break is its own figure, not folded into lateness, so the report
    // can still say which of the three the lost time was.
    expect($long->overBreakMinutes)->toBe(12)
        ->and($long->lateMinutes)->toBe(0)
        ->and($long->lostMinutes())->toBe(12)
        // A short break earns nothing back.
        ->and($short->overBreakMinutes)->toBe(0);
});

it('holds a figure open until it is settled', function (): void {
    $shift = WorkShift::factory()->create(['starts_at' => '21:00:00', 'ends_at' => '06:00:00']);
    $user = User::factory()->staff()->create();

    $onBreak = ShiftVariance::for(punch($user, '2026-07-06', '21:03', '01:00'), $shift);

    expect($onBreak->lateMinutes)->toBe(3)
        // A break cannot be over until it is over, and an open shift is not
        // yet short.
        ->and($onBreak->overBreakMinutes)->toBeNull()
        ->and($onBreak->undertimeMinutes)->toBeNull()
        ->and($onBreak->lostMinutes())->toBe(3);
});

it('measures a day shift against the same date it started', function (): void {
    $shift = WorkShift::factory()->day()->create(); // 09:00 - 18:00
    $user = User::factory()->staff()->create();

    $variance = ShiftVariance::for(punch($user, '2026-07-06', '09:07', '12:00', '13:00', '17:45'), $shift);

    expect($variance->lateMinutes)->toBe(7)
        ->and($variance->undertimeMinutes)->toBe(15)
        ->and($variance->scheduledEnd->toDateTimeString())->toBe('2026-07-06 18:00:00');
});

it('has nothing to say about a day with no shift assigned', function (): void {
    $user = User::factory()->staff()->create();

    // Not zeros: an unscheduled day is not a day worked perfectly.
    expect(ShiftVariance::for(punch($user, '2026-07-06', '21:05', null, null, '06:00'), null))
        ->toBeNull();
});

it('judges a day against the shift that was in force on it, not today', function (): void {
    $nine = WorkShift::factory()->create(['name' => 'Graveyard 9PM', 'starts_at' => '21:00:00', 'ends_at' => '06:00:00']);
    $ten = WorkShift::factory()->create(['name' => 'Graveyard 10PM', 'starts_at' => '22:00:00', 'ends_at' => '07:00:00']);

    $user = User::factory()->staff()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);

    WorkShiftAssignment::factory()->create([
        'employee_id' => $employee->id,
        'work_shift_id' => $nine->id,
        'effective_from' => '2026-03-08',
    ]);
    WorkShiftAssignment::factory()->create([
        'employee_id' => $employee->id,
        'work_shift_id' => $ten->id,
        'effective_from' => '2026-11-01',
    ]);

    $october = punch($user, '2026-10-14', '21:05', '01:00', '02:00', '06:00');
    $november = punch($user, '2026-11-14', '21:05', '01:00', '02:00', '07:00');

    $variances = ShiftSchedule::varianceFor(collect([$october, $november]));

    // October is still judged against 9 PM: five minutes late. November is
    // judged against 10 PM, so the same wall-clock punch is 55 minutes early.
    expect($variances[$october->id]->lateMinutes)->toBe(5)
        ->and($variances[$october->id]->shift->name)->toBe('Graveyard 9PM')
        ->and($variances[$november->id]->lateMinutes)->toBe(0)
        ->and($variances[$november->id]->shift->name)->toBe('Graveyard 10PM');
});

it('has no shift before the first assignment starts', function (): void {
    $shift = WorkShift::factory()->create();
    $user = User::factory()->staff()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);

    WorkShiftAssignment::factory()->create([
        'employee_id' => $employee->id,
        'work_shift_id' => $shift->id,
        'effective_from' => '2026-06-01',
    ]);

    $before = punch($user, '2026-05-20', '21:30', null, null, '06:00');
    $after = punch($user, '2026-06-20', '21:30', null, null, '06:00');

    $variances = ShiftSchedule::varianceFor(collect([$before, $after]));

    expect($variances)->not->toHaveKey($before->id)
        ->and($variances[$after->id]->lateMinutes)->toBe(30);
});

it('judges only the first punch of a day, however many shifts it holds', function (): void {
    $shift = WorkShift::factory()->create(['starts_at' => '21:00:00', 'ends_at' => '06:00:00']);
    $user = User::factory()->staff()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);

    WorkShiftAssignment::factory()->create([
        'employee_id' => $employee->id,
        'work_shift_id' => $shift->id,
        'effective_from' => '2026-01-01',
    ]);

    $scheduled = punch($user, '2026-07-06', '21:04', '01:00', '02:00', '06:00');
    $calledBackIn = punch($user, '2026-07-06', '19:00', null, null, '20:00');

    $variances = ShiftSchedule::varianceFor(collect([$scheduled, $calledBackIn]));

    // One late arrival, reported once. The earlier punch is the day's first,
    // so it is the one the schedule judges -- and it was early, not late.
    expect($variances)->toHaveCount(1)
        ->and($variances)->toHaveKey($calledBackIn->id)
        ->and($variances[$calledBackIn->id]->lateMinutes)->toBe(0);
});

it('judges a day whose second punch alone is in view', function (): void {
    // A paginated page can hold a day's second punch without its first. Read
    // from the rows in view alone, that punch would be judged as the start of
    // the shift and reported hours late.
    $shift = WorkShift::factory()->create(['starts_at' => '21:00:00', 'ends_at' => '06:00:00']);
    $user = User::factory()->staff()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);

    WorkShiftAssignment::factory()->create([
        'employee_id' => $employee->id,
        'work_shift_id' => $shift->id,
        'effective_from' => '2026-01-01',
    ]);

    punch($user, '2026-07-06', '21:02', '01:00', '02:00', '06:00');
    $second = punch($user, '2026-07-06', '23:30', null, null, '23:59');

    expect(ShiftSchedule::varianceFor(collect([$second])))->toBeEmpty();
});

/**
 * The printed reports colour lateness red and the other two marks amber, so
 * they need the parts rather than the sentence. Keep the kinds in step with
 * the words: the blades key their colours off them.
 */
it('reports its marks separately from the phrase it prints', function (): void {
    $shift = WorkShift::factory()->create([
        'starts_at' => '21:00:00',
        'ends_at' => '06:00:00',
        'break_minutes' => 60,
    ]);
    $user = User::factory()->staff()->create();

    $late = ShiftVariance::for(
        punch($user, '2026-07-06', '21:06', '01:00', '02:20', '06:00'),
        $shift,
    );

    expect($late->marks())->toBe([
        ['kind' => 'late', 'text' => '6m late'],
        ['kind' => 'over break', 'text' => '20m over break'],
    ])
        ->and($late->summary())->toBe('6m late · 20m over break');

    $onTime = ShiftVariance::for(
        punch($user, '2026-07-07', '21:00', '01:00', '02:00', '06:00'),
        $shift,
    );

    // Nothing to mark is not the same as nothing to measure: the phrase says
    // "On time", and a day with no shift has no ShiftVariance at all.
    expect($onTime->marks())->toBe([])
        ->and($onTime->summary())->toBe('On time');
});

it('says hours once the minutes reach one', function (): void {
    $shift = WorkShift::factory()->create(['starts_at' => '21:00:00', 'ends_at' => '06:00:00']);
    $user = User::factory()->staff()->create();

    $variance = ShiftVariance::for(punch($user, '2026-07-06', '22:12'), $shift);

    expect($variance->summary())->toBe('1h 12m late');
});
