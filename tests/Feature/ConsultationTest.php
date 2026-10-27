<?php

use App\Enums\ConsultationEvent;
use App\Enums\ConsultationIndustry;
use App\Enums\ConsultationRequestType;
use App\Enums\ConsultationStatus;
use App\Enums\EngagementType;
use App\Enums\HiringTimeline;
use App\Enums\PreferredContactMethod;
use App\Mail\ConsultationReceivedMail;
use App\Mail\NewConsultationMail;
use App\Mail\NewJobApplicationMail;
use App\Models\Consultation;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('visitors can submit a consultation request', function () {
    Mail::fake();

    $response = $this
        ->from(route('contact'))
        ->post(route('contact.store'), consultationPayload([
            'phone' => '+1 (555) 123-4567',
            'hiring_timeline' => 'within_30_days',
            'preferred_contact_method' => 'email',
            'heard_about_us' => 'Google',
        ]));

    $response
        ->assertSessionHasNoErrors()
        ->assertSessionHas('inertia.flash_data.toast.message')
        ->assertRedirect(route('contact'));

    $consultation = Consultation::first();

    expect($consultation)
        ->not->toBeNull()
        // Both halves are stored, and the display name every screen and email
        // reads is composed from them once, on the way in.
        ->first_name->toBe('Jane')
        ->last_name->toBe('Doe')
        ->name->toBe('Jane Doe')
        ->email->toBe('jane@example.com')
        ->company->toBe('Acme Property Group')
        ->position_wanted->toBe('Customer support specialist')
        ->message->toBe('We need help scaling a support team.')
        ->status->toBe(ConsultationStatus::New);

    expect($consultation->industry)->toBe(ConsultationIndustry::PropertyManagement)
        ->and($consultation->hiring_timeline)->toBe(HiringTimeline::Within30Days)
        ->and($consultation->preferred_contact_method)->toBe(PreferredContactMethod::Email)
        ->and($consultation->heard_about_us)->toBe('Google')
        ->and($consultation->request_type)->toBe(ConsultationRequestType::Consultation);

    Mail::assertSent(NewConsultationMail::class, function (NewConsultationMail $mail) use ($consultation) {
        return $mail->hasTo('john@corepathbpo.com')
            && $mail->hasReplyTo('jane@example.com')
            && $mail->consultation->is($consultation);
    });
});

test('the client is emailed a receipt for their own request', function () {
    Mail::fake();

    $this
        ->from(route('contact'))
        ->post(route('contact.store'), consultationPayload());

    // Queued, so a slow mail API never holds up the client's submission and a
    // mail outage cannot fail a request that has already been stored.
    Mail::assertQueued(
        ConsultationReceivedMail::class,
        fn (ConsultationReceivedMail $mail) => $mail->hasTo('jane@example.com')
            && $mail->hasReplyTo('john@corepathbpo.com'),
    );
});

test('the receipt shows the client what they sent and who to reply to', function () {
    config()->set('app.name', 'Laravel');

    $consultation = Consultation::factory()->create([
        'name' => 'Jane Doe',
        'company' => 'Acme Property Group',
        'message' => 'We need help scaling a support team.',
    ]);

    $html = (new ConsultationReceivedMail($consultation))->render();

    expect($html)
        ->toContain('We received your request')
        ->toContain('Jane')
        ->toContain('We need help scaling a support team.')
        ->toContain('Acme Property Group')
        ->toContain('CorePathBPO.com')
        ->not->toContain('Laravel');
});

test('the receipt is sent from the unmonitored address and promises contact', function () {
    config()->set('mail.from.address', 'no-reply@corepathbpo.com');

    $consultation = Consultation::factory()->create(['name' => 'Jane Doe']);
    $mail = new ConsultationReceivedMail($consultation);
    $html = $mail->render();

    // Sent from no-reply, so the body must not tell the client to reply to it.
    // A reply-to on the real mailbox still works, but most people read the
    // From address and give up -- so the address to write to is spelled out.
    expect($mail->hasReplyTo(config('mail.contacts.general')))->toBeTrue()
        ->and($html)->toContain('someone will reach out to you within one business day')
        ->and($html)->toContain('not monitored')
        ->and($html)->toContain(config('mail.contacts.general'))
        ->and($html)->not->toContain('reply to this email');
});

test('a submitted request opens its own history', function () {
    Mail::fake();

    $this->post(route('contact.store'), consultationPayload());

    $activity = Consultation::first()->activities()
        ->where('action', ConsultationEvent::Submitted)
        ->sole();

    // The client has no user row, so the entry names them rather than
    // attributing their own submission to whoever opens it first.
    expect($activity->action)->toBe(ConsultationEvent::Submitted)
        ->and($activity->user_id)->toBeNull()
        ->and($activity->actorName())->toBe('Client');
});

test('consultation request validation errors are returned', function () {
    Mail::fake();

    $response = $this
        ->from(route('contact'))
        ->post(route('contact.store'), [
            'first_name' => '',
            'email' => 'not-an-email',
        ]);

    $response
        ->assertSessionHasErrors([
            'first_name',
            'last_name',
            'email',
            'company',
            'industry',
            'position_wanted',
        ])
        ->assertRedirect(route('contact'));

    expect(Consultation::count())->toBe(0);
    Mail::assertNothingSent();
});

test('consultation requests go to the configured inbox in every environment', function () {
    Mail::fake();
    // Local used to be diverted to a hardcoded test inbox. It is not any more,
    // and this pins that down: the environment does not get to redirect a
    // client's enquiry somewhere nobody is reading it.
    Config::set('app.env', 'local');

    $this
        ->from(route('contact'))
        ->post(route('contact.store'), consultationPayload())
        ->assertRedirect(route('contact'));

    Mail::assertSent(
        NewConsultationMail::class,
        fn (NewConsultationMail $mail) => $mail->hasTo(config('mail.contacts.general'))
            && ! $mail->hasTo('it@texasrenters.com'),
    );
});

test('consultation request email uses corepath branding', function () {
    // Deliberately wrong: the brand in an email must not depend on APP_NAME.
    // That is per-environment, and a deployment that leaves it at the default
    // -- as .env.example does -- would email customers as "Laravel". Setting it
    // here means the assertion holds regardless of the local .env.
    config()->set('app.name', 'Laravel');

    $consultation = Consultation::factory()->create([
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'company' => 'Acme Property Group',
        'position_wanted' => 'Customer support specialist',
        'message' => 'We need help scaling a support team.',
    ]);

    $html = (new NewConsultationMail($consultation))->render();

    expect($html)
        ->toContain('CorePathBPO.com')
        ->toContain('CorePathBPO.com Corp')
        ->toContain('New consultation request')
        ->toContain('Customer support specialist')
        ->not->toContain('Laravel');
});

test('the job application email carries the same branding', function () {
    config()->set('app.name', 'Laravel');

    $application = JobApplication::factory()->create(['full_name' => 'Maria Santos']);

    $html = (new NewJobApplicationMail($application))->render();

    expect($html)
        ->toContain('CorePathBPO.com')
        ->toContain('CorePathBPO.com Corp')
        ->toContain('Maria Santos')
        ->not->toContain('Laravel');
});

test('consultation request submissions are throttled', function () {
    Mail::fake();

    $payload = consultationPayload();

    for ($attempt = 1; $attempt <= 3; $attempt++) {
        $this
            ->withServerVariables(['REMOTE_ADDR' => '10.10.10.10'])
            ->from(route('contact'))
            ->post(route('contact.store'), $payload)
            ->assertRedirect(route('contact'));
    }

    $this
        ->withServerVariables(['REMOTE_ADDR' => '10.10.10.10'])
        ->from(route('contact'))
        ->post(route('contact.store'), $payload)
        ->assertStatus(429);

    expect(Consultation::count())->toBe(3);
    Mail::assertSent(NewConsultationMail::class, 3);
});

test('admins can see contact requests', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    Consultation::factory()->create([
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'company' => 'Acme Property Group',
        'position_wanted' => 'Customer support specialist',
        'message' => 'We need help scaling a support team.',
    ]);

    $this
        ->actingAs($admin)
        ->get(route('admin.consultations.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/consultations/Index')
            ->has('requests', 1)
            ->where('requests.0.name', 'Jane Doe')
            ->where('requests.0.email', 'jane@example.com')
            ->where('requests.0.position_wanted', 'Customer support specialist')
        );
});

test('admins can delete contact requests', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $consultation = Consultation::factory()->create();

    $this
        ->actingAs($admin)
        ->from(route('admin.consultations.index'))
        ->delete(route('admin.consultations.destroy', $consultation))
        ->assertRedirect(route('admin.consultations.index'));

    expect($consultation->fresh())->toBeNull();
});

test('the preferred staffing arrangement is kept with the request', function (string $arrangement, EngagementType $expected) {
    Mail::fake();

    $this->post(route('contact.store'), consultationPayload(['engagement_type' => $arrangement]))
        ->assertSessionHasNoErrors();

    expect(Consultation::sole()->engagement_type)->toBe($expected);
})->with([
    'full-time' => ['full_time', EngagementType::FullTime],
    'part-time' => ['part_time', EngagementType::PartTime],
    'not sure yet' => ['not_sure', EngagementType::NotSure],
]);

test('an arrangement that is not offered is refused', function () {
    $this->post(route('contact.store'), consultationPayload(['engagement_type' => 'weekends_only']))
        ->assertSessionHasErrors('engagement_type');
});
