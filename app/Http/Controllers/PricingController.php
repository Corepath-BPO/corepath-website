<?php

namespace App\Http\Controllers;

use App\Enums\ConsultationIndustry;
use App\Enums\EngagementType;
use Inertia\Inertia;
use Inertia\Response;

/**
 * What a dedicated offshore employee costs.
 *
 * The FAQ page answers the pricing questions one at a time and keeps doing so;
 * this page is the same material as a page -- rate table, what the rate covers,
 * how a monthly figure is worked out -- for somebody who arrived searching for
 * a cost rather than for an answer. The full Q&A is not repeated here: it is
 * linked, so the two pages are not the same page twice.
 */
class PricingController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('public/Pricing', [
            // Only the sections this page renders. The seventeen pricing
            // questions belong to /faq and are not shipped twice.
            'pricing' => [
                'intro' => config('pricing.intro'),
                'framework' => config('pricing.framework'),
                'page' => config('pricing.page'),
                'cta' => config('pricing.cta'),
                'form' => config('pricing.form'),
            ],
            'industries' => ConsultationIndustry::options(),
            'engagementTypes' => EngagementType::options(),
        ]);
    }
}
