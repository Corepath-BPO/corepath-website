<?php

namespace App\Support;

use App\Enums\LeaveDayPortion;
use Illuminate\Support\Carbon;

/**
 * How many days of leave a filed application is worth.
 *
 * One place because three screens file leave -- the staff form, HR filing on
 * someone's behalf, and the tests -- and the figure they arrive at is what
 * gets drawn from the balance. Two of them computing it separately is how a
 * half day ends up costing a whole one on the admin queue only.
 */
final class LeaveDuration
{
    /**
     * The dates are inclusive: a leave that starts and ends the same day is
     * one day, not zero. A half-day portion halves that, and only ever
     * applies to a single date -- StoreLeaveRequest rejects the combination
     * before it reaches here, so a range is counted whole regardless.
     */
    public static function days(Carbon $start, Carbon $end, LeaveDayPortion $portion): float
    {
        $wholeDays = (int) $start->diffInDays($end) + 1;

        if ($wholeDays === 1) {
            return $portion->dayValue();
        }

        return (float) $wholeDays;
    }
}
