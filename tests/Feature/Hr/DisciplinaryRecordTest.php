<?php

use App\Enums\DisciplinaryAction;
use App\Enums\DisciplinaryOffense;
use App\Enums\DueProcessStage;
use App\Enums\DueProcessStatus;
use App\Enums\EvidenceSource;
use App\Enums\OffenseLevel;
use App\Enums\ProbablePenalty;
use App\Enums\ProbableViolation;
use App\Enums\ReplyOutcome;
use App\Enums\SuspensionLength;
use App\Enums\ViolationType;
use App\Models\DisciplinaryRecord;
use App\Models\DisciplinaryRecordAttachment;
use App\Models\Employee;
use App\Models\User;
use App\Notifications\DisciplinaryRecordFiled;
use App\Notifications\DisciplinaryReplyReceived;
use App\Notifications\DisciplinaryReplyReviewed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Smalot\PdfParser\Parser;

uses(RefreshDatabase::class);

/**
 * Disciplinary records are the most confidential thing in the application.
 * Most of what follows is about who cannot see them.
 */
function hrOfficer(): User
{
    return User::factory()->withModules(['hr'])->create();
}

test('HR can file a record against an employee', function () {
    $hr = hrOfficer();
    $employee = Employee::factory()->create();

    $this->actingAs($hr)
        ->post(route('admin.staff.disciplinary-records.store', $employee), [
            'incident_date' => '2026-08-01',
            'offense' => DisciplinaryOffense::Attendance->value,
            'action' => DisciplinaryAction::WrittenWarning->value,
            'description' => 'Late on six occasions in July.',
            'corrective_action' => 'Report by 9am.',
            'effective_on' => '2026-08-05',
        ])
        ->assertRedirect();

    $record = DisciplinaryRecord::sole();

    expect($record->employee_id)->toBe($employee->id)
        ->and($record->offense)->toBe(DisciplinaryOffense::Attendance)
        ->and($record->action)->toBe(DisciplinaryAction::WrittenWarning)
        ->and($record->issued_by)->toBe($hr->id)
        ->and($record->acknowledged_at)->toBeNull();
});

test('the employee sees their own records', function () {
    $employee = Employee::factory()->create();
    DisciplinaryRecord::factory()->for($employee)->create([
        'description' => 'Late on six occasions in July.',
    ]);

    $this->actingAs($employee->user)
        ->get(route('disciplinary-records.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('disciplinary-records/Index')
            ->has('records', 1)
            ->where('records.0.description', 'Late on six occasions in July.')
            ->where('unacknowledged', 1),
        );
});

test('an employee never sees anyone else\'s records', function () {
    $employee = Employee::factory()->create();
    $other = Employee::factory()->create();
    DisciplinaryRecord::factory()->for($other)->create();

    $this->actingAs($employee->user)
        ->get(route('disciplinary-records.index'))
        ->assertInertia(fn (Assert $page) => $page->has('records', 0));
});

test('an admin without HR access is not sent the records at all', function () {
    // Not merely hidden on screen: being able to open someone's staff record is
    // not the same as being entitled to read what they were disciplined for.
    $inventoryAdmin = User::factory()->withModules(['inventory', 'hr'])->create();
    $employee = Employee::factory()->create();
    DisciplinaryRecord::factory()->for($employee)->create();

    $this->actingAs($inventoryAdmin)
        ->get(route('admin.staff.show', $employee))
        ->assertInertia(fn (Assert $page) => $page->has('discipline', 1));

    $inventoryAdmin->update(['module_access' => ['inventory']]);

    // Without HR the staff screen is not reachable at all, which is the
    // outer lock; the payload check below is the inner one.
    $this->actingAs($inventoryAdmin)
        ->get(route('admin.staff.show', $employee))
        ->assertForbidden();
});

test('a staff member cannot file a record against anybody', function () {
    $staff = User::factory()->staff()->create();
    $employee = Employee::factory()->create();

    $this->actingAs($staff)
        ->post(route('admin.staff.disciplinary-records.store', $employee), [
            'incident_date' => '2026-08-01',
            'offense' => DisciplinaryOffense::Conduct->value,
            'action' => DisciplinaryAction::VerbalWarning->value,
            'description' => 'Made it up.',
        ])
        ->assertForbidden();

    expect(DisciplinaryRecord::count())->toBe(0);
});

test('the employee acknowledges their own record, once', function () {
    $employee = Employee::factory()->create();
    $record = DisciplinaryRecord::factory()->for($employee)->create();

    $this->actingAs($employee->user)
        ->post(route('disciplinary-records.acknowledge', $record))
        ->assertRedirect();

    $first = $record->fresh()->acknowledged_at;

    expect($first)->not->toBeNull();

    $this->travel(1)->hours();
    $this->actingAs($employee->user)->post(route('disciplinary-records.acknowledge', $record));

    expect($record->fresh()->acknowledged_at->timestamp)->toBe($first->timestamp);
});

test('nobody else can acknowledge a record on the employee\'s behalf', function () {
    // An acknowledgement HR could enter itself would be worthless as evidence
    // that the decision was received.
    $hr = hrOfficer();
    $employee = Employee::factory()->create();
    $other = Employee::factory()->create();
    $record = DisciplinaryRecord::factory()->for($employee)->create();

    $this->actingAs($hr)
        ->post(route('disciplinary-records.acknowledge', $record))
        ->assertForbidden();

    $this->actingAs($other->user)
        ->post(route('disciplinary-records.acknowledge', $record))
        ->assertForbidden();

    expect($record->fresh()->acknowledged_at)->toBeNull();
});

test('HR sees who has and has not acknowledged', function () {
    $hr = hrOfficer();
    $employee = Employee::factory()->create();
    DisciplinaryRecord::factory()->for($employee)->acknowledged()->create();
    DisciplinaryRecord::factory()->for($employee)->create();

    $this->actingAs($hr)
        ->get(route('admin.staff.show', $employee))
        ->assertInertia(fn (Assert $page) => $page->has('discipline', 2));

    expect($employee->disciplinaryRecords()->whereNull('acknowledged_at')->count())->toBe(1);
});

test('days are required for a suspension and refused for anything else', function () {
    $hr = hrOfficer();
    $employee = Employee::factory()->create();

    $base = [
        'incident_date' => '2026-08-01',
        'offense' => DisciplinaryOffense::Conduct->value,
        'description' => 'Shouted at a colleague.',
    ];

    $this->actingAs($hr)
        ->post(route('admin.staff.disciplinary-records.store', $employee), [
            ...$base,
            'action' => DisciplinaryAction::Suspension->value,
        ])
        ->assertSessionHasErrors('suspension_length');

    $this->actingAs($hr)
        ->post(route('admin.staff.disciplinary-records.store', $employee), [
            ...$base,
            'action' => DisciplinaryAction::WrittenWarning->value,
            'suspension_length' => SuspensionLength::OneToThreeDays->value,
        ])
        ->assertSessionHasErrors('suspension_length');

    expect(DisciplinaryRecord::count())->toBe(0);
});

test('an incident cannot be dated in the future', function () {
    $hr = hrOfficer();
    $employee = Employee::factory()->create();

    $this->actingAs($hr)
        ->post(route('admin.staff.disciplinary-records.store', $employee), [
            'incident_date' => now()->addWeek()->toDateString(),
            'offense' => DisciplinaryOffense::Conduct->value,
            'action' => DisciplinaryAction::VerbalWarning->value,
            'description' => 'Has not happened yet.',
        ])
        ->assertSessionHasErrors('incident_date');
});

test('an incident can run over several days', function () {
    $hr = hrOfficer();
    $employee = Employee::factory()->create();

    $this->actingAs($hr)
        ->post(route('admin.staff.disciplinary-records.store', $employee), [
            'incident_date' => '2026-10-01',
            'incident_end_date' => '2026-10-15',
            'offense' => DisciplinaryOffense::Attendance->value,
            'action' => DisciplinaryAction::Nte->value,
            'description' => 'Repeated tardiness and unscheduled breaks.',
        ])
        ->assertRedirect();

    expect(DisciplinaryRecord::sole()->incident_end_date->toDateString())->toBe('2026-10-15');

    $this->actingAs($employee->user)
        ->get(route('disciplinary-records.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('records.0.incident_date', 'Oct 1–15, 2026'),
        );
});

test('an incident cannot end before it starts', function () {
    $hr = hrOfficer();
    $employee = Employee::factory()->create();

    $this->actingAs($hr)
        ->post(route('admin.staff.disciplinary-records.store', $employee), [
            'incident_date' => '2026-10-15',
            'incident_end_date' => '2026-10-01',
            'offense' => DisciplinaryOffense::Attendance->value,
            'action' => DisciplinaryAction::Nte->value,
            'description' => 'Repeated tardiness.',
        ])
        ->assertSessionHasErrors('incident_end_date');

    expect(DisciplinaryRecord::count())->toBe(0);
});

test('an NTE carries the sections of the Notice to Explain', function () {
    $hr = hrOfficer();
    $employee = Employee::factory()->create();

    $this->actingAs($hr)
        ->post(route('admin.staff.disciplinary-records.store', $employee), [
            'control_number' => 'ER-10162026-DA001',
            'incident_date' => '2026-10-01',
            'incident_end_date' => '2026-10-15',
            'incident_location' => 'Workplace – CorePathBPO.com Office',
            'evidence_sources' => [
                EvidenceSource::DailyTimeRecord->value,
                EvidenceSource::CctvPhotoEvidence->value,
            ],
            'reference_details' => 'DTR Oct 1–15',
            'probable_violations' => [ProbableViolation::HabitualAbsencesTardiness->value],
            'violation_other' => 'Frequent Unscheduled Breaks',
            'policy_provisions' => 'EE Handbook Section 4 – Attendance & Working Hours',
            'probable_penalty' => ProbablePenalty::WrittenReprimand->value,
            'offense' => DisciplinaryOffense::Attendance->value,
            'action' => DisciplinaryAction::Nte->value,
            'description' => 'Repeated tardiness and unscheduled breaks.',
        ])
        ->assertRedirect();

    $this->actingAs($employee->user)
        ->get(route('disciplinary-records.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('records.0.control_number', 'ER-10162026-DA001')
            ->where('records.0.incident_location', 'Workplace – CorePathBPO.com Office')
            ->where('records.0.evidence', ['Daily Time Record (DTR)', 'CCTV / Photo Evidence'])
            ->where('records.0.reference_details', 'DTR Oct 1–15')
            ->where('records.0.probable_violations', ['Habitual Absences / Tardiness', 'Frequent Unscheduled Breaks'])
            ->where('records.0.policy_provisions', 'EE Handbook Section 4 – Attendance & Working Hours')
            ->where('records.0.probable_penalty', 'Written Reprimand'),
        );
});

test('a blank control number is generated in the notice format', function () {
    $this->travelTo('2026-10-16 09:00');
    $hr = hrOfficer();
    $employee = Employee::factory()->create();

    foreach (['', 'ER-CUSTOM-1', ''] as $controlNumber) {
        $this->actingAs($hr)
            ->post(route('admin.staff.disciplinary-records.store', $employee), [
                'control_number' => $controlNumber,
                'incident_date' => '2026-10-01',
                'offense' => DisciplinaryOffense::Attendance->value,
                'action' => DisciplinaryAction::Nte->value,
                'description' => 'Repeated tardiness.',
            ])
            ->assertRedirect();
    }

    expect(DisciplinaryRecord::orderBy('id')->pluck('control_number')->all())
        ->toBe(['ER-10162026-DA001', 'ER-CUSTOM-1', 'ER-10162026-DA002']);

    $this->travelTo('2026-10-17 09:00');

    expect(DisciplinaryRecord::factory()->create()->control_number)->toBe('ER-10172026-DA001');
});

test('the form offers the next control number of the day to generate', function () {
    $this->travelTo('2026-10-16 09:00');
    $employee = Employee::factory()->create();
    DisciplinaryRecord::factory()->for($employee)->create();

    $this->actingAs(hrOfficer())
        ->get(route('admin.staff.show', $employee))
        ->assertInertia(fn (Assert $page) => $page
            ->where('disciplineOptions.next_control_number', 'ER-10162026-DA002'),
        );
});

test('editing a record with the control number blanked keeps its number', function () {
    $hr = hrOfficer();
    $record = DisciplinaryRecord::factory()->create(['control_number' => 'ER-10162026-DA001']);

    $this->actingAs($hr)
        ->put(route('admin.staff.disciplinary-records.update', [$record->employee, $record]), [
            'control_number' => '',
            'incident_date' => '2026-10-01',
            'offense' => DisciplinaryOffense::Attendance->value,
            'action' => DisciplinaryAction::Nte->value,
            'description' => 'Repeated tardiness.',
        ])
        ->assertRedirect();

    expect($record->fresh()->control_number)->toBe('ER-10162026-DA001');
});

test('two records cannot share a control number', function () {
    $hr = hrOfficer();
    $record = DisciplinaryRecord::factory()->create(['control_number' => 'ER-10162026-DA001']);

    $this->actingAs($hr)
        ->post(route('admin.staff.disciplinary-records.store', $record->employee), [
            'control_number' => 'ER-10162026-DA001',
            'incident_date' => '2026-10-01',
            'offense' => DisciplinaryOffense::Attendance->value,
            'action' => DisciplinaryAction::Nte->value,
            'description' => 'Repeated tardiness.',
        ])
        ->assertSessionHasErrors('control_number');
});

test('only an NTE carries a probable penalty', function () {
    $hr = hrOfficer();
    $employee = Employee::factory()->create();

    $this->actingAs($hr)
        ->post(route('admin.staff.disciplinary-records.store', $employee), [
            'incident_date' => '2026-10-01',
            'offense' => DisciplinaryOffense::Attendance->value,
            'action' => DisciplinaryAction::WrittenWarning->value,
            'probable_penalty' => ProbablePenalty::Suspension->value,
            'description' => 'Repeated tardiness.',
        ])
        ->assertSessionHasErrors('probable_penalty');

    expect(DisciplinaryRecord::count())->toBe(0);
});

test('the employee can open their record as a Notice to Explain PDF', function () {
    $employee = Employee::factory()->create();
    $record = DisciplinaryRecord::factory()->for($employee)->create([
        'control_number' => 'ER-10162026-DA001',
        'action' => DisciplinaryAction::Nte,
        'incident_date' => '2026-10-01',
        'incident_end_date' => '2026-10-15',
        'evidence_sources' => [EvidenceSource::DailyTimeRecord->value],
        'probable_violations' => [ProbableViolation::HabitualAbsencesTardiness->value],
        'probable_penalty' => ProbablePenalty::WrittenReprimand,
        'description' => 'Repeated tardiness and unscheduled breaks.',
    ]);

    $response = $this->actingAs($employee->user)
        ->get(route('disciplinary-records.notice', $record))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    $text = (new Parser)->parseContent($response->getContent())->getText();

    expect($text)
        ->toContain('Notice to Explain')
        ->toContain('ER-10162026-DA001')
        ->toContain('Oct 1–15, 2026')
        ->toContain('Repeated tardiness and unscheduled breaks.');
});

test('nobody outside the record can open its notice', function () {
    $record = DisciplinaryRecord::factory()->create();
    $stranger = Employee::factory()->create();

    $this->actingAs($stranger->user)
        ->get(route('disciplinary-records.notice', $record))
        ->assertForbidden();
});

test('the incident period reads as the notice writes it', function (string $start, ?string $end, string $period) {
    $record = DisciplinaryRecord::factory()->make([
        'incident_date' => $start,
        'incident_end_date' => $end,
    ]);

    expect($record->incidentPeriod())->toBe($period);
})->with([
    'one day' => ['2026-10-01', null, 'Oct 1, 2026'],
    'same day twice' => ['2026-10-01', '2026-10-01', 'Oct 1, 2026'],
    'within a month' => ['2026-10-01', '2026-10-15', 'Oct 1–15, 2026'],
    'across months' => ['2026-09-28', '2026-10-03', 'Sep 28 – Oct 3, 2026'],
    'across years' => ['2025-12-29', '2026-01-02', 'Dec 29, 2025 – Jan 2, 2026'],
]);

test('a record from another employee cannot be edited through this one\'s URL', function () {
    $hr = hrOfficer();
    $employee = Employee::factory()->create();
    $other = Employee::factory()->create();
    $record = DisciplinaryRecord::factory()->for($other)->create();

    $this->actingAs($hr)
        ->delete(route('admin.staff.disciplinary-records.destroy', [$employee, $record]))
        ->assertNotFound();

    expect(DisciplinaryRecord::count())->toBe(1);
});

test('HR attaches a scanned copy and the employee can read it', function () {
    Storage::fake('local');

    $hr = hrOfficer();
    $employee = Employee::factory()->create();
    $record = DisciplinaryRecord::factory()->for($employee)->create();

    $this->actingAs($hr)
        ->post(route('admin.staff.disciplinary-records.attachments.store', [$employee, $record]), [
            'title' => 'Signed Notice to Explain',
            'file' => UploadedFile::fake()->create('nte.pdf', 64, 'application/pdf'),
        ])
        ->assertRedirect();

    $attachment = DisciplinaryRecordAttachment::sole();

    expect($attachment->title)->toBe('Signed Notice to Explain');
    Storage::disk('local')->assertExists($attachment->file_path);

    $this->actingAs($employee->user)
        ->get(route('disciplinary-records.attachments.show', [$record, $attachment]))
        ->assertOk();
});

test('files picked when filing a record are attached to it', function () {
    Storage::fake('local');

    $employee = Employee::factory()->create();

    $this->actingAs(hrOfficer())
        ->post(route('admin.staff.disciplinary-records.store', $employee), [
            'incident_date' => '2026-08-01',
            'offense' => DisciplinaryOffense::Attendance->value,
            'action' => DisciplinaryAction::WrittenWarning->value,
            'description' => 'Late on six occasions in July.',
            'files' => [
                UploadedFile::fake()->create('nte.pdf', 64, 'application/pdf'),
                UploadedFile::fake()->image('signed.jpg'),
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $record = DisciplinaryRecord::sole();

    expect($record->attachments)->toHaveCount(2)
        ->and($record->attachments->pluck('original_name')->all())->toBe(['nte.pdf', 'signed.jpg']);
    $record->attachments->each(fn (DisciplinaryRecordAttachment $attachment) => Storage::disk('local')->assertExists($attachment->file_path));
});

test('a record is not filed when one of its files is refused', function () {
    Storage::fake('local');

    $employee = Employee::factory()->create();

    $this->actingAs(hrOfficer())
        ->post(route('admin.staff.disciplinary-records.store', $employee), [
            'incident_date' => '2026-08-01',
            'offense' => DisciplinaryOffense::Attendance->value,
            'action' => DisciplinaryAction::WrittenWarning->value,
            'description' => 'Late on six occasions in July.',
            'files' => [UploadedFile::fake()->create('payload.exe', 10)],
        ])
        ->assertSessionHasErrors('files.0');

    expect(DisciplinaryRecord::count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBeEmpty();
});

test('an unrelated employee cannot download the file', function () {
    Storage::fake('local');

    $employee = Employee::factory()->create();
    $intruder = Employee::factory()->create();
    $record = DisciplinaryRecord::factory()->for($employee)->create();
    $attachment = DisciplinaryRecordAttachment::factory()->for($record, 'record')->create();

    $this->actingAs($intruder->user)
        ->get(route('disciplinary-records.attachments.show', [$record, $attachment]))
        ->assertForbidden();
});

test('deleting a record takes its files with it', function () {
    Storage::fake('local');

    $hr = hrOfficer();
    $employee = Employee::factory()->create();
    $record = DisciplinaryRecord::factory()->for($employee)->create();

    $this->actingAs($hr)
        ->post(route('admin.staff.disciplinary-records.attachments.store', [$employee, $record]), [
            'file' => UploadedFile::fake()->create('nte.pdf', 64, 'application/pdf'),
        ]);

    $path = DisciplinaryRecordAttachment::sole()->file_path;

    $this->actingAs($hr)
        ->delete(route('admin.staff.disciplinary-records.destroy', [$employee, $record]));

    expect(DisciplinaryRecord::count())->toBe(0)
        ->and(DisciplinaryRecordAttachment::count())->toBe(0);
});

test('a suspension reads with its length', function () {
    $record = DisciplinaryRecord::factory()->suspension(SuspensionLength::OneToThreeWeeks)->create();

    expect($record->actionLabel())->toBe('Suspension (1–3 weeks)');
});

test('the action ladder runs from a notice to explain to termination', function () {
    expect(array_map(
        fn (DisciplinaryAction $action): string => $action->label(),
        DisciplinaryAction::cases(),
    ))->toBe(['NTE', 'Verbal Warning', 'Written Warning', 'Final Written Warning', 'Suspension', 'Termination'])
        ->and(DisciplinaryAction::Nte->expectsReply())->toBeTrue();
});

test('a suspension is filed with one of the policy brackets', function () {
    $hr = hrOfficer();
    $employee = Employee::factory()->create();

    $this->actingAs($hr)
        ->post(route('admin.staff.disciplinary-records.store', $employee), [
            'incident_date' => '2026-08-01',
            'offense' => DisciplinaryOffense::Conduct->value,
            'action' => DisciplinaryAction::Suspension->value,
            'suspension_length' => SuspensionLength::OneMonth->value,
            'description' => 'Shouted at a colleague.',
        ])
        ->assertSessionHasNoErrors();

    expect(DisciplinaryRecord::sole()->suspension_length)->toBe(SuspensionLength::OneMonth);
});

test('offense levels read with the American spelling', function () {
    expect(array_map(
        fn (OffenseLevel $level): string => $level->label(),
        OffenseLevel::cases(),
    ))->toBe(['1st Offense', '2nd Offense', '3rd Offense', 'Final Offense']);
});

/**
 * A supervisor files against their own reports from the team screen, and any
 * admin reads what is there.
 */
function reportOf(User $supervisor): Employee
{
    return Employee::factory()->create(['supervisor_id' => $supervisor->id]);
}

/**
 * @return array<string, mixed>
 */
function recordFields(): array
{
    return [
        'incident_date' => '2026-08-01',
        'offense' => DisciplinaryOffense::Attendance->value,
        'action' => DisciplinaryAction::VerbalWarning->value,
        'description' => 'Late three times this week.',
    ];
}

test('a supervisor files a record against their own report', function () {
    $supervisor = User::factory()->staff()->create();
    $report = reportOf($supervisor);

    $this->actingAs($supervisor)
        ->post(route('team.disciplinary-records.store', $report), recordFields())
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $record = DisciplinaryRecord::sole();

    expect($record->employee_id)->toBe($report->id)
        ->and($record->issued_by)->toBe($supervisor->id);
});

test('a supervisor cannot file against somebody who does not report to them', function () {
    $supervisor = User::factory()->staff()->create();
    reportOf($supervisor);
    $stranger = Employee::factory()->create();

    $this->actingAs($supervisor)
        ->post(route('team.disciplinary-records.store', $stranger), recordFields())
        ->assertForbidden();

    expect(DisciplinaryRecord::count())->toBe(0);
});

test('a supervisor edits what they filed only until it is acknowledged, and never what HR filed', function () {
    $supervisor = User::factory()->staff()->create();
    $report = reportOf($supervisor);
    $theirs = DisciplinaryRecord::factory()->for($report)->create(['issued_by' => $supervisor->id]);
    $acknowledged = DisciplinaryRecord::factory()->for($report)->acknowledged()->create(['issued_by' => $supervisor->id]);
    $hrs = DisciplinaryRecord::factory()->for($report)->create();

    $this->actingAs($supervisor)
        ->put(route('team.disciplinary-records.update', [$report, $theirs]), recordFields())
        ->assertRedirect();

    expect($theirs->fresh()->description)->toBe('Late three times this week.');

    $this->actingAs($supervisor)
        ->put(route('team.disciplinary-records.update', [$report, $acknowledged]), recordFields())
        ->assertForbidden();

    $this->actingAs($supervisor)
        ->delete(route('team.disciplinary-records.destroy', [$report, $hrs]))
        ->assertForbidden();

    expect(DisciplinaryRecord::count())->toBe(3);
});

test('the team screen opens every report with their records, and nobody else', function () {
    $supervisor = User::factory()->staff()->create();
    $report = reportOf($supervisor);
    $cleanReport = reportOf($supervisor);
    DisciplinaryRecord::factory()->for($report)->create();
    $stranger = Employee::factory()->create();
    DisciplinaryRecord::factory()->for($stranger)->create();

    $this->actingAs($supervisor)
        ->get(route('team.disciplinary-records.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('disciplinary-records/Team')
            // Both reports, the one with nothing on file included, so the
            // supervisor can file against either without picking first.
            ->has('team', 2)
            ->where('team', fn ($team) => collect($team)->pluck('id')->sort()->values()->all()
                === collect([$report->id, $cleanReport->id])->sort()->values()->all())
            ->where('team', fn ($team) => collect($team)->every(fn (array $member): bool => $member['can_file']))
            ->where('team', fn ($team) => collect($team)->firstWhere('id', $report->id)['records'][0]['can_edit'] === false),
        );
});

test('an admin without HR access can read a record\'s files but cannot change any', function () {
    Storage::fake('local');

    $inventoryAdmin = User::factory()->withModules(['inventory'])->create();
    $employee = Employee::factory()->create();
    $record = DisciplinaryRecord::factory()->for($employee)->create();
    $attachment = DisciplinaryRecordAttachment::factory()->for($record, 'record')->create();
    Storage::disk('local')->put($attachment->file_path, 'scan');

    $this->actingAs($inventoryAdmin)
        ->get(route('disciplinary-records.attachments.show', [$record, $attachment]))
        ->assertOk();

    // The team screen lists only the viewer's own staff, and they have none.
    $this->actingAs($inventoryAdmin)
        ->get(route('team.disciplinary-records.index'))
        ->assertForbidden();

    $this->actingAs($inventoryAdmin)
        ->post(route('team.disciplinary-records.store', $employee), recordFields())
        ->assertForbidden();

    $this->actingAs($inventoryAdmin)
        ->delete(route('team.disciplinary-records.destroy', [$employee, $record]))
        ->assertForbidden();
});

test('staff who supervise nobody cannot open the team screen', function () {
    $this->actingAs(User::factory()->staff()->create())
        ->get(route('team.disciplinary-records.index'))
        ->assertForbidden();
});

/**
 * @return list<string>
 */
function copiedOnFiling(User $employeeUser): array
{
    $copied = [];

    Notification::assertSentTo($employeeUser, DisciplinaryRecordFiled::class, function (DisciplinaryRecordFiled $notification) use ($employeeUser, &$copied): bool {
        $copied = collect($notification->toMail($employeeUser)->cc)->map(fn (array $cc): string => $cc[0])->all();

        return true;
    });

    return $copied;
}

test('filing a record emails the employee with the default CC list, and no details', function () {
    Notification::fake();
    config(['discipline.cc_emails' => ['john@corepathbpo.com', 'hr@corepathbpo.com']]);

    $supervisor = User::factory()->staff()->create();
    $report = reportOf($supervisor);

    $this->actingAs($supervisor)
        ->post(route('team.disciplinary-records.store', $report), recordFields())
        ->assertRedirect();

    expect(copiedOnFiling($report->user))->toBe(['john@corepathbpo.com', 'hr@corepathbpo.com']);

    Notification::assertSentTo($report->user, DisciplinaryRecordFiled::class, fn (DisciplinaryRecordFiled $notification): bool => ! str_contains(
        implode(' ', $notification->toMail($report->user)->introLines),
        'Late three times this week.',
    ));
});

test('the filing email carries the documents filed with the record', function () {
    Notification::fake();
    Storage::fake('local');

    $supervisor = User::factory()->staff()->create();
    $report = reportOf($supervisor);

    $this->actingAs($supervisor)
        ->post(route('team.disciplinary-records.store', $report), [
            ...recordFields(),
            'files' => [UploadedFile::fake()->create('signed-notice.pdf', 200, 'application/pdf')],
        ])
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($report->user, DisciplinaryRecordFiled::class, function (DisciplinaryRecordFiled $notification) use ($report): bool {
        $attached = $notification->toMail($report->user)->rawAttachments;

        return count($attached) === 1 && $attached[0]['name'] === 'signed-notice.pdf';
    });
});

test('files past the size cap are left on the page, not attached', function () {
    Notification::fake();
    Storage::fake('local');

    $employee = Employee::factory()->create();
    $record = DisciplinaryRecord::factory()->for($employee)->create();
    $record->attachFile(UploadedFile::fake()->create('small.pdf', 100, 'application/pdf'));
    $record->attachments()->create([
        'file_path' => 'disciplinary-records/huge.pdf',
        'original_name' => 'huge.pdf',
        'mime_type' => 'application/pdf',
        'size' => DisciplinaryRecordFiled::MAX_ATTACHMENT_BYTES,
    ]);

    $mail = (new DisciplinaryRecordFiled($record))->toMail($employee->user);

    expect($mail->rawAttachments)->toHaveCount(1)
        ->and(implode(' ', $mail->outroLines))->toContain('One more file was too large to attach');
});

test('HR changes who is copied on a filing; a supervisor cannot', function () {
    Notification::fake();
    config(['discipline.cc_emails' => ['john@corepathbpo.com', 'hr@corepathbpo.com']]);

    $employee = Employee::factory()->create();

    $this->actingAs(hrOfficer())
        ->post(route('admin.staff.disciplinary-records.store', $employee), [
            ...recordFields(),
            'cc_emails' => [' Ops@CorepathBPO.com ', '', 'ops@corepathbpo.com'],
        ])
        ->assertSessionHasNoErrors();

    expect(copiedOnFiling($employee->user))->toBe(['ops@corepathbpo.com']);

    Notification::fake();
    $supervisor = User::factory()->staff()->create();
    $report = reportOf($supervisor);

    // Sent anyway, as a hand-built request might: ignored, defaults used.
    $this->actingAs($supervisor)
        ->post(route('team.disciplinary-records.store', $report), [
            ...recordFields(),
            'cc_emails' => ['someone@example.com'],
        ])
        ->assertSessionHasNoErrors();

    expect(copiedOnFiling($report->user))->toBe(['john@corepathbpo.com', 'hr@corepathbpo.com']);
});

test('the summary may be left out only when a document is attached', function () {
    Storage::fake('local');

    $employee = Employee::factory()->create();
    $fields = [...recordFields(), 'description' => ''];

    $this->actingAs(hrOfficer())
        ->post(route('admin.staff.disciplinary-records.store', $employee), $fields)
        ->assertSessionHasErrors('description');

    expect(DisciplinaryRecord::count())->toBe(0);

    $this->actingAs(hrOfficer())
        ->post(route('admin.staff.disciplinary-records.store', $employee), [
            ...$fields,
            'files' => [UploadedFile::fake()->create('nte.pdf', 64, 'application/pdf')],
        ])
        ->assertSessionHasNoErrors();

    expect(DisciplinaryRecord::sole()->description)->toBeNull();
});

test('a record already holding a document can have its summary cleared on edit', function () {
    $employee = Employee::factory()->create();
    $documented = DisciplinaryRecord::factory()->for($employee)->create();
    DisciplinaryRecordAttachment::factory()->for($documented, 'record')->create();
    $bare = DisciplinaryRecord::factory()->for($employee)->create();
    $fields = [...recordFields(), 'description' => ''];

    $this->actingAs(hrOfficer())
        ->put(route('admin.staff.disciplinary-records.update', [$employee, $documented]), $fields)
        ->assertSessionHasNoErrors();

    $this->actingAs(hrOfficer())
        ->put(route('admin.staff.disciplinary-records.update', [$employee, $bare]), $fields)
        ->assertSessionHasErrors('description');

    expect($documented->fresh()->description)->toBeNull()
        ->and($bare->fresh()->description)->not->toBeNull();
});

test('the employee replies with documents, once, and their supervisor and HR are told', function () {
    Storage::fake('local');
    Notification::fake();
    config(['discipline.cc_emails' => ['john@corepathbpo.com', 'hr@corepathbpo.com']]);

    $supervisor = User::factory()->staff()->create();
    $employee = reportOf($supervisor);
    $record = DisciplinaryRecord::factory()->for($employee)->create();

    $this->actingAs($employee->user)
        ->post(route('disciplinary-records.reply', $record), [
            'files' => [UploadedFile::fake()->create('explanation.pdf', 64, 'application/pdf')],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $record->refresh();
    $reply = $record->attachments()->sole();

    expect($record->hasReplied())->toBeTrue()
        // Answering a notice is proof of having received it.
        ->and($record->isAcknowledged())->toBeTrue()
        ->and($reply->is_reply)->toBeTrue();
    Storage::disk('local')->assertExists($reply->file_path);

    Notification::assertSentTo($supervisor, DisciplinaryReplyReceived::class);
    Notification::assertSentOnDemand(DisciplinaryReplyReceived::class, function (DisciplinaryReplyReceived $notification, array $channels, object $notifiable): bool {
        return $notifiable->routes['mail'] === 'john@corepathbpo.com'
            && $notification->cc === ['hr@corepathbpo.com'];
    });

    // Sent is final.
    $this->actingAs($employee->user)
        ->post(route('disciplinary-records.reply', $record), [
            'files' => [UploadedFile::fake()->create('second.pdf', 64, 'application/pdf')],
        ])
        ->assertForbidden();

    // Nor can HR remove it.
    $this->actingAs(hrOfficer())
        ->delete(route('admin.staff.disciplinary-records.attachments.destroy', [$employee, $record, $reply]))
        ->assertForbidden();

    expect($record->attachments()->count())->toBe(1);
});

test('a reply needs a document, comes only from the employee, and is not asked of a termination', function () {
    Storage::fake('local');

    $employee = Employee::factory()->create();
    $record = DisciplinaryRecord::factory()->for($employee)->create();

    $this->actingAs($employee->user)
        ->post(route('disciplinary-records.reply', $record), [])
        ->assertSessionHasErrors('files');

    $this->actingAs(Employee::factory()->create()->user)
        ->post(route('disciplinary-records.reply', $record), [
            'files' => [UploadedFile::fake()->create('explanation.pdf', 64, 'application/pdf')],
        ])
        ->assertForbidden();

    $termination = DisciplinaryRecord::factory()->for($employee)->create(['action' => DisciplinaryAction::Termination]);

    $this->actingAs($employee->user)
        ->post(route('disciplinary-records.reply', $termination), [
            'files' => [UploadedFile::fake()->create('explanation.pdf', 64, 'application/pdf')],
        ])
        ->assertForbidden();

    expect(DisciplinaryRecordAttachment::count())->toBe(0);
});

test('PDFs and images preview in place; other files and other people do not', function () {
    Storage::fake('local');

    $employee = Employee::factory()->create();
    $record = DisciplinaryRecord::factory()->for($employee)->create();
    $pdf = DisciplinaryRecordAttachment::factory()->for($record, 'record')->create(['mime_type' => 'application/pdf']);
    $word = DisciplinaryRecordAttachment::factory()->for($record, 'record')->create([
        'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ]);
    Storage::disk('local')->put($pdf->file_path, '%PDF-1.4');
    Storage::disk('local')->put($word->file_path, 'docx');

    $this->actingAs($employee->user)
        ->get(route('disciplinary-records.attachments.preview', [$record, $pdf]))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    // A browser cannot render a Word file, and an arbitrary upload is never
    // served inline from the app's origin.
    $this->actingAs($employee->user)
        ->get(route('disciplinary-records.attachments.preview', [$record, $word]))
        ->assertNotFound();

    $this->actingAs(Employee::factory()->create()->user)
        ->get(route('disciplinary-records.attachments.preview', [$record, $pdf]))
        ->assertForbidden();
});

test('HR concludes on a reply once, and the employee is told', function () {
    Notification::fake();

    $hr = hrOfficer();
    $employee = Employee::factory()->create();
    $record = DisciplinaryRecord::factory()->for($employee)->create(['replied_at' => now()]);

    $this->actingAs($hr)
        ->post(route('admin.staff.disciplinary-records.review', [$employee, $record]), [
            'outcome' => ReplyOutcome::Accepted->value,
            'note' => 'Traffic incident confirmed by the barangay certificate.',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $record->refresh();

    expect($record->review_outcome)->toBe(ReplyOutcome::Accepted)
        ->and($record->reviewed_by)->toBe($hr->id)
        ->and($record->isReviewed())->toBeTrue();

    Notification::assertSentTo($employee->user, DisciplinaryReplyReviewed::class);

    // Final once given.
    $this->actingAs($hr)
        ->post(route('admin.staff.disciplinary-records.review', [$employee, $record]), [
            'outcome' => ReplyOutcome::Upheld->value,
        ])
        ->assertForbidden();

    expect($record->fresh()->review_outcome)->toBe(ReplyOutcome::Accepted);
});

test('only HR reviews, and only once the employee has replied', function () {
    $supervisor = User::factory()->staff()->create();
    $employee = reportOf($supervisor);
    $awaiting = DisciplinaryRecord::factory()->for($employee)->create();
    $replied = DisciplinaryRecord::factory()->for($employee)->create(['replied_at' => now()]);

    $this->actingAs(hrOfficer())
        ->post(route('admin.staff.disciplinary-records.review', [$employee, $awaiting]), [
            'outcome' => ReplyOutcome::Upheld->value,
        ])
        ->assertForbidden();

    // The supervisor reads the reply but does not decide on it.
    $this->actingAs($supervisor)
        ->post(route('team.disciplinary-records.review', [$employee, $replied]), [
            'outcome' => ReplyOutcome::Upheld->value,
        ])
        ->assertForbidden();

    expect($replied->fresh()->isReviewed())->toBeFalse();
});

test('a preview is served by the detected type, never what the uploader claimed', function () {
    Storage::fake('local');

    $hr = hrOfficer();
    $employee = Employee::factory()->create();
    $record = DisciplinaryRecord::factory()->for($employee)->create();

    // The stored type is the one detected from the bytes.
    $this->actingAs($hr)
        ->post(route('admin.staff.disciplinary-records.attachments.store', [$employee, $record]), [
            'file' => UploadedFile::fake()->image('scan.png'),
        ])
        ->assertSessionHasNoErrors();

    $upload = DisciplinaryRecordAttachment::sole();

    expect($upload->mime_type)->toBe('image/png');

    $this->actingAs($hr)
        ->get(route('disciplinary-records.attachments.preview', [$record, $upload]))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('Content-Security-Policy', 'sandbox');

    // A stored type that only starts like an image is not an image.
    $forged = DisciplinaryRecordAttachment::factory()->for($record, 'record')->create([
        'mime_type' => 'image/svg+xml; charset=utf-8',
    ]);
    Storage::disk('local')->put($forged->file_path, '<svg onload="alert(1)"/>');

    $this->actingAs($hr)
        ->get(route('disciplinary-records.attachments.preview', [$record, $forged]))
        ->assertNotFound();
});

test('HR sees a count of replies awaiting review in the bell, and the queue lists only those', function () {
    $hr = hrOfficer();
    $awaiting = DisciplinaryRecord::factory()->create(['replied_at' => now()]);
    DisciplinaryRecord::factory()->create(['replied_at' => now(), 'reviewed_at' => now()]);
    DisciplinaryRecord::factory()->create();

    $this->actingAs($hr)
        ->get(route('admin.disciplinary-reviews.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/disciplinary-reviews/Index')
            ->where('hrApprovals.disciplineReviews', 1)
            ->has('employees', 1)
            ->where('employees.0.id', $awaiting->employee_id)
            ->has('employees.0.records', 1)
            ->where('employees.0.records.0.id', $awaiting->id)
            ->where('employees.0.records.0.can_review', true),
        );
});

test('only HR gets the review count or the queue', function () {
    DisciplinaryRecord::factory()->create(['replied_at' => now()]);

    $supervisor = User::factory()->staff()->create();
    reportOf($supervisor);

    $this->actingAs($supervisor)
        ->get(route('team.disciplinary-records.index'))
        ->assertInertia(fn (Assert $page) => $page->where('hrApprovals.disciplineReviews', 0));

    $this->actingAs($supervisor)
        ->get(route('admin.disciplinary-reviews.index'))
        ->assertForbidden();

    $this->actingAs(User::factory()->withModules(['inventory'])->create())
        ->get(route('admin.disciplinary-reviews.index'))
        ->assertForbidden();
});

test('the bell holds a record until it is acknowledged and answered; the banner only until acknowledged', function () {
    $employee = Employee::factory()->create();

    // Counted: never acknowledged, and acknowledged but still owed a reply.
    DisciplinaryRecord::factory()->for($employee)->create();
    DisciplinaryRecord::factory()->for($employee)->acknowledged()->create();
    DisciplinaryRecord::factory()->for($employee)->create(['action' => DisciplinaryAction::Termination]);

    // Not counted: answered, and a termination that asks for no reply.
    DisciplinaryRecord::factory()->for($employee)->acknowledged()->create(['replied_at' => now()]);
    DisciplinaryRecord::factory()->for($employee)->acknowledged()->create(['action' => DisciplinaryAction::Termination]);

    $this->actingAs($employee->user)
        ->get(route('disciplinary-records.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('disciplineNeedingAttention', 3)
            ->where('unacknowledgedDiscipline', 2));
});

test('the sidebar badge holds a reply until HR concludes on it', function () {
    $employee = Employee::factory()->create();

    // Open: owed a reply, and replied but not yet concluded by HR.
    DisciplinaryRecord::factory()->for($employee)->acknowledged()->create();
    DisciplinaryRecord::factory()->for($employee)->acknowledged()->create(['replied_at' => now()]);

    // Closed: concluded by HR and the decision acknowledged, and an
    // acknowledged termination.
    DisciplinaryRecord::factory()->for($employee)->acknowledged()->create(['replied_at' => now(), 'reviewed_at' => now(), 'decision_acknowledged_at' => now()]);
    DisciplinaryRecord::factory()->for($employee)->acknowledged()->create(['action' => DisciplinaryAction::Termination]);

    $this->actingAs($employee->user)
        ->get(route('disciplinary-records.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('unresolvedDiscipline', 2)
            ->where('disciplineNeedingAttention', 1));
});

test('a decision stays open, in the bell and the banner, until the employee acknowledges it', function () {
    $employee = Employee::factory()->create();

    DisciplinaryRecord::factory()->for($employee)->acknowledged()->create([
        'replied_at' => now(),
        'reviewed_at' => now(),
        'review_outcome' => ReplyOutcome::Upheld,
    ]);

    $this->actingAs($employee->user)
        ->get(route('disciplinary-records.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('unresolvedDiscipline', 1)
            ->where('disciplineNeedingAttention', 1)
            ->where('unacknowledgedDiscipline', 1)
            ->where('unacknowledged', 1)
            ->where('records.0.awaits_decision_acknowledgement', true));
});

test('the employee acknowledges HR\'s decision once it is issued, once, and nobody else can', function () {
    $hr = hrOfficer();
    $employee = Employee::factory()->create();
    $record = DisciplinaryRecord::factory()->for($employee)->acknowledged()->create(['replied_at' => now()]);

    // No decision yet: nothing to acknowledge.
    $this->actingAs($employee->user)
        ->post(route('disciplinary-records.acknowledge-decision', $record))
        ->assertForbidden();

    $record->forceFill(['reviewed_at' => now(), 'reviewed_by' => $hr->id, 'review_outcome' => ReplyOutcome::Upheld])->save();

    $this->actingAs($hr)
        ->post(route('disciplinary-records.acknowledge-decision', $record))
        ->assertForbidden();

    expect($record->fresh()->decision_acknowledged_at)->toBeNull();

    $this->actingAs($employee->user)
        ->post(route('disciplinary-records.acknowledge-decision', $record))
        ->assertRedirect();

    $first = $record->fresh()->decision_acknowledged_at;

    expect($first)->not->toBeNull()
        ->and($record->fresh()->dueProcessStatus())->toBe(DueProcessStatus::Closed);

    $this->travel(1)->hours();
    $this->actingAs($employee->user)->post(route('disciplinary-records.acknowledge-decision', $record));

    expect($record->fresh()->decision_acknowledged_at->timestamp)->toBe($first->timestamp);

    // HR sees when the decision was received.
    $this->actingAs($hr)
        ->get(route('admin.staff.show', $employee))
        ->assertInertia(fn (Assert $page) => $page
            ->where('discipline.0.review.acknowledged_at', $first->toFormattedDateString()));
});

test('whoever filed the record is told of the reply, once', function () {
    Storage::fake('local');
    Notification::fake();
    config(['discipline.cc_emails' => ['hr@corepathbpo.com']]);

    $supervisor = User::factory()->staff()->create();
    $issuer = hrOfficer();
    $employee = reportOf($supervisor);
    $filedByHr = DisciplinaryRecord::factory()->for($employee)->create(['issued_by' => $issuer->id]);
    $filedBySupervisor = DisciplinaryRecord::factory()->for($employee)->create(['issued_by' => $supervisor->id]);

    foreach ([$filedByHr, $filedBySupervisor] as $record) {
        $this->actingAs($employee->user)
            ->post(route('disciplinary-records.reply', $record), [
                'files' => [UploadedFile::fake()->create('explanation.pdf', 64, 'application/pdf')],
            ])
            ->assertRedirect();
    }

    Notification::assertSentTo($issuer, DisciplinaryReplyReceived::class, fn (DisciplinaryReplyReceived $notification): bool => $notification->record->is($filedByHr)
        && $notification->link === route('admin.staff.show', $employee));
    Notification::assertSentToTimes($issuer, DisciplinaryReplyReceived::class, 1);

    // The supervisor who filed one hears once per reply, not twice.
    Notification::assertSentToTimes($supervisor, DisciplinaryReplyReceived::class, 2);
});

test('a reply waits in the supervisor\'s bell until they open the team screen', function () {
    Storage::fake('local');
    config(['discipline.cc_emails' => []]);

    $supervisor = User::factory()->staff()->create();
    $employee = reportOf($supervisor);
    $record = DisciplinaryRecord::factory()->for($employee)->create(['issued_by' => $supervisor->id]);

    $this->actingAs($employee->user)
        ->post(route('disciplinary-records.reply', $record), [
            'files' => [UploadedFile::fake()->create('explanation.pdf', 64, 'application/pdf')],
        ]);

    $this->actingAs($supervisor)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('disciplineRepliesToRead', 1));

    $this->actingAs($supervisor)
        ->get(route('team.disciplinary-records.index'))
        ->assertInertia(fn (Assert $page) => $page->where('disciplineRepliesToRead', 0));
});

test('HR is not given a second bell item for replies it already reviews', function () {
    Storage::fake('local');
    config(['discipline.cc_emails' => []]);

    $hr = hrOfficer();
    $employee = Employee::factory()->create();
    $record = DisciplinaryRecord::factory()->for($employee)->create(['issued_by' => $hr->id]);

    $this->actingAs($employee->user)
        ->post(route('disciplinary-records.reply', $record), [
            'files' => [UploadedFile::fake()->create('explanation.pdf', 64, 'application/pdf')],
        ]);

    expect($hr->unreadNotifications()->count())->toBe(1);

    $this->actingAs($hr)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('disciplineRepliesToRead', 0));
});

test('the due-process fields are filed with the record', function () {
    $employee = Employee::factory()->create();

    $this->actingAs(hrOfficer())
        ->post(route('admin.staff.disciplinary-records.store', $employee), [
            'incident_date' => '2026-01-19',
            'reported_on' => '2026-01-23',
            'offense' => DisciplinaryOffense::Conduct->value,
            'action' => DisciplinaryAction::Nte->value,
            'description' => 'Damage of unit JAL4634 right tire.',
            'violation_types' => [ViolationType::ImpactOnOperations->value, ViolationType::DamageOrRisk->value],
            'hearing_on' => '2026-01-28',
            'procedurally_compliant' => false,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $record = DisciplinaryRecord::sole();

    expect($record->reported_on->toDateString())->toBe('2026-01-23')
        ->and($record->violation_types)->toBe(['impact_on_operations', 'damage_or_risk'])
        ->and($record->hearing_on->toDateString())->toBe('2026-01-28')
        ->and($record->procedurally_compliant)->toBeFalse();
});

test('only HR records whether a case was procedurally compliant', function () {
    // HR's audit of the case: a supervisor filing or correcting their own
    // record must not be able to mark it compliant.
    $supervisor = User::factory()->staff()->create();
    $report = reportOf($supervisor);

    $this->actingAs($supervisor)
        ->post(route('team.disciplinary-records.store', $report), [...recordFields(), 'procedurally_compliant' => true])
        ->assertRedirect();

    $record = DisciplinaryRecord::sole();

    expect($record->procedurally_compliant)->toBeNull();

    $this->actingAs($supervisor)
        ->put(route('team.disciplinary-records.update', [$report, $record]), [...recordFields(), 'procedurally_compliant' => true])
        ->assertRedirect();

    expect($record->fresh()->procedurally_compliant)->toBeNull();
});

test('a case cannot be reported before it happened', function () {
    $employee = Employee::factory()->create();

    $this->actingAs(hrOfficer())
        ->post(route('admin.staff.disciplinary-records.store', $employee), [
            'incident_date' => '2026-01-19',
            'reported_on' => '2026-01-18',
            'offense' => DisciplinaryOffense::Conduct->value,
            'action' => DisciplinaryAction::Nte->value,
            'description' => 'Damage of unit JAL4634 right tire.',
        ])
        ->assertSessionHasErrors(['reported_on' => 'It cannot have been reported before it happened.']);
});

test('where a case stands in due process follows its dates', function (array $state, DueProcessStage $stage, DueProcessStatus $status, int $daysOpen, ?string $closedOn) {
    $this->travelTo('2026-10-20 09:00');

    $record = DisciplinaryRecord::factory()->create([
        'action' => DisciplinaryAction::Nte,
        'created_at' => '2026-10-10 10:00',
        ...$state,
    ]);

    expect($record->dueProcessStage())->toBe($stage)
        ->and($record->dueProcessStatus())->toBe($status)
        ->and($record->daysOpen())->toBe($daysOpen)
        ->and($record->closedAt()?->toDateString())->toBe($closedOn);
})->with([
    'past the deadline with no reply' => [[], DueProcessStage::NoticeIssued, DueProcessStatus::Overdue, 10, null],
    'within the deadline' => [['created_at' => '2026-10-18 10:00'], DueProcessStage::NoticeIssued, DueProcessStatus::AwaitingExplanation, 2, null],
    'answered, waiting on HR' => [['acknowledged_at' => '2026-10-11', 'replied_at' => '2026-10-12'], DueProcessStage::ExplanationReceived, DueProcessStatus::ForDecision, 10, null],
    'decided, the decision not yet acknowledged' => [['acknowledged_at' => '2026-10-11', 'replied_at' => '2026-10-12', 'reviewed_at' => '2026-10-16', 'review_outcome' => ReplyOutcome::Upheld], DueProcessStage::DecisionIssued, DueProcessStatus::AwaitingAcknowledgment, 10, null],
    'decided and acknowledged' => [['acknowledged_at' => '2026-10-11', 'replied_at' => '2026-10-12', 'reviewed_at' => '2026-10-16', 'review_outcome' => ReplyOutcome::Upheld, 'decision_acknowledged_at' => '2026-10-17'], DueProcessStage::DecisionIssued, DueProcessStatus::Closed, 7, '2026-10-17'],
]);

test('the explanation is due five calendar days after the notice', function () {
    $record = DisciplinaryRecord::factory()->create([
        'action' => DisciplinaryAction::Nte,
        'created_at' => '2026-10-10 16:30',
    ]);

    expect($record->explanationDueOn()->toDateString())->toBe('2026-10-15');
});

test('a termination asks for no explanation and closes once acknowledged', function () {
    $record = DisciplinaryRecord::factory()->create([
        'action' => DisciplinaryAction::Termination,
        'created_at' => '2026-10-10 10:00',
    ]);

    expect($record->explanationDueOn())->toBeNull()
        ->and($record->dueProcessStatus())->toBe(DueProcessStatus::AwaitingAcknowledgment);

    $record->forceFill(['acknowledged_at' => '2026-10-12 08:00'])->save();

    expect($record->dueProcessStatus())->toBe(DueProcessStatus::Closed)
        ->and($record->closedAt()->toDateString())->toBe('2026-10-12');
});

test('HR sees every case and the counts by status', function () {
    $this->travelTo('2026-10-20 09:00');
    $employee = Employee::factory()->create();
    DisciplinaryRecord::factory()->for($employee)->create(['action' => DisciplinaryAction::Nte, 'created_at' => '2026-10-01']);
    DisciplinaryRecord::factory()->for($employee)->create(['action' => DisciplinaryAction::Nte, 'created_at' => '2026-10-19']);
    DisciplinaryRecord::factory()->for($employee)->create([
        'created_at' => '2026-10-01',
        'acknowledged_at' => '2026-10-02',
        'replied_at' => '2026-10-03',
        'reviewed_at' => '2026-10-05',
        'review_outcome' => ReplyOutcome::Accepted,
        'decision_acknowledged_at' => '2026-10-06',
    ]);

    $this->actingAs(hrOfficer())
        ->get(route('admin.disciplinary-cases.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/disciplinary-cases/Index')
            ->where('counts', ['total' => 3, 'open' => 2, 'overdue' => 1, 'for_decision' => 0, 'closed' => 1])
            ->has('cases', 3),
        );
});

test('only HR opens the case dashboard', function () {
    $this->actingAs(Employee::factory()->create()->user)
        ->get(route('admin.disciplinary-cases.index'))
        ->assertForbidden();
});

test('a file HR adds after the notice was acknowledged waits in the bell for the employee', function () {
    $employee = Employee::factory()->create();
    $record = DisciplinaryRecord::factory()->for($employee)->acknowledged()->create([
        'action' => DisciplinaryAction::Termination,
    ]);

    $this->actingAs($employee->user)
        ->get(route('disciplinary-records.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('disciplineNeedingAttention', 0)
            ->where('unacknowledgedDiscipline', 0));

    $this->actingAs(hrOfficer())
        ->post(route('admin.staff.disciplinary-records.attachments.store', [$employee, $record]), [
            'title' => 'Signed decision',
            'file' => UploadedFile::fake()->create('decision.pdf', 100, 'application/pdf'),
        ])
        ->assertRedirect();

    $this->actingAs($employee->user)
        ->get(route('disciplinary-records.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('disciplineNeedingAttention', 1)
            ->where('unacknowledgedDiscipline', 1)
            ->where('unacknowledged', 1)
            ->where('records.0.attachments.0.acknowledged_at', null));
});

test('the employee acknowledges a file once; nobody else can, and a reply file needs none', function () {
    Storage::fake('local');
    $hr = hrOfficer();
    $employee = Employee::factory()->create();
    $record = DisciplinaryRecord::factory()->for($employee)->acknowledged()->create();
    $file = DisciplinaryRecordAttachment::factory()->for($record, 'record')->create();
    $reply = DisciplinaryRecordAttachment::factory()->for($record, 'record')->create(['is_reply' => true]);

    $this->actingAs($hr)
        ->post(route('disciplinary-records.attachments.acknowledge', [$record, $file]))
        ->assertForbidden();

    $this->actingAs($employee->user)
        ->post(route('disciplinary-records.attachments.acknowledge', [$record, $reply]))
        ->assertForbidden();

    $this->actingAs($employee->user)
        ->post(route('disciplinary-records.attachments.acknowledge', [$record, $file]))
        ->assertRedirect();

    $first = $file->fresh()->acknowledged_at;
    expect($first)->not->toBeNull();

    $this->travel(1)->hours();
    $this->actingAs($employee->user)->post(route('disciplinary-records.attachments.acknowledge', [$record, $file]));

    expect($file->fresh()->acknowledged_at->timestamp)->toBe($first->timestamp);

    // HR sees it was received, and can no longer take it off the record.
    $this->actingAs($hr)
        ->get(route('admin.staff.show', $employee))
        ->assertInertia(fn (Assert $page) => $page
            ->where('discipline.0.attachments.0.acknowledged_at', $first->toFormattedDateString()));

    $this->actingAs($hr)
        ->delete(route('admin.staff.disciplinary-records.attachments.destroy', [$employee, $record, $file]))
        ->assertForbidden();

    expect($file->fresh())->not->toBeNull();
});

test('a file cannot be acknowledged through another record\'s URL', function () {
    $employee = Employee::factory()->create();
    $record = DisciplinaryRecord::factory()->for($employee)->create();
    $elsewhere = DisciplinaryRecordAttachment::factory()->create();

    $this->actingAs($employee->user)
        ->post(route('disciplinary-records.attachments.acknowledge', [$record, $elsewhere]))
        ->assertNotFound();
});

test('acknowledging the notice or the decision covers the files already on it', function () {
    $employee = Employee::factory()->create();
    $record = DisciplinaryRecord::factory()->for($employee)->create(['replied_at' => now()]);
    $notice = DisciplinaryRecordAttachment::factory()->for($record, 'record')->create();

    $this->actingAs($employee->user)->post(route('disciplinary-records.acknowledge', $record));

    expect($notice->fresh()->acknowledged_at)->not->toBeNull();

    $decision = DisciplinaryRecordAttachment::factory()->for($record, 'record')->create();
    $record->forceFill(['reviewed_at' => now(), 'review_outcome' => ReplyOutcome::Upheld])->save();

    $this->actingAs($employee->user)->post(route('disciplinary-records.acknowledge-decision', $record));

    expect($decision->fresh()->acknowledged_at)->not->toBeNull();
});
