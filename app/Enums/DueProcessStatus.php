<?php

namespace App\Enums;

/**
 * Who a case is waiting on, worked out from the record's dates. Every status
 * but Closed is an open case.
 */
enum DueProcessStatus: string
{
    case AwaitingExplanation = 'awaiting_explanation';
    case Overdue = 'overdue';
    case ForDecision = 'for_decision';
    case AwaitingAcknowledgment = 'awaiting_acknowledgment';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingExplanation => 'Awaiting explanation',
            self::Overdue => 'Explanation overdue',
            self::ForDecision => 'For decision',
            self::AwaitingAcknowledgment => 'Awaiting acknowledgment',
            self::Closed => 'Closed',
        };
    }

    public function isOpen(): bool
    {
        return $this !== self::Closed;
    }
}
