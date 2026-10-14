<?php

use App\Enums\ChangeRequestStatus;
use App\Enums\EmploymentStatus;
use App\Enums\Generation;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\DocumentType;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\Position;
use App\Models\User;
use App\Notifications\StaffWelcomeNotification;
use App\Support\EmployeeProfile;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('staff names use uppercase full legal names in alphabetical order without changing account names', function () {
    $admin = User::factory()->admin()->create();

    foreach ([
        ['surname' => 'Zamora', 'first_name' => 'Ana', 'middle_name' => null, 'name_extension' => null],
        ['surname' => 'de la Cruz', 'first_name' => 'Juan', 'middle_name' => 'Santos', 'name_extension' => 'Jr'],
        ['surname' => 'de la Cruz', 'first_name' => 'Ana Maria', 'middle_name' => 'Reyes', 'name_extension' => 'Sr'],
    ] as $name) {
        $employee = Employee::factory()->for(User::factory()->state(['name' => 'Original Account Name']))->create();
        $employee->pds()->create($name);
    }

    $this->actingAs($admin)->get(route('admin.staff.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('staff', 3)
            ->where('staff.0.display_name', 'DE LA CRUZ, ANA MARIA REYES SR')
            ->where('staff.1.display_name', 'DE LA CRUZ, JUAN SANTOS JR')
            ->where('staff.2.display_name', 'ZAMORA, ANA')
            ->where('staff.0.name', 'Original Account Name'));
});

test('staff without complete structured names keep their account name uppercased', function (?array $name) {
    $employee = Employee::factory()->for(User::factory()->state(['name' => 'José Dela Cruz']))->create();

    if ($name !== null) {
        $employee->pds()->create($name);
    }

    expect($employee->displayName())->toBe('JOSÉ DELA CRUZ');
    expect($employee->user->fresh()->name)->toBe('José Dela Cruz');
})->with([null, [['surname' => 'Cruz', 'first_name' => ' ']]]);

test('admin can add staff and a welcome email is sent', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $department = Department::factory()->create();
    $position = Position::factory()->create(['department_id' => $department->id]);

    $this->actingAs($admin)
        ->post(route('admin.staff.store'), [
            'name' => 'Jane Dela Cruz',
            'email' => 'jane@example.com',
            'employee_number' => 'EMP-2001',
            'department_id' => $department->id,
            'position_id' => $position->id,
            'hire_date' => '2026-06-01',
            'phone' => '0917-000-0000',
        ])
        ->assertRedirect(route('admin.staff.index'));

    $user = User::firstWhere('email', 'jane@example.com');

    expect($user)->not->toBeNull()
        ->and($user->role)->toBe(UserRole::Staff)
        ->and($user->is_admin)->toBeFalse()
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->onboarded_at)->toBeNull()
        ->and($user->employee)->not->toBeNull()
        ->and($user->employee->employee_number)->toBe('EMP-2001');

    Notification::assertSentTo($user, StaffWelcomeNotification::class);
});

test('employee number is optional when adding staff', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.staff.store'), [
            'name' => 'No Number',
            'email' => 'nonumber@example.com',
        ])
        ->assertRedirect(route('admin.staff.index'));

    expect(User::firstWhere('email', 'nonumber@example.com')->employee->employee_number)
        ->toBeNull();
});

test('admin can update a staff member', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();

    $this->actingAs($admin)
        ->put(route('admin.staff.update', $employee), [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'employment_status' => 'inactive',
        ])
        ->assertRedirect(route('admin.staff.index'));

    expect($employee->user->fresh()->name)->toBe('Updated Name')
        ->and($employee->fresh()->employment_status->value)->toBe('inactive');
});

/**
 * A contract that ran out is not a dismissal for cause, and HR has to be able
 * to say which of the two ended the employment.
 */
test('admin can end someone on end of contract and it dates their departure', function () {
    Carbon::setTestNow('2026-09-11');

    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();

    $this->actingAs($admin)
        ->put(route('admin.staff.update', $employee), [
            'name' => $employee->user->name,
            'email' => $employee->user->email,
            'employment_status' => 'end_of_contract',
        ])
        ->assertRedirect(route('admin.staff.index'));

    $employee->refresh();

    expect($employee->employment_status)->toBe(EmploymentStatus::EndOfContract)
        ->and($employee->employment_status->hasLeft())->toBeTrue()
        ->and($employee->separated_on->toDateString())->toBe('2026-09-11');
});

/**
 * The last day worked and the day HR updates the record are rarely the same,
 * and turnover is charted by quarter from the first of those two.
 */
test('admin can date a departure from the last day worked, not the day it was recorded', function () {
    Carbon::setTestNow('2026-09-11');

    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['hire_date' => '2024-01-05']);

    $this->actingAs($admin)
        ->put(route('admin.staff.update', $employee), [
            'name' => $employee->user->name,
            'email' => $employee->user->email,
            'hire_date' => '2024-01-05',
            'employment_status' => 'resigned',
            'separated_on' => '2026-06-30',
        ])
        ->assertRedirect(route('admin.staff.index'));

    expect($employee->fresh()->separated_on->toDateString())->toBe('2026-06-30');
});

test('a recorded last day can be corrected afterwards', function () {
    Carbon::setTestNow('2026-09-11');

    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create([
        'hire_date' => '2024-01-05',
        'employment_status' => EmploymentStatus::Resigned,
        'separated_on' => '2026-09-11',
    ]);

    $this->actingAs($admin)
        ->put(route('admin.staff.update', $employee), [
            'name' => $employee->user->name,
            'email' => $employee->user->email,
            'hire_date' => '2024-01-05',
            'employment_status' => 'resigned',
            'separated_on' => '2026-06-30',
        ])
        ->assertRedirect(route('admin.staff.index'));

    // The stamped date is a fallback, not a decision -- what HR types wins.
    expect($employee->fresh()->separated_on->toDateString())->toBe('2026-06-30');
});

test('reinstating someone clears the last day even when one is posted', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create([
        'hire_date' => '2024-01-05',
        'employment_status' => EmploymentStatus::Resigned,
        'separated_on' => '2026-06-30',
    ]);

    $this->actingAs($admin)
        ->put(route('admin.staff.update', $employee), [
            'name' => $employee->user->name,
            'email' => $employee->user->email,
            'hire_date' => '2024-01-05',
            'employment_status' => 'active',
            'separated_on' => '2026-06-30',
        ])
        ->assertRedirect(route('admin.staff.index'));

    expect($employee->fresh()->separated_on)->toBeNull();
});

test('a last day cannot be in the future or before the hire date', function (string $separatedOn) {
    Carbon::setTestNow('2026-09-11');

    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['hire_date' => '2024-01-05']);

    $this->actingAs($admin)
        ->put(route('admin.staff.update', $employee), [
            'name' => $employee->user->name,
            'email' => $employee->user->email,
            'hire_date' => '2024-01-05',
            'employment_status' => 'resigned',
            'separated_on' => $separatedOn,
        ])
        ->assertSessionHasErrors('separated_on');

    expect($employee->fresh()->separated_on)->toBeNull();
})->with([
    'after today' => '2026-12-01',
    'before they were hired' => '2023-11-30',
]);

test('the two ways an employment is terminated are labelled apart', function () {
    expect(EmploymentStatus::Terminated->label())->toBe('Terminated - Just Cause')
        ->and(EmploymentStatus::EndOfContract->label())->toBe('Terminated - End of Contract');
});

test('the staff print names which kind of termination ended the employment', function () {
    $employee = Employee::factory()->create([
        'employment_status' => EmploymentStatus::EndOfContract,
    ]);

    $html = view('reports.profile', [
        'profile' => EmployeeProfile::for($employee),
        'photo' => null,
    ])->render();

    expect($html)->toContain('Terminated - End of Contract');
});

test('the staff print heads the page with the uppercase legal name', function () {
    $employee = Employee::factory()->create();
    $employee->pds()->create(['surname' => 'Dela Cruz', 'first_name' => 'Juan', 'middle_name' => 'Santos', 'name_extension' => 'Jr']);

    $html = view('reports.profile', [
        'profile' => EmployeeProfile::for($employee),
        'photo' => null,
    ])->render();

    expect($html)->toContain('<h1>DELA CRUZ, JUAN SANTOS JR</h1>');
});

/**
 * The staff list used to offer a Remove that deleted the account outright,
 * cascading the employee row and the leave ledger with it, and users have no
 * soft delete to undo it with. Account deletion lives on /admin/users now.
 */
test('the staff screen offers no route that deletes an account', function () {
    expect(Route::has('admin.staff.destroy'))->toBeFalse();
});

test('removing someone from the staff list keeps their account', function () {
    $admin = User::factory()->admin()->create();
    $boss = User::factory()->admin()->create(['name' => 'The Boss']);
    $employee = Employee::factory()->for($boss, 'user')->create();

    $this->actingAs($admin)
        ->delete(route('admin.staff.employment.destroy', $employee))
        ->assertRedirect(route('admin.staff.index'));

    $boss->refresh();

    // The whole point: the record goes, the login and the access stay.
    expect(Employee::find($employee->id))->toBeNull()
        ->and($boss->exists)->toBeTrue()
        ->and($boss->name)->toBe('The Boss')
        ->and($boss->is_admin)->toBeTrue()
        // A user with no employee record is an ordinary state, not a broken
        // one -- it is how every /admin/users account exists.
        ->and($boss->fresh()->employee)->toBeNull()
        ->and($boss->needsToCertifyFile())->toBeFalse();
});

test('removing someone from the staff list leaves the people they supervise', function () {
    $admin = User::factory()->admin()->create();
    $supervisor = User::factory()->admin()->create();
    $employee = Employee::factory()->for($supervisor, 'user')->create();
    $report = Employee::factory()->create(['supervisor_id' => $supervisor->id]);

    $this->actingAs($admin)
        ->delete(route('admin.staff.employment.destroy', $employee))
        ->assertRedirect(route('admin.staff.index'));

    // supervisor_id names a user, not an employee record, so dropping the
    // record cannot orphan a report.
    expect($report->fresh()->supervisor_id)->toBe($supervisor->id);
});

test('removing an employee record takes its files off the disk with it', function () {
    Storage::fake('local');
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();

    $document = EmployeeDocument::factory()->for($employee)->create([
        'file_path' => 'employee-documents/contract.pdf',
    ]);
    Storage::disk('local')->put($document->file_path, 'a contract');

    $changeRequest = $employee->changeRequests()->create([
        'requested_by' => $employee->user_id,
        'body' => 'Please correct the spelling of my surname.',
        'status' => ChangeRequestStatus::Pending,
        'attachment_path' => 'change-requests/proof.pdf',
        'attachment_name' => 'proof.pdf',
    ]);
    Storage::disk('local')->put($changeRequest->attachment_path, 'proof');

    $this->actingAs($admin)
        ->delete(route('admin.staff.employment.destroy', $employee))
        ->assertRedirect(route('admin.staff.index'));

    // The database clears these rows by cascade, which never loads a model and
    // so never runs the hooks that unlink the file. Deleting them through
    // Eloquent first is what stops the disk filling with orphans.
    Storage::disk('local')->assertMissing('employee-documents/contract.pdf');
    Storage::disk('local')->assertMissing('change-requests/proof.pdf');
});

test('staff cannot remove an employee record', function () {
    $staff = User::factory()->staff()->create();
    $employee = Employee::factory()->create();

    $this->actingAs($staff)
        ->delete(route('admin.staff.employment.destroy', $employee))
        ->assertForbidden();

    expect(Employee::find($employee->id))->not->toBeNull();
});

test('staff cannot manage other staff', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->get(route('admin.staff.index'))
        ->assertForbidden();
});

test('the staff list carries each employee\'s personal profile from the 201 file', function () {
    Carbon::setTestNow('2026-10-15');

    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['birthdate' => '1990-10-31']);
    $employee->pds()->create([
        'surname' => 'Lumasag',
        'first_name' => 'Lovely Mae',
        'sex' => 'Female',
        'civil_status' => 'Married',
        'religion' => 'Roman Catholic',
        'citizenship' => 'Filipino',
        'place_of_birth' => 'Oroquieta City',
    ]);

    $this->actingAs($admin)->get(route('admin.staff.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->where('staff.0.age', 35)
            ->where('staff.0.generation', 'Millennials')
            ->where('staff.0.generation_years', '1981–1996')
            ->where('staff.0.sex', 'Female')
            ->where('staff.0.civil_status', 'Married')
            ->where('staff.0.religion', 'Roman Catholic')
            ->where('staff.0.citizenship', 'Filipino')
            ->where('staff.0.place_of_birth', 'Oroquieta City'));
});

test('an employee without a birthdate or 201 file has a blank profile rather than an error', function () {
    $admin = User::factory()->admin()->create();
    Employee::factory()->create(['birthdate' => null]);

    $this->actingAs($admin)->get(route('admin.staff.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->where('staff.0.age', null)
            ->where('staff.0.generation', null)
            ->where('staff.0.sex', null)
            ->where('staff.0.place_of_birth', null));
});

test('generations follow the year bands HR uses on its staff sheet', function (int $year, ?string $label) {
    expect(Generation::fromBirthYear($year)?->label())->toBe($label);
})->with([
    [1945, null],
    [1946, 'Baby Boomers'],
    [1965, 'Gen. X'],
    [1980, 'Gen. X'],
    [1981, 'Millennials'],
    [1996, 'Millennials'],
    [1997, 'Gen. Z'],
    [2012, 'Gen. Z'],
    [2013, 'Gen. Alpha'],
]);

test('the staff list counts each employee\'s required documents', function () {
    DocumentType::query()->delete();
    $admin = User::factory()->admin()->create();
    [$first] = DocumentType::factory()->required()->count(3)->create();
    $employee = Employee::factory()->create();
    EmployeeDocument::factory()->for($employee)->create(['document_type_id' => $first->id]);

    $this->actingAs($admin)->get(route('admin.staff.index'))
        ->assertInertia(fn ($page) => $page
            ->where('staff.0.documents_submitted', 1)
            ->where('staff.0.documents_applicable', 3));
});
