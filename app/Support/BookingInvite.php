<?php

namespace App\Support;

use App\Models\Booking;

/**
 * Plain iCalendar files for a booked call, for when Outlook is not the one
 * putting it in people's calendars.
 *
 * One UID per booking, so a later file updates or removes the entry an earlier
 * one created rather than adding a second; SEQUENCE rises with every change so
 * calendars accept the newer version.
 */
final class BookingInvite
{
    /** An invitation to the client, which their calendar asks them to accept. */
    public const Invite = 'REQUEST';

    /** An entry for the host's own calendar, added without an RSVP. */
    public const Entry = 'PUBLISH';

    /** Removes the entry an earlier file created. */
    public const Cancel = 'CANCEL';

    public static function ics(Booking $booking, string $method = self::Invite): string
    {
        $format = fn ($moment): string => $moment->toImmutable()->utc()->format('Ymd\THis\Z');
        // Every kind of line break folded, or a crafted name could end the
        // line and write properties of its own into the invite.
        $escape = fn (string $text): string => str_replace(
            ['\\', ';', ',', "\r\n", "\r", "\n"],
            ['\\\\', '\;', '\,', '\n', '\n', '\n'],
            $text,
        );
        // A parameter value (CN=) is quoted, and cannot hold quotes or breaks.
        $parameter = fn (string $text): string => '"'.str_replace(['"', "\r", "\n"], ['', ' ', ' '], $text).'"';

        $consultation = $booking->consultation;
        $organiser = $booking->host?->email ?? config('mail.contacts.general');

        // The host's entry is named for the client; the client's for us.
        $summary = $method === self::Entry
            ? ($booking->isPhoneCall() ? 'Phone call — ' : 'Consultation — ').$consultation->name.($consultation->company ? " ({$consultation->company})" : '')
            : 'Consultation with CorePathBPO';

        $description = $method === self::Entry
            ? ($booking->isPhoneCall() ? 'Call '.$consultation->phone."\n" : '').'Lead: '.route('admin.consultations.show', $consultation)
            : ($booking->isPhoneCall()
                ? 'We will call you at '.$consultation->phone.' to talk through the roles you need support with.'
                : 'We will talk through the roles you need support with.');

        if ($booking->join_url) {
            $description .= "\nJoin: ".$booking->join_url;
        }

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//CorePathBPO//Booking//EN',
            'METHOD:'.$method,
            'BEGIN:VEVENT',
            'UID:booking-'.$booking->id.'@corepathbpo.com',
            'SEQUENCE:'.($booking->updated_at?->getTimestamp() ?? 0),
            'DTSTAMP:'.$format(now()),
            'DTSTART:'.$format($booking->starts_at),
            'DTEND:'.$format($booking->ends_at),
            'SUMMARY:'.$escape($summary),
            'DESCRIPTION:'.$escape($description),
            'LOCATION:'.$escape(match (true) {
                $booking->isPhoneCall() => 'Phone call: '.$consultation->phone,
                $booking->join_url !== null => $booking->join_url,
                default => 'Microsoft Teams',
            }),
            'STATUS:'.($method === self::Cancel ? 'CANCELLED' : 'CONFIRMED'),
            'ORGANIZER;CN=CorePathBPO:mailto:'.$organiser,
        ];

        if ($method !== self::Entry) {
            $lines[] = 'ATTENDEE;CN='.$parameter($consultation->name).';RSVP=TRUE:mailto:'.$consultation->email;
        }

        return implode("\r\n", [...$lines, 'END:VEVENT', 'END:VCALENDAR'])."\r\n";
    }
}
