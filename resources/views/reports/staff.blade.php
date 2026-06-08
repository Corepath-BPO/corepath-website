<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'DejaVu Sans', sans-serif; color: #1f2b3a; font-size: 11px; }
        .page { padding: 32px 40px 48px; }
        .header { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        .header td { vertical-align: middle; }
        .logo { height: 42px; }
        .doc-title { text-align: right; color: #0b2545; font-size: 18px; font-weight: bold; }
        .doc-sub { text-align: right; color: #7bc043; font-size: 9px; letter-spacing: 2px; text-transform: uppercase; font-weight: bold; }
        .rule { height: 3px; background: #7bc043; margin: 8px 0 14px; }
        .id-card { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        .photo {
            width: 84px; height: 84px; border-radius: 8px; object-fit: cover;
            border: 1px solid #e2e8f0;
        }
        .photo-ph {
            width: 84px; height: 84px; border-radius: 8px; background: #eef2f7;
            text-align: center; line-height: 84px; font-size: 34px; font-weight: bold; color: #7bc043;
        }
        .name { font-size: 18px; font-weight: bold; color: #0b2545; }
        .sub { color: #5b6b7e; font-size: 11px; }
        .section-bar {
            background: #0b2545; color: #fff; padding: 5px 10px; font-size: 10px;
            font-weight: bold; letter-spacing: 1px; text-transform: uppercase; margin: 16px 0 0;
        }
        .panel { border: 1px solid #e2e8f0; border-top: none; padding: 4px 12px 10px; }
        .kv { width: 100%; border-collapse: collapse; }
        .kv td { padding: 6px 4px; vertical-align: top; }
        .k { color: #6b7a8d; font-size: 8.5px; text-transform: uppercase; letter-spacing: .5px; width: 150px; }
        .v { border-bottom: 1px solid #d7dee6; font-size: 11px; padding-bottom: 3px; }
        .footer { margin-top: 22px; color: #9aa7b5; font-size: 8px; text-align: center; }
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
                <div class="doc-title">Employee Information Sheet</div>
            </td>
        </tr>
    </table>
    <div class="rule"></div>

    <table class="id-card">
        <tr>
            <td style="width:96px;">
                @if ($photo)
                    <img class="photo" src="{{ $photo }}" alt="photo">
                @else
                    <div class="photo-ph">{{ strtoupper(substr($employee->user->name, 0, 1)) }}</div>
                @endif
            </td>
            <td>
                <div class="name">{{ $employee->user->name }}</div>
                <div class="sub">
                    {{ $employee->position?->title ?? 'No position' }}@if ($employee->department) &middot; {{ $employee->department->name }}@endif
                </div>
                <div class="sub">{{ $employee->user->email }}</div>
            </td>
        </tr>
    </table>

    <div class="section-bar">Employment</div>
    <div class="panel">
        <table class="kv">
            <tr>
                <td class="k">Employee ID</td>
                <td class="v">{{ $employee->employee_number ?? '—' }}</td>
                <td class="k">Status</td>
                <td class="v" style="text-transform:capitalize;">{{ $employee->employment_status->value }}</td>
            </tr>
            <tr>
                <td class="k">Department</td>
                <td class="v">{{ $employee->department?->name ?? '—' }}</td>
                <td class="k">Position</td>
                <td class="v">{{ $employee->position?->title ?? '—' }}</td>
            </tr>
            <tr>
                <td class="k">Hire Date</td>
                <td class="v">{{ $employee->hire_date?->format('M d, Y') ?? '—' }}</td>
                <td class="k">Phone</td>
                <td class="v">{{ $employee->phone ?? '—' }}</td>
            </tr>
        </table>
    </div>

    <div class="section-bar">Personal</div>
    <div class="panel">
        <table class="kv">
            <tr>
                <td class="k">Birthdate</td>
                <td class="v">{{ $employee->birthdate?->format('M d, Y') ?? '—' }}</td>
                <td class="k">Gender</td>
                <td class="v" style="text-transform:capitalize;">{{ $employee->gender ?? '—' }}</td>
            </tr>
            <tr>
                <td class="k">Civil Status</td>
                <td class="v" style="text-transform:capitalize;">{{ $employee->civil_status ?? '—' }}</td>
                <td class="k">Address</td>
                <td class="v">{{ $employee->address ?? '—' }}</td>
            </tr>
        </table>
    </div>

    <div class="section-bar">Emergency Contact</div>
    <div class="panel">
        <table class="kv">
            <tr>
                <td class="k">Name</td>
                <td class="v">{{ $employee->emergency_contact_name ?? '—' }}</td>
                <td class="k">Phone</td>
                <td class="v">{{ $employee->emergency_contact_phone ?? '—' }}</td>
            </tr>
            <tr>
                <td class="k">Relationship</td>
                <td class="v" colspan="3">{{ $employee->emergency_contact_relationship ?? '—' }}</td>
            </tr>
        </table>
    </div>

    <div class="section-bar">Government IDs</div>
    <div class="panel">
        <table class="kv">
            <tr>
                <td class="k">SSS Number</td>
                <td class="v">{{ $employee->sss_number ?? '—' }}</td>
                <td class="k">PhilHealth Number</td>
                <td class="v">{{ $employee->philhealth_number ?? '—' }}</td>
            </tr>
            <tr>
                <td class="k">Pag-IBIG Number</td>
                <td class="v">{{ $employee->pagibig_number ?? '—' }}</td>
                <td class="k">TIN</td>
                <td class="v">{{ $employee->tin ?? '—' }}</td>
            </tr>
        </table>
    </div>

    <div class="footer">
        Generated by {{ config('app.name') }} HR Portal &middot; {{ now()->format('M d, Y g:i A') }}
    </div>
</div>
</body>
</html>
