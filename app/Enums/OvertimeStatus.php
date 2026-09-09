<?php

namespace App\Enums;

enum OvertimeStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Approved => 'Approved',
            // Matches the wording staff already see on leave.
            self::Rejected => 'Disapproved',
        };
    }

    /**
     * Whether the request is still waiting on a decision.
     */
    public function isOpen(): bool
    {
        return $this === self::Pending;
    }
}
