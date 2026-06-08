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

        .header { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        .header td { vertical-align: middle; }
        .logo { height: 44px; }
        .doc-title { text-align: right; color: #0b2545; font-size: 19px; font-weight: bold; }
        .doc-sub {
            text-align: right; color: #7bc043; font-size: 9px;
            letter-spacing: 2px; text-transform: uppercase; font-weight: bold;
        }
        .rule { height: 3px; background: #7bc043; margin: 8px 0 4px; }
        .ref { color: #6b7a8d; font-size: 9px; margin-bottom: 14px; }
        .badge {
            display: inline-block; padding: 3px 10px; border-radius: 10px;
            font-size: 9px; font-weight: bold; text-transform: uppercase; letter-spacing: .5px;
        }
        .badge-approved { background: #e6f4d9; color: #4d7c1a; }
        .badge-pending { background: #fdf0d5; color: #b07b12; }
        .badge-rejected { background: #fbe2e2; color: #b42318; }

        .section-bar {
            background: #0b2545; color: #fff; padding: 5px 10px; font-size: 10px;
            font-weight: bold; letter-spacing: 1px; text-transform: uppercase; margin: 16px 0 0;
        }
        .panel { border: 1px solid #e2e8f0; border-top: none; padding: 10px 12px; }
        .kv { width: 100%; border-collapse: collapse; }
        .kv td { padding: 5px 4px; vertical-align: top; }
        .k {
            color: #6b7a8d; font-size: 8.5px; text-transform: uppercase;
            letter-spacing: .5px; width: 130px;
        }
        .v { border-bottom: 1px solid #d7dee6; font-size: 11px; padding-bottom: 3px; }
        .box {
            display: inline-block; width: 12px; height: 12px; border: 1.3px solid #0b2545;
            text-align: center; line-height: 11px; font-weight: bold; color: #7bc043; margin-right: 4px;
        }
        .types td { padding: 3px 4px; font-size: 10.5px; }
        .reason-box {
            border: 1px solid #d7dee6; border-radius: 4px; padding: 8px 10px;
            min-height: 42px; font-size: 11px;
        }
        .amount {
            background: #f4f8ee; border: 1px solid #d7e6c4; border-radius: 4px;
            padding: 10px 12px; font-size: 13px; font-weight: bold; color: #4d7c1a; text-align: center;
        }
        .sign { border-bottom: 1px solid #0b2545; height: 26px; }
        .note {
            color: #6b7a8d; font-size: 8.5px; font-style: italic; margin-top: 4px;
        }
        .footer {
            margin-top: 22px; border-top: 1px solid #e2e8f0; padding-top: 8px;
            color: #9aa7b5; font-size: 8px; text-align: center;
        }
    </style>
</head>
@php
    $emp = $monetization->user->employee;
    $posDept = trim(($emp?->position?->title ?? '').(($emp?->position && $emp?->department) ? '  /  ' : '').($emp?->department?->name ?? ''));
    $status = $monetization->status->value;
    $badge = ['approved' => 'badge-approved', 'rejected' => 'badge-rejected'][$status] ?? 'badge-pending';
    $check = fn (bool $on) => '<span class="box">'.($on ? '&times;' : '').'</span>';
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
                <div class="doc-title">Leave Credit Monetization</div>
            </td>
        </tr>
    </table>
    <div class="rule"></div>
    <table style="width:100%;">
        <tr>
            <td class="ref">Reference&nbsp;#{{ str_pad((string) $monetization->id, 5, '0', STR_PAD_LEFT) }} &middot; Filed {{ $monetization->created_at?->format('M d, Y') }}</td>
            <td style="text-align:right;">
                <span class="badge {{ $badge }}">{{ $monetization->status->label() }}</span>
            </td>
        </tr>
    </table>

    <div class="section-bar">Employee Information</div>
    <div class="panel">
        <table class="kv">
            <tr>
                <td class="k">Employee Name</td>
                <td class="v">{{ $monetization->user->name }}</td>
                <td class="k">Employee ID</td>
                <td class="v">{{ $emp?->employee_number ?: '—' }}</td>
            </tr>
            <tr>
                <td class="k">Position / Department</td>
                <td class="v">{{ $posDept ?: '—' }}</td>
                <td class="k">Date Filed</td>
                <td class="v">{{ $monetization->created_at?->format('M d, Y') }}</td>
            </tr>
        </table>
    </div>

    <div class="section-bar">Monetization Details</div>
    <div class="panel">
        <table class="kv">
            <tr>
                <td class="k">Leave Credits to Monetize</td>
                <td style="width:60%;">
                    <div class="amount">{{ rtrim(rtrim(number_format((float) $monetization->days, 1), '0'), '.') }} day(s)</div>
                </td>
            </tr>
        </table>
        <div class="k" style="margin:10px 0 4px;">Reason / Purpose</div>
        <div class="reason-box">{{ $monetization->reason ?: '' }}</div>
        <div class="note">I hereby request to convert the above unused leave credits to their cash equivalent, subject to company policy.</div>

        <table class="kv" style="margin-top:14px;">
            <tr>
                <td class="k">Employee Signature</td>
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
                <td style="width:50%;">{!! $check($status === 'approved') !!}Approved</td>
                <td>{!! $check($status === 'rejected') !!}Disapproved</td>
            </tr>
        </table>
        <table class="kv" style="margin-top:6px;">
            <tr>
                <td class="k">Leave Balance Before</td>
                <td class="v">{{ $monetization->leave_balance_before ?? '—' }}</td>
                <td class="k">Leave Balance After</td>
                <td class="v">{{ $monetization->leave_balance_after ?? '—' }}</td>
            </tr>
            <tr>
                <td class="k">Remarks</td>
                <td class="v" colspan="3">{{ $monetization->review_note ?: '—' }}</td>
            </tr>
            <tr>
                <td class="k">Authorized Signatory</td>
                <td><div class="sign">{{ $monetization->reviewer?->name }}</div></td>
                <td class="k" style="width:70px;">Date</td>
                <td><div class="sign">{{ $monetization->reviewed_at?->format('M d, Y') }}</div></td>
            </tr>
        </table>
    </div>

    <div class="footer">
        Generated by {{ config('app.name') }} HR Portal &middot; {{ now()->format('M d, Y g:i A') }}
    </div>
</div>
</body>
</html>
