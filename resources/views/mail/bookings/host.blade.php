@use('App\Support\MailMarkdown')
<x-mail::message>
<x-mail::eyebrow>{{ match ($kind) { 'booked' => 'New booking', 'rescheduled' => 'Booking moved', 'reassigned' => 'Booking reassigned', default => 'Booking cancelled' } }}</x-mail::eyebrow>

@if ($kind === 'booked')
# {{ MailMarkdown::inline($consultation->name) }} booked a consultation
@elseif ($kind === 'rescheduled')
# {{ MailMarkdown::inline($consultation->name) }} moved their consultation
@elseif ($kind === 'reassigned')
# {{ MailMarkdown::inline($consultation->name) }}'s consultation moved to a colleague
@else
# {{ MailMarkdown::inline($consultation->name) }} cancelled their consultation
@endif

@if ($kind === 'reassigned')
You were not free at the new time they chose, so the call has passed to a colleague and left your calendar.
@else
**{{ $when }}**
@if ($booking->isPhoneCall() && $kind !== 'cancelled')

**Phone call — you call them at {{ MailMarkdown::inline($consultation->phone) }}.**
@elseif ($kind !== 'cancelled')

Microsoft Teams video call.
@endif
@endif

@if ($kind === 'cancelled' && $booking->cancellation_reason)
<x-mail::panel>
{{ MailMarkdown::block($booking->cancellation_reason) }}
</x-mail::panel>
@endif

@if (in_array($kind, ['booked', 'rescheduled'], true))
<x-mail::table>
| Preparation | |
|:----------|:---------|
| **Company** | {{ MailMarkdown::inline($consultation->company) }} |
@if ($consultation->company_website)
| **Website** | {{ MailMarkdown::inline($consultation->company_website) }} |
@endif
| **Industry** | {{ $consultation->industry?->label() }} |
@if ($consultation->employee_count)
| **Employees** | {{ $consultation->employee_count }} |
@endif
| **Role needed** | {{ MailMarkdown::inline($consultation->position_wanted) }} |
@if ($consultation->headcount_wanted)
| **Headcount** | {{ $consultation->headcount_wanted }} |
@endif
@if ($consultation->engagement_type)
| **Arrangement** | {{ $consultation->engagement_type->label() }} |
@endif
@if ($consultation->hiring_timeline)
| **Start** | {{ $consultation->hiring_timeline->label() }} |
@endif
| **Email** | {{ MailMarkdown::inline($consultation->email) }} |
@if ($consultation->phone)
| **Phone** | {{ MailMarkdown::inline($consultation->phone) }} |
@endif
</x-mail::table>

@if ($consultation->message)
<x-mail::panel>
{{ MailMarkdown::block($consultation->message) }}
</x-mail::panel>
@endif

@if ($booking->join_url)
[Join the Teams meeting]({{ $booking->join_url }})
@endif
@endif

<x-mail::button :url="$leadUrl">
Open the lead
</x-mail::button>
</x-mail::message>
