<?php

namespace App\Mail;

use App\Models\Consultation;
use App\Support\RoleScorecard;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/**
 * Delivers the role scorecard to the client who asked for it.
 *
 * While no scorecard file has been published, the email says a copy is on its
 * way from the team rather than linking to a download that does not exist --
 * the lead is still recorded, and somebody still follows it up.
 */
class RoleScorecardMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Consultation $consultation) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [config('mail.contacts.general')],
            subject: 'Your Offshore Role Scorecard',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.consultations.role-scorecard',
            with: [
                'firstName' => Str::before($this->consultation->name, ' '),
                'downloadUrl' => RoleScorecard::url(),
            ],
        );
    }
}
