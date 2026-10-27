<x-mail::message>
<x-slot:preheader>{{ $consultation->name }}{{ $consultation->company ? ' — '.$consultation->company : '' }} submitted a {{ $consultation->request_type->noun() }}.</x-slot:preheader>

<x-mail::eyebrow>New enquiry</x-mail::eyebrow>

# New {{ $consultation->request_type->noun() }}

**{{ $consultation->name }}** submitted a {{ $consultation->request_type->noun() }}. It has been saved in the admin dashboard.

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
@if ($consultation->company_website)
| **Website** | {{ $consultation->company_website }} |
@endif
@if ($consultation->industry)
| **Industry** | {{ $consultation->industry->label() }} |
@endif
@if ($consultation->employee_count)
| **Company size** | {{ $consultation->employee_count }} employees |
@endif
@if ($consultation->position_wanted)
| **Role** | {{ $consultation->position_wanted }} |
@endif
@if ($consultation->headcount_wanted)
| **Seats wanted** | {{ $consultation->headcount_wanted }} |
@endif
@if ($consultation->engagement_type)
| **Arrangement** | {{ $consultation->engagement_type->label() }} |
@endif
@if ($consultation->hiring_timeline)
| **Start** | {{ $consultation->hiring_timeline->label() }} |
@endif
@if ($consultation->years_experience !== null)
| **Experience** | {{ $consultation->years_experience }} years |
@endif
@if ($consultation->required_skills)
| **Skills** | {{ $consultation->required_skills }} |
@endif
@if ($consultation->required_systems)
| **Systems** | {{ $consultation->required_systems }} |
@endif
@if ($consultation->preferred_schedule)
| **Schedule** | {{ $consultation->preferred_schedule }} |
@endif
@if ($consultation->target_start_date)
| **Target start** | {{ $consultation->target_start_date->toFormattedDateString() }} |
@endif
@if ($consultation->budget_note)
| **Budget** | {{ $consultation->budget_note }} |
@endif
@if ($consultation->preferred_contact_method)
| **Prefers** | {{ $consultation->preferred_contact_method->label() }} |
@endif
@if ($consultation->preferred_meeting_at)
| **Wants to meet** | {{ $consultation->preferred_meeting_at->format('D j M Y, g:ia') }} |
@endif
@if ($consultation->heard_about_us)
| **Heard about us** | {{ $consultation->heard_about_us }} |
@endif
@if ($consultation->attachment_name)
| **Attached** | {{ $consultation->attachment_name }} |
@endif
</x-mail::table>

@if ($consultation->message)
<x-mail::panel>
{{ $consultation->message }}
</x-mail::panel>
@endif

<x-mail::button :url="route('admin.consultations.index')">
Open in the dashboard
</x-mail::button>
</x-mail::message>
