<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Module;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTrustSectionRequest;
use App\Http\Requests\UpdateTrustSectionRequest;
use App\Models\TrustSection;
use App\Support\RichText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class TrustSectionController extends Controller
{
    public function store(StoreTrustSectionRequest $request): RedirectResponse
    {
        TrustSection::create([
            ...$request->validated(),
            'summary' => RichText::clean($request->validated('summary')),
            'slug' => TrustSection::uniqueSlug($request->string('title')->value()),
            'sort_order' => TrustSection::nextSortOrder(),
            'updated_by' => $request->user()->id,
        ]);

        $this->toast(__('Section added.'));

        return back();
    }

    /**
     * The slug is left alone on edit: it is the section's anchor link, and a
     * retitled section should not break a link somebody already sent.
     */
    public function update(UpdateTrustSectionRequest $request, TrustSection $trustSection): RedirectResponse
    {
        $trustSection->update([
            ...$request->validated(),
            'summary' => RichText::clean($request->validated('summary')),
            'updated_by' => $request->user()->id,
        ]);

        $this->toast(__('Section updated.'));

        return back();
    }

    public function toggle(Request $request, TrustSection $trustSection): RedirectResponse
    {
        abort_unless($request->user()?->canAccessModule(Module::Company) === true, 403);

        $trustSection->update([
            'is_published' => ! $trustSection->is_published,
            'updated_by' => $request->user()->id,
        ]);

        $this->toast($trustSection->is_published
            ? __('Section is now on the public page.')
            : __('Section hidden from the public page.'));

        return back();
    }

    public function reorder(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->canAccessModule(Module::Company) === true, 403);

        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ]);

        // Only sections that still exist: a stale tab could otherwise renumber
        // one that has since been deleted.
        $known = TrustSection::query()->pluck('id')->all();
        $ordered = array_values(array_intersect($validated['ids'], $known));

        DB::transaction(function () use ($ordered): void {
            foreach ($ordered as $position => $id) {
                TrustSection::whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });

        return back();
    }

    public function destroy(Request $request, TrustSection $trustSection): RedirectResponse
    {
        abort_unless($request->user()?->canAccessModule(Module::Company) === true, 403);

        $trustSection->delete();

        $this->toast(__('Section deleted.'));

        return back();
    }

    private function toast(string $message): void
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);
    }
}
