<?php

namespace App\Enums;

enum EmploymentStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Resigned = 'resigned';
    case Terminated = 'terminated';
    case EndOfContract = 'end_of_contract';

    /**
     * Termination is two different endings and the label has to say which.
     *
     * Dismissal for just cause and a contract simply running out carry
     * different consequences for the employee, so "Terminated" alone would
     * read as the first for both. The stored value of a just-cause dismissal
     * stays 'terminated': the wording changed, the records did not.
     */
    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Inactive => 'Inactive',
            self::Resigned => 'Resigned',
            self::Terminated => 'Terminated - Just Cause',
            self::EndOfContract => 'Terminated - End of Contract',
        };
    }

    /**
     * Whether this status means the employee has left.
     *
     * Inactive is included: it is the status this system used for departures
     * before Resigned existed, so excluding it would drop that history.
     */
    public function hasLeft(): bool
    {
        return $this !== self::Active;
    }
}
