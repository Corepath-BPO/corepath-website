<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationDocumentType;
use App\Enums\ApplicationSource;
use App\Enums\PreferredContactMethod;
use App\Http\Requests\StoreJobApplicationRequest;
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
        abort_unless($jobPosting->isOpen(), 404);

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

    /**
     * The Electronic Employment Application wizard. The option lists are sent
     * from the enums rather than duplicated in the Vue component so a new
     * source or document type appears on the form automatically.
     */
    public function apply(JobPosting $jobPosting): Response
    {
        abort_unless($jobPosting->isOpen(), 404);

        return Inertia::render('public/Careers/Apply', [
            'job' => [
                'title' => $jobPosting->title,
                'slug' => $jobPosting->slug,
                'location' => $jobPosting->location,
                'employment_type' => $jobPosting->employment_type,
                'department_name' => $jobPosting->department?->name,
            ],
            'sources' => collect(ApplicationSource::cases())
                ->map(fn (ApplicationSource $s): array => [
                    'value' => $s->value,
                    'label' => $s->label(),
                    'requires_detail' => $s->requiresDetail(),
                ]),
            'contactMethods' => collect(PreferredContactMethod::cases())
                ->map(fn (PreferredContactMethod $m): array => [
                    'value' => $m->value,
                    'label' => $m->label(),
                ]),
            'documentTypes' => collect(ApplicationDocumentType::cases())
                ->map(fn (ApplicationDocumentType $t): array => [
                    'value' => $t->value,
                    'label' => $t->label(),
                ]),
            // Stated on the form and enforced as each file is chosen, so an
            // oversize attachment is refused before the upload rather than
            // after it. Read from the request class so the two cannot drift.
            'limits' => [
                'max_file_megabytes' => StoreJobApplicationRequest::maxFileMegabytes(),
                'max_documents' => StoreJobApplicationRequest::MAX_DOCUMENTS,
            ],
            // Set for the one render that follows a submission, which is what
            // raises the confirmation dialog.
            'justSubmitted' => (bool) session('application_submitted'),
        ]);
    }
}
