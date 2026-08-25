<?php

namespace App\Http\Controllers;

use App\Enums\ConsultationIndustry;
use App\Enums\EngagementType;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Questions, and what everything costs.
 *
 * Pricing lives here rather than on a page of its own: the questions people
 * ask about the rate are the same questions they came to the FAQ for, and
 * splitting them across two pages meant answering half of them twice.
 */
class FaqController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('public/Faq', [
            'pricing' => config('pricing'),
            'industries' => ConsultationIndustry::options(),
            'engagementTypes' => EngagementType::options(),
        ]);
    }
}
