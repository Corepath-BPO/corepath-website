<?php

use App\Enums\ApplicationDocumentType;
use App\Enums\ApplicationSource;
use App\Enums\ApplicationStatus;
use App\Enums\PreferredContactMethod;
use App\Models\JobApplication;
use App\Models\JobApplicationDocument;
use App\Models\JobApplicationReference;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

beforeEach(fn () => withoutInertiaPageCheck());

test('non-admin cannot view applications', function () {
    $user = User::factory()->create(['is_admin' => false]);
    $this->actingAs($user)->get(route('admin.applications.index'))->assertForbidden();
});

test('admin can list and filter applications by status', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    JobApplication::factory()->create(['full_name' => 'New Guy', 'status' => ApplicationStatus::New]);
    JobApplication::factory()->create(['full_name' => 'Shortlisted Gal', 'status' => ApplicationStatus::Shortlisted]);

    $this->actingAs($admin)
        ->get(route('admin.applications.index', ['status' => 'shortlisted']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/applications/Index')
            ->has('applications', 1)
            ->where('applications.0.full_name', 'Shortlisted Gal')
        );
});

test('admin can update status', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $application = JobApplication::factory()->create(['status' => ApplicationStatus::New]);

    $this->actingAs($admin)
        ->put(route('admin.applications.update', $application), ['status' => 'reviewing'])
        ->assertRedirect();

    expect($application->fresh()->status)->toBe(ApplicationStatus::Reviewing);
});

test('admin can add a note authored by them', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $application = JobApplication::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.applications.notes.store', $application), ['body' => 'Strong candidate'])
        ->assertRedirect();

    $note = $application->notes()->first();
    expect($note->body)->toBe('Strong candidate')
        ->and($note->user_id)->toBe($admin->id);
});

test('admin can view a resume inline but non-admin cannot', function () {
    Storage::fake('local');
    $admin = User::factory()->create(['is_admin' => true]);
    Storage::disk('local')->put('resumes/test.pdf', '%PDF-1.4 fake');
    $application = JobApplication::factory()->create(['resume_path' => 'resumes/test.pdf']);

    $this->actingAs($admin)
        ->get(route('admin.applications.resume', $application))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $user = User::factory()->create(['is_admin' => false]);
    $this->actingAs($user)
        ->get(route('admin.applications.resume', $application))
        ->assertForbidden();
});

test('the application detail exposes the full employment application', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $application = JobApplication::factory()->create([
        'source' => ApplicationSource::Referral,
        'current_address' => '12 Rizal St, Oroquieta City',
        'preferred_contact' => PreferredContactMethod::Sms,
        'signature_name' => 'Maria Santos',
    ]);
    JobApplicationDocument::factory()->for($application)->create([
        'type' => ApplicationDocumentType::CoverLetter,
        'original_name' => 'cover-letter.pdf',
    ]);
    JobApplicationReference::factory()->for($application)->create(['name' => 'Ana Cruz']);
    JobApplicationReference::factory()->for($application)->create(['name' => 'Ben Reyes']);

    $this->actingAs($admin)
        ->get(route('admin.applications.show', $application))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/applications/Show')
            ->where('application.source', 'Referral')
            ->where('application.preferred_contact', 'SMS')
            ->where('application.current_address', '12 Rizal St, Oroquieta City')
            ->where('application.signature_name', 'Maria Santos')
            ->has('application.declarations', 5)
            ->has('application.documents', 1)
            ->where('application.documents.0.original_name', 'cover-letter.pdf')
            ->has('application.references', 2)
            ->where('application.references.0.name', 'Ana Cruz')
        );
});

test('documents report whether the browser can preview them inline', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $application = JobApplication::factory()->create();

    // Word files have no inline preview in any browser, so the admin page
    // offers download only for those rather than an empty frame.
    foreach ([
        'application/pdf' => 'pdf',
        'image/jpeg' => 'image',
        'image/png' => 'image',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'none',
    ] as $mime => $expected) {
        $application->documents()->delete();
        JobApplicationDocument::factory()->for($application)->create(['mime_type' => $mime]);

        $this->actingAs($admin)
            ->get(route('admin.applications.show', $application))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('application.documents.0.preview', $expected)
            );
    }
});

test('an admin can download a supporting document', function () {
    Storage::fake('local');
    $admin = User::factory()->create(['is_admin' => true]);
    $application = JobApplication::factory()->create();
    $document = JobApplicationDocument::factory()->for($application)->create([
        'path' => 'application-documents/proof.pdf',
    ]);
    Storage::disk('local')->put($document->path, 'pdf-bytes');

    $this->actingAs($admin)
        ->get(route('admin.applications.documents.show', [$application, $document]))
        ->assertOk();
});

test('a document cannot be fetched through another application', function () {
    Storage::fake('local');
    $admin = User::factory()->create(['is_admin' => true]);
    $document = JobApplicationDocument::factory()->create(['path' => 'application-documents/secret.pdf']);
    Storage::disk('local')->put($document->path, 'pdf-bytes');
    $otherApplication = JobApplication::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.applications.documents.show', [$otherApplication, $document]))
        ->assertNotFound();
});

test('a non-admin cannot download a supporting document', function () {
    $user = User::factory()->create(['is_admin' => false]);
    $document = JobApplicationDocument::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.applications.documents.show', [$document->job_application_id, $document]))
        ->assertForbidden();
});

test('an admin can delete an application and its uploads go with it', function () {
    Storage::fake('local');
    $admin = User::factory()->create(['is_admin' => true]);
    $application = JobApplication::factory()->create(['resume_path' => 'resumes/cv.pdf']);
    $document = JobApplicationDocument::factory()->for($application)->create([
        'path' => 'application-documents/cert.pdf',
    ]);
    JobApplicationReference::factory()->for($application)->create();
    Storage::disk('local')->put($application->resume_path, 'pdf');
    Storage::disk('local')->put($document->path, 'pdf');

    $this->actingAs($admin)
        ->delete(route('admin.applications.destroy', $application))
        ->assertRedirect(route('admin.applications.index'));

    expect(JobApplication::find($application->id))->toBeNull()
        ->and(JobApplicationDocument::find($document->id))->toBeNull()
        ->and(JobApplicationReference::where('job_application_id', $application->id)->count())->toBe(0);

    // The rows cascade in the database, but files do not -- leaving a deleted
    // applicant's resume on disk would be the whole point of deleting missed.
    Storage::disk('local')->assertMissing($application->resume_path);
    Storage::disk('local')->assertMissing($document->path);
});

test('a non-admin cannot delete an application', function () {
    $user = User::factory()->create(['is_admin' => false]);
    $application = JobApplication::factory()->create();

    $this->actingAs($user)
        ->delete(route('admin.applications.destroy', $application))
        ->assertForbidden();

    expect(JobApplication::find($application->id))->not->toBeNull();
});
