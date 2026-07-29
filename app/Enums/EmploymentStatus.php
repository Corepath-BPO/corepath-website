<?php

namespace App\Enums;

enum EmploymentStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Resigned = 'resigned';
    case Terminated = 'terminated';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Inactive => 'Inactive',
            self::Resigned => 'Resigned',
            self::Terminated => 'Terminated',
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
