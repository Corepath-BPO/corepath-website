<?php

namespace App\Enums;

use App\Mail\ApplicationReceivedMail;
use App\Mail\ApplicationStatusChangedMail;
use Illuminate\Mail\Mailable;

/**
 * The events worth recording against an application. Stored as keys rather
 * than rendered sentences so existing history still reads correctly when the
 * wording changes.
 */
enum ApplicationActivity: string
{
    case Submitted = 'submitted';
    case AcknowledgementSent = 'acknowledgement_sent';
    case StatusChanged = 'status_changed';
    case NoteAdded = 'note_added';
    case ScreeningCompleted = 'screening_completed';
    case ScreeningFailed = 'screening_failed';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Application submitted',
            self::AcknowledgementSent => 'Confirmation emailed to applicant',
            self::StatusChanged => 'Status changed',
            self::NoteAdded => 'Note added',
            self::ScreeningCompleted => 'AI screening completed',
            self::ScreeningFailed => 'AI screening failed',
        };
    }

    /**
     * The mailable this entry can be previewed as, if it sent one.
     *
     * Held here rather than in the controller so an event that emails the
     * applicant cannot be added without deciding what it looks like.
     *
     * @return class-string<Mailable>|null
     */
    public function previewableMail(): ?string
    {
        return match ($this) {
            self::AcknowledgementSent => ApplicationReceivedMail::class,
            self::StatusChanged => ApplicationStatusChangedMail::class,
            default => null,
        };
    }
}
