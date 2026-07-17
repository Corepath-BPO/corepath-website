<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'DejaVu Sans', sans-serif; color: #1f2b3a; font-size: 10.5px; line-height: 1.45; }
        .page { padding: 32px 40px 48px; }
        .header { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        .header td { vertical-align: middle; }
        .logo { height: 40px; }
        .doc-title { text-align: right; color: #0b2545; font-size: 15px; font-weight: bold; }
        .doc-sub { text-align: right; color: #7bc043; font-size: 8px; letter-spacing: 2px; text-transform: uppercase; font-weight: bold; }
        .rule { height: 3px; background: #7bc043; margin: 8px 0 14px; }
        .section-bar {
            background: #0b2545; color: #fff; padding: 5px 10px; font-size: 9.5px;
            font-weight: bold; letter-spacing: 1px; text-transform: uppercase; margin: 14px 0 0;
        }
        .panel { border: 1px solid #e2e8f0; border-top: none; padding: 8px 12px 10px; }
        .kv { width: 100%; border-collapse: collapse; }
        .kv td { padding: 5px 4px; vertical-align: top; }
        .k { color: #6b7a8d; font-size: 8px; text-transform: uppercase; letter-spacing: .5px; width: 120px; }
        .v { border-bottom: 1px solid #d7dee6; font-size: 10.5px; padding-bottom: 3px; }
        table.grid { width: 100%; border-collapse: collapse; margin-top: 2px; }
        table.grid th { background: #eef2f7; color: #43536b; font-size: 8px; text-transform: uppercase; letter-spacing: .5px; text-align: left; padding: 6px 8px; border: 1px solid #dbe2ea; }
        table.grid td { padding: 6px 8px; border: 1px solid #dbe2ea; font-size: 9.5px; }
        .clause { margin: 5px 0; text-align: justify; }
        .clause b { color: #0b2545; }
        ul.checklist { margin: 4px 0 0; padding-left: 16px; }
        ul.checklist li { margin-bottom: 3px; }
        .sign-grid { width: 100%; border-collapse: collapse; margin-top: 6px; }
        .sign-grid td { width: 50%; vertical-align: bottom; padding: 6px 18px; }
        .sign-img { height: 54px; margin-bottom: 2px; }
        .sign-line { border-top: 1px solid #33465f; padding-top: 3px; }
        .sign-name { font-weight: bold; color: #0b2545; }
        .sign-meta { color: #6b7a8d; font-size: 8.5px; }
        .muted { color: #9aa7b5; }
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
                    <span style="font-size:16px;font-weight:bold;color:#0b2545;">{{ config('app.name') }}</span>
                @endif
            </td>
            <td>
                <div class="doc-sub">{{ config('app.name') }}</div>
                <div class="doc-title">Asset, Equipment &amp; Account<br>Assignment Agreement</div>
            </td>
        </tr>
    </table>
    <div class="rule"></div>

    <div class="section-bar">I. Employee &amp; Issuance Details</div>
    <div class="panel">
        <table class="kv">
            <tr>
                <td class="k">Employee</td>
                <td class="v">{{ $issuance->employee?->user?->name ?? '—' }}</td>
                <td class="k">Date Issued</td>
                <td class="v">{{ $issuance->issued_date->format('M d, Y') }}</td>
            </tr>
            <tr>
                <td class="k">Position</td>
                <td class="v">{{ $issuance->employee?->position?->title ?? '—' }}</td>
                <td class="k">Department</td>
                <td class="v">{{ $issuance->employee?->department?->name ?? '—' }}</td>
            </tr>
            <tr>
                <td class="k">Supervisor</td>
                <td class="v">{{ $issuance->supervisor?->user?->name ?? '—' }}</td>
                <td class="k">Issued By</td>
                <td class="v">{{ $issuance->issuedBy?->name ?? '—' }}</td>
            </tr>
        </table>
    </div>

    <div class="section-bar">II. Assigned Property</div>
    <div class="panel">
        @if ($issuance->items->isEmpty())
            <p class="muted">No physical property assigned under this agreement.</p>
        @else
            <table class="grid">
                <thead>
                    <tr>
                        <th>Description</th>
                        <th>Brand / Model</th>
                        <th>Serial / Tag</th>
                        <th>Condition</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($issuance->items as $item)
                        <tr>
                            <td>{{ $item->asset?->name ?? '—' }}</td>
                            <td>{{ $item->asset?->brand_model ?? '—' }}</td>
                            <td>{{ $item->asset?->serial_number ?? $item->asset?->asset_tag ?? '—' }}</td>
                            <td>{{ $item->condition_on_issuance?->label() ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="section-bar">III. Assigned Accounts</div>
    <div class="panel">
        @if ($issuance->accounts->isEmpty())
            <p class="muted">No digital accounts assigned under this agreement.</p>
        @else
            <table class="grid">
                <thead>
                    <tr>
                        <th>System</th>
                        <th>Username / Email</th>
                        <th>Date Granted</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($issuance->accounts as $account)
                        <tr>
                            <td>{{ $account->system->label() }}@if ($account->label) ({{ $account->label }})@endif</td>
                            <td>{{ $account->username_or_email }}</td>
                            <td>{{ $account->date_granted->format('M d, Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="section-bar">IV. Employee Responsibilities</div>
    <div class="panel">
        <p class="clause">The Employee acknowledges receipt of the property and account access listed above and agrees to use them <b>solely for legitimate business purposes</b> in accordance with Company policy. The Employee shall exercise reasonable care to safeguard all assigned property against loss, theft, damage, or unauthorized use.</p>
        <p class="clause">The Employee shall not lend, transfer, sell, or otherwise dispose of any assigned property, nor share account credentials with any unauthorized person. Any relocation of equipment outside Company premises requires prior authorization.</p>
    </div>

    <div class="section-bar">V. Ownership &amp; Confidentiality</div>
    <div class="panel">
        <p class="clause">All property and accounts assigned herein remain the <b>exclusive property of the Company</b> at all times. The Employee acquires no ownership interest by virtue of this assignment. All data, files, and communications created or stored using Company property or accounts are Company records and subject to inspection consistent with applicable law.</p>
        <p class="clause">The Employee shall maintain the confidentiality of all credentials and Company information accessed through the assigned accounts, both during and after the term of employment.</p>
    </div>

    <div class="section-bar">VI. Loss, Damage &amp; Liability</div>
    <div class="panel">
        <p class="clause">The Employee shall promptly report any loss, theft, or damage of assigned property to the Company. The Employee may be held responsible for the repair or replacement cost of property lost or damaged due to negligence or misuse, to the extent permitted by applicable law.</p>
    </div>

    <div class="section-bar">VII. Return of Property</div>
    <div class="panel">
        <p class="clause">Upon separation from the Company, transfer, or upon request, the Employee shall return all assigned property in good working condition (ordinary wear and tear excepted) and cease all use of assigned accounts. The following checklist applies at return:</p>
        <ul class="checklist">
            <li>All physical equipment returned and inspected for condition.</li>
            <li>All access cards, keys, and peripherals surrendered.</li>
            <li>Company data backed up and removed from personal storage.</li>
            <li>All assigned accounts deactivated or revoked by IT.</li>
        </ul>
    </div>

    <div class="section-bar">VIII. Acknowledgment</div>
    <div class="panel">
        <p class="clause">By signing below, the parties acknowledge that they have read, understood, and agreed to the terms of this Agreement.</p>
        <table class="sign-grid">
            <tr>
                <td>
                    @if ($employeeSignature)
                        <img class="sign-img" src="{{ $employeeSignature }}" alt="employee signature">
                    @endif
                    <div class="sign-line">
                        <span class="sign-name">{{ $issuance->employee?->user?->name ?? 'Employee' }}</span><br>
                        <span class="sign-meta">Employee &middot;
                            @if ($issuance->employee_signed_at)
                                {{ $issuance->employee_signed_at->format('M d, Y') }}
                            @else
                                Date: ____________
                            @endif
                        </span>
                    </div>
                </td>
                <td>
                    @if ($issuerSignature)
                        <img class="sign-img" src="{{ $issuerSignature }}" alt="issuer signature">
                    @endif
                    <div class="sign-line">
                        <span class="sign-name">{{ $issuance->issuedBy?->name ?? 'Issuer' }}</span><br>
                        <span class="sign-meta">Issued By &middot;
                            @if ($issuance->issuer_signed_at)
                                {{ $issuance->issuer_signed_at->format('M d, Y') }}
                            @else
                                Date: ____________
                            @endif
                        </span>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="footer">
        Generated by {{ config('app.name') }} &middot; {{ now()->format('M d, Y g:i A') }}
    </div>
</div>
</body>
</html>
