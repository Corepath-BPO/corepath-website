<?php

namespace App\Enums;

/**
 * How far along due process a record is. Worked out from the record's dates,
 * never stored, so it cannot fall behind what actually happened.
 */
enum DueProcessStage: string
{
    case NoticeIssued = 'notice_issued';
    case ExplanationReceived = 'explanation_received';
    case DecisionIssued = 'decision_issued';

    public function label(): string
    {
        return match ($this) {
            self::NoticeIssued => 'Notice issued',
            self::ExplanationReceived => 'Explanation received',
            self::DecisionIssued => 'Decision issued',
        };
    }
}
