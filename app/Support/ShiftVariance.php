<?php

namespace App\Support;

use App\Models\TimeEntry;
use App\Models\WorkShift;
use Carbon\CarbonInterface;

/**
 * What one punched shift cost against the schedule it was meant to keep.
 *
 * Three separate figures, never one. Folding them together would answer "how
 * much time was lost" and lose the only question HR actually asks next --
 * whether the person arrived late, ate long, or left early, which are three
 * different conversations.
 *
 * Minutes are whole and always rounded down, so a punch at 9:05:59 against a
 * 9:00 shift is five minutes late rather than six. Time is counted once it
 * has passed, not once it has started.
 */
final class ShiftVariance
{
    private function __construct(
        public readonly WorkShift $shift,
        // CarbonInterface, not Carbon: the app runs on CarbonImmutable, so
        // the moments arriving off a model are not Illuminate\Support\Carbon.
        public readonly CarbonInterface $scheduledStart,
        public readonly CarbonInterface $scheduledEnd,
        public readonly int $lateMinutes,
        /** Null while the employee is still on break -- it is not over yet. */
        public readonly ?int $overBreakMinutes,
        /** Null until the punch-out: an open shift is not yet short. */
        public readonly ?int $undertimeMinutes,
    ) {}

    /**
     * The variance for this punch, or null when there is nothing to measure.
     *
     * Null rather than zeros when no shift was in force or nobody punched in:
     * an unscheduled day is not a day worked perfectly, and the UI has to be
     * able to tell the two apart.
     */
    public static function for(TimeEntry $entry, ?WorkShift $shift): ?self
    {
        if ($shift === null || $entry->clock_in_at === null || $entry->work_date === null) {
            return null;
        }

        $workDate = $entry->work_date->toDateString();
        $start = $shift->startOn($workDate);
        $end = $shift->endOn($workDate);

        return new self(
            shift: $shift,
            scheduledStart: $start,
            scheduledEnd: $end,
            lateMinutes: self::minutesAfter($start, $entry->clock_in_at),
            overBreakMinutes: self::overBreak($entry, $shift),
            undertimeMinutes: $entry->clock_out_at === null
                ? null
                : self::minutesAfter($entry->clock_out_at, $end),
        );
    }

    /**
     * Whole minutes from the earlier moment to the later one, floored at zero.
     *
     * Punching in early is not negative lateness, and leaving late is not
     * negative undertime -- work past the scheduled end is overtime, which is
     * filed and approved rather than inferred from a punch.
     */
    private static function minutesAfter(CarbonInterface $from, CarbonInterface $to): int
    {
        $seconds = $to->getTimestamp() - $from->getTimestamp();

        return $seconds > 0 ? intdiv($seconds, 60) : 0;
    }

    /**
     * Minutes the meal break ran over the one the shift allows.
     *
     * A break nobody took is zero rather than a credit: coming back early, or
     * not going at all, does not buy back a late arrival. A break that has
     * started and not ended is null -- it cannot be over until it is over.
     */
    private static function overBreak(TimeEntry $entry, WorkShift $shift): ?int
    {
        if ($entry->meal_break_start_at === null) {
            return 0;
        }

        if ($entry->meal_break_end_at === null) {
            return null;
        }

        $taken = intdiv(
            $entry->meal_break_end_at->getTimestamp() - $entry->meal_break_start_at->getTimestamp(),
            60,
        );

        return max(0, $taken - $shift->break_minutes);
    }

    /**
     * The three figures added up, for a column that totals a period.
     *
     * Figures still open count as nothing rather than as unknown: a running
     * shift has lost no time yet.
     */
    public function lostMinutes(): int
    {
        return $this->lateMinutes
            + ($this->overBreakMinutes ?? 0)
            + ($this->undertimeMinutes ?? 0);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'shift_name' => $this->shift->name,
            'shift_window' => $this->shift->window(),
            'scheduled_start' => $this->scheduledStart->format('g:i A'),
            'scheduled_end' => $this->scheduledEnd->format('g:i A'),
            'break_minutes' => $this->shift->break_minutes,
            'late_minutes' => $this->lateMinutes,
            'over_break_minutes' => $this->overBreakMinutes,
            'undertime_minutes' => $this->undertimeMinutes,
            'lost_minutes' => $this->lostMinutes(),
        ];
    }
}
