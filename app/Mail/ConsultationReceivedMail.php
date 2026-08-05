<?php

namespace App\Mail;

use App\Models\Consultation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/**
 * Acknowledges a consultation request to the client who made it.
 *
 * The confirmation on screen disappears when they close the tab, which left
 * them with nothing to show they had reached us. Queued, so a slow mail API
 * never holds up the form submission, and so a mail outage cannot fail a
 * request that has already been stored.
 */
class ConsultationReceivedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Consultation $consultation) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            // Replies belong in the mailbox the team actually reads, not in
            // the no-reply address this is sent from.
            replyTo: [config('mail.contacts.general')],
            subject: 'We received your consultation request',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.consultations.received',
            with: [
                'firstName' => Str::before($this->consultation->name, ' '),
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
