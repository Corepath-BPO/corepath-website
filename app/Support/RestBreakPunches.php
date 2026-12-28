<?php

namespace App\Support;

use App\Enums\RestBreak;
use Carbon\CarbonInterface;
use DateTimeInterface;

/**
 * Rest break punches as the correction form and the admin editor post them.
 *
 * Kept apart from the shift's four ordered punches because either break may be
 * taken before or after the meal break: placed in one sequence, an afternoon
 * break taken early would be rolled onto the next day.
 */
class RestBreakPunches
{
    /**
     * The rest break timestamps, keyed by field.
     *
     * Each break is placed relative to the punch-in alone, so an undated break
     * after midnight still lands on the following morning.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, CarbonInterface|null>
     */
    public static function build(DateTimeInterface $workDate, ?CarbonInterface $clockIn, array $input): array
    {
        $punches = [];

        foreach (RestBreak::cases() as $restBreak) {
            [$start, $end] = [$restBreak->startField(), $restBreak->endField()];

            [, $punches[$start], $punches[$end]] = PunchSequence::build(
                $workDate,
                [$clockIn?->format('H:i'), $input[$start] ?? null, $input[$end] ?? null],
                [$clockIn?->toDateString(), $input["{$start}_date"] ?? null, $input["{$end}_date"] ?? null],
            );
        }

        return $punches;
    }

    /**
     * What is wrong with the breaks on this shift, keyed by field.
     *
     * A break has to have started to end, fall inside the shift, and not share
     * time with another break. One still running is allowed only while the
     * shift is, since punching out closes it.
     *
     * @param  array<string, CarbonInterface|null>  $shift  clock_in, meal_break_start, meal_break_end, clock_out
     * @param  array<string, CarbonInterface|null>  $restBreaks  as returned by build()
     * @return array<string, string>
     */
    public static function problems(array $shift, array $restBreaks): array
    {
        $problems = [];
        $taken = [[$shift['meal_break_start'], $shift['meal_break_end']]];

        foreach (RestBreak::cases() as $restBreak) {
            [$startField, $endField] = [$restBreak->startField(), $restBreak->endField()];
            [$start, $end] = [$restBreaks[$startField], $restBreaks[$endField]];

            if ($start === null && $end === null) {
                continue;
            }

            if ($start === null) {
                $problems[$startField] = __('Give the time this break started.');

                continue;
            }

            if ($end === null && $shift['clock_out'] !== null) {
                $problems[$endField] = __('Give the time this break ended.');

                continue;
            }

            if ($end !== null && $end->lessThan($start)) {
                $problems[$endField] = __('This break ends before it starts.');

                continue;
            }

            if ($shift['clock_in'] !== null && $start->lessThan($shift['clock_in'])) {
                $problems[$startField] = __('This break has to fall within the shift. Check its date and time.');

                continue;
            }

            if ($end !== null && $shift['clock_out'] !== null && $end->greaterThan($shift['clock_out'])) {
                $problems[$endField] = __('This break has to fall within the shift. Check its date and time.');

                continue;
            }

            foreach ($taken as [$otherStart, $otherEnd]) {
                if (self::overlap($start, $end, $otherStart, $otherEnd)) {
                    $problems[$startField] = __('This break overlaps another break.');
                }
            }

            $taken[] = [$start, $end];
        }

        return $problems;
    }

    /**
     * Whether two breaks share any time. A missing end is still running.
     */
    private static function overlap(
        CarbonInterface $start,
        ?CarbonInterface $end,
        ?CarbonInterface $otherStart,
        ?CarbonInterface $otherEnd,
    ): bool {
        return $otherStart !== null
            && ($otherEnd === null || $start->lessThan($otherEnd))
            && ($end === null || $otherStart->lessThan($end));
    }
}
