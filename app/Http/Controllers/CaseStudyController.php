<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

/**
 * Client outcomes, once there are client outcomes to publish.
 *
 * The page is written and wired; what it renders comes from
 * config/case-studies.php, which ships empty. Until somebody puts a study in
 * it the route answers 404 rather than serving an empty page -- a thin page in
 * the index is worse than no page, and the sitemap skips it for the same
 * reason.
 */
class CaseStudyController extends Controller
{
    public function __invoke(): Response
    {
        $entries = config('case-studies.entries', []);

        abort_if($entries === [], 404);

        return Inertia::render('public/CaseStudies', [
            'page' => config('case-studies.page'),
            'entries' => $entries,
        ]);
    }
}
