<?php

namespace App\Mail;

use App\Models\Booking;
use App\Models\BookingHost;
use App\Support\BookingInvite;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells a host a call landed in, moved within, or left their calendar, with
 * the client's preparation answers and a link to the lead.
 */
class HostBookingMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param  'booked'|'rescheduled'|'cancelled'|'reassigned'  $kind
     */
    public function __construct(public Booking $booking, public string $kind) {}

    public function envelope(): Envelope
    {
        $who = $this->booking->consultation->name;

        return new Envelope(
            subject: match ($this->kind) {
                'booked' => "New consultation booked — {$who}",
                'rescheduled' => "Consultation moved — {$who}",
                'reassigned' => "Consultation passed to a colleague — {$who}",
                default => "Consultation cancelled — {$who}",
            },
        );
    }

    public function content(): Content
    {
        $zone = BookingHost::query()->where('user_id', $this->booking->host_user_id)->value('timezone')
            ?? config('app.timezone');

        return new Content(
            markdown: 'mail.bookings.host',
            with: [
                'consultation' => $this->booking->consultation,
                'when' => $this->booking->starts_at->toImmutable()->setTimezone($zone)->format('l, F j, Y \a\t g:i A').' ('.$zone.')',
                'leadUrl' => route('admin.consultations.show', $this->booking->consultation),
            ],
        );
    }

    /**
     * Puts the call in the host's calendar, moves it, or takes it out, while
     * Outlook sync is off. With sync on the call is already an Outlook event in
     * their calendar, and a file would only duplicate it.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        if ($this->booking->outlook_event_id !== null) {
            return [];
        }

        $method = in_array($this->kind, ['cancelled', 'reassigned'], true)
            ? BookingInvite::Cancel
            : BookingInvite::Entry;

        return [
            Attachment::fromData(fn (): string => BookingInvite::ics($this->booking, $method), 'consultation.ics')
                ->withMime('text/calendar; charset=utf-8; method='.$method),
        ];
    }
}
