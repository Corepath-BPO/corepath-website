<?php

namespace App\Mail;

use App\Models\JobApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/**
 * Acknowledges a submitted application to the applicant. Queued so a slow
 * mail API never holds up the applicant's own form submission.
 */
class ApplicationReceivedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public JobApplication $application) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            // Sent from the no-reply mailbox, so replies are steered to the
            // mailbox HR actually reads.
            replyTo: [config('mail.contacts.recruitment')],
            subject: "We received your application — {$this->application->jobPosting->title}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.job-applications.received',
            with: [
                'firstName' => Str::before($this->application->full_name, ' '),
                'positionTitle' => $this->application->jobPosting->title,
                'reference' => $this->application->reference(),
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
