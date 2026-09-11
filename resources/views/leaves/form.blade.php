<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'DejaVu Sans', sans-serif;
            color: #1f2b3a;
            font-size: 11px;
            line-height: 1.4;
        }
        .page { padding: 32px 40px 48px; }

        /* Header */
        .header {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        .header td { vertical-align: middle; }
        .logo { height: 44px; }
        .doc-title {
            text-align: right;
            color: #0b2545;
            font-size: 19px;
            font-weight: bold;
        }
        .doc-sub {
            text-align: right;
            color: #7bc043;
            font-size: 9px;
            letter-spacing: 2px;
            text-transform: uppercase;
            font-weight: bold;
        }
        .rule { height: 3px; background: #7bc043; margin: 8px 0 4px; }
        .ref {
            color: #6b7a8d;
            font-size: 9px;
            margin-bottom: 14px;
        }
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 10px;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: .5px;
        }
        .badge-approved { background: #e6f4d9; color: #4d7c1a; }
        .badge-pending { background: #fdf0d5; color: #b07b12; }
        .badge-rejected { background: #fbe2e2; color: #b42318; }

        /* Sections */
        .section-bar {
            background: #0b2545;
            color: #fff;
            padding: 5px 10px;
            font-size: 10px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin: 16px 0 0;
        }
        .panel {
            border: 1px solid #e2e8f0;
            border-top: none;
            padding: 10px 12px;
        }
        .kv { width: 100%; border-collapse: collapse; }
        .kv td { padding: 5px 4px; vertical-align: top; }
        .k {
            color: #6b7a8d;
            font-size: 8.5px;
            text-transform: uppercase;
            letter-spacing: .5px;
            width: 130px;
        }
        .v { border-bottom: 1px solid #d7dee6; font-size: 11px; padding-bottom: 3px; }
        .box {
            display: inline-block;
            width: 12px; height: 12px;
            border: 1.3px solid #0b2545;
            text-align: center;
            line-height: 11px;
            font-weight: bold;
            color: #7bc043;
            margin-right: 4px;
        }
        .types td { padding: 3px 4px; font-size: 10.5px; }
        .reason-box {
            border: 1px solid #d7dee6;
            border-radius: 4px;
            padding: 8px 10px;
            min-height: 42px;
            font-size: 11px;
        }
        .sign { border-bottom: 1px solid #0b2545; height: 26px; }
        .footer {
            margin-top: 22px;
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
    $emp = $leave->user->employee;
    $posDept = trim(($emp?->position?->title ?? '').(($emp?->position && $emp?->department) ? '  /  ' : '').($emp?->department?->name ?? ''));
    $status = $leave->status->value;
    $pay = $leave->pay_status?->value;
    $badge = ['approved' => 'badge-approved', 'rejected' => 'badge-rejected'][$status] ?? 'badge-pending';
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
            </td>
            <td>
                <div class="doc-sub">{{ config('app.name') }}</div>
                <div class="doc-title">Leave Application</div>
            </td>
        </tr>
    </table>
    <div class="rule"></div>
    <table style="width:100%;">
        <tr>
            <td class="ref">Reference&nbsp;#{{ str_pad((string) $leave->id, 5, '0', STR_PAD_LEFT) }} &middot; Filed {{ $leave->created_at?->format('M d, Y') }}</td>
            <td style="text-align:right;">
                <span class="badge {{ $badge }}">{{ $leave->status->label() }}</span>
            </td>
        </tr>
    </table>

    <div class="section-bar">Employee Information</div>
    <div class="panel">
        <table class="kv">
            <tr>
                <td class="k">Employee Name</td>
                <td class="v">{{ $leave->user->name }}</td>
                <td class="k">Employee ID</td>
                <td class="v">{{ $emp?->employee_number ?: '—' }}</td>
            </tr>
            <tr>
                <td class="k">Position / Department</td>
                <td class="v">{{ $posDept ?: '—' }}</td>
                <td class="k">Date Filed</td>
                <td class="v">{{ $leave->created_at?->format('M d, Y') }}</td>
            </tr>
        </table>
    </div>

    <div class="section-bar">Leave Details</div>
    <div class="panel">
        <div class="k" style="margin-bottom:4px;">Type of Leave</div>
        <table class="types" style="width:100%;">
            <tr>
                @foreach ($leaveTypes as $i => $type)
                    @continue($type->value === 'others')
                    <td>{!! $check($leave->leave_type === $type) !!}{{ $type->label() }}</td>
                    @if (($i + 1) % 4 === 0)
            </tr><tr>
                    @endif
                @endforeach
                <td colspan="2">
                    {!! $check($leave->leave_type->value === 'others') !!}Others:
                    <span style="border-bottom:1px solid #d7dee6;display:inline-block;min-width:120px;">{{ $leave->leave_type_other }}</span>
                </td>
            </tr>
        </table>

        <table class="kv" style="margin-top:8px;">
            <tr>
                <td class="k">From</td>
                <td class="v">{{ $leave->start_date->format('M d, Y') }}</td>
                <td class="k">To</td>
                <td class="v">{{ $leave->end_date->format('M d, Y') }}</td>
                <td class="k" style="width:70px;">Total Days</td>
                <td class="v" style="font-weight:bold;">{{ $leave->formattedDays() }}</td>
            </tr>
            @if ($leave->day_portion->isHalfDay())
                <tr>
                    <td class="k">Duration</td>
                    <td class="v" colspan="5">{{ $leave->day_portion->label() }}</td>
                </tr>
            @endif
        </table>

        <div class="k" style="margin:10px 0 4px;">Reason for Leave</div>
        <div class="reason-box">{{ $leave->reason }}</div>

        <table class="kv" style="margin-top:8px;">
            <tr>
                <td class="k">Work Covered By</td>
                <td class="v">{{ $leave->work_covered_by ?: '—' }}</td>
            </tr>
        </table>
    </div>

    <div class="section-bar">Immediate Supervisor Review</div>
    <div class="panel">
        <table class="types" style="width:100%;">
            <tr>
                <td style="width:50%;">{!! $check(false) !!}Recommended</td>
                <td>{!! $check(false) !!}Not Recommended</td>
            </tr>
        </table>
        <table class="kv" style="margin-top:6px;">
            <tr><td class="k">Remarks</td><td class="v">&nbsp;</td></tr>
            <tr>
                <td class="k">Supervisor Signature</td>
                <td><div class="sign"></div></td>
                <td class="k" style="width:70px;">Date</td>
                <td><div class="sign"></div></td>
            </tr>
        </table>
    </div>

    <div class="section-bar">HR / Management Approval</div>
    <div class="panel">
        <table class="types" style="width:100%;">
            <tr>
                <td style="width:34%;">{!! $check($status === 'approved' && $pay === 'with_pay') !!}Approved with Pay</td>
                <td style="width:36%;">{!! $check($status === 'approved' && $pay === 'without_pay') !!}Approved without Pay</td>
                <td>{!! $check($status === 'rejected') !!}Disapproved</td>
            </tr>
        </table>
        <table class="kv" style="margin-top:6px;">
            @if ($leave->charged_days !== null)
                <tr>
                    <td class="k">Days Charged to Credits</td>
                    <td class="v" colspan="3">
                        {{ number_format($leave->charged_days, 2) }}
                        @if ($leave->charged_days != $leave->days)
                            <span style="color:#5b6672;">of the {{ $leave->formattedDays() }} filed</span>
                        @endif
                    </td>
                </tr>
            @endif
            <tr>
                <td class="k">Leave Balance Before</td>
                <td class="v">{{ $leave->leave_balance_before ?? '—' }}</td>
                <td class="k">Leave Balance After</td>
                <td class="v">{{ $leave->leave_balance_after ?? '—' }}</td>
            </tr>
            <tr>
                <td class="k">Remarks</td>
                <td class="v" colspan="3">{{ $leave->review_note ?: '—' }}</td>
            </tr>
            <tr>
                <td class="k">Authorized Signatory</td>
                <td class="v">{{ $leave->reviewer?->name ?: '' }}</td>
                <td class="k" style="width:70px;">Date</td>
                <td class="v">{{ $leave->reviewed_at?->format('M d, Y') }}</td>
            </tr>
        </table>
    </div>

    <div class="footer">
        Generated by {{ config('app.name') }} HR Portal &middot; {{ now()->format('M d, Y g:i A') }}
    </div>
</div>
</body>
</html>
