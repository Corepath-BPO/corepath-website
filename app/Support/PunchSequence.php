<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;

class PunchSequence
{
    /**
     * Turn a shift's wall-clock times into timestamps, rolling past midnight.
     *
     * The forms collect H:i with no date, which cannot express a punch-out on
     * the following morning. Pinning every punch to the shift's work_date put
     * a 10 PM -> 6 AM shift's punch-out fifteen hours before its punch-in and
     * zeroed the hours.
     *
     * Punches only ever move forward within a shift, so a time earlier than
     * the one before it belongs to the next day. Each punch is therefore
     * placed relative to its predecessor rather than to the date alone.
     *
     * A punch given its own date (the admin editor sends one per punch) is
     * placed exactly on it and never rolled: the person typing the date has
     * already said which day it belongs to.
     *
     * @param  array<int, string|null>  $times  in, break start, break end, out
     * @param  array<int, string|null>  $dates  Y-m-d per punch, matching $times
     * @return array<int, Carbon|null>
     */
    public static function build(DateTimeInterface $workDate, array $times, array $dates = []): array
    {
        $date = Carbon::instance($workDate)->toDateString();
        $previous = null;

        return array_map(function (?string $time, ?string $punchDate) use ($date, &$previous): ?Carbon {
            if ($time === null || $time === '') {
                return null;
            }

            if ($punchDate !== null && $punchDate !== '') {
                return $previous = Carbon::parse($punchDate.' '.$time);
            }

            $at = Carbon::parse($date.' '.$time);

            // Only ever a single day's roll: a punch cannot be more than 24
            // hours after the one before it and still belong to the shift.
            if ($previous !== null && $at->lessThan($previous)) {
                $at = $at->addDay();
            }

            return $previous = $at;
        }, $times, array_pad(array_values($dates), count($times), null));
    }
}
