<?php

namespace App\Enums;

enum AttendanceRequestStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Declined = 'declined';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Approved => 'Approved',
            self::Declined => 'Declined',
        };
    }

    /**
     * Whether the request still needs an admin to act on it.
     */
    public function isOpen(): bool
    {
        return $this === self::Pending;
    }
}
