<x-mail::message>
<x-slot:preheader>Your Offshore Role Scorecard from CorePathBPO.</x-slot:preheader>

<x-mail::eyebrow>Role scorecard</x-mail::eyebrow>

# Your Offshore Role Scorecard

Hi {{ $firstName }},

Thanks for asking for the scorecard. Work through it before you start recruiting: it takes a role from "we need help" to something a candidate can actually be measured against — responsibilities, systems, expected outputs, performance standards, decision limits, and escalation.

@if ($downloadUrl)
<x-mail::button :url="$downloadUrl">
Download the Role Scorecard
</x-mail::button>
@else
A member of our team is sending your copy across shortly, along with notes on completing it for the role you have in mind.
@endif

If you would rather work through it together, reply to this email and we will set up a free role-planning call.

This mailbox is not monitored. Write to [{{ config('mail.contacts.general') }}](mailto:{{ config('mail.contacts.general') }}) and someone will reach out to you within one business day.
</x-mail::message>
