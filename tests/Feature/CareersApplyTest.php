<?php

use App\Jobs\ScreenJobApplication;
use App\Mail\NewJobApplicationMail;
use App\Models\JobApplication;
use App\Models\JobPosting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    Mail::fake();
    Queue::fake();
});

test('a visitor can apply to an open posting', function () {
    $posting = JobPosting::factory()->create();

    $response = $this->post(route('careers.apply', $posting), [
        'full_name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'phone' => '09171234567',
        'linkedin_url' => 'https://linkedin.com/in/jane',
        'portfolio_url' => null,
        'expected_salary' => '45,000',
        'available_from' => now()->addWeek()->toDateString(),
        'resume' => UploadedFile::fake()->create('resume.pdf', 200, 'application/pdf'),
    ]);

    $response->assertRedirect();

    $application = JobApplication::query()->first();
    expect($application)->not->toBeNull()
        ->and($application->full_name)->toBe('Jane Doe')
        ->and($application->job_posting_id)->toBe($posting->id);

    Storage::disk('local')->assertExists($application->resume_path);
    Mail::assertSent(NewJobApplicationMail::class);
    Queue::assertPushed(ScreenJobApplication::class);
});

test('a visitor can apply to a posting closing today', function () {
    $posting = JobPosting::factory()->create(['closes_at' => now()->toDateString()]);

    $response = $this->post(route('careers.apply', $posting), [
        'full_name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'phone' => '09171234567',
        'linkedin_url' => 'https://linkedin.com/in/jane',
        'portfolio_url' => null,
        'expected_salary' => '45,000',
        'available_from' => now()->addWeek()->toDateString(),
        'resume' => UploadedFile::fake()->create('resume.pdf', 200, 'application/pdf'),
    ]);

    $response->assertRedirect();

    $application = JobApplication::query()->first();
    expect($application)->not->toBeNull()
        ->and($application->full_name)->toBe('Jane Doe')
        ->and($application->job_posting_id)->toBe($posting->id);

    Storage::disk('local')->assertExists($application->resume_path);
    Mail::assertSent(NewJobApplicationMail::class);
});

test('application requires a pdf resume and core fields', function () {
    $posting = JobPosting::factory()->create();

    $this->post(route('careers.apply', $posting), [
        'full_name' => '',
        'email' => 'not-an-email',
        'resume' => UploadedFile::fake()->create('resume.txt', 10, 'text/plain'),
    ])->assertSessionHasErrors(['full_name', 'email', 'phone', 'resume']);

    expect(JobApplication::query()->count())->toBe(0);
});

test('cannot apply to a draft posting', function () {
    $posting = JobPosting::factory()->draft()->create();

    $this->post(route('careers.apply', $posting), [
        'full_name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'phone' => '09171234567',
        'resume' => UploadedFile::fake()->create('resume.pdf', 100, 'application/pdf'),
    ])->assertNotFound();
});

test('a filled honeypot is rejected as spam', function () {
    $posting = JobPosting::factory()->create();

    $this->post(route('careers.apply', $posting), [
        'full_name' => 'Spam Bot',
        'email' => 'bot@example.com',
        'phone' => '000',
        'website' => 'http://spam.example',
        'resume' => UploadedFile::fake()->create('resume.pdf', 100, 'application/pdf'),
    ])->assertSessionHasErrors('website');

    expect(JobApplication::query()->count())->toBe(0);
});

test('applications are throttled', function () {
    $posting = JobPosting::factory()->create();

    $payload = fn () => [
        'full_name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'phone' => '09171234567',
        'resume' => UploadedFile::fake()->create('resume.pdf', 100, 'application/pdf'),
    ];

    for ($i = 0; $i < 3; $i++) {
        $this->post(route('careers.apply', $posting), $payload())->assertRedirect();
    }

    $this->post(route('careers.apply', $posting), $payload())->assertStatus(429);
});
