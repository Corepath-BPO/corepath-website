<?php

namespace App\Enums;

/**
 * The events worth recording against a consultation. Stored as keys rather
 * than rendered sentences so existing history still reads correctly when the
 * wording changes.
 *
 * Named for the event rather than the model it is recorded on, so the enum and
 * the ConsultationActivity model it is cast on can be imported side by side.
 */
enum ConsultationEvent: string
{
    case Submitted = 'submitted';
    case StatusChanged = 'status_changed';
    case Assigned = 'assigned';
    case FollowUpScheduled = 'follow_up_scheduled';
    case NoteAdded = 'note_added';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Consultation requested',
            self::StatusChanged => 'Status changed',
            self::Assigned => 'Owner changed',
            self::FollowUpScheduled => 'Follow-up scheduled',
            self::NoteAdded => 'Note added',
        };
    }
}
