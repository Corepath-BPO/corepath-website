<?php

namespace App\Http\Controllers;

use App\Models\JobPosting;
use Inertia\Inertia;
use Inertia\Response;

class CareerController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('public/Careers/Index', [
            'jobs' => JobPosting::query()
                ->open()
                ->with('department:id,name')
                ->latest('published_at')
                ->get()
                ->map(fn (JobPosting $job): array => [
                    'title' => $job->title,
                    'slug' => $job->slug,
                    'location' => $job->location,
                    'employment_type' => $job->employment_type,
                    'department_name' => $job->department?->name,
                    'banner_path' => $job->banner_path,
                ]),
        ]);
    }

    public function show(JobPosting $jobPosting): Response
    {
        abort_unless($jobPosting->is_published, 404);

        if ($jobPosting->closes_at !== null && $jobPosting->closes_at->isPast()) {
            abort(404);
        }

        $jobPosting->load('department:id,name');

        return Inertia::render('public/Careers/Show', [
            'job' => [
                'title' => $jobPosting->title,
                'slug' => $jobPosting->slug,
                'location' => $jobPosting->location,
                'employment_type' => $jobPosting->employment_type,
                'department_name' => $jobPosting->department?->name,
                'description' => $jobPosting->description,
                'banner_path' => $jobPosting->banner_path,
            ],
        ]);
    }
}
