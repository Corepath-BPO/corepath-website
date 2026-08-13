<?php

namespace App\Enums;

/**
 * What was decided. Ordered as the ladder is actually climbed, so a list
 * rendered in declaration order reads from lightest to heaviest.
 */
enum DisciplinaryAction: string
{
    case VerbalWarning = 'verbal_warning';
    case WrittenWarning = 'written_warning';
    case FinalWarning = 'final_warning';
    case Suspension = 'suspension';
    case Termination = 'termination';

    public function label(): string
    {
        return match ($this) {
            self::VerbalWarning => 'Verbal Warning',
            self::WrittenWarning => 'Written Warning',
            self::FinalWarning => 'Final Warning',
            self::Suspension => 'Suspension',
            self::Termination => 'Termination',
        };
    }

    /**
     * Whether a number of days belongs on this record. Only a suspension is
     * served for a length of time.
     */
    public function isServedInDays(): bool
    {
        return $this === self::Suspension;
    }

    /**
     * How heavily to mark it on screen. A verbal warning and a termination
     * should not look the same in a list.
     */
    public function tone(): string
    {
        return match ($this) {
            self::VerbalWarning, self::WrittenWarning => 'warning',
            self::FinalWarning, self::Suspension, self::Termination => 'severe',
        };
    }
}
