<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        /* Margins belong to @page, not to a wrapper div. Padding on the
           wrapper is consumed on the first page only, so every later page
           started flush against the paper edge. */
        @page { margin: 28px 36px 40px; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'DejaVu Sans', sans-serif; color: #1f2b3a; font-size: 10px; }
        .page { padding: 0; }
        .header { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        .header td { vertical-align: middle; }
        .logo { height: 40px; }
        .doc-title { text-align: right; color: #0b2545; font-size: 17px; font-weight: bold; }
        .doc-sub { text-align: right; color: #7bc043; font-size: 8.5px; letter-spacing: 2px; text-transform: uppercase; font-weight: bold; }
        .rule { height: 3px; background: #7bc043; margin: 8px 0 12px; }
        .id-card { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        .photo { width: 76px; height: 76px; border-radius: 8px; object-fit: cover; border: 1px solid #e2e8f0; }
        .photo-ph { width: 76px; height: 76px; border-radius: 8px; background: #eef2f7; text-align: center; line-height: 76px; font-size: 30px; font-weight: bold; color: #7bc043; }
        .name { font-size: 17px; font-weight: bold; color: #0b2545; }
        .sub { color: #5b6b7e; font-size: 10px; }
        .section-bar { background: #0b2545; color: #fff; padding: 5px 10px; font-size: 9.5px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; margin: 14px 0 0; page-break-inside: avoid; }
        .panel { border: 1px solid #e2e8f0; padding: 6px 12px 8px; }
        .kv { width: 100%; border-collapse: collapse; }
        .kv td { padding: 5px 6px; vertical-align: top; width: 50%; }
        .k { color: #6b7a8d; font-size: 8px; text-transform: uppercase; letter-spacing: .5px; display: block; margin-bottom: 2px; }
        .v { font-size: 10.5px; border-bottom: 1px solid #e2e8f0; padding-bottom: 2px; min-height: 14px; }
        table.grid { width: 100%; border-collapse: collapse; margin-top: 2px; }
        table.grid th { background: #f1f5f9; color: #47576b; font-size: 8px; text-transform: uppercase; letter-spacing: .4px; text-align: left; padding: 5px 6px; border: 1px solid #e2e8f0; }
        table.grid td { font-size: 9.5px; padding: 5px 6px; border: 1px solid #e2e8f0; vertical-align: top; }
        .empty { color: #9aa7b5; font-style: italic; padding: 6px; }
        .decl td { padding: 4px 6px; font-size: 9.5px; border-bottom: 1px solid #eef2f7; }
        .yn { font-weight: bold; }
        .yn-yes { color: #b45309; }
        .yn-no { color: #4b5563; }
        .avoid { page-break-inside: avoid; }

        /* Long tables must be allowed to split, but never mid-row, and the
           header row repeats on each continuation page so a table carried
           over is still readable. */
        table.grid { page-break-inside: auto; }
        table.grid thead { display: table-header-group; }
        table.grid tr, .kv tr, .decl tr { page-break-inside: avoid; }

        /* dompdf implements page-break-inside and table-header-group but NOT
           page-break-after, so keeping a heading with its content has to be
           done by not splitting the short blocks at all. */
        /* A section bar and its panel are separate elements, so keeping the
           table whole is not enough -- the bar stays behind and is orphaned at
           the foot of the page. They have to refuse to split as one block.
           Deliberately NOT applied to the grid tables: those can be taller
           than the space left, and pushing one whole to the next page leaves
           most of a page blank. */
        .section-block { page-break-inside: avoid; }
        .panel { page-break-inside: auto; }

        .footer { margin-top: 18px; color: #9aa7b5; font-size: 8px; text-align: center; }
    </style>
</head>
<body>
@php
    $dash = fn ($v) => ($v === null || $v === '') ? '—' : $v;
    $d = fn ($date) => $date ? $date->format('M d, Y') : '—';
    // Work experience, trainings and voluntary work are recorded to the month;
    // printing a day would invent one.
    $my = fn ($date) => $date ? $date->format('M Y') : '—';
@endphp
<div class="page">
    <table class="header">
        <tr>
            <td>
                @if ($logo)
                    <img class="logo" src="{{ $logo }}" alt="logo">
                @else
                    <span style="font-size:17px;font-weight:bold;color:#0b2545;">{{ config('app.name') }}</span>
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
            <td style="width:88px;">
                @if ($photo)
                    <img class="photo" src="{{ $photo }}" alt="photo">
                @else
                    <div class="photo-ph">{{ strtoupper(substr($employee->user?->name ?? '?', 0, 1)) }}</div>
                @endif
            </td>
            <td style="vertical-align:middle;">
                <div class="name">{{ $employee->user?->name }}</div>
                <div class="sub">{{ $dash($employee->position?->title) }}@if ($employee->department?->name) &middot; {{ $employee->department->name }} @endif</div>
                <div class="sub">Employee No: {{ $dash($employee->employee_number) }}</div>
            </td>
        </tr>
    </table>

    <div class="section-block">
        <div class="section-bar">I. Personal Information</div>
        <div class="panel">
        <table class="kv">
            <tr><td><span class="k">Surname</span><div class="v">{{ $dash($pds->surname) }}</div></td><td><span class="k">First Name</span><div class="v">{{ $dash($pds->first_name) }}</div></td></tr>
            <tr><td><span class="k">Middle Name</span><div class="v">{{ $dash($pds->middle_name) }}</div></td><td><span class="k">Name Extension</span><div class="v">{{ $dash($pds->name_extension) }}</div></td></tr>
            <tr><td><span class="k">Date of Birth</span><div class="v">{{ $d($pds->date_of_birth) }}</div></td><td><span class="k">Place of Birth</span><div class="v">{{ $dash($pds->place_of_birth) }}</div></td></tr>
            <tr><td><span class="k">Sex</span><div class="v">{{ $dash($pds->sex) }}</div></td><td><span class="k">Civil Status</span><div class="v">{{ $dash($pds->civil_status) }}</div></td></tr>
            <tr><td><span class="k">Blood Type</span><div class="v">{{ $dash($pds->blood_type) }}</div></td><td><span class="k">Citizenship</span><div class="v">{{ $dash($pds->citizenship) }}</div></td></tr>
            <tr><td><span class="k">Religion</span><div class="v">{{ $dash($pds->religion) }}</div></td><td></td></tr>
            <tr><td><span class="k">Height (m)</span><div class="v">{{ $dash($pds->height_m) }}</div></td><td><span class="k">Weight (kg)</span><div class="v">{{ $dash($pds->weight_kg) }}</div></td></tr>
        </table>
        </div>
    </div>

    <div class="section-block">
        <div class="section-bar">II. Government IDs</div>
        <div class="panel">
        <table class="kv">
            <tr><td><span class="k">SSS</span><div class="v">{{ $dash($pds->sss_number) }}</div></td><td><span class="k">PhilHealth</span><div class="v">{{ $dash($pds->philhealth_number) }}</div></td></tr>
            <tr><td><span class="k">Pag-IBIG</span><div class="v">{{ $dash($pds->pagibig_number) }}</div></td><td><span class="k">TIN</span><div class="v">{{ $dash($pds->tin) }}</div></td></tr>
            <tr><td><span class="k">Agency Employee No.</span><div class="v">{{ $dash($pds->agency_employee_number) }}</div></td><td></td></tr>
        </table>
        </div>
    </div>

    <div class="section-block">
        <div class="section-bar">III. Contact &amp; Address</div>
        <div class="panel">
        <table class="kv">
            <tr><td><span class="k">Telephone</span><div class="v">{{ $dash($pds->telephone) }}</div></td><td><span class="k">Mobile</span><div class="v">{{ $dash($pds->mobile) }}</div></td></tr>
            <tr><td colspan="2"><span class="k">Personal Email</span><div class="v">{{ $dash($pds->personal_email) }}</div></td></tr>
            <tr><td colspan="2"><span class="k">Residential Address</span><div class="v">{{ $dash(collect([$pds->res_house_lot, $pds->res_street, $pds->res_subdivision, $pds->res_barangay, $pds->res_city, $pds->res_province, $pds->res_zip])->filter()->join(', ')) }}</div></td></tr>
            <tr><td colspan="2"><span class="k">Permanent Address</span><div class="v">{{ $pds->perm_same_as_residential ? 'Same as residential' : $dash(collect([$pds->perm_house_lot, $pds->perm_street, $pds->perm_subdivision, $pds->perm_barangay, $pds->perm_city, $pds->perm_province, $pds->perm_zip])->filter()->join(', ')) }}</div></td></tr>
        </table>
        </div>
    </div>

    <div class="section-block">
        <div class="section-bar">IV. Emergency Contact</div>
        <div class="panel">
        <table class="kv">
            <tr><td><span class="k">Name</span><div class="v">{{ $dash($pds->emergency_contact_name) }}</div></td><td><span class="k">Phone</span><div class="v">{{ $dash($pds->emergency_contact_phone) }}</div></td></tr>
            <tr><td colspan="2"><span class="k">Relationship</span><div class="v">{{ $dash($pds->emergency_contact_relationship) }}</div></td></tr>
        </table>
        </div>
    </div>

    <div class="section-block">
        <div class="section-bar">V. Family Background</div>
        <div class="panel">
        <table class="kv">
            <tr><td colspan="2"><span class="k">Spouse</span><div class="v">{{ $dash(collect([$pds->spouse_first_name, $pds->spouse_middle_name, $pds->spouse_surname, $pds->spouse_name_extension])->filter()->join(' ')) }}</div></td></tr>
            <tr><td><span class="k">Spouse Occupation</span><div class="v">{{ $dash($pds->spouse_occupation) }}</div></td><td><span class="k">Spouse Employer</span><div class="v">{{ $dash($pds->spouse_employer) }}</div></td></tr>
            <tr><td colspan="2"><span class="k">Father</span><div class="v">{{ $dash(collect([$pds->father_first_name, $pds->father_middle_name, $pds->father_surname, $pds->father_name_extension])->filter()->join(' ')) }}</div></td></tr>
            <tr><td colspan="2"><span class="k">Mother (maiden name)</span><div class="v">{{ $dash(collect([$pds->mother_first_name, $pds->mother_middle_name, $pds->mother_surname])->filter()->join(' ')) }}</div></td></tr>
        </table>
        </div>
    </div>

    <div class="section-bar">VI. Educational Background</div>
    <table class="grid">
        <thead><tr><th>Level</th><th>School</th><th>Degree / Course</th><th>From</th><th>To</th><th>Units</th><th>Year Grad.</th><th>Honors</th></tr></thead>
        <tbody>
        @forelse ($employee->educations as $e)
            <tr><td>{{ $e->level?->label() ?? '—' }}</td><td>{{ $dash($e->school_name) }}</td><td>{{ $dash($e->degree_course) }}</td><td>{{ $dash($e->period_from) }}</td><td>{{ $dash($e->period_to) }}</td><td>{{ $dash($e->highest_level_units) }}</td><td>{{ $dash($e->year_graduated) }}</td><td>{{ $dash($e->honors) }}</td></tr>
        @empty
            <tr><td colspan="8" class="empty">No records.</td></tr>
        @endforelse
        </tbody>
    </table>

    <div class="section-bar">VII. Civil Service Eligibility</div>
    <table class="grid">
        <thead><tr><th>Eligibility</th><th>Rating</th><th>Exam Date</th><th>Place of Exam</th><th>License No.</th><th>Validity</th></tr></thead>
        <tbody>
        @forelse ($employee->eligibilities as $e)
            <tr><td>{{ $dash($e->title) }}</td><td>{{ $dash($e->rating) }}</td><td>{{ $d($e->exam_date) }}</td><td>{{ $dash($e->exam_place) }}</td><td>{{ $dash($e->license_number) }}</td><td>{{ $d($e->validity_date) }}</td></tr>
        @empty
            <tr><td colspan="6" class="empty">No records.</td></tr>
        @endforelse
        </tbody>
    </table>

    <div class="section-bar">VIII. Work Experience</div>
    <table class="grid">
        <thead><tr><th>Position</th><th>Company / Agency</th><th>From</th><th>To</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($employee->workExperiences as $w)
            <tr><td>{{ $dash($w->position_title) }}</td><td>{{ $dash($w->organization) }}</td><td>{{ $my($w->date_from) }}</td><td>{{ $w->is_current ? 'Present' : $my($w->date_to) }}</td><td>{{ $w->appointment_status?->label() ?? '—' }}</td></tr>
        @empty
            <tr><td colspan="5" class="empty">No records.</td></tr>
        @endforelse
        </tbody>
    </table>

    <div class="section-bar">IX. Voluntary Work</div>
    <table class="grid">
        <thead><tr><th>Organization (Name &amp; Address)</th><th>From</th><th>To</th><th>Hours</th><th>Position / Nature</th></tr></thead>
        <tbody>
        @forelse ($employee->voluntaryWorks as $v)
            <tr><td>{{ $dash($v->organization_name_address) }}</td><td>{{ $my($v->date_from) }}</td><td>{{ $my($v->date_to) }}</td><td>{{ $dash($v->hours) }}</td><td>{{ $dash($v->position_nature) }}</td></tr>
        @empty
            <tr><td colspan="5" class="empty">No records.</td></tr>
        @endforelse
        </tbody>
    </table>

    <div class="section-bar">X. Learning &amp; Development (Trainings)</div>
    <table class="grid">
        <thead><tr><th>Title</th><th>From</th><th>To</th><th>Hours</th><th>Type</th><th>Conducted / Sponsored By</th></tr></thead>
        <tbody>
        @forelse ($employee->trainings as $t)
            <tr><td>{{ $dash($t->title) }}</td><td>{{ $my($t->date_from) }}</td><td>{{ $my($t->date_to) }}</td><td>{{ $dash($t->hours) }}</td><td>{{ $t->ld_type?->label() ?? '—' }}</td><td>{{ $dash($t->conducted_by) }}</td></tr>
        @empty
            <tr><td colspan="6" class="empty">No records.</td></tr>
        @endforelse
        </tbody>
    </table>

    <div class="section-bar">XI. Children</div>
    <table class="grid">
        <thead><tr><th>Name of Child</th><th>Date of Birth</th></tr></thead>
        <tbody>
        @forelse ($employee->children as $c)
            <tr><td>{{ $dash($c->name) }}</td><td>{{ $d($c->date_of_birth) }}</td></tr>
        @empty
            <tr><td colspan="2" class="empty">No records.</td></tr>
        @endforelse
        </tbody>
    </table>

    <div class="section-block">
        <div class="section-bar">XII. Special Skills, Hobbies, Recognitions &amp; Memberships</div>
        <div class="panel">
        @forelse ($employee->skills as $s)
            <div style="padding:3px 0;font-size:10px;">&bull; {{ $s->value }}</div>
        @empty
            <div class="empty">No records.</div>
        @endforelse
        </div>
    </div>

    <div class="section-bar">XIII. Character References</div>
    <table class="grid">
        <thead><tr><th>Name</th><th>Address</th><th>Telephone</th></tr></thead>
        <tbody>
        @forelse ($employee->references as $r)
            <tr><td>{{ $dash($r->name) }}</td><td>{{ $dash($r->address) }}</td><td>{{ $dash($r->telephone) }}</td></tr>
        @empty
            <tr><td colspan="3" class="empty">No records.</td></tr>
        @endforelse
        </tbody>
    </table>

    <div class="section-block">
        <div class="section-bar">XIV. Declarations</div>
        <div class="panel">
        <table style="width:100%;border-collapse:collapse;" class="decl">
            @php
                $declarations = [
                    ['related_to_appointing_authority', 'Related within the third degree to the appointing authority', 'related_to_appointing_authority_details'],
                    ['guilty_admin_offense', 'Found guilty of any administrative offense', 'guilty_admin_offense_details'],
                    ['criminally_charged', 'Criminally charged before any court', 'criminally_charged_details'],
                    ['convicted', 'Convicted of any crime or violation of law', 'convicted_details'],
                    ['separated_from_service', 'Separated from the service', 'separated_from_service_details'],
                    ['candidate_resigned', 'Candidate in an election / resigned to campaign', 'candidate_resigned_details'],
                    ['immigrant_or_resident_abroad', 'Immigrant or permanent resident of another country', 'immigrant_or_resident_abroad_details'],
                    ['is_indigenous', 'Member of any indigenous group', 'is_indigenous_details'],
                    ['is_pwd', 'Person with disability', 'is_pwd_details'],
                    ['is_solo_parent', 'Solo parent', 'is_solo_parent_details'],
                ];
            @endphp
            @foreach ($declarations as [$key, $label, $detail])
                <tr>
                    <td style="width:70%;">{{ $label }}</td>
                    <td style="width:8%;" class="yn {{ $pds->{$key} ? 'yn-yes' : 'yn-no' }}">{{ $pds->{$key} ? 'YES' : 'NO' }}</td>
                    <td style="width:22%;color:#6b7a8d;">{{ $pds->{$key} ? $dash($pds->{$detail}) : '' }}</td>
                </tr>
            @endforeach
        </table>
        </div>
    </div>

    @if (count($documents) > 0)
    <div class="section-block">
        <div class="section-bar">XV. Documents Submitted</div>
        <div class="panel">
        <table class="kv">
            @foreach ($documents as $document)
                <tr>
                    <td style="width:80%;">{{ $document['name'] }}</td>
                    <td style="width:20%;text-align:center;font-weight:bold;">{{ $document['status']->isSubmitted() ? '✔' : ($document['status'] === \App\Enums\DocumentStatus::NotApplicable ? 'N/A' : '') }}</td>
                </tr>
            @endforeach
        </table>
        </div>
    </div>
    @endif

    {{-- The certification the employee accepted, reproduced on the printed
         record. A declaration that exists only in the database is far weaker
         evidence than one carried on the document it certifies. --}}
    <div class="section-block">
        <div class="section-bar">XVI. Certification &amp; Consent</div>
        <div class="panel">
        @foreach ($declarationBlocks as $block)
            <p style="margin:6px 0 2px;font-weight:bold;font-size:9px;text-transform:uppercase;letter-spacing:0.5px;">{{ $block['title'] }}</p>
            @foreach (preg_split('/\n+/', $block['body']) as $paragraph)
                <p style="margin:0 0 4px;font-size:8.5px;line-height:1.45;text-align:justify;">{{ $paragraph }}</p>
            @endforeach
        @endforeach

        @if ($declaration)
            <table class="kv" style="margin-top:8px;border-top:1px solid #e2e8f0;">
                <tr>
                    <td><strong>Accepted by</strong><br>{{ $declaration->acceptedBy?->name ?? '—' }}</td>
                    <td><strong>Accepted on</strong><br>{{ $declaration->accepted_at?->format('M d, Y g:i A') ?? '—' }}</td>
                </tr>
                <tr>
                    <td><strong>Declaration version</strong><br>{{ $declaration->version }}</td>
                    <td><strong>Recorded from</strong><br>{{ $declaration->ip_address ?? '—' }}</td>
                </tr>
            </table>
            <p style="margin:6px 0 0;font-size:8px;color:#6b7a8d;">
                Accepted electronically. Consents recorded:
                {{ implode(', ', array_keys(array_filter($declaration->consents ?? []))) }}.
            </p>
        @else
            <p style="margin:8px 0 0;font-size:8.5px;color:#a04040;font-weight:bold;">
                NOT YET CERTIFIED &mdash; this 201 File has not been submitted with the declaration.
            </p>
        @endif
        </div>
    </div>

    <div class="footer">Generated {{ now()->format('M d, Y g:i A') }} &middot; {{ config('app.name') }} &middot; This document is system-generated from the employee 201 File.</div>
</div>
</body>
</html>
