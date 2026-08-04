<x-mail::layout>
{{-- Preheader: the snippet mail clients show beside the subject line --}}
@isset($preheader)
<x-slot:preheader>{{ $preheader }}</x-slot:preheader>
@endisset

{{-- Header --}}
<x-slot:header>
{{-- Written out rather than read from config('app.name'): an environment that
     leaves APP_NAME at its default would otherwise sign every message
     "Laravel". --}}
<x-mail::header :url="config('app.url')">
CorePathBPO.com
</x-mail::header>
</x-slot:header>

{{-- Body --}}
{!! $slot !!}

{{-- Subcopy --}}
@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

{{-- Footer --}}
<x-slot:footer>
<x-mail::footer>
**CorePathBPO.com Corp** — dedicated offshore teams with office, HR, IT, payroll, and infrastructure support.

[corepathbpo.com](https://corepathbpo.com) &nbsp;·&nbsp; [{{ config('mail.contacts.general') }}](mailto:{{ config('mail.contacts.general') }}) &nbsp;·&nbsp; +1 (281) 545-7685

2/F Pormento Bldg, Fag St, Poblacion II, 7207 Oroquieta City, Philippines

This is an automated email — please do not reply.

© {{ date('Y') }} CorePathBPO.com Corp. {{ __('All rights reserved.') }}
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
