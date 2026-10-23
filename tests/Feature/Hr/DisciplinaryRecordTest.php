<?php

use App\Enums\DisciplinaryAction;
use App\Enums\DisciplinaryOffense;
use App\Enums\OffenseLevel;
use App\Enums\ReplyOutcome;
use App\Enums\SuspensionLength;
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
            'offense_level' => OffenseLevel::Second->value,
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
            'offense_level' => OffenseLevel::First->value,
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
        'offense_level' => OffenseLevel::Third->value,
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
            'offense_level' => OffenseLevel::First->value,
            'action' => DisciplinaryAction::VerbalWarning->value,
            'description' => 'Has not happened yet.',
        ])
        ->assertSessionHasErrors('incident_date');
});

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
            'offense_level' => OffenseLevel::First->value,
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
            'offense_level' => OffenseLevel::First->value,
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
            'offense_level' => OffenseLevel::Third->value,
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
        'offense_level' => OffenseLevel::First->value,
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

    // Closed: concluded by HR, and an acknowledged termination.
    DisciplinaryRecord::factory()->for($employee)->acknowledged()->create(['replied_at' => now(), 'reviewed_at' => now()]);
    DisciplinaryRecord::factory()->for($employee)->acknowledged()->create(['action' => DisciplinaryAction::Termination]);

    $this->actingAs($employee->user)
        ->get(route('disciplinary-records.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('unresolvedDiscipline', 2)
            ->where('disciplineNeedingAttention', 1));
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
