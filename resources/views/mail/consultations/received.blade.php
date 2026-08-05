<x-mail::message>
<x-slot:preheader>Your consultation request is with our team. Someone will reach out within one business day.</x-slot:preheader>

<x-mail::eyebrow>Request received</x-mail::eyebrow>

# We received your request

Thanks for getting in touch, {{ $firstName }}. Your request is with our team, and **someone will reach out to you within one business day** to talk through what you need.

<x-mail::table>
| Detail | |
|:----------|:---------|
| **Submitted** | {{ $consultation->created_at?->toFormattedDateString() }} |
@if ($consultation->company)
| **Company** | {{ $consultation->company }} |
@endif
@if ($consultation->position_wanted)
| **Roles you asked about** | {{ $consultation->position_wanted }} |
@endif
</x-mail::table>

Here is what you sent us, so you have a copy:

<x-mail::panel>
{{ $consultation->message }}
</x-mail::panel>

There is nothing you need to do right now — we will come to you.

This message was sent from an address that is not monitored. If anything changes in the meantime, or you would rather reach us first, email [{{ config('mail.contacts.general') }}](mailto:{{ config('mail.contacts.general') }}) and it will reach the same team.

Thanks again for considering CorePathBPO.
</x-mail::message>
