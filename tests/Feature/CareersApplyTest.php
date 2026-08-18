<?php

use App\Enums\ApplicationActivity;
use App\Enums\ApplicationDocumentType;
use App\Enums\ApplicationSource;
use App\Enums\PreferredContactMethod;
use App\Http\Requests\StoreJobApplicationRequest;
use App\Jobs\ScreenJobApplication;
use App\Mail\ApplicationReceivedMail;
use App\Mail\NewJobApplicationMail;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

beforeEach(function () {
    withoutInertiaPageCheck();
    Storage::fake('local');
    Mail::fake();
    Queue::fake();
});

/**
 * A complete Electronic Employment Application. Tests override single keys to
 * assert on one rule at a time; without a shared baseline every test would
 * restate thirty fields and drift out of step with the form.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function applicationPayload(array $overrides = []): array
{
    return [
        'source' => ApplicationSource::Indeed->value,
        'full_name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'phone' => '09171234567',
        'current_address' => '12 Rizal St, Oroquieta City',
        'preferred_contact' => PreferredContactMethod::Email->value,
        'linkedin_url' => 'https://linkedin.com/in/jane',
        'portfolio_url' => null,
        'expected_salary' => '45,000',
        'available_from' => now()->addWeek()->toDateString(),
        'resume' => UploadedFile::fake()->create('resume.pdf', 200, 'application/pdf'),
        'references' => [
            ['name' => 'Ana Cruz', 'relationship' => 'Former Supervisor', 'company' => 'Acme', 'email' => 'ana@acme.test', 'phone' => '0917000001'],
            ['name' => 'Ben Reyes', 'relationship' => 'Colleague', 'company' => 'Acme', 'email' => 'ben@acme.test', 'phone' => '0917000002'],
        ],
        'certified_information_true' => true,
        'authorized_background_check' => true,
        'certified_documents_authentic' => true,
        'consented_to_communications' => true,
        'consented_to_data_privacy' => true,
        'consented_to_drug_testing' => true,
        'signature_name' => 'Jane Doe',
        ...$overrides,
    ];
}

test('a visitor can apply to an open posting', function () {
    $posting = JobPosting::factory()->create();

    $this->post(route('careers.apply', $posting), applicationPayload())
        ->assertRedirect();

    $application = JobApplication::query()->first();

    expect($application)->not->toBeNull()
        ->and($application->full_name)->toBe('Jane Doe')
        ->and($application->job_posting_id)->toBe($posting->id)
        ->and($application->source)->toBe(ApplicationSource::Indeed)
        ->and($application->current_address)->toBe('12 Rizal St, Oroquieta City')
        ->and($application->preferred_contact)->toBe(PreferredContactMethod::Email);

    Storage::disk('local')->assertExists($application->resume_path);
    Queue::assertPushed(ScreenJobApplication::class);
});

test('every recruiter is notified, and nobody else', function () {
    $posting = JobPosting::factory()->create();

    $recruiter = User::factory()->create(['is_admin' => true, 'module_access' => ['recruitment']]);
    $alsoRecruiter = User::factory()->create(['is_admin' => true, 'module_access' => ['hr', 'recruitment']]);
    // Module access is what gates /admin/applications, so an HR-only admin and
    // a staff account would both only get a 403 from the link.
    $hrOnly = User::factory()->create(['is_admin' => true, 'module_access' => ['hr']]);
    $staff = User::factory()->create(['is_admin' => false, 'module_access' => ['recruitment']]);

    $this->post(route('careers.apply', $posting), applicationPayload());

    Mail::assertQueued(NewJobApplicationMail::class, 2);

    foreach ([$recruiter, $alsoRecruiter] as $notified) {
        Mail::assertQueued(
            NewJobApplicationMail::class,
            fn (NewJobApplicationMail $mail) => $mail->hasTo($notified->email),
        );
    }

    foreach ([$hrOnly, $staff] as $excluded) {
        Mail::assertNotQueued(
            NewJobApplicationMail::class,
            fn (NewJobApplicationMail $mail) => $mail->hasTo($excluded->email),
        );
    }
});

test('recruiters are mailed separately so their addresses are not disclosed', function () {
    $posting = JobPosting::factory()->create();
    User::factory()->count(3)->create(['is_admin' => true, 'module_access' => ['recruitment']]);

    $this->post(route('careers.apply', $posting), applicationPayload());

    // Three separate messages, not one with three names in the To: header.
    Mail::assertQueued(NewJobApplicationMail::class, 3);
});

test('an application is still stored when there is no recruiter to notify', function () {
    $posting = JobPosting::factory()->create();

    $this->post(route('careers.apply', $posting), applicationPayload())->assertRedirect();

    expect(JobApplication::query()->count())->toBe(1);

    // Nobody holds the Recruitment module, so no recruiter copy goes out --
    // but the applicant is still acknowledged.
    Mail::assertNotQueued(NewJobApplicationMail::class);
    Mail::assertQueued(ApplicationReceivedMail::class);
});

test('a submission opens the application history, with the applicant as the actor', function () {
    $posting = JobPosting::factory()->create(['title' => 'Accounting Assistant']);

    $this->post(route('careers.apply', $posting), applicationPayload());

    $application = JobApplication::query()->first();
    $activity = $application->activities()
        ->where('action', ApplicationActivity::Submitted)
        ->sole();

    // No signed-in user: the applicant is a visitor, so the entry must name
    // them rather than leave the actor blank.
    expect($activity->action)->toBe(ApplicationActivity::Submitted)
        ->and($activity->user_id)->toBeNull()
        ->and($activity->actorName())->toBe('Applicant')
        ->and($activity->description())->toBe('Application submitted');
});

test('the acknowledgement is recorded alongside the submission it answers', function () {
    $posting = JobPosting::factory()->create(['title' => 'Accounting Assistant']);

    $this->post(route('careers.apply', $posting), applicationPayload());

    $application = JobApplication::query()->first();
    $activity = $application->activities()
        ->where('action', ApplicationActivity::AcknowledgementSent)
        ->sole();

    // Sent by the app, not by a person, and it is the entry a reviewer can
    // open to read exactly what the applicant was told.
    expect($activity->actorName())->toBe('System')
        ->and($activity->notifiedApplicant())->toBeTrue()
        ->and($activity->hasPreviewableEmail())->toBeTrue()
        ->and($activity->description())->toBe('Confirmation emailed to applicant');
});

test('the applicant is emailed an acknowledgement of their own submission', function () {
    $posting = JobPosting::factory()->create(['title' => 'Accounting Assistant']);

    $this->post(route('careers.apply', $posting), applicationPayload());

    Mail::assertQueued(
        ApplicationReceivedMail::class,
        fn (ApplicationReceivedMail $mail) => $mail->hasTo('jane@example.com')
            && $mail->hasSubject('We received your application — Accounting Assistant'),
    );
});

test('the acknowledgement is queued so a mail outage cannot fail a submission', function () {
    $posting = JobPosting::factory()->create();

    $this->post(route('careers.apply', $posting), applicationPayload());

    // Sent, not queued, would hold the applicant's request open for the length
    // of a Graph API round trip.
    Mail::assertNotSent(ApplicationReceivedMail::class);
    Mail::assertQueued(ApplicationReceivedMail::class, 1);
});

test('the acknowledgement carries the position, reference and reply-to', function () {
    $posting = JobPosting::factory()->create(['title' => 'Customer Support Specialist']);

    $this->post(route('careers.apply', $posting), applicationPayload());

    $application = JobApplication::query()->first();
    $html = (new ApplicationReceivedMail($application))->render();

    expect($html)
        ->toContain('Customer Support Specialist')
        ->toContain($application->reference())
        ->toContain('We received your application');
});

test('a submitted application returns to the wizard with a confirmation', function () {
    $posting = JobPosting::factory()->create();

    // The wizard answers in place with a dialog. Redirecting to the posting
    // would drop the applicant somewhere they have already been, with no
    // acknowledgement of what they just spent ten minutes on.
    $this->from(route('careers.apply.form', $posting))
        ->post(route('careers.apply', $posting), applicationPayload())
        ->assertRedirect(route('careers.apply.form', $posting))
        ->assertSessionHas('application_submitted', true);

    $this->from(route('careers.apply.form', $posting))
        ->followingRedirects()
        ->post(route('careers.apply', $posting), applicationPayload())
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('public/Careers/Apply')
            ->where('justSubmitted', true)
        );
});

test('the wizard shows no confirmation on an ordinary visit', function () {
    $posting = JobPosting::factory()->create();

    $this->get(route('careers.apply.form', $posting))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('justSubmitted', false));
});

test('a visitor can apply to a posting closing today', function () {
    $posting = JobPosting::factory()->create(['closes_at' => now()->toDateString()]);

    $this->post(route('careers.apply', $posting), applicationPayload())
        ->assertRedirect();

    expect(JobApplication::query()->first())->not->toBeNull();
});

test('the declarations are recorded with a signature and a timestamp', function () {
    $posting = JobPosting::factory()->create();

    $this->post(route('careers.apply', $posting), applicationPayload());

    $application = JobApplication::query()->first();

    expect($application->certified_information_true)->toBeTrue()
        ->and($application->authorized_background_check)->toBeTrue()
        ->and($application->certified_documents_authentic)->toBeTrue()
        ->and($application->consented_to_communications)->toBeTrue()
        ->and($application->consented_to_data_privacy)->toBeTrue()
        ->and($application->consented_to_drug_testing)->toBeTrue()
        ->and($application->signature_name)->toBe('Jane Doe')
        ->and($application->signed_at)->not->toBeNull();
});

test('an application cannot be submitted with a declaration left unaccepted', function (string $declaration) {
    $posting = JobPosting::factory()->create();

    $this->post(route('careers.apply', $posting), applicationPayload([$declaration => false]))
        ->assertSessionHasErrors($declaration);

    expect(JobApplication::query()->count())->toBe(0);
})->with([
    'certified_information_true',
    'authorized_background_check',
    'certified_documents_authentic',
    'consented_to_communications',
    'consented_to_data_privacy',
    'consented_to_drug_testing',
]);

test('an application requires an electronic signature', function () {
    $posting = JobPosting::factory()->create();

    $this->post(route('careers.apply', $posting), applicationPayload(['signature_name' => '']))
        ->assertSessionHasErrors('signature_name');

    expect(JobApplication::query()->count())->toBe(0);
});

test('supporting documents are stored against the application', function () {
    $posting = JobPosting::factory()->create();

    $this->post(route('careers.apply', $posting), applicationPayload([
        'documents' => [
            ['type' => ApplicationDocumentType::CoverLetter->value, 'file' => UploadedFile::fake()->create('cover.pdf', 50, 'application/pdf')],
            ['type' => ApplicationDocumentType::Certification->value, 'file' => UploadedFile::fake()->image('prc.jpg')],
        ],
    ]))->assertRedirect();

    $documents = JobApplication::query()->first()->documents;

    expect($documents)->toHaveCount(2)
        ->and($documents->pluck('type')->all())->toBe([
            ApplicationDocumentType::CoverLetter,
            ApplicationDocumentType::Certification,
        ])
        ->and($documents->firstWhere('type', ApplicationDocumentType::CoverLetter)->original_name)->toBe('cover.pdf');

    $documents->each(fn ($document) => Storage::disk('local')->assertExists($document->path));
});

test('an executable disguised as a supporting document is rejected', function () {
    $posting = JobPosting::factory()->create();

    $this->post(route('careers.apply', $posting), applicationPayload([
        'documents' => [
            ['type' => ApplicationDocumentType::Other->value, 'file' => UploadedFile::fake()->create('payload.exe', 10)],
        ],
    ]))->assertSessionHasErrors('documents.0.file');

    expect(JobApplication::query()->count())->toBe(0);
});

test('references are stored in the order they were listed', function () {
    $posting = JobPosting::factory()->create();

    $this->post(route('careers.apply', $posting), applicationPayload());

    $references = JobApplication::query()->first()->references;

    expect($references)->toHaveCount(2)
        ->and($references->pluck('name')->all())->toBe(['Ana Cruz', 'Ben Reyes'])
        ->and($references->pluck('position')->all())->toBe([0, 1]);
});

test('a reference must be reachable by email or phone', function () {
    $posting = JobPosting::factory()->create();

    // HR has to be able to contact them; a name and a job title is not a
    // reference, it is a claim.
    $this->post(route('careers.apply', $posting), applicationPayload([
        'references' => [
            ['name' => 'Ana Cruz', 'relationship' => 'Former Supervisor'],
            ['name' => 'Ben Reyes', 'relationship' => 'Colleague'],
        ],
    ]))->assertSessionHasErrors(['references.0.email', 'references.0.phone']);

    expect(JobApplication::query()->count())->toBe(0);
});

test('one contact channel is enough for a reference', function (string $field, string $value) {
    $posting = JobPosting::factory()->create();

    $this->post(route('careers.apply', $posting), applicationPayload([
        'references' => [
            ['name' => 'Ana Cruz', 'relationship' => 'Former Supervisor', $field => $value],
            ['name' => 'Ben Reyes', 'relationship' => 'Colleague', $field => $value],
        ],
    ]))->assertRedirect()->assertSessionHasNoErrors();

    expect(JobApplication::query()->first()->references)->toHaveCount(2);
})->with([
    'email only' => ['email', 'ana@acme.test'],
    'phone only' => ['phone', '0917 000 0001'],
]);

test('at least two references are required', function () {
    $posting = JobPosting::factory()->create();

    $this->post(route('careers.apply', $posting), applicationPayload([
        'references' => [
            ['name' => 'Ana Cruz', 'relationship' => 'Former Supervisor'],
        ],
    ]))->assertSessionHasErrors('references');

    expect(JobApplication::query()->count())->toBe(0);
});

test('a source of Other must say what it was', function () {
    $posting = JobPosting::factory()->create();

    $this->post(route('careers.apply', $posting), applicationPayload([
        'source' => ApplicationSource::Other->value,
    ]))->assertSessionHasErrors('source_detail');

    $this->post(route('careers.apply', $posting), applicationPayload([
        'source' => ApplicationSource::Other->value,
        'source_detail' => 'Job fair at MSU',
    ]))->assertRedirect();

    expect(JobApplication::query()->first()->source_detail)->toBe('Job fair at MSU');
});

test('application requires a pdf resume and core fields', function () {
    $posting = JobPosting::factory()->create();

    $this->post(route('careers.apply', $posting), applicationPayload([
        'full_name' => '',
        'email' => 'not-an-email',
        'current_address' => '',
        'resume' => UploadedFile::fake()->create('resume.txt', 10, 'text/plain'),
    ]))->assertSessionHasErrors(['full_name', 'email', 'current_address', 'resume']);

    expect(JobApplication::query()->count())->toBe(0);
});

test('an oversize file is refused in megabytes, the unit the applicant counts in', function () {
    $posting = JobPosting::factory()->create();
    $overLimit = StoreJobApplicationRequest::MAX_FILE_KILOBYTES + 1;

    $this->post(route('careers.apply', $posting), applicationPayload([
        'resume' => UploadedFile::fake()->create('resume.pdf', $overLimit, 'application/pdf'),
        'documents' => [
            ['type' => ApplicationDocumentType::Certification->value, 'file' => UploadedFile::fake()->create('prc.jpg', $overLimit, 'image/jpeg')],
        ],
    ]))->assertSessionHasErrors([
        // Not "must not be greater than 5120 kilobytes", which is the file
        // manager's number in nobody's unit.
        'resume' => 'Your resume must be '.StoreJobApplicationRequest::maxFileMegabytes().' MB or smaller.',
        'documents.0.file' => 'Each supporting document must be '.StoreJobApplicationRequest::maxFileMegabytes().' MB or smaller.',
    ]);

    expect(JobApplication::query()->count())->toBe(0);
});

test('more supporting documents than the form allows are refused', function () {
    $posting = JobPosting::factory()->create();

    $documents = array_fill(0, StoreJobApplicationRequest::MAX_DOCUMENTS + 1, [
        'type' => ApplicationDocumentType::Other->value,
        'file' => UploadedFile::fake()->create('extra.pdf', 20, 'application/pdf'),
    ]);

    $this->post(route('careers.apply', $posting), applicationPayload(['documents' => $documents]))
        ->assertSessionHasErrors([
            'documents' => 'You may attach up to '.StoreJobApplicationRequest::MAX_DOCUMENTS.' supporting documents.',
        ]);

    expect(JobApplication::query()->count())->toBe(0);
});

test('the form is told the limits it has to enforce', function () {
    $posting = JobPosting::factory()->create();

    // The form states these to the applicant and refuses an oversize file as
    // it is chosen. Sending them rather than hard-coding them in the page is
    // what keeps that check in step with the rules that will judge it.
    $this->get(route('careers.apply.form', $posting))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('limits.max_file_megabytes', StoreJobApplicationRequest::maxFileMegabytes())
            ->where('limits.max_documents', StoreJobApplicationRequest::MAX_DOCUMENTS)
            ->etc(),
        );
});

test('cannot apply to a draft posting', function () {
    $posting = JobPosting::factory()->draft()->create();

    $this->post(route('careers.apply', $posting), applicationPayload())
        ->assertNotFound();
});

test('a draft posting 404s before it reports validation errors', function () {
    $posting = JobPosting::factory()->draft()->create();

    // A closed posting must give nothing away, not a field-by-field guide to
    // submitting a valid application against it.
    $this->post(route('careers.apply', $posting), ['full_name' => ''])
        ->assertNotFound();
});

test('the apply wizard is not reachable for a draft posting', function () {
    $posting = JobPosting::factory()->draft()->create();

    $this->get(route('careers.apply.form', $posting))->assertNotFound();
});

test('the apply wizard renders for an open posting', function () {
    $posting = JobPosting::factory()->create();

    $this->get(route('careers.apply.form', $posting))->assertOk();
});

test('a filled honeypot is rejected as spam', function () {
    $posting = JobPosting::factory()->create();

    $this->post(route('careers.apply', $posting), applicationPayload([
        'website' => 'http://spam.example',
    ]))->assertSessionHasErrors('website');

    expect(JobApplication::query()->count())->toBe(0);
});

test('applications are throttled', function () {
    $posting = JobPosting::factory()->create();

    for ($i = 0; $i < 3; $i++) {
        $this->post(route('careers.apply', $posting), applicationPayload())->assertRedirect();
    }

    $this->post(route('careers.apply', $posting), applicationPayload())->assertStatus(429);
});

test('deleting an application removes its uploaded documents from disk', function () {
    $posting = JobPosting::factory()->create();

    $this->post(route('careers.apply', $posting), applicationPayload([
        'documents' => [
            ['type' => ApplicationDocumentType::Portfolio->value, 'file' => UploadedFile::fake()->create('folio.pdf', 40, 'application/pdf')],
        ],
    ]));

    $application = JobApplication::query()->first();
    $paths = [$application->resume_path, ...$application->documents->pluck('path')];

    $application->delete();

    foreach ($paths as $path) {
        Storage::disk('local')->assertMissing($path);
    }
});
