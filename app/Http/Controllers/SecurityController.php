<?php

namespace App\Http\Controllers;

use App\Models\TrustPage;
use App\Models\TrustSection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public Security, Reliability & Compliance page.
 *
 * Everything on it is admin-editable, so the page is rendered from the trust
 * tables rather than written into the Vue component.
 */
class SecurityController extends Controller
{
    public function __invoke(): Response
    {
        $page = TrustPage::current();

        return Inertia::render('public/Security', [
            'heading' => $page->heading,
            'headingHighlight' => $page->heading_highlight,
            'intro' => $page->intro,
            'sections' => TrustSection::query()
                ->published()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (TrustSection $section): array => [
                    'slug' => $section->slug,
                    'icon' => $section->icon->value,
                    'title' => $section->title,
                    'summary' => $section->summary,
                    'items' => $section->items,
                ]),
        ]);
    }
}
