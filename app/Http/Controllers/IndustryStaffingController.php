<?php

namespace App\Http\Controllers;

use App\Enums\ConsultationIndustry;
use App\Enums\ConsultationRequestType;
use App\Http\Requests\StoreIndustryStaffingRequest;
use App\Support\LeadIntake;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The industry landing pages, and the staffing enquiry they collect.
 *
 * One component renders them all: the pages differ only in the content held
 * in config/industries.php, and near-identical templates would drift apart
 * the first time a shared section was reworded.
 */
class IndustryStaffingController extends Controller
{
    public function propertyManagement(): Response
    {
        return $this->page('property-management');
    }

    public function construction(): Response
    {
        return $this->page('construction');
    }

    public function homeServices(): Response
    {
        return $this->page('home-services');
    }

    public function accounting(): Response
    {
        return $this->page('accounting');
    }

    public function store(StoreIndustryStaffingRequest $request): RedirectResponse
    {
        LeadIntake::record(
            $request,
            [...$request->validated(), 'name' => $request->displayName()],
            ConsultationRequestType::IndustryStaffing,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Thank you for contacting CorePathBPO. We\'ve received your staffing requirements, and a member of our team will contact you within one business day.'),
        ]);

        return back();
    }

    private function page(string $key): Response
    {
        $industry = config("industries.pages.{$key}");

        abort_if($industry === null, 404);

        return Inertia::render('public/IndustryStaffing', [
            'industry' => $industry,
            'shared' => config('industries.shared'),
            // The other verticals, for the cross-links every page carries.
            'related' => collect(config('industries.pages'))
                ->except($key)
                ->map(fn (array $page): array => [
                    'label' => $page['label'],
                    'slug' => $page['slug'],
                    'headline' => $page['hero']['headline'],
                    'photo' => $page['photo']['card'],
                ])
                ->values(),
            'industryOptions' => ConsultationIndustry::options(),
        ]);
    }
}
