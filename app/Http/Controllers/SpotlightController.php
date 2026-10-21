<?php

namespace App\Http\Controllers;

use App\Models\Spotlight;
use App\Support\PageSeo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public Employee Spotlight page: published graphics, newest first.
 *
 * Each spotlight also has an address of its own -- the same page with that
 * graphic open. It is what gets shared, so its head carries the graphic as
 * the link preview, and it is the path TrackPageView counts its views under.
 * Opening a graphic on the page visits that address too, so a view from the
 * grid is counted the same as one from a shared link.
 */
class SpotlightController extends Controller
{
    public function index(): Response
    {
        return $this->render(null);
    }

    public function show(Request $request, Spotlight $spotlight): Response
    {
        abort_unless($spotlight->is_published, 404);

        $url = PageSeo::canonicalFor($spotlight->publicPath());

        // Carried on the request, as BlogController does: shared view data
        // would outlive the request under a long-lived worker.
        $request->attributes->set('seoOverrides', [
            'title' => $spotlight->title.' | Employee Spotlight | '.config('seo.defaults.site_name'),
            'description' => 'Employee Spotlight from CorePathBPO: '.$spotlight->title.'.',
            'image' => PageSeo::siteUrl().$spotlight->image_path,
            'canonical' => $url,
        ]);

        return $this->render($spotlight->slug);
    }

    private function render(?string $openSlug): Response
    {
        return Inertia::render('public/Spotlight', [
            'spotlights' => Spotlight::query()
                ->published()
                ->inFeatureOrder()
                ->get()
                ->map(fn (Spotlight $spotlight): array => [
                    'id' => $spotlight->id,
                    'slug' => $spotlight->slug,
                    'title' => $spotlight->title,
                    'image' => $spotlight->image_path,
                    'thumb' => $spotlight->thumb_path,
                    'width' => $spotlight->thumb_width,
                    'height' => $spotlight->thumb_height,
                    'featured' => $spotlight->featured_on->format('F Y'),
                    'url' => $spotlight->publicPath(),
                    'share_url' => PageSeo::canonicalFor($spotlight->publicPath()),
                ])
                ->all(),
            'openSlug' => $openSlug,
        ]);
    }
}
