<?php

namespace App\Http\Controllers;

use App\Enums\ConsultationIndustry;
use App\Enums\EngagementType;
use App\Enums\HiringTimeline;
use App\Enums\PreferredContactMethod;
use App\Support\RoleScorecard;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The consultation form's choices come from the same enums that validate the
 * submission, so a client can never pick an option the server then rejects.
 */
class ContactController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('public/Contact', [
            'industries' => ConsultationIndustry::options(),
            'timelines' => HiringTimeline::options(),
            'engagementTypes' => EngagementType::options(),
            'contactMethods' => PreferredContactMethod::options(),
            // Null while no scorecard PDF has been published, so the page can
            // offer to email one instead of linking to a missing file.
            'scorecardUrl' => RoleScorecard::url(),
        ]);
    }
}
