<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        /*
           Margins belong to @page, not to a wrapper's padding: padding applies
           once to the block, so everything after the first page break ran to
           the paper edge.
        */
        @page { margin: 30px 40px 40px; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'DejaVu Sans', sans-serif; color: #1f2b3a; font-size: 10px; }
        .page { padding: 0; }
        /* Repeat column headings on every page a table spills onto. */
        thead { display: table-header-group; }
        tfoot { display: table-footer-group; }
        /* Never split a row -- half a punch on each page is unreadable. */
        tr { page-break-inside: avoid; }
        .header { width: 100%; border-collapse: collapse; }
        .header td { vertical-align: middle; }
        .logo { height: 40px; }
        .doc-title { text-align: right; color: #0b2545; font-size: 18px; font-weight: bold; }
        .doc-sub { text-align: right; color: #7bc043; font-size: 9px; letter-spacing: 2px; text-transform: uppercase; font-weight: bold; }
        .rule { height: 3px; background: #7bc043; margin: 8px 0 10px; }
        .who { font-size: 14px; font-weight: bold; }
        .period { color: #5b6b7e; margin-bottom: 14px; }
        h2 { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #0b2545;
             border-bottom: 1px solid #cfd8e3; padding-bottom: 4px; margin: 18px 0 8px; }
        .kv { width: 100%; border-collapse: collapse; }
        .kv td { padding: 2px 0; }
        .kv td.v { text-align: right; font-weight: bold; }
        .shift { margin-bottom: 12px; page-break-inside: avoid; }
        .shift-head { font-weight: bold; background: #f2f6fa; padding: 5px 8px; border-left: 3px solid #7bc043; }
        .punches { width: 100%; border-collapse: collapse; margin: 4px 0 4px 10px; }
        .punches td { padding: 1.5px 0; color: #40506333; color: #405063; }
        .punches td.lbl { color: #1f2b3a; }
        .sums { width: 100%; border-collapse: collapse; margin-left: 10px; color: #405063; }
        .sums td { padding: 1px 0; }
        .sums td.v { text-align: right; font-weight: bold; color: #1f2b3a; }
        .week-total { text-align: right; font-weight: bold; border-top: 2px solid #0b2545; padding-top: 5px; margin: 6px 0 16px; }
        .grand { text-align: right; font-size: 12px; font-weight: bold; color: #0b2545;
                 border-top: 3px double #0b2545; padding-top: 6px; margin-top: 8px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.data th { background: #0b2545; color: #fff; text-align: left; padding: 5px 8px; font-size: 9px; text-transform: uppercase; }
        table.data td { padding: 4px 8px; border-bottom: 1px solid #e2e8f0; }
        table.data tr:nth-child(even) td { background: #f7faf4; }
        .num { text-align: right; }
        /*
           Needs the same specificity as `table.data th`, which sets left and
           would otherwise win -- leaving numeric headings left of the figures
           they label.
        */
        table.data th.num { text-align: right; }
        .totals td { font-weight: bold; border-top: 2px solid #0b2545; background: #fff !important; }
        .stats { width: 100%; border-collapse: collapse; }
        .stats > tbody > tr > td { width: 50%; vertical-align: top; padding-right: 16px; }
        .empty { text-align: center; color: #6b7a8d; padding: 20px 0; }
        /*
           Lateness in red, the other two marks amber: three reds and none of
           them stands out. Matches reports/attendance.blade.php, which prints
           the same figures for a whole period.
        */
        .late { color: #b91c1c; font-weight: bold; }
        .mark { color: #b45309; }
        .ok { color: #6b7a8d; }
        .ot { color: #1d4ed8; font-weight: bold; }
        .footer { margin-top: 20px; color: #9aa7b5; font-size: 8px; text-align: center; }
    </style>
</head>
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
                <div class="doc-title">Timesheet</div>
            </td>
        </tr>
    </table>
    <div class="rule"></div>

    <div class="who">
        {{ $sheet['employee']['name'] }}@if ($sheet['employee']['number']) &middot; {{ $sheet['employee']['number'] }}@endif
    </div>
    <div class="period">
        {{ $sheet['period']['label'] }} &nbsp;·&nbsp; week# {{ $sheet['period']['week_number'] }}
        &nbsp;·&nbsp; {{ $sheet['period']['days'] }} Day Pay Period
    </div>

    <h2>Overview</h2>
    <table class="kv">
        <tr><td>Duration Worked</td><td class="v">{{ $sheet['overview']['worked'] }}</td></tr>
        <tr><td>Duration On Meal Break</td><td class="v">{{ $sheet['overview']['break'] }}</td></tr>
        <tr><td>Paid Rest Breaks</td><td class="v">{{ $sheet['overview']['rest_break'] }}</td></tr>
        <tr><td>Duration Scheduled</td><td class="v">{{ $sheet['overview']['scheduled'] }}</td></tr>
        <tr><td>Net Hours</td><td class="v">{{ $sheet['overview']['net'] }} ( {{ $sheet['overview']['net_hours'] }} )</td></tr>
        <tr><td>Punch Integrity</td><td class="v">{{ $sheet['overview']['punch_integrity'] }}</td></tr>
    </table>

    <h2>Work Shifts</h2>
    @forelse ($sheet['weeks'] as $week)
        @foreach ($week['shifts'] as $shift)
            <div class="shift">
                <div class="shift-head">{{ $shift['heading'] }}</div>
                <table class="punches">
                    @foreach ($shift['punches'] as $punch)
                        <tr>
                            <td>{{ $punch['at'] }}</td>
                            <td class="lbl">{{ $punch['label'] }}</td>
                        </tr>
                    @endforeach
                </table>
                <table class="sums">
                    <tr><td>Shift Duration</td><td class="v">{{ $shift['shift'] }}</td></tr>
                    <tr><td>Meal Break Duration</td><td class="v">{{ $shift['break'] }}</td></tr>
                    <tr><td>Paid Rest Breaks</td><td class="v">{{ $shift['rest_break'] }}</td></tr>
                    <tr><td>Scheduled Duration</td><td class="v">{{ $shift['scheduled'] }}</td></tr>
                    <tr>
                        <td>Against Schedule</td>
                        <td class="v">
                            @if (count($shift['against_schedule_marks']) === 0)
                                <span class="ok">{{ $shift['against_schedule'] }}</span>
                            @else
                                @foreach ($shift['against_schedule_marks'] as $i => $mark)
                                    @if ($i > 0) &middot; @endif<span class="{{ $mark['kind'] === 'late' ? 'late' : 'mark' }}">{{ $mark['text'] }}</span>
                                @endforeach
                            @endif
                        </td>
                    </tr>
                    @if ($shift['overtime'] !== null)
                        <tr><td>Overtime</td><td class="v"><span class="ot">{{ $shift['overtime']['duration'] }} &middot; {{ $shift['overtime']['status_label'] }}</span></td></tr>
                    @endif
                    <tr><td>Net Duration</td><td class="v">{{ $shift['net'] }} ( {{ $shift['net_hours'] }} )</td></tr>
                    <tr><td>Punch Integrity</td><td class="v">{{ $shift['punch_integrity'] }}</td></tr>
                    @if ($shift['device_in'])
                        <tr><td>Punched In On</td><td class="v">{{ $shift['device_in'] }}</td></tr>
                    @endif
                    @if ($shift['device_out'])
                        <tr><td>Punched Out On</td><td class="v">{{ $shift['device_out'] }}</td></tr>
                    @endif
                </table>
            </div>
        @endforeach
        <div class="week-total">Weekly Total: {{ $week['total'] }} ( {{ $week['total_hours'] }} )</div>
    @empty
        <div class="empty">No shifts recorded for this period.</div>
    @endforelse

    @if (count($sheet['weeks']) > 0)
        <div class="grand">Grand Total: {{ $sheet['grand_total'] }} ( {{ $sheet['grand_total_hours'] }} )</div>
    @endif

    <h2>Itemized Hours</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Date</th>
                <th>In</th>
                <th>Out</th>
                <th class="num">Break</th>
                <th class="num">Worked</th>
                <th class="num">Hours</th>
                <th>Against Schedule</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($sheet['itemized'] as $row)
                <tr>
                    <td>{{ $row['date'] }}</td>
                    <td>{{ $row['in'] }}</td>
                    <td>{{ $row['out'] }}</td>
                    <td class="num">{{ $row['break'] }}</td>
                    <td class="num">{{ $row['duration'] }}</td>
                    <td class="num">{{ $row['hours'] }}</td>
                    <td>
                        @if (count($row['against_schedule_marks']) === 0)
                            <span class="ok">{{ $row['against_schedule'] }}</span>
                        @else
                            @foreach ($row['against_schedule_marks'] as $i => $mark)
                                @if ($i > 0) &middot; @endif<span class="{{ $mark['kind'] === 'late' ? 'late' : 'mark' }}">{{ $mark['text'] }}</span>
                            @endforeach
                        @endif
                        @if ($row['overtime'] !== null)
                            <div class="ot">{{ $row['overtime']['label'] }}</div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">No itemized hours for this period.</td></tr>
            @endforelse
            @if (count($sheet['itemized']) > 0)
                <tr class="totals">
                    <td colspan="3">{{ $sheet['itemized_totals']['label'] }}</td>
                    <td class="num">{{ $sheet['itemized_totals']['break'] }}</td>
                    <td class="num">{{ $sheet['itemized_totals']['duration'] }}</td>
                    <td class="num">{{ $sheet['itemized_totals']['hours'] }}</td>
                    <td></td>
                </tr>
            @endif
        </tbody>
    </table>

    @if (count($sheet['devices']) > 0)
        <h2>Devices Used</h2>
        <table class="data">
            <thead>
                <tr>
                    <th>Device</th>
                    <th class="num">Punch-ins</th>
                    <th class="num">Share</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sheet['devices'] as $device)
                    <tr>
                        <td>{{ $device['type'] }}</td>
                        <td class="num">{{ $device['count'] }}</td>
                        <td class="num">{{ $device['share'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Statistics</h2>
    <table class="stats">
        <tr>
            <td>
                <b>Duration Stats</b>
                <table class="kv">
                    @foreach ($sheet['stats']['duration'] as $label => $value)
                        <tr><td>{{ $label }}</td><td class="v">{{ $value }}</td></tr>
                    @endforeach
                </table>
            </td>
            <td>
                <b>Break Stats</b>
                <table class="kv">
                    @foreach ($sheet['stats']['break'] as $label => $value)
                        <tr><td>{{ $label }}</td><td class="v">{{ $value }}</td></tr>
                    @endforeach
                </table>
                <b>Scheduling Stats</b>
                <table class="kv">
                    @foreach ($sheet['stats']['scheduling'] as $label => $value)
                        <tr><td>{{ $label }}</td><td class="v">{{ $value }}</td></tr>
                    @endforeach
                </table>
            </td>
        </tr>
    </table>

    <div class="footer">
        Generated by {{ config('app.name') }} HR Portal &middot; {{ now()->format('M d, Y g:i A') }}
    </div>
</div>
</body>
</html>
