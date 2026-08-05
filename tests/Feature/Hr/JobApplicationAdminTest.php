<?php

use App\Enums\ApplicationActivity;
use App\Enums\ApplicationDocumentType;
use App\Enums\ApplicationSource;
use App\Enums\ApplicationStatus;
use App\Enums\PreferredContactMethod;
use App\Mail\ApplicationStatusChangedMail;
use App\Models\JobApplication;
use App\Models\JobApplicationActivity;
use App\Models\JobApplicationDocument;
use App\Models\JobApplicationReference;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

beforeEach(function () {
    withoutInertiaPageCheck();
    Mail::fake();
});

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

test('the list tells the reviewer which statuses email the applicant', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    JobApplication::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.applications.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/applications/Index')
            ->where('statuses', fn ($statuses) => collect($statuses)
                ->firstWhere('value', 'shortlisted')['notifies_applicant'] === true
                && collect($statuses)->firstWhere('value', 'hired')['notifies_applicant'] === false
            )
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

test('moving an application to a candidate-facing status emails the applicant', function (string $status, string $subject) {
    $admin = User::factory()->create(['is_admin' => true]);
    $application = JobApplication::factory()->create([
        'status' => ApplicationStatus::New,
        'full_name' => 'Maria Santos',
        'email' => 'maria@example.com',
    ]);

    $this->actingAs($admin)
        ->put(route('admin.applications.update', $application), ['status' => $status]);

    Mail::assertQueued(
        ApplicationStatusChangedMail::class,
        fn (ApplicationStatusChangedMail $mail) => $mail->hasTo('maria@example.com')
            && str_starts_with($mail->envelope()->subject, $subject),
    );
})->with([
    'reviewing' => ['reviewing', 'Your application is under review'],
    'shortlisted' => ['shortlisted', 'You have been shortlisted'],
    'interviewing' => ['interviewing', 'Next step: interview'],
    'rejected' => ['rejected', 'Update on your application'],
]);

test('the interview email names the step without inventing a time', function () {
    $application = JobApplication::factory()->create([
        'status' => ApplicationStatus::Interviewing,
        'full_name' => 'Maria Santos',
    ]);

    $html = (new ApplicationStatusChangedMail($application))->render();

    // It has to earn its place next to the shortlisted mail, which already
    // promises contact about the next step. This one names the step and says
    // what to have ready -- and cannot name a time, because HR agrees that
    // with the applicant directly.
    expect($html)
        ->toContain('We would like to interview you')
        ->toContain('Maria')
        ->toContain('agree a time')
        ->and($html)->not->toContain('You have been shortlisted');
});

test('the confirmation sent on submission is written to the history', function () {
    $application = JobApplication::factory()->create(['email' => 'maria@example.com']);

    $activity = $application->recordActivity(ApplicationActivity::AcknowledgementSent, [
        'notified' => true,
        'to' => 'maria@example.com',
    ]);

    // A reviewer asking "has anyone written to this person" should see that we
    // did, without having to know the submission always sends one.
    expect($activity->description())->toBe('Confirmation emailed to applicant')
        ->and($activity->notifiedApplicant())->toBeTrue()
        ->and($activity->hasPreviewableEmail())->toBeTrue();
});

test('an admin can read back the email an entry sent', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $application = JobApplication::factory()->create(['full_name' => 'Maria Santos']);

    $activity = $application->recordActivity(ApplicationActivity::AcknowledgementSent, [
        'notified' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.applications.activities.email', [$application, $activity]))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
        // Bare HTML, not an Inertia page: the mail's own layout has to survive.
        ->assertSee('We received your application', false)
        ->assertSee('Maria', false);
});

test('a status email is previewed as it was sent, not as the record reads now', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $application = JobApplication::factory()->create(['status' => ApplicationStatus::Rejected]);

    $activity = $application->recordActivity(ApplicationActivity::StatusChanged, [
        'from' => 'new',
        'to' => 'shortlisted',
        'notified' => true,
    ]);

    // The candidate was shortlisted and later rejected. Rendering from the
    // application's current status would show the reviewer a rejection they
    // never sent at that point in the history.
    $this->actingAs($admin)
        ->get(route('admin.applications.activities.email', [$application, $activity]))
        ->assertOk()
        ->assertSee('You have been shortlisted', false)
        ->assertDontSee('we have decided to move forward with other candidates', false);

    expect($application->fresh()->status)->toBe(ApplicationStatus::Rejected);
});

test('an entry that emailed nobody has no email to read back', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $application = JobApplication::factory()->create();

    // Hired changes the status without mailing, and a note is internal. Neither
    // may offer a preview of a message that was never sent.
    $silent = $application->recordActivity(ApplicationActivity::StatusChanged, [
        'from' => 'shortlisted',
        'to' => 'hired',
        'notified' => false,
    ]);
    $note = $application->recordActivity(ApplicationActivity::NoteAdded);

    expect($silent->hasPreviewableEmail())->toBeFalse()
        ->and($note->hasPreviewableEmail())->toBeFalse();

    $this->actingAs($admin)
        ->get(route('admin.applications.activities.email', [$application, $silent]))
        ->assertNotFound();
});

test('an email cannot be read through an application it does not belong to', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $mine = JobApplication::factory()->create();
    $theirs = JobApplication::factory()->create();

    $activity = $theirs->recordActivity(ApplicationActivity::AcknowledgementSent, ['notified' => true]);

    $this->actingAs($admin)
        ->get(route('admin.applications.activities.email', [$mine, $activity]))
        ->assertNotFound();
});

test('every status that emails the applicant has copy written for it', function () {
    $subjects = collect(ApplicationStatus::cases())
        ->filter(fn (ApplicationStatus $status): bool => $status->notifiesApplicant())
        ->map(function (ApplicationStatus $status): string {
            $application = JobApplication::factory()->create(['status' => $status]);

            return (new ApplicationStatusChangedMail($application))->envelope()->subject;
        });

    // A new notifying status that nobody wrote copy for falls through to the
    // "under review" default and silently mails the wrong thing. Distinct
    // subjects is the cheapest way to catch that.
    expect($subjects->unique())->toHaveCount($subjects->count());
});

test('hiring does not email the applicant, because the offer is made in person', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $application = JobApplication::factory()->create(['status' => ApplicationStatus::Shortlisted]);

    $this->actingAs($admin)
        ->put(route('admin.applications.update', $application), ['status' => 'hired']);

    expect($application->fresh()->status)->toBe(ApplicationStatus::Hired);
    Mail::assertNothingQueued();
});

test('re-selecting the status an application already has emails nobody', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $application = JobApplication::factory()->create(['status' => ApplicationStatus::Rejected]);

    $this->actingAs($admin)
        ->put(route('admin.applications.update', $application), ['status' => 'rejected']);

    Mail::assertNothingQueued();
});

test('the status email speaks to the applicant about their own posting', function () {
    $application = JobApplication::factory()->create([
        'status' => ApplicationStatus::Shortlisted,
        'full_name' => 'Maria Santos',
    ]);

    $html = (new ApplicationStatusChangedMail($application))->render();

    expect($html)
        ->toContain('You have been shortlisted')
        ->toContain('Maria')
        ->toContain($application->jobPosting->title)
        ->toContain($application->reference());
});

test('a rejection reads as a decision, not as a next step', function () {
    $application = JobApplication::factory()->create(['status' => ApplicationStatus::Rejected]);

    $html = (new ApplicationStatusChangedMail($application))->render();

    // A button here would tell someone who has just been turned down that
    // there is something left for them to do.
    expect($html)
        ->toContain('Update on your application')
        ->not->toContain('class="button');
});

test('a status change is written to the activity history with both sides of it', function () {
    $admin = User::factory()->create(['is_admin' => true, 'name' => 'Alicia Reyes']);
    $application = JobApplication::factory()->create(['status' => ApplicationStatus::New]);

    $this->actingAs($admin)
        ->put(route('admin.applications.update', $application), ['status' => 'shortlisted']);

    $activity = $application->activities()->first();

    expect($activity->action)->toBe(ApplicationActivity::StatusChanged)
        ->and($activity->description())->toBe('Status changed from New to Shortlisted')
        ->and($activity->actorName())->toBe('Alicia Reyes')
        ->and($activity->notifiedApplicant())->toBeTrue();
});

test('a status change that emails nobody is still recorded, and says so', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $application = JobApplication::factory()->create(['status' => ApplicationStatus::Shortlisted]);

    $this->actingAs($admin)
        ->put(route('admin.applications.update', $application), ['status' => 'hired']);

    $activity = $application->activities()->first();

    expect($activity->description())->toBe('Status changed from Shortlisted to Hired')
        ->and($activity->notifiedApplicant())->toBeFalse();
});

test('re-selecting the same status writes no history', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $application = JobApplication::factory()->create(['status' => ApplicationStatus::Reviewing]);

    $this->actingAs($admin)
        ->put(route('admin.applications.update', $application), ['status' => 'reviewing']);

    expect($application->activities()->count())->toBe(0);
});

test('adding a note is recorded against whoever wrote it', function () {
    $admin = User::factory()->create(['is_admin' => true, 'name' => 'Alicia Reyes']);
    $application = JobApplication::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.applications.notes.store', $application), ['body' => 'Strong candidate']);

    $activity = $application->activities()->first();

    expect($activity->action)->toBe(ApplicationActivity::NoteAdded)
        ->and($activity->actorName())->toBe('Alicia Reyes');
});

test('the detail page lists the history newest first', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $application = JobApplication::factory()->create();

    JobApplicationActivity::factory()->for($application)->submitted()
        ->create(['created_at' => now()->subDays(2)]);
    JobApplicationActivity::factory()->for($application)
        ->statusChanged(ApplicationStatus::New, ApplicationStatus::Rejected)
        ->create(['created_at' => now()->subDay()]);

    $this->actingAs($admin)
        ->get(route('admin.applications.show', $application))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('application.activities', 2)
            ->where('application.activities.0.description', 'Status changed from New to Rejected')
            ->where('application.activities.0.notified_applicant', true)
            ->where('application.activities.1.description', 'Application submitted')
            ->where('application.activities.1.actor', 'Applicant')
        );
});

test('deleting an application takes its history with it', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $application = JobApplication::factory()->create();
    JobApplicationActivity::factory()->for($application)->submitted()->create();

    $this->actingAs($admin)->delete(route('admin.applications.destroy', $application));

    expect(JobApplicationActivity::query()->count())->toBe(0);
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
