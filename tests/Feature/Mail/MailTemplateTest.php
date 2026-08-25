<?php

use App\Enums\ApplicationStatus;
use App\Mail\ApplicationReceivedMail;
use App\Mail\ApplicationStatusChangedMail;
use App\Mail\NewConsultationMail;
use App\Models\Consultation;
use App\Models\JobApplication;
use App\Models\JobPosting;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Mail;

function sampleConsultation(): Consultation
{
    return new Consultation([
        'name' => 'Marcus Hale',
        'email' => 'marcus@brightline-logistics.test',
        'phone' => '+1 (713) 555-0184',
        'company' => 'Brightline Logistics',
        'position_wanted' => 'Accounting Assistant',
        'message' => 'We need two dedicated staff within 30 days.',
    ]);
}

/**
 * Built in memory rather than through a factory: these assertions are about
 * the template, not about persistence.
 */
function sampleApplication(ApplicationStatus $status): JobApplication
{
    $posting = new JobPosting(['title' => 'Accounting Assistant']);

    $application = new JobApplication([
        'full_name' => 'Maria Santos',
        'email' => 'maria@example.test',
        'status' => $status,
    ]);
    $application->id = 1042;
    $application->created_at = now();
    $application->setRelation('jobPosting', $posting);

    return $application;
}

function renderedConsultationMail(): string
{
    return (new NewConsultationMail(sampleConsultation()))->render();
}

it('renders markdown headings rather than leaking the raw syntax', function () {
    $html = renderedConsultationMail();

    expect($html)
        ->toContain('<h1')
        ->toContain('New consultation request')
        ->not->toContain('# New consultation request');
});

it('brands the message with a text wordmark, tagline and accent bar', function () {
    $html = renderedConsultationMail();

    expect($html)
        ->toContain('>CorePathBPO.com</a>')
        ->toContain('class="brand-name"')
        ->toContain('Dedicated Staff')
        ->toContain('#0b2545')
        ->toContain('#7bc043')
        // No remote image: clients block those by default, and a hosted asset
        // breaks the moment it is not deployed.
        ->not->toContain('<img');
});

it('adds a preheader for the inbox preview snippet', function () {
    expect(renderedConsultationMail())
        ->toContain('Marcus Hale — Brightline Logistics submitted a consultation request.');
});

it('keeps call-to-action labels white and bold on the brand green', function () {
    preg_match('/<a[^>]*class="button[^"]*"[^>]*>/', renderedConsultationMail(), $matches);

    expect($matches)->not->toBeEmpty();

    expect($matches[0])
        ->toContain('background-color: #7bc043')
        ->toContain('color: #ffffff')
        ->toContain('font-weight: 700');
});

it('closes every message with the company footer', function () {
    expect(renderedConsultationMail())
        ->toContain('CorePathBPO.com Corp')
        ->toContain('john@corepathbpo.com')
        ->toContain('Oroquieta City');
});

it('tells the reader the message is automated, in both parts', function () {
    config()->set('mail.default', 'array');

    Mail::to('recruiter@example.test')
        ->sendNow(new ApplicationReceivedMail(sampleApplication(ApplicationStatus::New)));

    $sent = Mail::mailer()->getSymfonyTransport()->messages()[0]->getOriginalMessage();
    $notice = 'This is an automated email';

    expect($sent->getHtmlBody())->toContain($notice)
        ->and($sent->getTextBody())->toContain($notice);
});

it('routes applicants to the recruitment mailbox, not the general one', function () {
    $received = new ApplicationReceivedMail(sampleApplication(ApplicationStatus::New));
    $rejected = new ApplicationStatusChangedMail(sampleApplication(ApplicationStatus::Rejected));

    // The footer says not to reply, so the body must route people to a
    // monitored address rather than contradict it -- and for an applicant that
    // address is HR, not the general enquiries inbox.
    expect($received->render())->not->toContain('reply to this email')
        ->and($received->render())->toContain('hr@corepathbpo.com')
        ->and($rejected->render())->not->toContain('Reply to this email')
        ->and($rejected->render())->toContain('hr@corepathbpo.com');

    foreach ([$received, $rejected] as $mailable) {
        expect($mailable->envelope()->replyTo[0]->address)->toBe('hr@corepathbpo.com');
    }
});

/**
 * Mailable::render() only builds the HTML half. Delivery builds the plain-text
 * half too, from resources/views/vendor/mail/text -- so a component published
 * for HTML but not for text renders fine here and throws on send. These go
 * through a real transport to exercise both halves.
 */
it('sends both an html and a plain-text part', function () {
    config()->set('mail.default', 'array');

    $mailables = [
        new NewConsultationMail(sampleConsultation()),
        new ApplicationReceivedMail(sampleApplication(ApplicationStatus::New)),
        new ApplicationStatusChangedMail(sampleApplication(ApplicationStatus::Shortlisted)),
    ];

    foreach ($mailables as $mailable) {
        Mail::to('recruiter@example.test')->sendNow($mailable);
    }

    $messages = Mail::mailer()->getSymfonyTransport()->messages();

    expect($messages)->toHaveCount(count($mailables));

    foreach ($messages as $message) {
        $sent = $message->getOriginalMessage();

        expect($sent->getHtmlBody())->toContain('class="brand-name"')
            ->and($sent->getTextBody())->not->toBeEmpty()
            ->and($sent->getTextBody())->toContain('CorePathBPO.com Corp');
    }
});

it('applies the same shell to notification mail', function () {
    $html = (string) (new MailMessage)
        ->greeting('Hello Alicia,')
        ->line('Jonas Mercado submitted a leave request that needs your review.')
        ->action('Review Leave Requests', 'https://corepathbpo.com/admin/leave-requests')
        ->render();

    expect($html)
        ->toContain('CorePathBPO.com')
        ->toContain('Review Leave Requests')
        ->toContain('CorePathBPO.com Corp');
});
