<x-mail::layout>
    {{-- Header --}}
    <x-slot:header>
        <x-mail::header :url="config('app.url')">
            CorePathBPO.com
        </x-mail::header>
    </x-slot:header>

    {{-- Body --}}
    {{ $slot }}

    {{-- Subcopy --}}
    @isset($subcopy)
        <x-slot:subcopy>
            <x-mail::subcopy>
                {{ $subcopy }}
            </x-mail::subcopy>
        </x-slot:subcopy>
    @endisset

    {{-- Footer --}}
    <x-slot:footer>
        <x-mail::footer>
            **CorePathBPO.com Corp** — dedicated offshore teams with office, HR, IT, payroll, and infrastructure support.

            corepathbpo.com · {{ config('mail.contacts.general') }} · +1 (281) 545-7685
            2/F Pormento Bldg, Fag St, Poblacion II, 7207 Oroquieta City, Philippines

            This is an automated email — please do not reply.

            © {{ date('Y') }} CorePathBPO.com Corp. @lang('All rights reserved.')
        </x-mail::footer>
    </x-slot:footer>
</x-mail::layout>
