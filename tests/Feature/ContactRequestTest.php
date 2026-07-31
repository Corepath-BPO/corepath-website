<?php

use App\Mail\NewContactRequestMail;
use App\Mail\NewJobApplicationMail;
use App\Models\ContactRequest;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('visitors can submit a contact request', function () {
    Mail::fake();

    $response = $this
        ->from(route('contact'))
        ->post(route('contact.store'), [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '+1 (555) 123-4567',
            'company' => 'Acme Property Group',
            'position_wanted' => 'Customer support specialist',
            'message' => 'We need help scaling a support team.',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertSessionHas('inertia.flash_data.toast.message')
        ->assertRedirect(route('contact'));

    $contactRequest = ContactRequest::first();

    expect($contactRequest)
        ->not->toBeNull()
        ->name->toBe('Jane Doe')
        ->email->toBe('jane@example.com')
        ->position_wanted->toBe('Customer support specialist')
        ->message->toBe('We need help scaling a support team.')
        ->status->toBe('new');

    Mail::assertSent(NewContactRequestMail::class, function (NewContactRequestMail $mail) use ($contactRequest) {
        return $mail->hasTo('john@corepathbpo.com')
            && $mail->hasReplyTo('jane@example.com')
            && $mail->contactRequest->is($contactRequest);
    });
});

test('contact request validation errors are returned', function () {
    Mail::fake();

    $response = $this
        ->from(route('contact'))
        ->post(route('contact.store'), [
            'name' => '',
            'email' => 'not-an-email',
            'message' => '',
        ]);

    $response
        ->assertSessionHasErrors(['name', 'email', 'message'])
        ->assertRedirect(route('contact'));

    expect(ContactRequest::count())->toBe(0);
    Mail::assertNothingSent();
});

test('local contact requests are emailed to the test inbox', function () {
    Mail::fake();
    Config::set('app.env', 'local');

    $this
        ->from(route('contact'))
        ->post(route('contact.store'), [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'message' => 'We need help scaling a support team.',
        ])
        ->assertRedirect(route('contact'));

    Mail::assertSent(NewContactRequestMail::class, 'it@texasrenters.com');
});

test('contact request email uses corepath branding', function () {
    // Deliberately wrong: the brand in an email must not depend on APP_NAME.
    // That is per-environment, and a deployment that leaves it at the default
    // -- as .env.example does -- would email customers as "Laravel". Setting it
    // here means the assertion holds regardless of the local .env.
    config()->set('app.name', 'Laravel');

    $contactRequest = ContactRequest::factory()->create([
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'company' => 'Acme Property Group',
        'position_wanted' => 'Customer support specialist',
        'message' => 'We need help scaling a support team.',
    ]);

    $html = (new NewContactRequestMail($contactRequest))->render();

    expect($html)
        ->toContain('https://corepathbpo.com/logo-transparent.png')
        ->toContain('CorePathBPO.com Corp')
        ->toContain('New website request')
        ->toContain('Customer support specialist')
        ->not->toContain('Laravel');
});

test('the job application email carries the same branding', function () {
    config()->set('app.name', 'Laravel');

    $application = JobApplication::factory()->create(['full_name' => 'Maria Santos']);

    $html = (new NewJobApplicationMail($application))->render();

    expect($html)
        ->toContain('https://corepathbpo.com/logo-transparent.png')
        ->toContain('CorePathBPO.com Corp')
        ->toContain('Maria Santos')
        ->not->toContain('Laravel');
});

test('contact request submissions are throttled', function () {
    Mail::fake();

    $payload = [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'message' => 'We need help scaling a support team.',
    ];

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

    expect(ContactRequest::count())->toBe(3);
    Mail::assertSent(NewContactRequestMail::class, 3);
});

test('admins can see contact requests', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    ContactRequest::factory()->create([
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'company' => 'Acme Property Group',
        'position_wanted' => 'Customer support specialist',
        'message' => 'We need help scaling a support team.',
    ]);

    $this
        ->actingAs($admin)
        ->get(route('admin.contact-requests.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/contact-requests/Index')
            ->has('requests', 1)
            ->where('requests.0.name', 'Jane Doe')
            ->where('requests.0.email', 'jane@example.com')
            ->where('requests.0.position_wanted', 'Customer support specialist')
        );
});

test('admins can delete contact requests', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $contactRequest = ContactRequest::factory()->create();

    $this
        ->actingAs($admin)
        ->from(route('admin.contact-requests.index'))
        ->delete(route('admin.contact-requests.destroy', $contactRequest))
        ->assertRedirect(route('admin.contact-requests.index'));

    expect($contactRequest->fresh())->toBeNull();
});
