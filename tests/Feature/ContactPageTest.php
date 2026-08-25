<?php

use App\Enums\ConsultationIndustry;
use App\Enums\ConsultationRequestType;
use App\Mail\ConsultationReceivedMail;
use App\Mail\NewConsultationMail;
use App\Mail\RoleScorecardMail;
use App\Models\Consultation;
use App\Models\User;
use App\Support\RoleScorecard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/**
 * The form's choices and the rules that validate them come from the same
 * enums, so a visitor can never pick an option the server then rejects.
 */
test('the contact page offers exactly the industries and timelines it accepts', function () {
    $this
        ->get(route('contact'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/Contact')
            ->has('industries', count(ConsultationIndustry::cases()))
            ->where('industries.0.label', 'Construction')
            ->where('industries.1.label', 'Property Management')
            ->where('industries.2.label', 'Home Services')
            ->has('timelines', 5)
            ->where('timelines.0.label', 'As soon as possible')
            ->has('contactMethods', 3)
            ->where('scorecardUrl', RoleScorecard::url())
        );
});

test('the readiness assessment and savings calculator have pages of their own', function (string $routeName, string $component) {
    $this
        ->get(route($routeName))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    'readiness' => ['readiness-assessment', 'public/ReadinessAssessment'],
    'savings' => ['savings-calculator', 'public/SavingsCalculator'],
]);

test('a scorecard request is stored as a lead and the client is emailed', function () {
    Mail::fake();

    $this
        ->from(route('contact'))
        ->post(route('role-scorecard.store'), [
            'first_name' => 'Dana',
            'last_name' => 'Reyes',
            'email' => 'dana@acme.com',
            'company' => 'Acme Roofing',
            'position_wanted' => 'Estimator',
            'industry' => 'construction',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('contact'));

    $lead = Consultation::sole();

    expect($lead->request_type)->toBe(ConsultationRequestType::RoleScorecard)
        ->and($lead->name)->toBe('Dana Reyes')
        ->and($lead->industry)->toBe(ConsultationIndustry::Construction)
        ->and($lead->position_wanted)->toBe('Estimator');

    Mail::assertSent(NewConsultationMail::class);
    Mail::assertQueued(
        RoleScorecardMail::class,
        fn (RoleScorecardMail $mail) => $mail->hasTo('dana@acme.com'),
    );
});

/**
 * No scorecard PDF has been published yet. Rather than mail a link that 404s,
 * the email says a copy is coming from the team -- the lead is still recorded
 * either way.
 */
test('the scorecard email promises a copy while no file has been published', function () {
    $lead = Consultation::factory()->create([
        'name' => 'Dana Reyes',
        'request_type' => ConsultationRequestType::RoleScorecard,
    ]);

    $html = (new RoleScorecardMail($lead))->render();

    expect(RoleScorecard::exists())->toBeFalse()
        ->and($html)->toContain('sending your copy across shortly')
        ->and($html)->not->toContain('Download the Role Scorecard');
});

/**
 * Every field on this form is required. A scorecard sent without knowing the
 * role or the industry cannot be tailored to either, which is most of what
 * makes it worth sending.
 */
test('a scorecard request has to answer every question on the form', function () {
    $this
        ->from(route('contact'))
        ->post(route('role-scorecard.store'), ['email' => 'not-an-email'])
        ->assertSessionHasErrors([
            'first_name',
            'last_name',
            'email',
            'company',
            'position_wanted',
            'industry',
        ]);

    expect(Consultation::count())->toBe(0);
});

test('a sample profiles request keeps every detail recruitment needs', function () {
    Mail::fake();
    Storage::fake('local');

    $this
        ->from(route('contact'))
        ->post(route('sample-profiles.store'), [
            'first_name' => 'Marcus',
            'last_name' => 'Hale',
            'email' => 'marcus@haleplumbing.com',
            'phone' => '+1 (555) 987-6543',
            'company' => 'Hale Plumbing',
            'company_website' => 'haleplumbing.com',
            'industry' => 'home_services',
            'position_wanted' => 'Dispatcher',
            'headcount_wanted' => 2,
            'years_experience' => 3,
            'required_skills' => 'Crew dispatching, work order management, inbound calls.',
            'required_systems' => 'ServiceTitan, Google Workspace',
            'preferred_schedule' => '7am–4pm CST, Monday to Friday',
            'target_start_date' => '2026-10-01',
            'budget_note' => '$11–$13 per hour',
            'message' => 'Two dispatchers to cover a growing service board.',
            'attachment' => UploadedFile::fake()->create('dispatcher-jd.pdf', 120, 'application/pdf'),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('contact'));

    $lead = Consultation::sole();

    expect($lead->request_type)->toBe(ConsultationRequestType::SampleProfiles)
        ->and($lead->name)->toBe('Marcus Hale')
        ->and($lead->headcount_wanted)->toBe(2)
        ->and($lead->years_experience)->toBe(3)
        ->and($lead->required_skills)->toContain('Crew dispatching')
        ->and($lead->required_systems)->toBe('ServiceTitan, Google Workspace')
        ->and($lead->preferred_schedule)->toBe('7am–4pm CST, Monday to Friday')
        ->and($lead->target_start_date?->toDateString())->toBe('2026-10-01')
        ->and($lead->budget_note)->toBe('$11–$13 per hour')
        ->and($lead->attachment_name)->toBe('dispatcher-jd.pdf');

    // A client's job description is a client document, so it goes to the
    // private disk beside an applicant's resume -- never to public storage.
    Storage::disk('local')->assertExists($lead->attachment_path);
});

/**
 * The profiles are assembled by a person. An instant "here they are" reply
 * would promise something nobody has done yet, so only the team is emailed.
 */
test('a sample profiles request notifies the team and does not auto-reply', function () {
    Mail::fake();

    $this->post(route('sample-profiles.store'), [
        'first_name' => 'Marcus',
        'last_name' => 'Hale',
        'email' => 'marcus@haleplumbing.com',
        'company' => 'Hale Plumbing',
        'industry' => 'home_services',
        'position_wanted' => 'Dispatcher',
        'required_skills' => 'Crew dispatching.',
    ])->assertSessionHasNoErrors();

    Mail::assertSent(NewConsultationMail::class);
    Mail::assertNotQueued(ConsultationReceivedMail::class);
    Mail::assertNotQueued(RoleScorecardMail::class);
});

test('a sample profiles request cannot skip the role or the skills', function () {
    $this
        ->from(route('contact'))
        ->post(route('sample-profiles.store'), [
            'first_name' => 'Marcus',
            'last_name' => 'Hale',
            'email' => 'marcus@haleplumbing.com',
            'company' => 'Hale Plumbing',
        ])
        ->assertSessionHasErrors(['industry', 'position_wanted', 'required_skills']);

    expect(Consultation::count())->toBe(0);
});

test('an uploaded job description has to be a document', function () {
    Storage::fake('local');

    $this
        ->from(route('contact'))
        ->post(route('sample-profiles.store'), [
            'first_name' => 'Marcus',
            'last_name' => 'Hale',
            'email' => 'marcus@haleplumbing.com',
            'company' => 'Hale Plumbing',
            'industry' => 'home_services',
            'position_wanted' => 'Dispatcher',
            'required_skills' => 'Crew dispatching.',
            'attachment' => UploadedFile::fake()->image('screenshot.png'),
        ])
        ->assertSessionHasErrors('attachment');
});

/**
 * Three offers, one pipeline. Three separate queues would only guarantee that
 * two of them go unworked.
 */
test('every offer on the contact page lands in the same admin queue', function () {
    Mail::fake();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->post(route('contact.store'), consultationPayload());

    $this->post(route('role-scorecard.store'), [
        'first_name' => 'Dana',
        'last_name' => 'Reyes',
        'email' => 'dana@acme.com',
        'company' => 'Acme Roofing',
        'position_wanted' => 'Estimator',
        'industry' => 'construction',
    ]);

    $this->post(route('sample-profiles.store'), [
        'first_name' => 'Marcus',
        'last_name' => 'Hale',
        'email' => 'marcus@haleplumbing.com',
        'company' => 'Hale Plumbing',
        'industry' => 'home_services',
        'position_wanted' => 'Dispatcher',
        'required_skills' => 'Crew dispatching.',
    ]);

    expect(Consultation::query()->pluck('request_type')->all())->toBe([
        ConsultationRequestType::Consultation,
        ConsultationRequestType::RoleScorecard,
        ConsultationRequestType::SampleProfiles,
    ]);

    $this
        ->actingAs($admin)
        ->get(route('admin.consultations.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/consultations/Index')
            // One queue, and each row says which offer brought the lead in.
            ->has('requests', 3)
            ->has('requests.0.request_type_label')
        );
});

test('the scorecard and profiles forms are throttled like the consultation form', function () {
    Mail::fake();

    $payload = [
        'first_name' => 'Dana',
        'last_name' => 'Reyes',
        'email' => 'dana@acme.com',
        'company' => 'Acme Roofing',
        'position_wanted' => 'Estimator',
        'industry' => 'construction',
    ];

    for ($attempt = 1; $attempt <= 3; $attempt++) {
        $this
            ->withServerVariables(['REMOTE_ADDR' => '10.20.30.40'])
            ->from(route('contact'))
            ->post(route('role-scorecard.store'), $payload)
            ->assertRedirect(route('contact'));
    }

    $this
        ->withServerVariables(['REMOTE_ADDR' => '10.20.30.40'])
        ->from(route('contact'))
        ->post(route('role-scorecard.store'), $payload)
        ->assertStatus(429);

    expect(Consultation::count())->toBe(3);
});
