<?php

use App\Enums\EmploymentStatus;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function hrAdmin(): User
{
    return User::factory()->create(['is_admin' => true]);
}

test('job descriptions use legal names and sort before pagination', function () {
    foreach (['Zamora', 'de la Cruz'] as $surname) {
        foreach (range(1, 11) as $number) {
            $employee = Employee::factory()->create();
            $employee->pds()->create(['surname' => $surname, 'first_name' => 'Juan', 'middle_name' => 'Santos', 'name_extension' => 'Sr']);
        }
    }

    $this->actingAs(hrAdmin())->get(route('admin.job-descriptions.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->has('employees.data', 20)
            ->where('employees.data.0.name', 'DE LA CRUZ, JUAN SANTOS SR')
            ->where('employees.data.10.name', 'DE LA CRUZ, JUAN SANTOS SR')
            ->where('employees.data.11.name', 'ZAMORA, JUAN SANTOS SR'));

    $this->get(route('admin.job-descriptions.index', ['page' => 2]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('employees.data', 2)
            ->where('employees.data.0.name', 'ZAMORA, JUAN SANTOS SR'));

    $this->get(route('admin.job-descriptions.edit', $employee))
        ->assertInertia(fn (Assert $page) => $page
            ->where('employee.name', 'DE LA CRUZ, JUAN SANTOS SR'));

    $this->get(route('admin.job-descriptions.index', ['search' => 'DE LA CRUZ, JUAN SANTOS']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('employees.data', 11)
            ->where('employees.data.0.name', 'DE LA CRUZ, JUAN SANTOS SR'));
});

test('HR can pick a member of staff to write a job description for', function () {
    $employee = Employee::factory()->create();

    $this
        ->actingAs(hrAdmin())
        ->get(route('admin.job-descriptions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/job-descriptions/Index')
            ->has('employees.data', 1)
            ->where('employees.data.0.id', $employee->id)
            ->where('employees.data.0.has_written', false)
            ->where('employees.data.0.has_file', false)
            ->where('counts.total', 1)
            ->where('counts.documented', 0)
        );
});

test('the job description picker leaves out staff who have left', function () {
    $working = Employee::factory()->create();
    Employee::factory()->create(['employment_status' => EmploymentStatus::Resigned]);

    $this
        ->actingAs(hrAdmin())
        ->get(route('admin.job-descriptions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('employees.data', 1)
            ->where('employees.data.0.id', $working->id)
            // The total is what the page can actually reach. Counting a
            // leaver leaves it one short of complete forever.
            ->where('counts.total', 1)
            ->etc()
        );
});

test('the picker counts who already has a job description', function () {
    Employee::factory()->create(['job_description' => [['title' => 'Overview', 'body' => '<p>Runs the desk.</p>']]]);
    Employee::factory()->create(['job_description_path' => 'job-descriptions/x.pdf', 'job_description_name' => 'x.pdf']);
    Employee::factory()->create();

    $this
        ->actingAs(hrAdmin())
        ->get(route('admin.job-descriptions.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('counts.total', 3)
            ->where('counts.documented', 2)
        );
});

test('the picker can be searched by name', function () {
    $wanted = Employee::factory()->for(User::factory()->state(['name' => 'Marisol Vega']), 'user')->create();
    Employee::factory()->for(User::factory()->state(['name' => 'Peter Chan']), 'user')->create();

    $this
        ->actingAs(hrAdmin())
        ->get(route('admin.job-descriptions.index', ['search' => 'Marisol']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('employees.data', 1)
            ->where('employees.data.0.id', $wanted->id)
        );
});

test('the editor opens on one employee with their position template offered', function () {
    $position = Position::factory()->create([
        'job_description' => [['title' => 'Overview', 'body' => '<p>Template.</p>']],
    ]);
    $employee = Employee::factory()->for($position)->create();

    $this
        ->actingAs(hrAdmin())
        ->get(route('admin.job-descriptions.edit', $employee))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/job-descriptions/Edit')
            ->where('employee.id', $employee->id)
            ->where('employee.position_has_job_description', true)
            ->where('employee.file', null)
            ->has('kpis')
        );
});

/**
 * The KPI list does arithmetic on the weight and prints the target, so the
 * payload has to be the one the 201 file sends. A hand-rolled shape here sent
 * the weight as a decimal string and the page threw on render.
 */
test('the editor sends the KPI shape the list component expects', function () {
    $position = Position::factory()->create();
    $position->kpis()->create([
        'name' => 'Takeoff turnaround',
        'description' => 'Working days from request to delivered takeoff.',
        'target' => '2 days',
        'weight' => 40,
    ]);
    $employee = Employee::factory()->for($position)->create();

    $this
        ->actingAs(hrAdmin())
        ->get(route('admin.job-descriptions.edit', $employee))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('kpis', 1)
            ->where('kpis.0.name', 'Takeoff turnaround')
            ->where('kpis.0.target', '2 days')
            ->has('kpis.0.weight_label')
            ->where('kpis.0.weight', fn (mixed $weight): bool => is_numeric($weight) && ! is_string($weight))
        );
});

/**
 * Some roles already have a signed job description nobody wants to retype, so
 * a document counts on its own.
 */
test('HR can upload a job description document', function () {
    Storage::fake('local');
    $employee = Employee::factory()->create();

    $this
        ->actingAs(hrAdmin())
        ->from(route('admin.job-descriptions.edit', $employee))
        ->post(route('admin.job-descriptions.upload', $employee), [
            'file' => UploadedFile::fake()->create('estimator-jd.pdf', 80, 'application/pdf'),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.job-descriptions.edit', $employee));

    $employee->refresh();

    expect($employee->job_description_name)->toBe('estimator-jd.pdf')
        ->and($employee->job_description_uploaded_at)->not->toBeNull();

    // Private storage: a job description names duties and reporting lines.
    Storage::disk('local')->assertExists($employee->job_description_path);
});

test('replacing the document deletes the file it replaced', function () {
    Storage::fake('local');
    $employee = Employee::factory()->create();

    $this->actingAs(hrAdmin())->post(route('admin.job-descriptions.upload', $employee), [
        'file' => UploadedFile::fake()->create('first.pdf', 40, 'application/pdf'),
    ]);

    $first = $employee->refresh()->job_description_path;

    $this->actingAs(hrAdmin())->post(route('admin.job-descriptions.upload', $employee), [
        'file' => UploadedFile::fake()->create('second.pdf', 40, 'application/pdf'),
    ]);

    Storage::disk('local')->assertMissing($first);
    Storage::disk('local')->assertExists($employee->refresh()->job_description_path);
    expect($employee->job_description_name)->toBe('second.pdf');
});

test('only documents are accepted', function () {
    Storage::fake('local');
    $employee = Employee::factory()->create();

    $this
        ->actingAs(hrAdmin())
        ->from(route('admin.job-descriptions.edit', $employee))
        ->post(route('admin.job-descriptions.upload', $employee), [
            'file' => UploadedFile::fake()->image('scan.png'),
        ])
        ->assertSessionHasErrors('file');

    expect($employee->refresh()->job_description_path)->toBeNull();
});

test('HR can download and remove the uploaded document', function () {
    Storage::fake('local');
    $employee = Employee::factory()->create();

    $this->actingAs(hrAdmin())->post(route('admin.job-descriptions.upload', $employee), [
        'file' => UploadedFile::fake()->create('jd.pdf', 40, 'application/pdf'),
    ]);

    $path = $employee->refresh()->job_description_path;

    $this
        ->actingAs(hrAdmin())
        ->get(route('admin.job-descriptions.download', $employee))
        ->assertOk()
        ->assertDownload('jd.pdf');

    $this
        ->actingAs(hrAdmin())
        ->delete(route('admin.job-descriptions.file.destroy', $employee))
        ->assertSessionHasNoErrors();

    Storage::disk('local')->assertMissing($path);

    expect($employee->refresh())
        ->job_description_path->toBeNull()
        ->job_description_name->toBeNull()
        ->job_description_uploaded_at->toBeNull();
});

/**
 * Removing the file must not take the written sections with it: the two are
 * separate records of the same job, and either is enough on its own.
 */
test('removing the document leaves what was written alone', function () {
    Storage::fake('local');
    $employee = Employee::factory()->create([
        'job_description' => [['title' => 'Overview', 'body' => '<p>Runs the desk.</p>']],
    ]);

    $this->actingAs(hrAdmin())->post(route('admin.job-descriptions.upload', $employee), [
        'file' => UploadedFile::fake()->create('jd.pdf', 40, 'application/pdf'),
    ]);

    $this->actingAs(hrAdmin())->delete(route('admin.job-descriptions.file.destroy', $employee));

    expect($employee->refresh()->job_description)
        ->toBe([['title' => 'Overview', 'body' => '<p>Runs the desk.</p>']]);
});

test('downloading nothing is a 404 rather than an empty file', function () {
    $employee = Employee::factory()->create();

    $this
        ->actingAs(hrAdmin())
        ->get(route('admin.job-descriptions.download', $employee))
        ->assertNotFound();
});

/**
 * The Employment tab stopped being where these are written, but it is still
 * where they are read.
 */
test('the employment tab is sent the uploaded document', function () {
    $employee = Employee::factory()->create([
        'job_description_path' => 'job-descriptions/jd.pdf',
        'job_description_name' => 'jd.pdf',
        'job_description_uploaded_at' => now(),
    ]);

    $this
        ->actingAs(hrAdmin())
        ->get(route('admin.staff.show', $employee))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('staff.job_description_file.name', 'jd.pdf')
            ->has('staff.job_description_file.uploaded_at')
        );
});

test('an admin without the HR module cannot reach job descriptions', function () {
    $admin = User::factory()->admin()->withModules(['company'])->create();
    $employee = Employee::factory()->create();

    $this->actingAs($admin)->get(route('admin.job-descriptions.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('admin.job-descriptions.edit', $employee))->assertForbidden();
});

test('staff cannot reach job descriptions', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)->get(route('admin.job-descriptions.index'))->assertForbidden();
});
