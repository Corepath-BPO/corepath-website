<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\JobPosting;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class RecruitmentDashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('admin/dashboards/Recruitment', [
            'recruitment' => $this->recruitment(),
        ]);
    }

    /**
     * Job posting and applicant pipeline summary.
     *
     * @return array{
     *   openPostings: int,
     *   totalPostings: int,
     *   totalApplications: int,
     *   newApplications: int,
     *   shortlisted: int,
     *   recentApplications: list<array{id: int, full_name: string, posting_title: ?string, status: string, status_label: string, fit_score: ?int, created_at: ?string}>
     * }
     */
    private function recruitment(): array
    {
        if (! Schema::hasTable('job_applications') || ! Schema::hasTable('job_postings')) {
            return [
                'openPostings' => 0,
                'totalPostings' => 0,
                'totalApplications' => 0,
                'newApplications' => 0,
                'shortlisted' => 0,
                'recentApplications' => [],
            ];
        }

        return [
            'openPostings' => JobPosting::where('is_published', true)->count(),
            'totalPostings' => JobPosting::count(),
            'totalApplications' => JobApplication::count(),
            'newApplications' => JobApplication::where('status', ApplicationStatus::New->value)->count(),
            'shortlisted' => JobApplication::where('status', ApplicationStatus::Shortlisted->value)->count(),
            'recentApplications' => JobApplication::query()
                ->with('jobPosting:id,title')
                ->orderByDesc('created_at')
                ->limit(6)
                ->get()
                ->map(fn (JobApplication $application): array => [
                    'id' => $application->id,
                    'full_name' => $application->full_name,
                    'posting_title' => $application->jobPosting?->title,
                    'status' => $application->status->value,
                    'status_label' => $application->status->label(),
                    'fit_score' => $application->fit_score,
                    'created_at' => $application->created_at?->diffForHumans(),
                ])
                ->all(),
        ];
    }
}
