<?php

namespace App\Mail;

use App\Models\Booking;
use App\Support\BookingInvite;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/**
 * Tells the client their call is booked, moved, or cancelled -- in their own
 * time zone, with the private link to change it.
 */
class ClientBookingMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param  string|null  $manageToken  The raw token for the manage link; null
     *                                    once there is nothing left to change.
     * @param  'booked'|'rescheduled'|'cancelled'  $kind
     */
    public function __construct(
        public Booking $booking,
        public ?string $manageToken,
        public string $kind,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [config('mail.contacts.general')],
            subject: match ($this->kind) {
                'booked' => 'Your consultation with CorePathBPO is booked',
                'rescheduled' => 'Your consultation with CorePathBPO has moved',
                default => 'Your consultation with CorePathBPO is cancelled',
            },
        );
    }

    public function content(): Content
    {
        $startsAt = $this->booking->starts_at->toImmutable()->setTimezone($this->booking->client_timezone);

        return new Content(
            markdown: 'mail.bookings.client',
            with: [
                'firstName' => Str::before($this->booking->consultation->name, ' '),
                'when' => $startsAt->format('l, F j, Y \a\t g:i A').' ('.$this->booking->client_timezone.')',
                'minutes' => (int) $this->booking->starts_at->diffInMinutes($this->booking->ends_at),
                'manageUrl' => $this->manageToken ? route('bookings.manage', $this->manageToken) : null,
            ],
        );
    }

    /**
     * The calendar file -- an invite, or on cancellation the file that takes
     * it back out -- only when Outlook has not already sent the client one.
     * Two invites for one call would put it in their calendar twice.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        if ($this->booking->outlook_event_id !== null) {
            return [];
        }

        $method = $this->kind === 'cancelled' ? BookingInvite::Cancel : BookingInvite::Invite;

        return [
            Attachment::fromData(fn (): string => BookingInvite::ics($this->booking, $method), 'consultation.ics')
                ->withMime('text/calendar; charset=utf-8; method='.$method),
        ];
    }
}
