<?php

namespace App\Http\Controllers;

use App\Enums\ConsultationIndustry;
use App\Enums\ConsultationRequestType;
use App\Enums\EngagementType;
use App\Http\Requests\StoreRoleStaffingRequest;
use App\Support\LeadIntake;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * One landing page per position CorePathBPO staffs, and the enquiry each one
 * collects. All of them render from the same component; the content that makes
 * them distinct lives in config/roles.php.
 */
class RoleStaffingController extends Controller
{
    public function constructionEstimator(): Response
    {
        return $this->page('construction-estimator');
    }

    public function projectCoordinator(): Response
    {
        return $this->page('project-coordinator');
    }

    public function cadDrafting(): Response
    {
        return $this->page('offshore-cad-drafting');
    }

    public function workOrderCoordinator(): Response
    {
        return $this->page('work-order-coordinator');
    }

    public function bookkeeper(): Response
    {
        return $this->page('offshore-bookkeeper');
    }

    public function seniorAccountant(): Response
    {
        return $this->page('senior-accountant');
    }

    public function executiveAssistant(): Response
    {
        return $this->page('executive-assistant');
    }

    public function store(StoreRoleStaffingRequest $request): RedirectResponse
    {
        $attributes = [...$request->safe()->except('attachment'), 'name' => $request->displayName()];

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');

            // The local disk, like an applicant's resume: a job description is
            // a client document and has no business being publicly reachable.
            $attributes['attachment_path'] = $file->store('lead-attachments', 'local');
            $attributes['attachment_name'] = $file->getClientOriginalName();
        }

        LeadIntake::record($request, $attributes, ConsultationRequestType::RoleStaffing);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Thank you. We\'ve received your staffing requirements. A CorePathBPO representative will review the role and contact you within one business day.'),
        ]);

        return back();
    }

    private function page(string $key): Response
    {
        $role = config("roles.pages.{$key}");

        abort_if($role === null, 404);

        return Inertia::render('public/RoleStaffing', [
            'role' => $role,
            'shared' => config('roles.shared'),
            // Two related roles, so every page hands a visitor somewhere else
            // to go rather than dead-ending on a form they are not ready for.
            'related' => collect($role['related'])
                ->map(fn (string $slug): ?array => match ($page = config("roles.pages.{$slug}")) {
                    null => null,
                    default => [
                        'slug' => $page['slug'],
                        'label' => $page['label'],
                        'description' => $page['card']['description'],
                        'photo' => $page['photo']['card'],
                    ],
                })
                ->filter()
                ->values(),
            'industryOptions' => ConsultationIndustry::options(),
            'engagementTypes' => EngagementType::options(),
        ]);
    }
}
