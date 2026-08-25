<x-mail::message>
<x-slot:preheader>{{ $isReadiness ? 'Your offshore readiness score' : 'Your estimated offshore staffing savings' }} from CorePathBPO.</x-slot:preheader>

<x-mail::eyebrow>{{ $isReadiness ? 'Readiness results' : 'Savings estimate' }}</x-mail::eyebrow>

@if ($isReadiness)
# Your readiness score: {{ $usage->score }}/20

Hi {{ $firstName }},

Here is the result you asked for a copy of.

<x-mail::table>
| | |
|:----------|:---------|
| **Score** | {{ $usage->score }} out of 20 |
| **Where that puts you** | {{ $usage->band }} |
</x-mail::table>

The score is only a starting point. What matters more is which answers pulled it down — a role nobody has written out, or no manager free to give direction, is worth sorting before recruitment starts rather than after.
@else
# Your estimated annual savings

Hi {{ $firstName }},

Here is the comparison you ran, saved so you can share it.

<x-mail::table>
| | |
|:----------|:---------|
@if (! empty($usage->results['role']))
| **Role** | {{ $usage->results['role'] }} |
@endif
| **Estimated annual savings** | ${{ number_format((float) $usage->estimated_annual_savings) }} |
@if (! empty($usage->results['us_cost']))
| **U.S. employment cost** | ${{ number_format((float) $usage->results['us_cost']) }} |
@endif
@if (! empty($usage->results['offshore_cost']))
| **Offshore staffing cost** | ${{ number_format((float) $usage->results['offshore_cost']) }} |
@endif
</x-mail::table>

These are planning figures. Actual pricing depends on the role, the experience you need, the schedule, and the systems involved.
@endif

<x-mail::button :url="route('contact').'#consultation'">
Book a free consultation
</x-mail::button>

Tell us the role you have in mind and we will put real numbers against it.

This mailbox is not monitored. Write to [{{ config('mail.contacts.general') }}](mailto:{{ config('mail.contacts.general') }}) and someone will reach out to you within one business day.
</x-mail::message>
