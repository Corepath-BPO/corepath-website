<?php

namespace App\Enums;

use App\Mail\ConsultationReceivedMail;
use Illuminate\Mail\Mailable;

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
    case AcknowledgementSent = 'acknowledgement_sent';
    case StatusChanged = 'status_changed';
    case Assigned = 'assigned';
    case FollowUpScheduled = 'follow_up_scheduled';
    case NoteAdded = 'note_added';
    case CallBooked = 'call_booked';
    case CallRescheduled = 'call_rescheduled';
    case CallCancelled = 'call_cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Consultation requested',
            self::AcknowledgementSent => 'Confirmation emailed to client',
            self::StatusChanged => 'Status changed',
            self::Assigned => 'Owner changed',
            self::FollowUpScheduled => 'Follow-up scheduled',
            self::NoteAdded => 'Note added',
            self::CallBooked => 'Call booked',
            self::CallRescheduled => 'Call rescheduled',
            self::CallCancelled => 'Call cancelled',
        };
    }

    /**
     * The mailable this entry can be previewed as, if it sent one.
     *
     * Only the submission receipt qualifies, and that is the whole list by
     * design: a lead's status is internal and never emails the client.
     *
     * @return class-string<Mailable>|null
     */
    public function previewableMail(): ?string
    {
        return match ($this) {
            self::AcknowledgementSent => ConsultationReceivedMail::class,
            default => null,
        };
    }
}
