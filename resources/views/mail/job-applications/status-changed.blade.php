<x-mail::message>
<x-slot:preheader>{{ $heading }} — {{ $positionTitle }}. Reference {{ $reference }}.</x-slot:preheader>

<x-mail::eyebrow>{{ $eyebrow }}</x-mail::eyebrow>

# {{ $heading }}

{{ $intro }}

{{ $detail }}

{{ $closing }}

<x-mail::subcopy>
Your reference is {{ $reference }}. Email [{{ config('mail.contacts.recruitment') }}](mailto:{{ config('mail.contacts.recruitment') }}) if you need to reach our recruitment team.
</x-mail::subcopy>
</x-mail::message>
