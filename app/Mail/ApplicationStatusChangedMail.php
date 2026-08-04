<?php

namespace App\Mail;

use App\Enums\ApplicationStatus;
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
 * Tells an applicant that their application moved to a new stage. Only the
 * statuses ApplicationStatus::notifiesApplicant() allows reach the applicant;
 * the copy for each one lives here so the template stays a single layout.
 */
class ApplicationStatusChangedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public JobApplication $application) {}

    public function envelope(): Envelope
    {
        $title = $this->application->jobPosting->title;

        return new Envelope(
            // Sent from the no-reply mailbox, so replies are steered to the
            // mailbox HR actually reads.
            replyTo: [config('mail.contacts.recruitment')],
            subject: match ($this->application->status) {
                ApplicationStatus::Reviewing => "Your application is under review — {$title}",
                ApplicationStatus::Shortlisted => "You have been shortlisted — {$title}",
                default => "Update on your application — {$title}",
            },
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.job-applications.status-changed',
            with: [
                ...$this->copy(),
                'positionTitle' => $this->application->jobPosting->title,
                'reference' => $this->application->reference(),
            ],
        );
    }

    /**
     * The per-status wording. Rejections deliberately avoid a call to action:
     * there is nothing for the applicant to do, and a button would imply
     * otherwise.
     *
     * @return array{eyebrow: string, heading: string, intro: string, detail: string, closing: string}
     */
    private function copy(): array
    {
        $firstName = Str::before($this->application->full_name, ' ');
        $title = $this->application->jobPosting->title;

        return match ($this->application->status) {
            ApplicationStatus::Shortlisted => [
                'eyebrow' => 'Good news',
                'heading' => 'You have been shortlisted',
                'intro' => "Congratulations, {$firstName} — you have been shortlisted for **{$title}**.",
                'detail' => 'Your application stood out to our recruitment team and we would like to take things further. Someone from the team will contact you shortly to arrange the next step.',
                'closing' => 'Please keep an eye on your inbox and your phone over the next few days.',
            ],
            ApplicationStatus::Rejected => [
                'eyebrow' => 'Application update',
                'heading' => 'Update on your application',
                'intro' => "Thank you for taking the time to apply for **{$title}**, {$firstName}.",
                'detail' => 'After careful review, we have decided to move forward with other candidates whose experience more closely matches what this role needs right now. This was not an easy decision, and it is not a reflection of your ability.',
                'closing' => 'We will keep your application on file and would genuinely welcome another application for a future opening that fits your background. We wish you all the best.',
            ],
            default => [
                'eyebrow' => 'Application update',
                'heading' => 'Your application is under review',
                'intro' => "Thanks for your patience, {$firstName}. Our recruitment team has started reviewing your application for **{$title}**.",
                'detail' => 'We are assessing how your experience lines up with what the role needs. If we would like to take things further, we will be in touch with the next step.',
                'closing' => 'There is nothing you need to do right now.',
            ],
        };
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
