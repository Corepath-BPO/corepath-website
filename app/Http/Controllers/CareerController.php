<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationDocumentType;
use App\Enums\ApplicationSource;
use App\Enums\PreferredContactMethod;
use App\Http\Requests\StoreJobApplicationRequest;
use App\Models\JobPosting;
use App\Support\PageSeo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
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

    public function show(Request $request, JobPosting $jobPosting): Response
    {
        abort_unless($jobPosting->isOpen(), 404);

        $jobPosting->load('department:id,name');

        $this->sharePostingSeo($request, $jobPosting);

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
    public function apply(Request $request, JobPosting $jobPosting): Response
    {
        abort_unless($jobPosting->isOpen(), 404);

        $this->sharePostingSeo($request, $jobPosting, isApplication: true);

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

    /**
     * Put this posting's title, description, and breadcrumb trail in the page
     * head.
     *
     * Server-side rather than in the Vue layout because SSR is disabled: a
     * crawler only ever sees what Blade renders. Carried on the request rather
     * than shared onto the view, because shared view data outlives the request.
     *
     * The application form is left noindexed by config/seo.php -- it is the
     * form behind a posting, not a page worth finding in a search result --
     * but it still gets a trail so its breadcrumbs read correctly.
     */
    private function sharePostingSeo(Request $request, JobPosting $jobPosting, bool $isApplication = false): void
    {
        $siteUrl = PageSeo::siteUrl();
        $postingUrl = $siteUrl.route('careers.show', $jobPosting, false);

        $trail = [
            ['name' => 'Careers', 'url' => $siteUrl.route('careers.index', [], false)],
            ['name' => $jobPosting->title, 'url' => $postingUrl],
        ];

        if ($isApplication) {
            $request->attributes->set('seoOverrides', [
                'breadcrumbs' => [...$trail, [
                    'name' => 'Apply',
                    'url' => $siteUrl.route('careers.apply.form', $jobPosting, false),
                ]],
            ]);

            return;
        }

        $request->attributes->set('seoOverrides', [
            'title' => $jobPosting->title.' | Careers at CorePathBPO',
            'description' => Str::limit(
                trim(preg_replace('/\s+/', ' ', strip_tags($jobPosting->description)) ?? ''),
                155,
            ),
            'canonical' => $postingUrl,
            'breadcrumbs' => $trail,
        ]);
    }
}
