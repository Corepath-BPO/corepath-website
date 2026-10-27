<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        /* Every page gets the same edge, not only the first. */
        @page { margin: 26px 0 28px; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'DejaVu Sans', sans-serif;
            color: #1f2b3a;
            font-size: 10.5px;
            line-height: 1.4;
        }
        .page { padding: 4px 40px 12px; }

        /* Header */
        .header { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        .header td { vertical-align: middle; }
        .logo { height: 44px; }
        .address { color: #6b7a8d; font-size: 8.5px; line-height: 1.35; margin-top: 3px; }
        .doc-title { text-align: right; color: #0b2545; font-size: 19px; font-weight: bold; }
        .doc-sub {
            text-align: right;
            color: #7bc043;
            font-size: 9px;
            letter-spacing: 2px;
            text-transform: uppercase;
            font-weight: bold;
        }
        .rule { height: 3px; background: #7bc043; margin: 8px 0 4px; }
        .ref { color: #6b7a8d; font-size: 9px; margin-bottom: 4px; }

        /* Sections */
        .section-bar {
            background: #0b2545;
            color: #fff;
            padding: 5px 10px;
            font-size: 9.5px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin: 12px 0 0;
            /* A heading never ends a page without the section it heads. */
            page-break-after: avoid;
        }
        .panel { border: 1px solid #e2e8f0; border-top: none; padding: 9px 12px; page-break-inside: avoid; }
        .kv { width: 100%; border-collapse: collapse; }
        .kv td { padding: 4px 4px; vertical-align: top; }
        .k {
            color: #6b7a8d;
            font-size: 8.5px;
            text-transform: uppercase;
            letter-spacing: .5px;
            width: 120px;
        }
        .v { border-bottom: 1px solid #d7dee6; font-size: 10.5px; padding-bottom: 3px; }
        .box {
            display: inline-block;
            width: 11px; height: 11px;
            border: 1.3px solid #0b2545;
            text-align: center;
            line-height: 10px;
            font-weight: bold;
            color: #7bc043;
            margin-right: 4px;
        }
        .checks td { padding: 3px 4px; font-size: 10px; vertical-align: top; }
        .text-box {
            border: 1px solid #d7dee6;
            border-radius: 4px;
            padding: 7px 10px;
            min-height: 36px;
        }
        .muted { color: #5b6672; }
        .small { font-size: 9px; }
        .sign { border-bottom: 1px solid #0b2545; height: 24px; }
        .footer {
            margin-top: 16px;
            border-top: 1px solid #e2e8f0;
            padding-top: 8px;
            color: #9aa7b5;
            font-size: 8px;
            text-align: center;
        }
    </style>
</head>
@php
    $check = fn (bool $on) => '<span class="box">'.($on ? '&times;' : '').'</span>';
    $employee = $record->employee;
    $isNte = $record->action === \App\Enums\DisciplinaryAction::Nte;
    $evidence = $record->evidence_sources ?? [];
    $violations = $record->probable_violations ?? [];
    $issuedOn = $record->created_at?->format('F j, Y');
@endphp
<body>
<div class="page">
    <table class="header">
        <tr>
            <td>
                @if ($logo)
                    <img class="logo" src="{{ $logo }}" alt="logo">
                @else
                    <span style="font-size:18px;font-weight:bold;color:#0b2545;">{{ config('app.name') }}</span>
                @endif
                <div class="address">
                    2nd Floor Pormento Building<br>
                    Fag Street, Poblacion II<br>
                    Oroquieta City, Misamis Occidental
                </div>
            </td>
            <td>
                <div class="doc-sub">{{ config('app.name') }}</div>
                <div class="doc-title">{{ $isNte ? 'Notice to Explain' : $record->actionLabel() }}</div>
            </td>
        </tr>
    </table>
    <div class="rule"></div>
    <div class="ref">Control No. {{ $record->control_number ?: '—' }} &middot; Issued {{ $issuedOn }}</div>

    <div class="section-bar">I. Employee Information</div>
    <div class="panel">
        <table class="kv">
            <tr>
                <td class="k">Date</td>
                <td class="v">{{ $issuedOn }}</td>
                <td class="k">Employee No.</td>
                <td class="v">{{ $employee->employee_number ?: '—' }}</td>
            </tr>
            <tr>
                <td class="k">Employee Name</td>
                <td class="v" colspan="3">{{ $employee->displayName() }}</td>
            </tr>
            <tr>
                <td class="k">Position</td>
                <td class="v">{{ $employee->position?->title ?: '—' }}</td>
                <td class="k">Department / Unit</td>
                <td class="v">{{ $employee->department?->name ?: '—' }}</td>
            </tr>
        </table>
        {{-- Not kept in the system: ticked by hand on the printed copy. --}}
        <table class="checks" style="margin-top:4px;">
            <tr>
                <td class="k" style="width:120px;">Employment Status</td>
                <td>{!! $check(false) !!}Probationary</td>
                <td>{!! $check(false) !!}Regular</td>
                <td>{!! $check(false) !!}Contractual</td>
                <td>{!! $check(false) !!}Other: ____________</td>
            </tr>
        </table>
    </div>

    <div class="section-bar">II. Record / Report Reference</div>
    <div class="panel">
        <div class="small muted" style="margin-bottom:4px;">This notice is based on the following record or document:</div>
        <table class="checks" style="width:100%;">
            @foreach (array_chunk($evidenceSources, 3) as $row)
                <tr>
                    @foreach ($row as $source)
                        <td style="width:33%;">{!! $check(in_array($source->value, $evidence, true)) !!}{{ $source->label() }}</td>
                    @endforeach
                </tr>
            @endforeach
            <tr>
                <td colspan="3">{!! $check(filled($record->evidence_other)) !!}Other: {{ $record->evidence_other }}</td>
            </tr>
        </table>
        <table class="kv" style="margin-top:4px;">
            <tr>
                <td class="k">Reference Details</td>
                <td class="v">{{ $record->reference_details ?: '' }}&nbsp;</td>
            </tr>
        </table>
    </div>

    <div class="section-bar">III. Incident Details</div>
    <div class="panel">
        <table class="kv">
            <tr>
                <td class="k">Date of Incident</td>
                <td class="v">{{ $record->incidentPeriod() }}</td>
                <td class="k">Location</td>
                <td class="v">{{ $record->incident_location ?: '—' }}</td>
            </tr>
            <tr>
                <td class="k">Type of Offense</td>
                <td class="v" colspan="3">{{ $record->offense->label() }}</td>
            </tr>
        </table>
        <div class="k" style="margin:8px 0 4px;">Detailed Description of the Incident</div>
        <div class="text-box">{!! nl2br(e($record->description ?: 'See the attached document.')) !!}</div>
    </div>

    <div class="section-bar">IV. Probable Violation</div>
    <div class="panel">
        <div class="small muted" style="margin-bottom:4px;">If proven, this act may constitute a violation of:</div>
        <table class="checks" style="width:100%;">
            @foreach (array_chunk($probableViolations, 3) as $row)
                <tr>
                    @foreach ($row as $violation)
                        <td style="width:33%;">{!! $check(in_array($violation->value, $violations, true)) !!}{{ $violation->label() }}</td>
                    @endforeach
                </tr>
            @endforeach
            <tr>
                <td colspan="3">{!! $check(filled($record->violation_other)) !!}Other: {{ $record->violation_other }}</td>
            </tr>
        </table>
        @if (filled($record->policy_provisions))
            <div class="k" style="margin:8px 0 4px;">Specific Provision of the Code of Conduct / HR Policy</div>
            <div class="text-box">{!! nl2br(e($record->policy_provisions)) !!}</div>
        @endif
    </div>

    @if ($isNte)
        <div class="section-bar">V. Probable Penalty</div>
        <div class="panel">
            <table class="checks" style="width:100%;">
                @foreach (array_chunk($probablePenalties, 4) as $row)
                    <tr>
                        @foreach ($row as $penalty)
                            <td style="width:25%;">
                                {!! $check($record->probable_penalty === $penalty) !!}{{ $penalty->label() }}@if ($record->probable_penalty === $penalty && filled($record->probable_penalty_detail)): {{ $record->probable_penalty_detail }}@endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </table>
            <div class="small muted" style="margin-top:4px;">The final decision will depend on the results of the investigation and management's evaluation.</div>
        </div>

        <div class="section-bar">VI. Directive to Explain</div>
        <div class="panel">
            You are required to submit a written explanation within five (5) calendar days from receipt of this Notice to Explain.
            Your explanation should include a clear and detailed defense, supporting documents or evidence (if any), and the names of witnesses (if any).
        </div>

        <div class="section-bar">VII. Waiver Clause</div>
        <div class="panel small">
            Failure to submit an explanation within the prescribed period may be considered a waiver of your opportunity to be heard.
            The Company may proceed with its evaluation and decision based on the available records and evidence.
            If necessary, you may be called to an Administrative Hearing / Conference, which will be communicated to you in a separate written notice.
        </div>

        <div class="section-bar">VIII. Reminder</div>
        <div class="panel small">
            This Notice to Explain is not a final decision. It is part of the due process intended to give you an opportunity to present your side before the Company takes final action.
        </div>
    @else
        <div class="section-bar">V. Decision</div>
        <div class="panel">
            <table class="kv">
                <tr>
                    <td class="k">Action Taken</td>
                    <td class="v">{{ $record->actionLabel() }}</td>
                    <td class="k">Effective</td>
                    <td class="v">{{ $record->effective_on?->format('F j, Y') ?: '—' }}</td>
                </tr>
            </table>
            @if (filled($record->corrective_action))
                <div class="k" style="margin:8px 0 4px;">What Is Expected Now</div>
                <div class="text-box">{!! nl2br(e($record->corrective_action)) !!}</div>
            @endif
        </div>
    @endif

    <div class="section-bar">Acknowledgment of Receipt</div>
    <div class="panel">
        <div style="margin-bottom:6px;">
            I, <span style="border-bottom:1px solid #0b2545;display:inline-block;min-width:220px;">&nbsp;</span>,
            acknowledge that I received this notice today and understood its contents.
        </div>
        <table class="kv">
            <tr>
                <td class="k">Employee Signature</td>
                <td><div class="sign"></div></td>
                <td class="k" style="width:50px;">Date</td>
                <td><div class="sign"></div></td>
            </tr>
        </table>
        <table class="checks" style="margin-top:4px;">
            <tr>
                <td>{!! $check(false) !!}Refused to sign (witness required)</td>
                <td>Witness Name &amp; Signature: ______________________________</td>
            </tr>
        </table>
        @if ($record->acknowledged_at)
            <div class="small muted" style="margin-top:4px;">Acknowledged in the HR portal on {{ $record->acknowledged_at->format('F j, Y') }}.</div>
        @endif
    </div>

    <div class="section-bar">Issued By</div>
    <div class="panel">
        <table class="kv">
            <tr>
                <td class="k">Head / Manager</td>
                <td class="v">{{ $record->issuer?->name }}&nbsp;</td>
                <td class="k" style="width:50px;">Date</td>
                <td class="v">{{ $issuedOn }}</td>
            </tr>
            <tr>
                <td class="k">HR</td>
                <td class="v">&nbsp;</td>
                <td class="k" style="width:50px;">Date</td>
                <td class="v">&nbsp;</td>
            </tr>
        </table>
    </div>

    <div class="section-bar">For Internal HR Use Only</div>
    <div class="panel small">
        <table class="checks" style="width:100%;">
            <tr>
                <td style="width:50%;">{!! $check($record->hasReplied()) !!}Employee explanation received on: {{ $record->replied_at?->format('M j, Y') ?? '__________' }}</td>
                <td>{!! $check($record->isReviewed()) !!}Final decision issued on: {{ $record->reviewed_at?->format('M j, Y') ?? '__________' }}</td>
            </tr>
            <tr>
                <td>{!! $check(false) !!}Administrative hearing required: &nbsp;{!! $check(false) !!}Yes &nbsp;{!! $check(false) !!}No</td>
                <td>{!! $check(false) !!}Case closed on: __________</td>
            </tr>
        </table>
    </div>

    <div class="footer">
        Control No. {{ $record->control_number ?: '—' }} &middot; Generated by {{ config('app.name') }} HR Portal &middot; {{ now()->format('M d, Y g:i A') }}
    </div>
</div>
</body>
</html>
