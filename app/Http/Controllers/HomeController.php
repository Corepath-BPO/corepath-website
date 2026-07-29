<?php

namespace App\Http\Controllers;

use App\Models\PartnerLogo;
use App\Models\Testimonial;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Features;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Welcome', [
            'canRegister' => Features::enabled(Features::registration()),
            'testimonials' => $this->testimonials(),
            'partnerLogos' => $this->partnerLogos(),
        ]);
    }

    /**
     * @return Collection<int, array{name: string, src: string, href: ?string}>
     */
    private function partnerLogos(): Collection
    {
        if (! Schema::hasTable('partner_logos')) {
            return collect();
        }

        return PartnerLogo::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (PartnerLogo $logo): array => [
                'name' => $logo->name,
                'src' => $logo->logo_path,
                'href' => $logo->website_url,
            ]);
    }

    /**
     * @return Collection<int, array{id: int, name: string, title: ?string, company: ?string, quote: string, avatar_url: ?string, rating: int}>
     */
    private function testimonials(): Collection
    {
        if (! Schema::hasTable('testimonials')) {
            return collect();
        }

        return Testimonial::query()
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->latest()
            ->get()
            ->map(fn (Testimonial $testimonial): array => [
                'id' => $testimonial->id,
                'name' => $testimonial->name,
                'title' => $testimonial->title,
                'company' => $testimonial->company,
                'quote' => $testimonial->quote,
                'avatar_url' => $testimonial->avatar_url,
                'rating' => $testimonial->rating,
            ]);
    }
}
