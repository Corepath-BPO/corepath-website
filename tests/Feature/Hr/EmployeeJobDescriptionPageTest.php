<?php

use App\Enums\EmploymentStatus;
use App\Enums\JobDescriptionFileKind;
use App\Models\Employee;
use App\Models\JobDescriptionFile;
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
    JobDescriptionFile::factory()->create();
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
            ->has('employee.files', 0)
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
 * Some roles already have a signed job description nobody wants to retype,
 * and SOPs belong beside it, so documents count on their own and several can
 * go up at once.
 */
test('HR can upload several job description documents at once', function () {
    Storage::fake('local');
    $employee = Employee::factory()->create();

    $this
        ->actingAs(hrAdmin())
        ->from(route('admin.job-descriptions.edit', $employee))
        ->post(route('admin.job-descriptions.files.store', $employee), [
            'files' => [
                UploadedFile::fake()->create('estimator-jd.pdf', 80, 'application/pdf'),
                UploadedFile::fake()->create('listing-sop.docx', 40, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
            ],
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.job-descriptions.edit', $employee));

    $files = $employee->jobDescriptionFiles()->get();

    expect($files->pluck('original_name')->all())->toBe(['estimator-jd.pdf', 'listing-sop.docx']);

    // Private storage: a job description names duties and reporting lines.
    $files->each(fn ($file) => Storage::disk('local')->assertExists($file->file_path));
});

test('uploading more documents keeps the ones already there', function () {
    Storage::fake('local');
    $employee = Employee::factory()->create();

    foreach (['first.pdf', 'second.pdf'] as $name) {
        $this->actingAs(hrAdmin())->post(route('admin.job-descriptions.files.store', $employee), [
            'files' => [UploadedFile::fake()->create($name, 40, 'application/pdf')],
        ]);
    }

    $files = $employee->jobDescriptionFiles()->get();

    expect($files->pluck('original_name')->all())->toBe(['first.pdf', 'second.pdf']);
    $files->each(fn ($file) => Storage::disk('local')->assertExists($file->file_path));
});

test('only documents are accepted', function () {
    Storage::fake('local');
    $employee = Employee::factory()->create();

    $this
        ->actingAs(hrAdmin())
        ->from(route('admin.job-descriptions.edit', $employee))
        ->post(route('admin.job-descriptions.files.store', $employee), [
            'files' => [
                UploadedFile::fake()->create('jd.pdf', 40, 'application/pdf'),
                UploadedFile::fake()->image('scan.png'),
            ],
        ])
        ->assertSessionHasErrors('files.1');

    expect($employee->jobDescriptionFiles()->count())->toBe(0);
});

test('HR can download and remove one uploaded document', function () {
    Storage::fake('local');
    $employee = Employee::factory()->create();

    $this->actingAs(hrAdmin())->post(route('admin.job-descriptions.files.store', $employee), [
        'files' => [
            UploadedFile::fake()->create('jd.pdf', 40, 'application/pdf'),
            UploadedFile::fake()->create('sop.pdf', 40, 'application/pdf'),
        ],
    ]);

    [$jd, $sop] = $employee->jobDescriptionFiles()->get()->all();

    $this
        ->actingAs(hrAdmin())
        ->get(route('admin.job-descriptions.files.download', [$employee, $jd]))
        ->assertOk()
        ->assertDownload('jd.pdf');

    $this
        ->actingAs(hrAdmin())
        ->delete(route('admin.job-descriptions.files.destroy', [$employee, $jd]))
        ->assertSessionHasNoErrors();

    Storage::disk('local')->assertMissing($jd->file_path);
    Storage::disk('local')->assertExists($sop->file_path);
    expect($employee->jobDescriptionFiles()->pluck('id')->all())->toBe([$sop->id]);
});

test('a PDF opens in the view window, served inline with nosniff', function () {
    Storage::fake('local');
    $employee = Employee::factory()->create();
    Storage::disk('local')->put('job-descriptions/jd.pdf', "%PDF-1.4\n%%EOF\n");
    $file = $employee->jobDescriptionFiles()->create([
        'file_path' => 'job-descriptions/jd.pdf',
        'original_name' => 'jd.pdf',
        'mime_type' => 'application/pdf',
    ]);

    $this
        ->actingAs(hrAdmin())
        ->get(route('admin.job-descriptions.files.preview', [$employee, $file]))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

/**
 * Removing a file must not take the written sections with it: the two are
 * separate records of the same job, and either is enough on its own.
 */
test('removing a document leaves what was written alone', function () {
    Storage::fake('local');
    $employee = Employee::factory()->create([
        'job_description' => [['title' => 'Overview', 'body' => '<p>Runs the desk.</p>']],
    ]);

    $this->actingAs(hrAdmin())->post(route('admin.job-descriptions.files.store', $employee), [
        'files' => [UploadedFile::fake()->create('jd.pdf', 40, 'application/pdf')],
    ]);

    $file = $employee->jobDescriptionFiles()->sole();

    $this->actingAs(hrAdmin())->delete(route('admin.job-descriptions.files.destroy', [$employee, $file]));

    expect($employee->refresh()->job_description)
        ->toBe([['title' => 'Overview', 'body' => '<p>Runs the desk.</p>']]);
});

test('another employee\'s document cannot be reached through this one', function () {
    Storage::fake('local');
    $employee = Employee::factory()->create();
    $other = JobDescriptionFile::factory()->create();
    Storage::disk('local')->put($other->file_path, 'x');

    $this->actingAs(hrAdmin())
        ->get(route('admin.job-descriptions.files.download', [$employee, $other]))
        ->assertNotFound();

    $this->actingAs(hrAdmin())
        ->delete(route('admin.job-descriptions.files.destroy', [$employee, $other]))
        ->assertNotFound();

    expect($other->fresh())->not->toBeNull();
});

/**
 * An SOP uploaded once on the position reaches everyone who holds it.
 */
test('the editor shows the position template\'s documents read-only', function () {
    $position = Position::factory()->create();
    JobDescriptionFile::factory()->forPosition($position)->create(['original_name' => 'listing-sop.pdf']);
    $employee = Employee::factory()->for($position)->create();

    $this
        ->actingAs(hrAdmin())
        ->get(route('admin.job-descriptions.edit', $employee))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('employee.files', 0)
            ->has('employee.position_files', 1)
            ->where('employee.position_files.0.name', 'listing-sop.pdf')
        );
});

/**
 * The Employment tab stopped being where these are written, but it is still
 * where they are read.
 */
test('the employment tab is sent the uploaded documents', function () {
    $employee = Employee::factory()->create();
    JobDescriptionFile::factory()->create([
        'owner_id' => $employee->id,
        'original_name' => 'jd.pdf',
    ]);

    $this
        ->actingAs(hrAdmin())
        ->get(route('admin.staff.show', $employee))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('staff.job_description_files', 1)
            ->where('staff.job_description_files.0.name', 'jd.pdf')
            ->has('staff.job_description_files.0.download_url')
        );
});

/**
 * An addendum changes the job after it was signed, so it is filed and listed
 * apart from the documents it amends.
 */
test('HR can upload an addendum, kept apart from the documents', function () {
    Storage::fake('local');
    $employee = Employee::factory()->create();
    $admin = hrAdmin();
    JobDescriptionFile::factory()->create(['owner_id' => $employee->id, 'original_name' => 'jd.pdf']);

    foreach (['addendum-1.pdf', 'addendum-2.pdf'] as $name) {
        $this->actingAs($admin)
            ->post(route('admin.job-descriptions.files.store', $employee), [
                'kind' => 'addendum',
                'files' => [UploadedFile::fake()->create($name, 40, 'application/pdf')],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
    }

    $this->actingAs($admin)
        ->get(route('admin.job-descriptions.edit', $employee))
        ->assertInertia(fn (Assert $page) => $page
            ->has('employee.files', 1)
            ->where('employee.files.0.name', 'jd.pdf')
            ->has('employee.addenda', 2)
            // Newest first: the latest addendum is the one in force.
            ->where('employee.addenda.0.name', 'addendum-2.pdf')
            ->where('employee.addenda.0.uploaded_by', $admin->name)
            ->where('employee.addenda.1.name', 'addendum-1.pdf')
        );
});

test('an upload that names no kind is filed as a document', function () {
    Storage::fake('local');
    $employee = Employee::factory()->create();

    $this->actingAs(hrAdmin())->post(route('admin.job-descriptions.files.store', $employee), [
        'files' => [UploadedFile::fake()->create('jd.pdf', 40, 'application/pdf')],
    ]);

    expect($employee->jobDescriptionFiles()->sole()->kind)->toBe(JobDescriptionFileKind::Document);
});

test('an upload cannot be filed as a kind that does not exist', function () {
    Storage::fake('local');
    $employee = Employee::factory()->create();

    $this->actingAs(hrAdmin())
        ->post(route('admin.job-descriptions.files.store', $employee), [
            'kind' => 'contract',
            'files' => [UploadedFile::fake()->create('jd.pdf', 40, 'application/pdf')],
        ])
        ->assertSessionHasErrors('kind');

    expect($employee->jobDescriptionFiles()->count())->toBe(0);
});

test('the employment tab is sent the addenda and the position\'s documents', function () {
    $employee = Employee::factory()->create();
    JobDescriptionFile::factory()->addendum()->create(['owner_id' => $employee->id, 'original_name' => 'addendum.pdf']);
    JobDescriptionFile::factory()->forPosition($employee->position)->create(['original_name' => 'sop.pdf']);

    $this
        ->actingAs(hrAdmin())
        ->get(route('admin.staff.show', $employee))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('staff.job_description_files', 0)
            ->has('staff.job_description_addenda', 1)
            ->where('staff.job_description_addenda.0.name', 'addendum.pdf')
            ->has('staff.position_job_description_files', 1)
            ->where('staff.position_job_description_files.0.name', 'sop.pdf')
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
