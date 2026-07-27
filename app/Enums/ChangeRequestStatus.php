<?php

namespace App\Enums;

enum ChangeRequestStatus: string
{
    case Pending = 'pending';
    case Completed = 'completed';
    case Declined = 'declined';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Completed => 'Applied',
            self::Declined => 'Declined',
        };
    }

    /**
     * Whether the request still needs HR to act on it.
     */
    public function isOpen(): bool
    {
        return $this === self::Pending;
    }
}
