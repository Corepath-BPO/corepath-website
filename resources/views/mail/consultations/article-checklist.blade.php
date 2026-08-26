<x-mail::message>
<x-slot:preheader>Your {{ $title }} from CorePathBPO.</x-slot:preheader>

<x-mail::eyebrow>Checklist</x-mail::eyebrow>

# {{ $title }}

Hi {{ $firstName }},

Thanks for asking for this. {{ $summary }}

@if ($downloadUrl)
<x-mail::button :url="$downloadUrl">
Download the checklist
</x-mail::button>
@else
A member of our team is sending your copy across shortly.
@endif

If you would rather work through it with someone who has set these teams up before, reply to this email and we will book a free consultation.

This mailbox is not monitored. Write to [{{ config('mail.contacts.general') }}](mailto:{{ config('mail.contacts.general') }}) and someone will reach out to you within one business day.
</x-mail::message>
