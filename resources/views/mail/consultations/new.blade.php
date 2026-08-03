<x-mail::message>
# New consultation request

**{{ $consultation->name }}** asked for a consultation. It has been saved in the admin dashboard.

<x-mail::table>
| Detail | |
|:----------|:---------|
| **Name** | {{ $consultation->name }} |
| **Email** | [{{ $consultation->email }}](mailto:{{ $consultation->email }}) |
@if ($consultation->phone)
| **Phone** | {{ $consultation->phone }} |
@endif
@if ($consultation->company)
| **Company** | {{ $consultation->company }} |
@endif
@if ($consultation->position_wanted)
| **Position** | {{ $consultation->position_wanted }} |
@endif
</x-mail::table>

<x-mail::panel>
{{ $consultation->message }}
</x-mail::panel>

<x-mail::button :url="route('admin.consultations.index')">
Open in the dashboard
</x-mail::button>
</x-mail::message>
