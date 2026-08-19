<?php

namespace App\Enums;

/**
 * What the record is about. Kept broad on purpose: the detail lives in the
 * description and the attached notice, and a list long enough to name every
 * offense is a list nobody picks from correctly.
 */
enum DisciplinaryOffense: string
{
    case Attendance = 'attendance';
    case Conduct = 'conduct';
    case Performance = 'performance';
    case PolicyViolation = 'policy_violation';
    case Insubordination = 'insubordination';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Attendance => 'Attendance & Punctuality',
            self::Conduct => 'Conduct & Behaviour',
            self::Performance => 'Performance',
            self::PolicyViolation => 'Policy Violation',
            self::Insubordination => 'Insubordination',
            self::Other => 'Other',
        };
    }
}
