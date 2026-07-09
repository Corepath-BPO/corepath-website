<?php

use App\Jobs\ScreenJobApplication;
use App\Models\JobApplication;
use App\Services\ResumeScreening\ResumeScreener;
use App\Services\ResumeScreening\ScreeningResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
});

test('a successful screening stores the fit score and summary', function () {
    $application = JobApplication::factory()->create([
        'resume_path' => 'resumes/resume.pdf',
        'fit_score' => null,
        'fit_summary' => null,
        'screening_status' => 'pending',
    ]);

    Storage::disk('local')->put(
        $application->resume_path,
        UploadedFile::fake()->create('resume.pdf', 10, 'application/pdf')->get(),
    );

    $fake = new class implements ResumeScreener
    {
        public function screen(string $pdfAbsolutePath, string $jobTitle, string $jobDescription): ScreeningResult
        {
            return new ScreeningResult(87, 'Strong fit for the role.');
        }
    };

    (new ScreenJobApplication($application))->handle($fake);

    $application->refresh();

    expect($application->fit_score)->toBe(87)
        ->and($application->fit_summary)->toBe('Strong fit for the role.')
        ->and($application->screening_status)->toBe('completed');
});

test('a failed screening marks the application as failed', function () {
    $application = JobApplication::factory()->create([
        'resume_path' => 'resumes/resume.pdf',
        'fit_score' => null,
        'fit_summary' => null,
        'screening_status' => 'pending',
    ]);

    Storage::disk('local')->put(
        $application->resume_path,
        UploadedFile::fake()->create('resume.pdf', 10, 'application/pdf')->get(),
    );

    $fake = new class implements ResumeScreener
    {
        public function screen(string $pdfAbsolutePath, string $jobTitle, string $jobDescription): ScreeningResult
        {
            throw new RuntimeException('Provider unavailable.');
        }
    };

    (new ScreenJobApplication($application))->handle($fake);

    $application->refresh();

    expect($application->screening_status)->toBe('failed')
        ->and($application->fit_score)->toBeNull();
});
