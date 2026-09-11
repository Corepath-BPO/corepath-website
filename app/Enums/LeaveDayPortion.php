<?php

namespace App\Enums;

/**
 * How much of a single working day a leave covers.
 *
 * Only meaningful on a one-date leave: a half day is anchored to the morning
 * or the afternoon of a particular date, and a range has no single day to
 * halve. `StoreLeaveRequest` enforces that, so anything reading a half-day
 * portion can assume start and end dates are the same.
 */
enum LeaveDayPortion: string
{
    case WholeDay = 'whole_day';
    case Morning = 'morning';
    case Afternoon = 'afternoon';

    public function label(): string
    {
        return match ($this) {
            self::WholeDay => 'Whole Day',
            self::Morning => 'Half Day — Morning',
            self::Afternoon => 'Half Day — Afternoon',
        };
    }

    /**
     * What one day of leave is worth under this portion.
     */
    public function dayValue(): float
    {
        return $this === self::WholeDay ? 1.0 : 0.5;
    }

    public function isHalfDay(): bool
    {
        return $this !== self::WholeDay;
    }
}
