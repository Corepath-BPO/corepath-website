<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Module;
use App\Enums\TrustIcon;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateTrustPageRequest;
use App\Models\TrustPage;
use App\Models\TrustSection;
use App\Support\RichText;
use App\Support\TrustDefaults;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The editor behind the public Security, Reliability & Compliance page.
 *
 * The page opens with a heading and a paragraph, then lists its sections, so
 * the editor is laid out the same way: the page's own copy at the top, its
 * sections beneath -- the arrangement the company handbook editor uses.
 */
class TrustController extends Controller
{
    public function index(): Response
    {
        $defaultSlugs = TrustDefaults::slugs();

        return Inertia::render('admin/trust/Index', [
            'page' => $this->page(),
            'sections' => TrustSection::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (TrustSection $section): array => [
                    'id' => $section->id,
                    'slug' => $section->slug,
                    'icon' => $section->icon->value,
                    'title' => $section->title,
                    'summary' => $section->summary,
                    'items' => $section->items,
                    'is_published' => $section->is_published,
                    // Marked so an admin can tell which sections "restore
                    // defaults" would overwrite before they press it.
                    'is_default' => in_array($section->slug, $defaultSlugs, true),
                    'updated_at' => $section->updated_at?->diffForHumans(),
                ]),
            'iconOptions' => TrustIcon::options(),
        ]);
    }

    public function update(UpdateTrustPageRequest $request): RedirectResponse
    {
        TrustPage::current()->update([
            'heading' => $request->validated('heading'),
            'heading_highlight' => $request->validated('heading_highlight'),
            'intro' => RichText::clean($request->validated('intro')),
            'updated_by' => $request->user()->id,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Page introduction updated.')]);

        return back();
    }

    /**
     * Put the shipped sections and the page's introduction back.
     */
    public function restoreDefaults(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->canAccessModule(Module::Company) === true, 403);

        TrustDefaults::restore($request->user()->id);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Default content restored.')]);

        return back();
    }

    /**
     * @return array{heading: string, heading_highlight: ?string, intro: ?string, updated_by: ?string, updated_at: ?string}
     */
    private function page(): array
    {
        $page = TrustPage::current()->load('editor');

        return [
            'heading' => $page->heading,
            'heading_highlight' => $page->heading_highlight,
            'intro' => $page->intro,
            'updated_by' => $page->editor?->name,
            'updated_at' => $page->updated_at?->diffForHumans(),
        ];
    }
}
