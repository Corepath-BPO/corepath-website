<?php

namespace App\Mail;

use App\Models\JobApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class NewJobApplicationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public JobApplication $application) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [$this->application->email],
            subject: "New application from {$this->application->full_name}",
        );
    }

    public function content(): Content
    {
        // Summarised rather than itemised: the email exists to say something
        // arrived and is worth opening; the admin page is where the references
        // and documents are actually reviewed.
        $documents = $this->application->documents()->count();

        return new Content(
            markdown: 'mail.job-applications.new',
            with: [
                'attachmentSummary' => $documents === 0
                    ? 'Resume'
                    : 'Resume + '.$documents.' supporting '.Str::plural('document', $documents),
                'referenceCount' => $this->application->references()->count(),
            ],
        );
    }
}
