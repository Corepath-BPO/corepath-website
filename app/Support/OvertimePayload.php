<?php

namespace App\Support;

use App\Models\OvertimeRequest;
use App\Models\TimeEntry;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * How an overtime request is handed to the screens that show it.
 *
 * One presenter for all three queues -- the employee's own list, the
 * supervisor's, and HR's -- so a field never means one thing on one screen and
 * something else on another.
 */
final class OvertimePayload
{
    /**
     * @return array<string, mixed>
     */
    public static function row(OvertimeRequest $overtime): array
    {
        return [
            'id' => $overtime->id,
            'employee_name' => $overtime->user?->name,
            'employee_number' => $overtime->user?->employee?->employee_number,
            'work_date' => $overtime->work_date->toDateString(),
            'work_date_label' => $overtime->work_date->format('D M d, Y'),
            'started_at' => $overtime->started_at->format('g:i A'),
            // Tagged with its date when the overtime ran past midnight: without
            // it the row reads as ending before it began.
            'ended_at' => $overtime->ended_at->format('g:i A')
                .($overtime->ended_at->toDateString() !== $overtime->started_at->toDateString()
                    ? ' ('.$overtime->ended_at->format('M-d').')'
                    : ''),
            'hours' => (float) $overtime->hours,
            'reason' => $overtime->reason,
            'status' => $overtime->status->value,
            'status_label' => $overtime->status->label(),
            'is_open' => $overtime->status->isOpen(),
            'review_note' => $overtime->review_note,
            'reviewer_name' => $overtime->reviewer?->name,
            'reviewed_at' => $overtime->reviewed_at?->toDayDateTimeString(),
            'payroll_processed_at' => $overtime->payroll_processed_at?->toDayDateTimeString(),
            'payroll_processed_by' => $overtime->payrollProcessor?->name,
            'can_withdraw' => $overtime->canBeWithdrawn(),
            'filed_at' => $overtime->created_at?->toDateString(),
            'filed_at_label' => $overtime->created_at?->format('D M d, Y'),
            'filed_at_time' => $overtime->created_at?->format('g:i A'),
        ];
    }

    /**
     * The same row, with what the clock actually recorded that day beside it.
     *
     * An approver should not be deciding from a typed-in window alone. This
     * reports the shifts punched on the work date and how much of the
     * requested window those punches actually cover, so overtime that was
     * never worked is visible rather than inferred.
     *
     * @return array<string, mixed>
     */
    public static function rowWithAttendance(OvertimeRequest $overtime): array
    {
        return [...self::row($overtime), 'attendance' => self::attendanceFor($overtime)];
    }

    /**
     * @return array<string, mixed>
     */
    public static function attendanceFor(OvertimeRequest $overtime): array
    {
        $entries = TimeEntry::query()
            ->where('user_id', $overtime->user_id)
            ->whereDate('work_date', $overtime->work_date)
            ->orderBy('clock_in_at')
            ->get();

        $coveredSeconds = (int) $entries->sum(
            fn (TimeEntry $entry): int => self::coveredSeconds($overtime, $entry)
        );

        return [
            'shifts' => $entries
                ->map(fn (TimeEntry $entry): array => [
                    'in' => $entry->clock_in_at?->format('g:i A') ?? '—',
                    'out' => $entry->clock_out_at?->format('g:i A') ?? '—',
                    'worked' => self::duration($entry->workedSeconds() ?? 0),
                ])
                ->all(),
            'worked' => self::duration(
                (int) $entries->sum(fn (TimeEntry $entry): int => $entry->workedSeconds() ?? 0)
            ),
            'covered' => self::duration($coveredSeconds),
            'covered_hours' => round($coveredSeconds / 3600, 2),
            // A minute of slack: nobody punches to the second, and a request
            // flagged short by 40 seconds would be noise, not a finding.
            'covers_request' => $coveredSeconds + 60 >= (float) $overtime->hours * 3600,
            'has_punches' => $entries->isNotEmpty(),
        ];
    }

    /**
     * Punched time falling inside the requested overtime window.
     *
     * The shift span is clipped to the window, then any meal break inside the
     * window is taken back out -- a break is not worked time wherever it falls.
     */
    public static function coveredSeconds(OvertimeRequest $overtime, TimeEntry $entry): int
    {
        if ($entry->clock_in_at === null || $entry->clock_out_at === null) {
            return 0;
        }

        $worked = self::overlapSeconds(
            $overtime->started_at,
            $overtime->ended_at,
            $entry->clock_in_at,
            $entry->clock_out_at,
        );

        if ($entry->meal_break_start_at === null || $entry->meal_break_end_at === null) {
            return $worked;
        }

        return max(0, $worked - self::overlapSeconds(
            $overtime->started_at,
            $overtime->ended_at,
            $entry->meal_break_start_at,
            $entry->meal_break_end_at,
        ));
    }

    /**
     * Seconds shared by two time spans, or zero when they do not touch.
     */
    private static function overlapSeconds(
        CarbonInterface $aStart,
        CarbonInterface $aEnd,
        CarbonInterface $bStart,
        CarbonInterface $bEnd,
    ): int {
        $start = $aStart->greaterThan($bStart) ? $aStart : $bStart;
        $end = $aEnd->lessThan($bEnd) ? $aEnd : $bEnd;

        return $start->lessThan($end) ? (int) round($start->diffInSeconds($end)) : 0;
    }

    /**
     * "9h 12m", dropping a unit that is zero. "0m" when there is nothing.
     */
    public static function duration(int $seconds): string
    {
        $parts = Collection::make([
            ['value' => intdiv($seconds, 3600), 'unit' => 'h'],
            ['value' => intdiv($seconds % 3600, 60), 'unit' => 'm'],
        ])
            ->filter(fn (array $part): bool => $part['value'] > 0)
            ->map(fn (array $part): string => $part['value'].$part['unit']);

        return $parts->isEmpty() ? '0m' : $parts->implode(' ');
    }
}
