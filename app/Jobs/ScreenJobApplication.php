<?php

namespace App\Jobs;

use App\Enums\ApplicationActivity;
use App\Models\JobApplication;
use App\Services\ResumeScreening\ResumeScreener;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ScreenJobApplication implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public JobApplication $application,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(ResumeScreener $screener): void
    {
        $application = $this->application->fresh();
        if ($application === null) {
            return;
        }

        $application->update(['screening_status' => 'processing']);

        try {
            $posting = $application->jobPosting;
            $path = Storage::disk('local')->path($application->resume_path);

            $result = $screener->screen($path, $posting?->title ?? '', $posting?->description ?? '');

            $application->update([
                'fit_score' => $result->score,
                'fit_summary' => $result->summary,
                'screening_status' => 'completed',
            ]);

            $application->recordActivity(ApplicationActivity::ScreeningCompleted, [
                'fit_score' => $result->score,
            ]);
        } catch (Throwable $e) {
            report($e);
            $application->update(['screening_status' => 'failed']);
            $application->recordActivity(ApplicationActivity::ScreeningFailed);
        }
    }
}
