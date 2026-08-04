<?php

namespace App\Enums;

/**
 * The events worth recording against an application. Stored as keys rather
 * than rendered sentences so existing history still reads correctly when the
 * wording changes.
 */
enum ApplicationActivity: string
{
    case Submitted = 'submitted';
    case StatusChanged = 'status_changed';
    case NoteAdded = 'note_added';
    case ScreeningCompleted = 'screening_completed';
    case ScreeningFailed = 'screening_failed';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Application submitted',
            self::StatusChanged => 'Status changed',
            self::NoteAdded => 'Note added',
            self::ScreeningCompleted => 'AI screening completed',
            self::ScreeningFailed => 'AI screening failed',
        };
    }
}
