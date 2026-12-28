<?php

namespace App\Support;

use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * A full timesheet for one employee over a pay period.
 *
 * Everything here is derived from the punches already on record, judged
 * against the shift in force on each work date. A day with no assignment
 * still reads "Unscheduled" and reports no scheduled duration -- that was
 * once true of every day here, and is now a fact about that day rather than
 * about the system.
 *
 * Geolocation is not captured at all, so no geo figure is produced rather
 * than a fabricated one.
 */
class Timesheet
{
    /**
     * Punch wording. The meal break is named as one now that a shift can hold
     * paid rest breaks beside it.
     */
    private const PUNCH_LABELS = [
        'clock_in_at' => 'Punched In',
        'meal_break_start_at' => 'Meal Break',
        'meal_break_end_at' => 'Meal Break Ended',
        'morning_break_start_at' => 'Morning Break',
        'morning_break_end_at' => 'Morning Break Ended',
        'afternoon_break_start_at' => 'Afternoon Break',
        'afternoon_break_end_at' => 'Afternoon Break Ended',
        'clock_out_at' => 'Punched Out',
    ];

    /**
     * @return array<string, mixed>
     */
    public static function forUser(User $user, Carbon $from, Carbon $to): array
    {
        $shifts = TimeEntry::query()
            ->where('user_id', $user->id)
            ->whereDate('work_date', '>=', $from)
            ->whereDate('work_date', '<=', $to)
            ->orderBy('work_date')
            ->orderBy('clock_in_at')
            ->get();

        // One pass for the whole period: the schedule depends on the work
        // date, so a lookup per shift would be a query per shift.
        $variance = ShiftSchedule::varianceFor($shifts);
        $overtime = ShiftOvertime::forEntries($shifts);

        $weeks = self::weeks($shifts, $variance, $overtime);

        // Scheduled time is the shift's own span, counted only on the days
        // that had one. Zero across a period nobody was rostered for is the
        // honest figure; zero beside a named shift would not be.
        $scheduledSeconds = $shifts->sum(
            fn (TimeEntry $e): int => isset($variance[$e->id])
                ? $variance[$e->id]->shift->spanMinutes($e->work_date->toDateString()) * 60
                : 0,
        );

        $workedSeconds = (int) $shifts->sum(fn (TimeEntry $e): int => $e->shiftSeconds() ?? 0);
        $breakSeconds = (int) $shifts->sum(fn (TimeEntry $e): int => $e->breakSeconds());
        $netSeconds = (int) $shifts->sum(fn (TimeEntry $e): int => $e->workedSeconds() ?? 0);

        $itemized = self::itemized($shifts, $variance, $overtime);

        $user->loadMissing('employee.pds');
        $user->employee?->setRelation('user', $user);

        return [
            'employee' => [
                'name' => $user->employee?->displayName() ?? Str::upper($user->name),
                'number' => $user->employee?->employee_number,
            ],
            'period' => [
                'label' => self::periodLabel($from, $to),
                // +1 because the range includes both end dates.
                'days' => (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1,
                'week_number' => (int) $from->isoWeek(),
            ],
            'overview' => [
                'worked' => self::duration($workedSeconds),
                'break' => self::duration($breakSeconds),
                'rest_break' => self::duration((int) $shifts->sum(fn (TimeEntry $e): int => $e->restBreakSeconds())),
                'scheduled' => self::duration((int) $scheduledSeconds),
                'net' => self::duration($netSeconds),
                'net_hours' => self::decimalHours($netSeconds),
                'punch_integrity' => self::percent(
                    $shifts->map(fn (TimeEntry $e): int => $e->punchIntegrity())
                ),
            ],
            'weeks' => $weeks,
            'grand_total' => self::duration($netSeconds),
            'grand_total_hours' => self::decimalHours($netSeconds),
            'itemized' => $itemized,
            'itemized_totals' => [
                'label' => 'Regular Hours · '.count($itemized).' '.(count($itemized) === 1 ? 'shift' : 'shifts'),
                'break' => self::duration((int) collect($itemized)->sum('break_seconds')),
                'duration' => self::duration((int) collect($itemized)->sum('seconds')),
                'hours' => self::decimalHours((int) collect($itemized)->sum('seconds'), 2),
            ],
            'devices' => self::devices($shifts),
            'stats' => self::stats($shifts, $workedSeconds, $breakSeconds),
        ];
    }

    /**
     * Shifts grouped into calendar weeks, each with its own net total.
     *
     * The template runs its weekly subtotal between the last shift of one week
     * and the first of the next, so weeks are cut on the week boundary rather
     * than every seven shifts.
     *
     * @param  Collection<int, TimeEntry>  $shifts
     * @param  array<int, ShiftVariance>  $variance
     * @param  array<int, array<string, mixed>>  $overtime
     * @return list<array<string, mixed>>
     */
    private static function weeks(Collection $shifts, array $variance, array $overtime): array
    {
        return $shifts
            ->groupBy(fn (TimeEntry $e): string => $e->work_date->copy()->startOfWeek()->toDateString())
            ->map(function (Collection $weekShifts) use ($variance, $overtime): array {
                $net = (int) $weekShifts->sum(fn (TimeEntry $e): int => $e->workedSeconds() ?? 0);

                return [
                    'shifts' => $weekShifts
                        ->map(fn (TimeEntry $e): array => self::shift($e, $variance[$e->id] ?? null, $overtime[$e->id] ?? null))
                        ->values()
                        ->all(),
                    'total' => self::duration($net),
                    'total_hours' => self::decimalHours($net),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * One shift, and what it cost against the schedule it was meant to keep.
     *
     * @param  array<string, mixed>|null  $overtime
     * @return array<string, mixed>
     */
    private static function shift(TimeEntry $entry, ?ShiftVariance $variance, ?array $overtime): array
    {
        $shiftSeconds = $entry->shiftSeconds() ?? 0;
        $netSeconds = $entry->workedSeconds() ?? 0;
        $workDate = $entry->work_date->toDateString();

        return [
            'heading' => $entry->work_date->format('D M-d-Y').' - '.(
                $variance === null
                    ? 'Unscheduled Shift'
                    : $variance->shift->name.' ('.$variance->shift->window().')'
            ),
            // The three figures as a phrase, the same wording the attendance
            // screen's badges and the period report use.
            'against_schedule' => $variance?->summary() ?? 'Unscheduled',
            'against_schedule_marks' => $variance?->marks() ?? [],
            // Set when the shift's punches fall inside overtime the employee
            // filed; null when it is not overtime.
            'overtime' => $overtime,
            'punches' => self::punches($entry),
            'shift' => self::duration($shiftSeconds),
            'break' => self::duration($entry->breakSeconds()),
            'rest_break' => $entry->restBreakCount() > 0 ? self::duration($entry->restBreakSeconds()) : '—',
            'scheduled' => self::duration(
                $variance === null ? 0 : $variance->shift->spanMinutes($workDate) * 60
            ),
            'net' => self::duration($netSeconds),
            'net_hours' => self::decimalHours($netSeconds),
            'punch_integrity' => self::percent(collect([$entry->punchIntegrity()])),
            'device_in' => self::deviceLine($entry->clock_in_device, $entry->clock_in_ip),
            'device_out' => self::deviceLine($entry->clock_out_device, $entry->clock_out_ip),
        ];
    }

    /**
     * "Chrome on Windows · 203.0.113.9", or null when nothing was recorded.
     *
     * Punches taken before device capture existed have no device, and are left
     * blank rather than labelled "Unknown" -- the data was never collected, as
     * opposed to collected and unrecognised.
     */
    private static function deviceLine(?string $label, ?string $ip): ?string
    {
        if ($label === null && $ip === null) {
            return null;
        }

        return collect([$label, $ip])->filter()->implode(' · ');
    }

    /**
     * Punch-in devices tallied by class, commonest first.
     *
     * Counts shifts, not people: the useful question is what proportion of
     * punches came from a phone rather than a workstation.
     *
     * @param  Collection<int, TimeEntry>  $shifts
     * @return list<array{type: string, count: int, share: string}>
     */
    private static function devices(Collection $shifts): array
    {
        $recorded = $shifts->filter(fn (TimeEntry $e): bool => $e->clock_in_device_type !== null);

        if ($recorded->isEmpty()) {
            return [];
        }

        return $recorded
            ->countBy('clock_in_device_type')
            ->sortDesc()
            ->map(fn (int $count, string $type): array => [
                'type' => $type,
                'count' => $count,
                'share' => number_format($count / $recorded->count() * 100, 1).'%',
            ])
            ->values()
            ->all();
    }

    /**
     * Each punch on its own line, stamped with the date it happened.
     *
     * The date is repeated per punch rather than assumed from the shift: a
     * night shift punches out -- and may take its break -- on the next date.
     *
     * @return list<array{at: string, label: string}>
     */
    private static function punches(TimeEntry $entry): array
    {
        return collect(self::PUNCH_LABELS)
            ->filter(fn (string $label, string $field): bool => $entry->{$field} !== null)
            // Rest breaks may fall either side of the meal break.
            ->sortBy(fn (string $label, string $field): int => $entry->{$field}->getTimestamp())
            ->map(fn (string $label, string $field): array => [
                'at' => $entry->{$field}->format('D M-d-y h:i:sA'),
                'label' => $label,
            ])
            ->values()
            ->all();
    }

    /**
     * One line per shift, in the shape the Recent Attendance table reads in.
     *
     * This used to be one line per unbroken worked stretch, which repeated the
     * date on every day that had a break and left a "Type" column reading
     * "Regular Hours" all the way down. Anyone reconciling this report against
     * the attendance screen counts days, not stretches, so a day keeps one line
     * and the break is docked in a column of its own -- the net figure then
     * still adds up to the grand total.
     *
     * @param  Collection<int, TimeEntry>  $shifts
     * @param  array<int, ShiftVariance>  $variance
     * @param  array<int, array<string, mixed>>  $overtime
     * @return list<array<string, mixed>>
     */
    private static function itemized(Collection $shifts, array $variance, array $overtime): array
    {
        return $shifts
            ->map(function (TimeEntry $e) use ($variance, $overtime): array {
                $isOpen = $e->clock_in_at === null || $e->clock_out_at === null;
                $seconds = $isOpen ? 0 : ($e->workedSeconds() ?? 0);
                $breakSeconds = $e->breakSeconds();

                return [
                    'date' => $e->work_date->format('D M-d-y'),
                    'in' => $e->clock_in_at?->format('g:i A') ?? '—',
                    'out' => self::punchOut($e),
                    'break' => $breakSeconds > 0 ? self::duration($breakSeconds) : '—',
                    'break_seconds' => $breakSeconds,
                    'seconds' => $seconds,
                    // An open shift is shown rather than dropped -- a day the
                    // employee was present but never punched out of is exactly
                    // what the reader is looking for -- but it contributes no
                    // hours, so it carries dashes instead of a false zero.
                    'duration' => $isOpen ? '—' : self::duration($seconds),
                    'hours' => $isOpen ? '—' : self::decimalHours($seconds, 2),
                    // Said out loud on every row: a reader scanning this table
                    // for the night someone came in late should not have to
                    // cross-reference the shift blocks above it.
                    'against_schedule' => ($variance[$e->id] ?? null)?->summary() ?? 'Unscheduled',
                    'against_schedule_marks' => ($variance[$e->id] ?? null)?->marks() ?? [],
                    'overtime' => $overtime[$e->id] ?? null,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * The punch-out time, tagged with its date when the shift crossed midnight.
     *
     * "6:00 AM (Jul-15)" on a night shift: without the date the row reads as
     * eight hours worked backwards.
     */
    private static function punchOut(TimeEntry $entry): string
    {
        if ($entry->clock_out_at === null) {
            return '—';
        }

        return $entry->clock_out_at->format('g:i A')
            .($entry->endDate() !== null ? ' ('.$entry->clock_out_at->format('M-d').')' : '');
    }

    /**
     * @param  Collection<int, TimeEntry>  $shifts
     * @return array<string, array<string, int|string>>
     */
    private static function stats(Collection $shifts, int $workedSeconds, int $breakSeconds): array
    {
        $withBreak = $shifts->filter(fn (TimeEntry $e): bool => $e->meal_break_start_at !== null);

        return [
            'duration' => [
                'Total Duration Docked' => self::duration($breakSeconds),
                'Total Duration Awarded' => self::duration($workedSeconds),
                'Total Duration Scheduled' => self::duration(0),
                // With nothing scheduled, every worked second is over schedule.
                'Total Duration Over Scheduled Time' => self::duration($workedSeconds),
            ],
            'break' => [
                'Break Count' => $withBreak->count(),
                'Paid Rest Break Count' => (int) $shifts->sum(fn (TimeEntry $e): int => $e->restBreakCount()),
                // Needs a roster to know a break was due, so it cannot be
                // anything but zero here.
                'Missed Break Count' => 0,
                'Unscheduled Break Count' => $withBreak->count(),
                // Started and never closed -- the punch equivalent of a shift
                // left open.
                'Orphaned Break Count' => $withBreak
                    ->filter(fn (TimeEntry $e): bool => $e->meal_break_end_at === null)
                    ->count(),
            ],
            'scheduling' => [
                'Scheduled Shifts Count' => 0,
                'Scheduled Time-Off Count' => 0,
                'Unscheduled Shifts Count' => $shifts->count(),
                'Missed Shifts Count' => 0,
            ],
        ];
    }

    /**
     * "8h 2m 1s", dropping any unit that is zero -- so 8h 0m 3s reads "8h 3s".
     * A wholly empty duration is "0m" rather than an empty string.
     */
    private static function duration(int $seconds): string
    {
        $parts = collect([
            ['value' => intdiv($seconds, 3600), 'unit' => 'h'],
            ['value' => intdiv($seconds % 3600, 60), 'unit' => 'm'],
            ['value' => $seconds % 60, 'unit' => 's'],
        ])
            ->filter(fn (array $part): bool => $part['value'] > 0)
            ->map(fn (array $part): string => $part['value'].$part['unit']);

        return $parts->isEmpty() ? '0m' : $parts->implode(' ');
    }

    /**
     * Hours as a decimal, e.g. 8.034 for 8h 2m 1s.
     */
    private static function decimalHours(int $seconds, int $precision = 3): string
    {
        return number_format($seconds / 3600, $precision).'hrs';
    }

    /**
     * Mean of the given scores as a percentage, e.g. "97.22%".
     *
     * @param  Collection<int, int>  $scores
     */
    private static function percent(Collection $scores): string
    {
        if ($scores->isEmpty()) {
            return '—';
        }

        return rtrim(rtrim(number_format($scores->avg(), 2), '0'), '.').'%';
    }

    /**
     * "July 12th to July 25th 2026".
     */
    private static function periodLabel(Carbon $from, Carbon $to): string
    {
        return $from->format('F jS').' to '.$to->format('F jS Y');
    }
}
