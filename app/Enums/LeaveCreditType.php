<?php

namespace App\Enums;

/**
 * What moved an employee's leave credits.
 *
 * Ordered as a life story: where the balance started, what it earns, what an
 * admin does to it by hand, and what spends it.
 */
enum LeaveCreditType: string
{
    case Opening = 'opening';
    case Accrual = 'accrual';
    case Grant = 'grant';
    case Deduction = 'deduction';
    case Correction = 'correction';
    case LeaveTaken = 'leave_taken';
    case Monetization = 'monetization';

    public function label(): string
    {
        return match ($this) {
            self::Opening => 'Opening Balance',
            self::Accrual => 'Monthly Accrual',
            self::Grant => 'Manual Credit',
            self::Deduction => 'Manual Deduction',
            self::Correction => 'Balance Correction',
            self::LeaveTaken => 'Leave Taken',
            self::Monetization => 'Cash-Out',
        };
    }

    /**
     * Whether HR posts this by hand, as opposed to the system posting it.
     *
     * Only these three are offered in the adjustment dialog: an accrual or a
     * leave deduction typed in manually would double-count against the row the
     * system already wrote.
     */
    public function isManual(): bool
    {
        return in_array($this, [self::Grant, self::Deduction, self::Correction], true);
    }
}
