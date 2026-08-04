<x-mail::message>
<x-slot:preheader>Your application for {{ $positionTitle }} is with our recruitment team. Reference {{ $reference }}.</x-slot:preheader>

<x-mail::eyebrow>Application received</x-mail::eyebrow>

# We received your application

Thanks for applying, {{ $firstName }}. Your application for **{{ $positionTitle }}** is in, and our recruitment team will review it.

<x-mail::table>
| Detail | |
|:----------|:---------|
| **Position** | {{ $positionTitle }} |
| **Reference** | {{ $reference }} |
| **Submitted** | {{ $application->created_at?->toFormattedDateString() }} |
@if ($application->preferred_contact)
| **Preferred contact** | {{ $application->preferred_contact->label() }} |
@endif
</x-mail::table>

We read every application ourselves, so this can take a little time. You will hear from us by email as your application moves forward — there is nothing you need to do right now.

If anything about your application changes, or you need to reach us, email [{{ config('mail.contacts.recruitment') }}](mailto:{{ config('mail.contacts.recruitment') }}) and quote your reference.

Thanks again for your interest in joining CorePathBPO.
</x-mail::message>
