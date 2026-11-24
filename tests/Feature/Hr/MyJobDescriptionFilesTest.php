<?php

use App\Models\Employee;
use App\Models\JobDescriptionFile;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * A stored PDF filed with the given owner.
 */
function storedJobDescriptionFile(JobDescriptionFile $file): JobDescriptionFile
{
    Storage::disk('local')->put($file->file_path, "%PDF-1.4\n%%EOF\n");

    return $file;
}

beforeEach(function (): void {
    Storage::fake('local');
});

test('an employee sees the documents filed with their job description and their position', function () {
    $employee = Employee::factory()->create();
    $own = JobDescriptionFile::factory()->create(['owner_id' => $employee->id, 'original_name' => 'addendum.pdf']);
    $shared = JobDescriptionFile::factory()->forPosition($employee->position)->create(['original_name' => 'sop.pdf']);
    JobDescriptionFile::factory()->create(['original_name' => 'someone-else.pdf']);

    $this->actingAs($employee->user)
        ->get(route('my.pds.show'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('jobDescriptionFiles', 1)
            ->where('jobDescriptionFiles.0.name', 'addendum.pdf')
            ->where('jobDescriptionFiles.0.download_url', route('my.job-description.files.download', $own, absolute: false))
            ->where('jobDescriptionFiles.0.destroy_url', null)
            ->has('positionJobDescriptionFiles', 1)
            ->where('positionJobDescriptionFiles.0.name', 'sop.pdf')
            ->where('positionJobDescriptionFiles.0.preview_url', route('my.job-description.files.preview', $shared, absolute: false))
        );
});

test('an employee sees their addenda apart from the documents, without who filed them', function () {
    $employee = Employee::factory()->create();
    JobDescriptionFile::factory()->create(['owner_id' => $employee->id, 'original_name' => 'jd.pdf']);
    JobDescriptionFile::factory()->addendum()->create([
        'owner_id' => $employee->id,
        'original_name' => 'addendum.pdf',
        'uploaded_by' => User::factory()->create()->id,
    ]);

    $this->actingAs($employee->user)
        ->get(route('my.pds.show'))
        ->assertInertia(fn ($page) => $page
            ->has('jobDescriptionFiles', 1)
            ->where('jobDescriptionFiles.0.name', 'jd.pdf')
            ->has('jobDescriptionAddenda', 1)
            ->where('jobDescriptionAddenda.0.name', 'addendum.pdf')
            ->where('jobDescriptionAddenda.0.uploaded_by', null)
            ->where('jobDescriptionAddenda.0.destroy_url', null)
        );
});

test('an employee downloads a document filed with their own job description', function () {
    $employee = Employee::factory()->create();
    $file = storedJobDescriptionFile(JobDescriptionFile::factory()->create(['owner_id' => $employee->id, 'original_name' => 'addendum.pdf']));

    $this->actingAs($employee->user)
        ->get(route('my.job-description.files.download', $file))
        ->assertOk()
        ->assertDownload('addendum.pdf');
});

test('an employee opens a document shared by their position, inline with nosniff', function () {
    $employee = Employee::factory()->create();
    $file = storedJobDescriptionFile(JobDescriptionFile::factory()->forPosition($employee->position)->create());

    $this->actingAs($employee->user)
        ->get(route('my.job-description.files.preview', $file))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

test('an employee cannot reach a document filed with somebody else', function (string $route) {
    $employee = Employee::factory()->create();
    $colleague = Employee::factory()->create();
    $theirs = storedJobDescriptionFile(JobDescriptionFile::factory()->create(['owner_id' => $colleague->id]));
    $theirPositions = storedJobDescriptionFile(JobDescriptionFile::factory()->forPosition($colleague->position)->create());

    $this->actingAs($employee->user)->get(route($route, $theirs))->assertNotFound();
    $this->actingAs($employee->user)->get(route($route, $theirPositions))->assertNotFound();
})->with(['my.job-description.files.download', 'my.job-description.files.preview']);

test('a signed-in user with no employee record has no job description documents', function () {
    $file = storedJobDescriptionFile(JobDescriptionFile::factory()->create());

    $this->actingAs(User::factory()->create())
        ->get(route('my.job-description.files.download', $file))
        ->assertNotFound();
});

test('a guest is sent to sign in', function () {
    $file = JobDescriptionFile::factory()->create();

    $this->get(route('my.job-description.files.download', $file))->assertRedirect(route('login'));
});
