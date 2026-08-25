<?php

namespace App\Http\Controllers;

use App\Support\RoleScorecard;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The standalone readiness assessment, for a visitor who arrives on it
 * directly from search or an ad rather than through the contact page.
 */
class ReadinessAssessmentController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('public/ReadinessAssessment', [
            'scorecardUrl' => RoleScorecard::url(),
        ]);
    }
}
