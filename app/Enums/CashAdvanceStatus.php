<?php

namespace App\Enums;

enum CashAdvanceStatus: string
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
     * Whether the request is still waiting on a decision.
     */
    public function isOpen(): bool
    {
        return $this === self::Pending;
    }
}
