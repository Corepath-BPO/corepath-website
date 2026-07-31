<x-mail::message>
# New website request

**{{ $contactRequest->name }}** submitted a contact request. It has been saved in the admin dashboard.

<x-mail::table>
| Detail | |
|:----------|:---------|
| **Name** | {{ $contactRequest->name }} |
| **Email** | [{{ $contactRequest->email }}](mailto:{{ $contactRequest->email }}) |
@if ($contactRequest->phone)
| **Phone** | {{ $contactRequest->phone }} |
@endif
@if ($contactRequest->company)
| **Company** | {{ $contactRequest->company }} |
@endif
@if ($contactRequest->position_wanted)
| **Position** | {{ $contactRequest->position_wanted }} |
@endif
</x-mail::table>

<x-mail::panel>
{{ $contactRequest->message }}
</x-mail::panel>

<x-mail::button :url="route('admin.contact-requests.index')">
Open in the dashboard
</x-mail::button>
</x-mail::message>
