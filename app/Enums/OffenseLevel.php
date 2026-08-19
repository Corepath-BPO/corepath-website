<?php

namespace App\Enums;

/**
 * Which time this is. Recorded rather than counted from the records already
 * filed: offenses of different kinds run their own ladders, and an old one may
 * have lapsed, so only the person writing the record knows where it sits.
 */
enum OffenseLevel: string
{
    case First = 'first';
    case Second = 'second';
    case Third = 'third';
    case Final = 'final';

    public function label(): string
    {
        return match ($this) {
            self::First => '1st Offense',
            self::Second => '2nd Offense',
            self::Third => '3rd Offense',
            self::Final => 'Final Offense',
        };
    }
}
