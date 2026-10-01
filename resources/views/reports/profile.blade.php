@php
    /** @var array<string, mixed> $profile */
    $identity = $profile['identity'];
    $navy = '#0b2545';
    $accent = '#7bc043';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Employee Profile — {{ $identity['name'] }}</title>
<style>
    /* Top and bottom margins so every page, not just the first, gets breathing room. */
    @page { margin: 32px 0 40px 0; }
    body { margin: 0; font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1f2937; }
    /* Fixed, so DomPDF repeats the sidebar on every page and the five pages read as one set. */
    /* DomPDF sizes boxes as content-box: 170px + 2 x 20px padding = 210px. Offsets bleed it over the page margins. */
    .sidebar { position: fixed; top: -32px; left: 0; bottom: -40px; width: 170px; background: {{ $navy }}; color: #e5edf7; padding: 28px 20px; }
    .logo { max-width: 120px; max-height: 32px; display: block; margin: 0 auto 18px; }
    .photo { width: 130px; height: 130px; border-radius: 65px; border: 4px solid {{ $accent }}; display: block; margin: 0 auto 14px; }
    .photo-ph { width: 130px; height: 92px; padding-top: 38px; border-radius: 65px; background: {{ $accent }}; color: #fff; font-size: 44px; font-weight: bold; text-align: center; margin: 0 auto 14px; }
    .side-name { font-size: 13px; font-weight: bold; color: #fff; text-align: center; }
    .side-role { font-size: 10px; color: #a5d977; text-align: center; margin-top: 2px; }
    .side-h { font-size: 10px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; color: #fff; border-bottom: 1px solid #3d5a80; padding-bottom: 4px; margin: 20px 0 8px; }
    .side-row { margin-bottom: 7px; word-wrap: break-word; }
    .side-label { color: #a5d977; font-size: 8px; text-transform: uppercase; }
    .chip { display: inline-block; background: #1e3a5f; color: #fff; border-radius: 8px; padding: 2px 7px; margin: 0 3px 4px 0; font-size: 9px; }
    .core-values { color: #e5edf7; font-size: 9px; }
    .core-values p, .core-values ul, .core-values ol { margin: 0 0 4px; }
    .core-values ul, .core-values ol { padding-left: 14px; }
    .main { margin-left: 246px; margin-right: 36px; }
    .page { page-break-after: always; }
    .page-last { page-break-after: auto; }
    .tag { display: inline-block; background: {{ $navy }}; color: #fff; font-size: 10px; font-weight: bold; padding: 5px 12px; border-radius: 0 0 0 10px; float: right; }
    .eyebrow { color: {{ $accent }}; font-size: 9px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; }
    h1 { font-size: 24px; color: {{ $navy }}; margin: 6px 0 2px; }
    .role { font-size: 13px; color: {{ $accent }}; margin-bottom: 14px; }
    h2 { font-size: 13px; color: {{ $navy }}; text-transform: uppercase; letter-spacing: 1px; border-bottom: 2px solid {{ $accent }}; padding-bottom: 4px; margin: 18px 0 10px; }
    .card { background: #eef2f7; border-radius: 8px; padding: 10px 12px; margin-bottom: 8px; }
    .card-title { font-weight: bold; font-size: 11px; color: {{ $navy }}; }
    .muted { color: #6b7280; }
    .kv td { padding: 3px 8px 3px 0; vertical-align: top; }
    .kv .k { color: #6b7280; width: 80px; }
    .quote { font-size: 13px; color: {{ $navy }}; font-style: italic; border-left: 3px solid {{ $accent }}; padding-left: 10px; margin: 14px 0 4px; }
    .skill td { padding: 3px 0; }
    .dot { display: inline-block; width: 8px; height: 8px; border-radius: 4px; margin-left: 2px; }
    .dot-on { background: {{ $accent }}; }
    .dot-off { background: #d1d5db; }
    .empty { color: #9ca3af; font-style: italic; }
    .badge { font-size: 8px; background: #fde68a; color: #92400e; padding: 1px 5px; border-radius: 4px; font-weight: normal; }
    table { width: 100%; border-collapse: collapse; }
    .footer { position: fixed; bottom: -24px; left: 246px; right: 36px; font-size: 8px; color: #9ca3af; text-align: right; }
</style>
</head>
<body>
<div class="sidebar">
    @if ($logo)
        <img class="logo" src="{{ $logo }}" alt="logo">
    @endif
    @if ($photo)
        <img class="photo" src="{{ $photo }}" alt="photo">
    @else
        <div class="photo-ph">{{ mb_substr($identity['name'], 0, 1) }}</div>
    @endif
    <div class="side-name">{{ $identity['name'] }}</div>
    <div class="side-role">{{ $identity['position'] ?? '—' }}</div>

    <div class="side-h">Contact</div>
    @foreach (['Email' => $identity['email'], 'Phone' => $identity['phone'], 'Address' => $identity['address']] as $label => $value)
        <div class="side-row"><div class="side-label">{{ $label }}</div>{{ $value ?? '—' }}</div>
    @endforeach

    @if ($profile['interests'])
        <div class="side-h">Interests</div>
        @foreach ($profile['interests'] as $interest)<span class="chip">{{ $interest }}</span>@endforeach
    @endif

    @if ($profile['core_values'])
        <div class="side-h">Core Values</div>
        {{-- Sanitized on save by CompanyProfileController (Purify). --}}
        <div class="core-values">{!! $profile['core_values'] !!}</div>
    @endif
</div>

<div class="footer">{{ config('app.name') }} · Employee Profile · Generated {{ now()->format('M d, Y') }}</div>

<div class="main">
    {{-- Page 1: Personal --}}
    <div class="page">
        <span class="tag">{{ $identity['employee_number'] ?? '—' }} | EMPLOYEE PROFILE</span>
        <div class="eyebrow">Page 1 · Personal Details</div>
        <h1>{{ $identity['name'] }}</h1>
        <div class="role">{{ $identity['position'] ?? 'No position' }}</div>

        <table class="kv">
            <tr><td class="k">Employee ID</td><td>{{ $identity['employee_number'] ?? '—' }}</td><td class="k">Date Hired</td><td>{{ $identity['hire_date'] ?? '—' }}</td></tr>
            <tr><td class="k">Department</td><td>{{ $identity['department'] ?? '—' }}</td><td class="k">Reports To</td><td>{{ $identity['reports_to'] ?? '—' }}</td></tr>
            <tr><td class="k">Birthdate</td><td>{{ $identity['birthdate'] ?? '—' }}</td><td class="k">Civil Status</td><td>{{ $identity['civil_status'] ?? '—' }}</td></tr>
            <tr><td class="k">Status</td><td colspan="3">{{ $identity['employment_status'] }}</td></tr>
        </table>

        @if ($profile['personal_quote'])
            <div class="quote">“{{ $profile['personal_quote'] }}”</div>
        @endif

        <h2>About Me</h2>
        @if ($profile['about_me'])
            <div>{!! nl2br(e($profile['about_me'])) !!}</div>
        @else
            <div class="empty">Not written yet.</div>
        @endif

        <h2>Skills</h2>
        @forelse ($profile['skills'] as $skill)
            <table class="skill"><tr>
                <td>{{ $skill['name'] }}</td>
                <td style="width:80px;text-align:right;">
                    @if ($skill['level'])
                        @for ($i = 1; $i <= 5; $i++)<span class="dot {{ $i <= $skill['level'] ? 'dot-on' : 'dot-off' }}"></span>@endfor
                    @endif
                </td>
            </tr></table>
        @empty
            <div class="empty">No skills recorded yet.</div>
        @endforelse
    </div>

    {{-- Page 2: Education --}}
    <div class="page">
        <div class="eyebrow">Page 2</div>
        <h2>Educational Background</h2>
        @forelse ($profile['educations'] as $education)
            <div class="card">
                <div class="card-title">{{ $education['course'] ?: $education['level'] }}</div>
                <div>{{ $education['school'] }}</div>
                <div class="muted">{{ collect([$education['level'], $education['period'], $education['year_graduated'] ? 'Graduated '.$education['year_graduated'] : null])->filter()->implode(' · ') }}</div>
                @if ($education['honors'])<div>Honors: {{ $education['honors'] }}</div>@endif
            </div>
        @empty
            <div class="empty">No education recorded yet.</div>
        @endforelse
    </div>

    {{-- Page 3: Work Experience --}}
    <div class="page">
        <div class="eyebrow">Page 3</div>
        <h2>Work Experience</h2>
        @forelse ($profile['work'] as $job)
            <div class="card">
                <div class="card-title">{{ $job['title'] }}</div>
                <div>{{ $job['organization'] }}</div>
                <div class="muted">{{ collect([$job['period'], $job['status']])->filter()->implode(' · ') }}</div>
            </div>
        @empty
            <div class="empty">No work experience recorded yet.</div>
        @endforelse
    </div>

    {{-- Page 4: Trainings & Certificates --}}
    <div class="page">
        <div class="eyebrow">Page 4</div>
        <h2>Trainings</h2>
        @forelse ($profile['trainings'] as $training)
            <div class="card">
                <div class="card-title">{{ $training['title'] }}</div>
                <div class="muted">{{ collect([$training['period'], $training['hours'] ? $training['hours'].' hrs' : null, $training['type'], $training['conducted_by']])->filter()->implode(' · ') }}</div>
            </div>
        @empty
            <div class="empty">No trainings recorded yet.</div>
        @endforelse

        <h2>Certificates &amp; Licenses</h2>
        @forelse ($profile['certificates'] as $certificate)
            <div class="card">
                <div class="card-title">{{ $certificate['title'] }}</div>
                <div class="muted">{{ collect([$certificate['rating'] ? 'Rating '.$certificate['rating'] : null, $certificate['license_number'] ? 'License '.$certificate['license_number'] : null, $certificate['valid_until'] ? 'Valid until '.$certificate['valid_until'] : null])->filter()->implode(' · ') }}</div>
            </div>
        @empty
            <div class="empty">No certificates recorded yet.</div>
        @endforelse
    </div>

    {{-- Page 5: Achievements --}}
    <div class="page-last">
        <div class="eyebrow">Page 5</div>
        <h2>Achievements &amp; Accomplishments</h2>
        @forelse ($profile['awards'] as $award)
            <div class="card">
                <div class="card-title">{{ $award['title'] }} @unless ($award['is_published'])<span class="badge">Unpublished</span>@endunless</div>
                <div class="muted">{{ $award['period'] }}</div>
                @if ($award['citation'])<div>{{ $award['citation'] }}</div>@endif
            </div>
        @empty
            <div class="empty">No awards yet.</div>
        @endforelse

        @if ($profile['honors'])
            <h2>Academic Honors</h2>
            @foreach ($profile['honors'] as $honor)
                <div class="card">
                    <div class="card-title">{{ $honor['honors'] }}</div>
                    <div class="muted">{{ collect([$honor['school'], $honor['year']])->filter()->implode(' · ') }}</div>
                </div>
            @endforeach
        @endif
    </div>
</div>
</body>
</html>
