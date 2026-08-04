<x-mail::message>
<x-slot:preheader>{{ $application->full_name }} applied for {{ $application->jobPosting->title }}.</x-slot:preheader>

<x-mail::eyebrow>Careers</x-mail::eyebrow>

# New application

**{{ $application->full_name }}** applied for {{ $application->jobPosting->title }}.

<x-mail::table>
| Detail | |
|:----------|:---------|
| **Email** | [{{ $application->email }}](mailto:{{ $application->email }}) |
| **Phone** | {{ $application->phone }} |
@if ($application->preferred_contact)
| **Prefers** | {{ $application->preferred_contact->label() }} |
@endif
@if ($application->available_from)
| **Available from** | {{ $application->available_from->toFormattedDateString() }} |
@endif
@if ($application->expected_salary)
| **Desired pay** | {{ $application->expected_salary }} |
@endif
@if ($application->source)
| **Source** | {{ $application->source->label() }}{{ $application->source_detail ? ' — '.$application->source_detail : '' }} |
@endif
| **Attachments** | {{ $attachmentSummary }} |
| **References** | {{ $referenceCount }} provided |
</x-mail::table>

<x-mail::button :url="route('admin.applications.show', $application)">
Review application
</x-mail::button>
</x-mail::message>
