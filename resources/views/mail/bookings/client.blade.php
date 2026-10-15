@use('App\Support\MailMarkdown')
<x-mail::message>
@if ($kind === 'cancelled')
<x-slot:preheader>Your consultation on {{ $when }} has been cancelled.</x-slot:preheader>

<x-mail::eyebrow>Call cancelled</x-mail::eyebrow>

# Your consultation is cancelled

Hi {{ MailMarkdown::inline($firstName) }}, your call on **{{ $when }}** has been cancelled. If you would still like to talk, you can book a new time whenever suits you.

<x-mail::button :url="route('bookings.show')">
Book a new time
</x-mail::button>
@else
<x-slot:preheader>{{ $kind === 'booked' ? 'Your call is booked' : 'Your call has moved' }} for {{ $when }}.</x-slot:preheader>

<x-mail::eyebrow>{{ $kind === 'booked' ? 'Call booked' : 'Call moved' }}</x-mail::eyebrow>

# {{ $kind === 'booked' ? 'Your consultation is booked' : 'Your consultation has a new time' }}

Hi {{ MailMarkdown::inline($firstName) }}, thanks for booking time with CorePathBPO.

<x-mail::table>
| Detail | |
|:----------|:---------|
| **When** | {{ $when }} |
| **Length** | {{ $minutes }} minutes |
@if ($booking->isPhoneCall())
| **How** | Phone call — we will call you at {{ MailMarkdown::inline($booking->consultation->phone) }} |
@else
| **How** | Microsoft Teams video call |
@if ($booking->join_url)
| **Join** | [Join the Teams meeting]({{ $booking->join_url }}) |
@endif
@endif
</x-mail::table>

@if ($booking->outlook_event_id)
A calendar invitation is on its way from our team's calendar{{ $booking->isPhoneCall() ? '' : ' with the meeting link' }}.
@else
The calendar invitation is attached.
@endif
@if ($booking->isPhoneCall())

If that number changes before the call, reply to this email with the new one.
@endif

We have your answers, so the call can go straight to the roles you need support with.

@if ($manageUrl)
Need a different time, or can no longer make it?

<x-mail::button :url="$manageUrl">
Reschedule or cancel
</x-mail::button>
@endif
@endif

Questions before then? Email [{{ config('mail.contacts.general') }}](mailto:{{ config('mail.contacts.general') }}).
</x-mail::message>
