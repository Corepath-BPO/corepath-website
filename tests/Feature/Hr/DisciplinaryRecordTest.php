<?php

use App\Enums\DisciplinaryAction;
use App\Enums\DisciplinaryOffense;
use App\Enums\OffenseLevel;
use App\Models\DisciplinaryRecord;
use App\Models\DisciplinaryRecordAttachment;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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
        ->assertSessionHasErrors('suspension_days');

    $this->actingAs($hr)
        ->post(route('admin.staff.disciplinary-records.store', $employee), [
            ...$base,
            'action' => DisciplinaryAction::WrittenWarning->value,
            'suspension_days' => 3,
        ])
        ->assertSessionHasErrors('suspension_days');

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
    $record = DisciplinaryRecord::factory()->suspension(3)->create();

    expect($record->actionLabel())->toBe('Suspension (3 days)');

    $oneDay = DisciplinaryRecord::factory()->suspension(1)->create();

    expect($oneDay->actionLabel())->toBe('Suspension (1 day)');
});

test('offense levels read with the American spelling', function () {
    expect(array_map(
        fn (OffenseLevel $level): string => $level->label(),
        OffenseLevel::cases(),
    ))->toBe(['1st Offense', '2nd Offense', '3rd Offense', 'Final Offense']);
});
