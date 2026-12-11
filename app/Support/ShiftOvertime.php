<?php

namespace App\Support;

use App\Models\OvertimeRequest;
use App\Models\TimeEntry;
use Illuminate\Support\Collection;

/**
 * Which punched shifts are overtime, according to what was filed.
 *
 * Overtime is filed, never inferred: a shift is overtime only where its
 * punches fall inside the window of an overtime request the employee put in,
 * and the mark carries that request's status so a pending or disapproved
 * claim is not mistaken for hours already granted.
 *
 * Matched on the hours themselves rather than on the work date. Overtime
 * punched after midnight is dated a day later than the request that claims
 * it, and a date match would miss exactly those shifts.
 */
final class ShiftOvertime
{
    /**
     * Punched time under this is a punch-out landing a few seconds late, not
     * overtime worked.
     */
    private const MINIMUM_SECONDS = 60;

    /**
     * The overtime mark for each shift that has one, keyed by time entry id.
     *
     * Resolved for the whole page at once: a lookup per row would be a query
     * per row. A shift with no entry here simply is not overtime.
     *
     * @param  Collection<int, TimeEntry>  $entries
     * @return array<int, array{status: string, status_label: string, minutes: int, duration: string, label: string}>
     */
    public static function forEntries(Collection $entries): array
    {
        $punched = $entries->filter(
            fn (TimeEntry $entry): bool => $entry->clock_in_at !== null && $entry->clock_out_at !== null
        );

        if ($punched->isEmpty()) {
            return [];
        }

        $requests = OvertimeRequest::query()
            ->whereIn('user_id', $punched->pluck('user_id')->unique()->all())
            ->where('started_at', '<', $punched->max('clock_out_at'))
            ->where('ended_at', '>', $punched->min('clock_in_at'))
            ->get()
            ->groupBy('user_id');

        $marks = [];

        foreach ($punched as $entry) {
            $mark = self::markFor($entry, $requests->get($entry->user_id) ?? new Collection);

            if ($mark !== null) {
                $marks[$entry->id] = $mark;
            }
        }

        return $marks;
    }

    /**
     * The request this shift covers most of, as the screens show it.
     *
     * @param  Collection<int, OvertimeRequest>  $requests
     * @return array{status: string, status_label: string, minutes: int, duration: string, label: string}|null
     */
    private static function markFor(TimeEntry $entry, Collection $requests): ?array
    {
        $best = null;
        $bestSeconds = 0;

        foreach ($requests as $request) {
            $seconds = OvertimePayload::coveredSeconds($request, $entry);

            if ($seconds >= self::MINIMUM_SECONDS && $seconds > $bestSeconds) {
                $best = $request;
                $bestSeconds = $seconds;
            }
        }

        if ($best === null) {
            return null;
        }

        $duration = OvertimePayload::duration($bestSeconds);

        return [
            'status' => $best->status->value,
            'status_label' => $best->status->label(),
            'minutes' => intdiv($bestSeconds, 60),
            'duration' => $duration,
            // The whole mark as one phrase, for anything printed.
            'label' => "Overtime {$duration} · {$best->status->label()}",
        ];
    }
}
