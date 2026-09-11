<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\TimeEntry;
use App\Models\WorkShift;
use Illuminate\Support\Collection;

/**
 * Which schedule was in force when a punch was made.
 *
 * Resolved per work date, never from whatever the employee is on today: the
 * clocks change, a 9 PM shift becomes a 10 PM one, and re-judging October
 * against November's schedule would rewrite lateness that was already
 * reported. The assignment rows carry the dates; this reads them.
 */
class ShiftSchedule
{
    /**
     * The shift in force for each punched day, keyed "userId|Y-m-d".
     *
     * Resolved in one pass rather than per row: the attendance list is fifty
     * rows deep and a lookup each would be fifty round trips.
     *
     * @param  Collection<int, TimeEntry>  $entries
     * @return array<string, WorkShift>
     */
    public static function forEntries(Collection $entries): array
    {
        if ($entries->isEmpty()) {
            return [];
        }

        $employees = Employee::query()
            ->whereIn('user_id', $entries->pluck('user_id')->unique()->all())
            ->with('shiftAssignments.workShift')
            ->get()
            ->keyBy('user_id');

        $shifts = [];

        foreach ($entries as $entry) {
            $date = $entry->work_date?->toDateString();

            if ($date === null) {
                continue;
            }

            $key = $entry->user_id.'|'.$date;

            if (array_key_exists($key, $shifts)) {
                continue;
            }

            $shift = $employees->get($entry->user_id)?->shiftOn($date);

            if ($shift !== null) {
                $shifts[$key] = $shift;
            }
        }

        return $shifts;
    }

    /**
     * The ids of the punches that are the scheduled shift for their day.
     *
     * A day can hold several shifts -- somebody called back in for overtime
     * has two rows and is still one scheduled start. Measuring lateness on
     * both would report the same person late twice for one late arrival, so
     * only the day's first punch-in is judged. The rest are extra shifts, and
     * a schedule has nothing to say about them.
     *
     * The whole day is read from the database rather than from the rows in
     * view: a page of a paginated list can hold a day's second punch without
     * its first, which would then be judged as if it were the start of the
     * shift.
     *
     * @param  Collection<int, TimeEntry>  $entries
     * @return array<int, bool> keyed by time entry id
     */
    public static function scheduledEntryIds(Collection $entries): array
    {
        if ($entries->isEmpty()) {
            return [];
        }

        $dates = $entries
            ->map(fn (TimeEntry $entry): ?string => $entry->work_date?->toDateString())
            ->filter()
            ->unique()
            ->all();

        if ($dates === []) {
            return [];
        }

        $first = TimeEntry::query()
            ->whereIn('user_id', $entries->pluck('user_id')->unique()->all())
            ->whereIn('work_date', $dates)
            ->whereNotNull('clock_in_at')
            ->get(['id', 'user_id', 'work_date', 'clock_in_at'])
            ->groupBy(fn (TimeEntry $entry): string => $entry->user_id.'|'.$entry->work_date->toDateString())
            ->map(fn (Collection $rows): int => (int) $rows->sortBy('clock_in_at')->first()->id);

        $scheduled = [];

        foreach ($first as $id) {
            $scheduled[$id] = true;
        }

        return $scheduled;
    }

    /**
     * The variance for each punch in the set, keyed by time entry id.
     *
     * Absent for a day with no schedule, and for the extra shifts on a day
     * that already has one.
     *
     * @param  Collection<int, TimeEntry>  $entries
     * @return array<int, ShiftVariance>
     */
    public static function varianceFor(Collection $entries): array
    {
        $shifts = self::forEntries($entries);
        $scheduled = self::scheduledEntryIds($entries);
        $variances = [];

        foreach ($entries as $entry) {
            if (! isset($scheduled[$entry->id])) {
                continue;
            }

            $shift = $shifts[$entry->user_id.'|'.$entry->work_date?->toDateString()] ?? null;
            $variance = ShiftVariance::for($entry, $shift);

            if ($variance !== null) {
                $variances[$entry->id] = $variance;
            }
        }

        return $variances;
    }
}
