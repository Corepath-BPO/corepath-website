<?php

namespace App\Support;

use App\Models\TimeEntry;
use Illuminate\Support\Collection;

/**
 * The punch detail behind an employee's attendance summary.
 *
 * A row is a worked segment, not a shift: a shift with a meal break produces
 * two, one ending at the break and one ending at the punch-out. The punch-out
 * type is what ended the segment, which is the only thing distinguishing them.
 * Segmenting this way is what makes the durations add up to net hours -- break
 * time is never inside a row.
 */
class PunchSummary
{
    /**
     * @param  Collection<int, TimeEntry>  $entries
     * @return array{rows: list<array<string, mixed>>, totals: array{seconds: int, duration: string, hours: string}}
     */
    public static function forEntries(Collection $entries): array
    {
        $rows = $entries
            ->sortBy([['work_date', 'asc'], ['clock_in_at', 'asc']])
            ->flatMap(fn (TimeEntry $entry): array => self::segments($entry))
            ->values();

        $seconds = (int) $rows->sum('seconds');

        return [
            'rows' => $rows->all(),
            'totals' => [
                // Kept alongside the formatted pair so a caller summarising
                // the same punches reports the same figure rather than a
                // second one worked out its own way.
                'seconds' => $seconds,
                'duration' => self::clock($seconds),
                'hours' => self::hours($seconds),
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function segments(TimeEntry $entry): array
    {
        if ($entry->clock_in_at === null) {
            return [];
        }

        $tookBreak = $entry->meal_break_start_at !== null && $entry->meal_break_end_at !== null;

        // Each entry is [start, end, what ended it]. A still-open segment is
        // omitted: there is no settled duration to report for time that is
        // still running.
        $segments = $tookBreak
            ? array_filter([
                [$entry->clock_in_at, $entry->meal_break_start_at, 'Meal Break'],
                $entry->clock_out_at !== null
                    ? [$entry->meal_break_end_at, $entry->clock_out_at, 'Punched Out']
                    : null,
            ])
            : array_filter([
                $entry->clock_out_at !== null
                    ? [$entry->clock_in_at, $entry->clock_out_at, 'Punched Out']
                    : null,
            ]);

        return collect($segments)
            // Keys survive array_filter above, so they are reset before the
            // index is used to tell the opening segment from the rest.
            ->values()
            ->map(function (array $segment, int $index) use ($entry): array {
                $seconds = (int) round($segment[0]->diffInSeconds($segment[1]));

                return [
                    // Which shift this segment came from, and whether it is
                    // the one that opened it: a shift is judged against its
                    // schedule once, at the punch-in, and the segment after
                    // the meal break is the same shift continuing.
                    'entry_id' => $entry->id,
                    'starts_shift' => $index === 0,
                    'punch_in' => $segment[0]->format('Y-m-d h:iA'),
                    'punch_out' => $segment[1]->format('Y-m-d h:iA'),
                    'type' => $segment[2],
                    'seconds' => $seconds,
                    'duration' => self::clock($seconds),
                    'hours' => self::hours($seconds),
                    'clock' => self::punchClock($entry),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * What the shift was clocked on.
     *
     * Read off the punch-in, the device that started the segment. Punches
     * recorded before device capture existed have none and say so, rather than
     * being labelled with a guess.
     */
    private static function punchClock(TimeEntry $entry): string
    {
        $parts = collect([$entry->clock_in_device_type, $entry->clock_in_device])
            ->filter()
            ->implode(' - ');

        return $parts !== '' ? $parts : 'Not recorded';
    }

    /**
     * "8:04:26" -- hours unpadded, minutes and seconds padded.
     */
    private static function clock(int $seconds): string
    {
        return sprintf(
            '%d:%02d:%02d',
            intdiv($seconds, 3600),
            intdiv($seconds % 3600, 60),
            $seconds % 60,
        );
    }

    /**
     * Decimal hours to four places with trailing zeros trimmed: 8.0739, and
     * 2.44 rather than 2.4400.
     */
    private static function hours(int $seconds): string
    {
        return rtrim(rtrim(number_format($seconds / 3600, 4, '.', ''), '0'), '.');
    }
}
