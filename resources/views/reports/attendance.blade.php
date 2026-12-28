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
        @page { margin: 32px 40px 40px; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'DejaVu Sans', sans-serif;
            color: #1f2b3a;
            font-size: 11px;
        }
        .page { padding: 0; }
        /* Repeat column headings on every page a table spills onto. */
        thead { display: table-header-group; }
        tfoot { display: table-footer-group; }
        /* Never split a row across a page break. */
        tr { page-break-inside: avoid; }
        .header { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        .header td { vertical-align: middle; }
        .logo { height: 42px; }
        .doc-title { text-align: right; color: #0b2545; font-size: 18px; font-weight: bold; }
        .doc-sub { text-align: right; color: #7bc043; font-size: 9px; letter-spacing: 2px; text-transform: uppercase; font-weight: bold; }
        .rule { height: 3px; background: #7bc043; margin: 8px 0 4px; }
        .range { color: #6b7a8d; font-size: 10px; margin-bottom: 14px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data th {
            background: #0b2545;
            color: #fff;
            text-align: left;
            padding: 7px 10px;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: .5px;
        }
        table.data td { padding: 7px 10px; border-bottom: 1px solid #e2e8f0; }
        table.data tr:nth-child(even) td { background: #f7faf4; }
        .num { text-align: right; }
        /*
           Needs the same specificity as `table.data th`, which sets left and
           would otherwise win -- leaving numeric headings left of the figures
           they label.
        */
        table.data th.num { text-align: right; }
        .totals td { font-weight: bold; border-top: 2px solid #0b2545; background: #fff !important; }
        /*
           Lateness is the figure HR acts on first, so it is the one that has
           to be findable on a printed page without reading every row. The
           other two marks stay amber -- three reds and none of them stands
           out.
        */
        .late { color: #b91c1c; font-weight: bold; }
        .mark { color: #b45309; }
        .ok { color: #6b7a8d; }
        .ot { color: #1d4ed8; font-weight: bold; }
        /*
           Deliberately no page-break-inside: avoid. An employee with a full
           period of punches is taller than a page, which makes "avoid"
           unhonourable and costs a page of whitespace before it splits anyway.
           The repeating thead means a split block still reads correctly.
        */
        .emp { margin-top: 18px; }
        .emp-head { font-weight: bold; background: #f2f6fa; padding: 5px 8px;
                    border-left: 3px solid #7bc043; font-size: 10px; }
        .footer { margin-top: 22px; color: #9aa7b5; font-size: 8px; text-align: center; }
    </style>
</head>
@php
    $fmt = function (int $minutes): string {
        return intdiv($minutes, 60).'h '.($minutes % 60).'m';
    };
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
                <div class="doc-title">Attendance Report</div>
            </td>
        </tr>
    </table>
    <div class="rule"></div>
    <div class="range">
        Period: {{ $from->format('M d, Y') }} – {{ $to->format('M d, Y') }}
        &middot; {{ $totals['employees'] }} employees
    </div>

    <table class="data">
        <thead>
            <tr>
                <th>Employee</th>
                <th>Emp. #</th>
                <th class="num">Days Present</th>
                <th class="num">Total Hours</th>
                <th class="num">Avg / Day</th>
                {{-- Separate columns, never one: lateness, an over-long break
                     and an early punch-out are different findings. --}}
                <th class="num">Late</th>
                <th class="num">Over Break</th>
                <th class="num">Over Rest Break</th>
                <th class="num">Undertime</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $row['employee_name'] }}</td>
                    <td>{{ $row['employee_number'] ?? '—' }}</td>
                    <td class="num">{{ $row['days_present'] }}</td>
                    <td class="num">{{ $fmt($row['total_minutes']) }}</td>
                    <td class="num">{{ $fmt($row['avg_minutes']) }}</td>
                    {{-- A dash, not a zero, where no shift was assigned: the
                         question could not be asked, so it was not answered
                         perfectly. --}}
                    <td class="num @if ($row['scheduled_days'] > 0 && $row['late_minutes'] > 0) late @endif">{{ $row['scheduled_days'] > 0 ? $row['late_minutes'].'m' : '—' }}</td>
                    <td class="num">{{ $row['scheduled_days'] > 0 ? $row['over_break_minutes'].'m' : '—' }}</td>
                    <td class="num">{{ $row['scheduled_days'] > 0 ? $row['over_rest_break_minutes'].'m' : '—' }}</td>
                    <td class="num">{{ $row['scheduled_days'] > 0 ? $row['undertime_minutes'].'m' : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="9" style="text-align:center;color:#6b7a8d;">No attendance records for this period.</td></tr>
            @endforelse
            @if (count($rows) > 0)
                <tr class="totals">
                    <td colspan="2">Total</td>
                    <td class="num">{{ $totals['days_present'] }}</td>
                    <td class="num">{{ $fmt($totals['total_minutes']) }}</td>
                    <td class="num"></td>
                    <td class="num @if ($totals['late_minutes'] > 0) late @endif">{{ $totals['late_minutes'] }}m</td>
                    <td class="num">{{ $totals['over_break_minutes'] }}m</td>
                    <td class="num">{{ $totals['over_rest_break_minutes'] }}m</td>
                    <td class="num">{{ $totals['undertime_minutes'] }}m</td>
                </tr>
            @endif
        </tbody>
    </table>

    {{--
        Punch detail, one block per employee. A row is a worked stretch rather
        than a shift: a shift with a meal break becomes two, and the punch-out
        type is what tells them apart. Splitting there is what makes these
        durations reconcile with the hours in the summary above.
    --}}
    @foreach ($rows as $row)
        @continue(count($row['punches']) === 0)
        <div class="emp">
            <div class="emp-head">
                {{ $row['employee_name'] }}@if ($row['employee_number']) &middot; {{ $row['employee_number'] }}@endif
            </div>
            <table class="data">
                <thead>
                    <tr>
                        <th>Punch In</th>
                        <th>Punch Out</th>
                        <th>Punch Out Type</th>
                        <th class="num">Punch Duration</th>
                        <th class="num">Hour Duration</th>
                        <th>Against Schedule</th>
                        <th>Punch Clock</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($row['punches'] as $punch)
                        <tr>
                            <td>{{ $punch['punch_in'] }}</td>
                            <td>{{ $punch['punch_out'] }}</td>
                            <td>{{ $punch['type'] }}</td>
                            <td class="num">{{ $punch['duration'] }}</td>
                            <td class="num">{{ $punch['hours'] }}</td>
                            {{-- Blank on the row after a meal break: it is the same shift continuing. --}}
                            <td>
                                @if ($punch['schedule_label'] === null)
                                @elseif (count($punch['schedule_marks']) === 0)
                                    <span class="ok">{{ $punch['schedule_label'] }}</span>
                                @else
                                    @foreach ($punch['schedule_marks'] as $i => $mark)
                                        @if ($i > 0) &middot; @endif<span class="{{ $mark['kind'] === 'late' ? 'late' : 'mark' }}">{{ $mark['text'] }}</span>
                                    @endforeach
                                @endif
                                @if ($punch['overtime'] !== null)
                                    <div class="ot">{{ $punch['overtime']['label'] }}</div>
                                @endif
                            </td>
                            <td>{{ $punch['clock'] }}</td>
                        </tr>
                    @endforeach
                    <tr class="totals">
                        <td colspan="3">Employee Totals</td>
                        <td class="num">{{ $row['punch_totals']['duration'] }}</td>
                        <td class="num">{{ $row['punch_totals']['hours'] }}</td>
                        <td></td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endforeach

    <div class="footer">
        Generated by {{ config('app.name') }} HR Portal &middot; {{ now()->format('M d, Y g:i A') }}
    </div>
</div>
</body>
</html>
