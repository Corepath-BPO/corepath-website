@php
    /** @var array<string, mixed> $form */
    $navy = '#0b2545';
    $accent = '#7bc043';
    $pct = fn ($value) => $value === null ? '—' : number_format((float) $value, 2).'%';
    $num = fn ($value) => $value === null ? '—' : number_format((float) $value, 2);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Semi-Annual Performance Appraisal — {{ $form['employee']['name'] }}</title>
<style>
    @page { margin: 28px 30px 36px 30px; }
    body { margin: 0; font-family: 'DejaVu Sans', sans-serif; font-size: 8.5px; color: #1f2937; }
    h1 { font-size: 16px; color: {{ $navy }}; margin: 0; }
    h2 { font-size: 10.5px; color: #fff; background: {{ $navy }}; text-transform: uppercase; letter-spacing: 1px; padding: 5px 8px; margin: 14px 0 0; }
    h3 { font-size: 9px; color: {{ $navy }}; text-transform: uppercase; letter-spacing: .5px; border-bottom: 1.5px solid {{ $accent }}; padding-bottom: 3px; margin: 10px 0 4px; }
    .lede { color: #4b5563; font-size: 8px; margin: 4px 0 6px; }
    table { width: 100%; border-collapse: collapse; }
    .grid th, .grid td { border: 1px solid #cbd5e1; padding: 4px 5px; vertical-align: top; text-align: left; }
    .grid th { background: #eef2f7; color: {{ $navy }}; font-size: 8px; text-transform: uppercase; }
    .c { text-align: center !important; }
    .r { text-align: right !important; }
    .b { font-weight: bold; }
    .muted { color: #6b7280; }
    .small { font-size: 7.5px; }
    ul { margin: 0; padding-left: 10px; }
    li { margin: 0 0 1px; }
    .head td { vertical-align: top; }
    .eyebrow { color: {{ $accent }}; font-size: 8px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; }
    .draft { display: inline-block; background: #fde68a; color: #92400e; font-weight: bold; padding: 2px 8px; border-radius: 4px; font-size: 9px; }
    .total td { background: #f8fafc; font-weight: bold; }
    .result { border: 2px solid {{ $navy }}; padding: 8px 10px; margin-top: 8px; }
    .result .big { font-size: 18px; font-weight: bold; color: {{ $navy }}; }
    .result .band { font-size: 12px; font-weight: bold; color: {{ $accent }}; }
    .box { border: 1px solid #cbd5e1; padding: 6px 8px; min-height: 28px; white-space: pre-line; }
    .sign td { padding-top: 26px; width: 33%; }
    .sign .line { border-top: 1px solid #1f2937; padding-top: 3px; margin-right: 16px; }
    .page-break { page-break-before: always; }
    .footer { position: fixed; bottom: -22px; left: 0; right: 0; font-size: 7px; color: #9ca3af; text-align: right; }
</style>
</head>
<body>
<div class="footer">{{ $form['employee']['name'] }} · {{ $form['period_label'] }} · printed {{ now()->format('M j, Y') }}</div>

<table class="head">
    <tr>
        <td>
            <div class="eyebrow">CorePath · Semiannual Performance Management</div>
            <h1>Performance Evaluation &amp; Development Assessment</h1>
        </td>
        <td class="r">
            @if ($form['is_draft'])
                <span class="draft">DRAFT — not yet released</span>
            @else
                <span class="muted">{{ $form['status_label'] }}</span>
            @endif
        </td>
    </tr>
</table>

<table class="grid" style="margin-top: 8px;">
    <tr>
        <th style="width: 14%;">Employee</th><td class="b">{{ $form['employee']['name'] }}</td>
        <th style="width: 14%;">Position</th><td>{{ $form['employee']['position'] ?? '—' }}</td>
    </tr>
    <tr>
        <th>Period</th><td>{{ $form['half_label'] }} · {{ $form['period_label'] }}</td>
        <th>Evaluated by</th><td>{{ $form['evaluated_by'] ?? '—' }}</td>
    </tr>
</table>

{{-- Performance KPI — 75% --}}
<h2>Performance KPI — {{ rtrim(rtrim(number_format($form['kpi']['weight'], 2), '0'), '.') }}%</h2>
<table style="margin-top: 6px;">
    <tr>
        @foreach ($form['kpi']['quarters'] as $quarter)
            <td style="width: 50%; vertical-align: top; {{ $loop->first ? 'padding-right: 6px;' : 'padding-left: 6px;' }}">
                <table class="grid">
                    <tr><th>{{ $quarter['label'] }}</th><th>Description</th><th class="r">Rate</th></tr>
                    @foreach ($quarter['months'] as $month)
                        <tr>
                            <td>{{ $month['month'] }}</td>
                            <td>{{ $month['band'] ?? '—' }}</td>
                            <td class="r">{{ $month['percent'] === null ? '—' : number_format($month['percent'], 2).'%' }}</td>
                        </tr>
                    @endforeach
                </table>
            </td>
        @endforeach
    </tr>
</table>
<table class="grid" style="margin-top: 4px;">
    <tr class="total">
        <td>{{ $form['half_label'] }} Performance Rating</td>
        <td class="r" style="width: 14%;">{{ $pct($form['kpi']['percent']) }}</td>
        <td style="width: 22%;">{{ $form['kpi']['band'] ?? '—' }}</td>
    </tr>
</table>

{{-- Core Competencies — 25% --}}
<h2>Core Competencies — {{ rtrim(rtrim(number_format($form['competency']['weight'], 2), '0'), '.') }}%</h2>
<div class="lede">The essential professional behaviors, capabilities and workplace attributes expected of every CorePath employee, regardless of position or department. Only the supervisor's assessment counts toward the score.</div>

@foreach ($form['groups'] as $group)
    <h3>{{ $group['name'] }}</h3>
    <table class="grid">
        <tr>
            <th style="width: 15%;">Competency</th>
            <th style="width: 27%;">Description</th>
            <th style="width: 25%;">Self-Assessment</th>
            <th style="width: 25%;">Supervisor's Assessment</th>
            <th class="c" style="width: 8%;">Score</th>
        </tr>
        @foreach ($group['competencies'] as $competency)
            <tr>
                <td class="b">{{ $competency['name'] }}</td>
                <td class="small">
                    <ul>@foreach ($competency['indicators'] as $indicator)<li>{{ $indicator }}</li>@endforeach</ul>
                </td>
                <td class="small">
                    <div class="b">{{ $competency['self_rating'] ?? '—' }}{{ $competency['self_rating'] ? ' of 5' : '' }}</div>
                    @if ($competency['self_markers'])<div class="muted">{{ implode(', ', $competency['self_markers']) }}</div>@endif
                    @if ($competency['self_remarks'])<div style="margin-top: 2px;"><span class="muted">Evidence:</span> {{ $competency['self_remarks'] }}</div>@endif
                </td>
                <td class="small">
                    <div class="b">{{ $competency['rating'] ?? '—' }}{{ $competency['rating'] ? ' of 5' : '' }}</div>
                    @if ($competency['markers'])<div class="muted">{{ implode(', ', $competency['markers']) }}</div>@endif
                    @if ($competency['remarks'])<div style="margin-top: 2px;"><span class="muted">Evidence:</span> {{ $competency['remarks'] }}</div>@endif
                </td>
                <td class="c b">{{ $competency['score'] === null ? '—' : number_format($competency['score'], 2) }}</td>
            </tr>
        @endforeach
    </table>
@endforeach

<table class="grid" style="margin-top: 6px;">
    <tr><th>Score</th><th class="r" style="width: 16%;">Rating</th><th class="r" style="width: 16%;">Weight</th><th class="r" style="width: 16%;">Points</th></tr>
    <tr>
        <td>Total Performance Score (KPI)</td>
        <td class="r">{{ $pct($form['kpi']['percent']) }}</td>
        <td class="r">{{ $pct($form['kpi']['weight']) }}</td>
        <td class="r">{{ $pct($form['kpi']['contribution']) }}</td>
    </tr>
    <tr>
        <td>Total Competency Score (supervisor) <span class="muted small">· self-assessment {{ $pct($form['competency']['self_percent']) }}, for reference</span></td>
        <td class="r">{{ $pct($form['competency']['percent']) }}</td>
        <td class="r">{{ $pct($form['competency']['weight']) }}</td>
        <td class="r">{{ $pct($form['competency']['contribution']) }}</td>
    </tr>
</table>

<div class="result">
    <table>
        <tr>
            <td style="width: 34%;">
                <div class="muted small">{{ strtoupper($form['half_label']) }} OVERALL RATING</div>
                <div class="big">{{ $pct($form['overall']['percent']) }}</div>
                <div class="band">{{ $form['overall']['band'] ?? '—' }}</div>
            </td>
            <td>{{ $form['overall']['description'] }}</td>
        </tr>
    </table>
</div>

{{-- Development Assessment --}}
<h2 class="page-break">Development Assessment</h2>
<div class="lede">Professional level and training needs: the employee's demonstrated professional maturity, competency gaps and the development that fits them. These ratings do not count toward the score.</div>

@foreach ($form['groups'] as $group)
    <h3>{{ $group['name'] }}</h3>
    <table class="grid">
        <tr>
            <th style="width: 24%;">Competency</th>
            <th>Self-Assessment</th>
            <th>Supervisor's Assessment</th>
        </tr>
        @foreach ($group['competencies'] as $competency)
            <tr>
                <td class="b">{{ $competency['name'] }}</td>
                <td>{{ $competency['development_self_level'] ?? '—' }}@if ($competency['development_self_rating']) <span class="muted">({{ $competency['development_self_rating'] }})</span>@endif</td>
                <td>{{ $competency['development_level'] ?? '—' }}@if ($competency['development_rating']) <span class="muted">({{ $competency['development_rating'] }})</span>@endif</td>
            </tr>
        @endforeach
    </table>
@endforeach

<table class="grid" style="margin-top: 6px;">
    <tr><th>Professional Level</th><th class="r" style="width: 16%;">Average</th><th style="width: 30%;">Level</th></tr>
    <tr>
        <td>Self-Assessment</td>
        <td class="r">{{ $num($form['development']['self_average']) }}</td>
        <td class="b">{{ $form['development']['self_level'] ?? '—' }}</td>
    </tr>
    <tr>
        <td>Supervisor's Assessment</td>
        <td class="r">{{ $num($form['development']['supervisor_average'] ?? null) }}</td>
        <td class="b">{{ $form['development']['supervisor_level'] ?? '—' }}</td>
    </tr>
</table>

<h3>Training needs</h3>
<div class="box">{{ $form['training_needs'] ?: '—' }}</div>
<h3>Development notes</h3>
<div class="box">{{ $form['development_notes'] ?: '—' }}</div>

{{-- The year: kept whole, so its heading never ends a page alone. --}}
<div style="page-break-inside: avoid;">
<h2>{{ $form['year']['year'] }} Overall Performance Rating</h2>
<table class="grid" style="margin-top: 6px;">
    <tr><th>Half</th><th class="r" style="width: 18%;">Rating</th><th style="width: 30%;">Description</th></tr>
    @foreach ($form['year']['halves'] as $half)
        <tr>
            <td>{{ $half['label'] }}</td>
            <td class="r">{{ $pct($half['overall_percent']) }}</td>
            <td>{{ $half['band'] ?? '—' }}</td>
        </tr>
    @endforeach
    <tr class="total">
        <td>Overall Performance Rating @unless ($form['year']['complete'])<span class="muted small">(one half so far)</span>@endunless</td>
        <td class="r">{{ $pct($form['year']['annual_percent']) }}</td>
        <td>{{ $form['year']['annual_band'] ?? '—' }}</td>
    </tr>
</table>
</div>

<h3>Supervisor's remarks</h3>
<div class="box">{{ $form['overall_remarks'] ?: '—' }}</div>
<h3>Employee's remarks</h3>
<div class="box">{{ $form['self_remarks'] ?: '—' }}</div>
<h3>Recommendation</h3>
<div class="box">{{ $form['recommendation'] ?? '—' }}</div>

<table class="sign">
    <tr>
        <td><div class="line">Employee @if ($form['acknowledged_at'])<span class="muted">· acknowledged {{ $form['acknowledged_at'] }}</span>@endif</div></td>
        <td><div class="line">Supervisor @if ($form['evaluated_by'])<span class="muted">· {{ $form['evaluated_by'] }}</span>@endif</div></td>
        <td><div class="line">HR @if ($form['released_at'])<span class="muted">· released {{ $form['released_at'] }}</span>@endif</div></td>
    </tr>
</table>
</body>
</html>
