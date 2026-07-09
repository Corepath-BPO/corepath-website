<?php

use App\Enums\ApplicationStatus;
use App\Models\JobApplication;
use App\Models\JobApplicationNote;
use App\Models\JobPosting;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('open scope returns only published, non-closed postings', function () {
    $open = JobPosting::factory()->create();
    JobPosting::factory()->draft()->create();
    JobPosting::factory()->closed()->create();

    $results = JobPosting::query()->open()->get();

    expect($results)->toHaveCount(1)
        ->and($results->first()->id)->toBe($open->id);
});

test('a posting has applications and each application has notes', function () {
    $application = JobApplication::factory()->create();
    JobApplicationNote::factory()->create(['job_application_id' => $application->id]);

    expect($application->jobPosting)->toBeInstanceOf(JobPosting::class)
        ->and($application->notes)->toHaveCount(1)
        ->and($application->status)->toBe(ApplicationStatus::New);
});

test('slug is the route key', function () {
    $posting = JobPosting::factory()->create(['slug' => 'senior-agent']);

    expect($posting->getRouteKey())->toBe('senior-agent');
});
