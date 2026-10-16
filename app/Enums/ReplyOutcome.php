<?php

namespace App\Enums;

/**
 * What HR concluded after reading the employee's written explanation.
 *
 * Escalation is not an outcome here: a heavier sanction is its own record,
 * filed and answered in its own right.
 */
enum ReplyOutcome: string
{
    case Accepted = 'accepted';
    case Upheld = 'upheld';

    public function label(): string
    {
        return match ($this) {
            self::Accepted => 'Explanation accepted',
            self::Upheld => 'Sanction stands',
        };
    }
}
