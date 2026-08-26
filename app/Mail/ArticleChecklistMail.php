<?php

namespace App\Mail;

use App\Models\Consultation;
use App\Support\ArticleChecklist;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/**
 * Delivers a blog checklist to the reader who asked for it.
 *
 * While the file has not been published, the email says a copy is on its way
 * from the team rather than linking to a download that does not exist -- the
 * same promise RoleScorecardMail makes, and for the same reason: the lead is
 * recorded either way, and somebody still follows it up.
 */
class ArticleChecklistMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Consultation $consultation,
        public string $checklistKey,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [config('mail.contacts.general')],
            subject: 'Your '.($this->checklist()['title'] ?? 'checklist').' from CorePathBPO',
        );
    }

    public function content(): Content
    {
        $checklist = $this->checklist();

        return new Content(
            markdown: 'mail.consultations.article-checklist',
            with: [
                'firstName' => Str::before($this->consultation->name, ' '),
                'title' => $checklist['title'] ?? 'checklist',
                'summary' => $checklist['summary'] ?? '',
                'downloadUrl' => ArticleChecklist::url($this->checklistKey),
            ],
        );
    }

    /**
     * @return array{key: string, title: string, summary: string, available: bool}|null
     */
    private function checklist(): ?array
    {
        return ArticleChecklist::find($this->checklistKey);
    }
}
