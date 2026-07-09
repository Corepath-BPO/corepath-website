<?php

namespace App\Mail;

use App\Models\JobApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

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
        return new Content(
            view: 'mail.job-applications.new',
            with: [
                'logoUrl' => 'https://corepathbpo.com/logo-transparent.png',
            ],
        );
    }
}
