<?php

namespace App\Enums;

/**
 * Which time this is. Recorded rather than counted from the records already
 * filed: offences of different kinds run their own ladders, and an old one may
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
            self::First => '1st Offence',
            self::Second => '2nd Offence',
            self::Third => '3rd Offence',
            self::Final => 'Final Offence',
        };
    }
}
