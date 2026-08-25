<?php

namespace App\Mail;

use App\Enums\MarketingTool;
use App\Models\Consultation;
use App\Models\ToolUsage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/**
 * Sends a visitor the result they asked for a copy of -- their readiness score
 * or their savings estimate -- so they can forward it to whoever else has to
 * agree before anything is signed.
 */
class ToolResultsMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public ToolUsage $usage,
        public Consultation $consultation,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [config('mail.contacts.general')],
            subject: $this->usage->tool === MarketingTool::ReadinessAssessment
                ? 'Your offshore readiness results'
                : 'Your offshore staffing savings estimate',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.tools.results',
            with: [
                'firstName' => Str::before($this->consultation->name, ' '),
                'isReadiness' => $this->usage->tool === MarketingTool::ReadinessAssessment,
            ],
        );
    }
}
