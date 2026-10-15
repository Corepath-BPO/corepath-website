<x-mail::message>
<x-mail::eyebrow>{{ match ($kind) { 'booked' => 'New booking', 'rescheduled' => 'Booking moved', 'reassigned' => 'Booking reassigned', default => 'Booking cancelled' } }}</x-mail::eyebrow>

@if ($kind === 'booked')
# {{ $consultation->name }} booked a consultation
@elseif ($kind === 'rescheduled')
# {{ $consultation->name }} moved their consultation
@elseif ($kind === 'reassigned')
# {{ $consultation->name }}'s consultation moved to a colleague
@else
# {{ $consultation->name }} cancelled their consultation
@endif

@if ($kind === 'reassigned')
You were not free at the new time they chose, so the call has passed to a colleague and left your calendar.
@else
**{{ $when }}**
@if ($booking->isPhoneCall() && $kind !== 'cancelled')

**Phone call — you call them at {{ $consultation->phone }}.**
@elseif ($kind !== 'cancelled')

Microsoft Teams video call.
@endif
@endif

@if ($kind === 'cancelled' && $booking->cancellation_reason)
<x-mail::panel>
{{ $booking->cancellation_reason }}
</x-mail::panel>
@endif

@if (in_array($kind, ['booked', 'rescheduled'], true))
<x-mail::table>
| Preparation | |
|:----------|:---------|
| **Company** | {{ $consultation->company }} |
@if ($consultation->company_website)
| **Website** | {{ $consultation->company_website }} |
@endif
| **Industry** | {{ $consultation->industry?->label() }} |
@if ($consultation->employee_count)
| **Employees** | {{ $consultation->employee_count }} |
@endif
| **Role needed** | {{ $consultation->position_wanted }} |
@if ($consultation->headcount_wanted)
| **Headcount** | {{ $consultation->headcount_wanted }} |
@endif
@if ($consultation->hiring_timeline)
| **Start** | {{ $consultation->hiring_timeline->label() }} |
@endif
| **Email** | {{ $consultation->email }} |
@if ($consultation->phone)
| **Phone** | {{ $consultation->phone }} |
@endif
</x-mail::table>

@if ($consultation->message)
<x-mail::panel>
{{ $consultation->message }}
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
