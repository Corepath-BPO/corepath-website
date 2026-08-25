<?php

namespace App\Http\Controllers;

use App\Enums\ConsultationIndustry;
use App\Enums\EngagementType;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The process, start to finish.
 *
 * The page is long enough -- six steps, the employment structure, the
 * performance and replacement policies, twelve questions -- that its content
 * lives in config/how-it-works.php rather than in the component. Several
 * passages are commitments rather than copy, and they have to be editable by
 * the people who make them.
 */
class HowItWorksController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('public/HowItWorks', [
            'content' => config('how-it-works'),
            // The enquiry at the foot of the page is the same lead the rest of
            // the site collects, so it uses the same form and the same options.
            'industries' => ConsultationIndustry::options(),
            'engagementTypes' => EngagementType::options(),
        ]);
    }
}
