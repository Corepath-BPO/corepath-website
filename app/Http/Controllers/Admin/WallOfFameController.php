<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Award;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Wall of Fame, as whoever manages the public site sees it.
 *
 * HR writes the awards and decides whether each one is public. This page is
 * the site owner's view of what that produced: what visitors can see, and a
 * way to pull something down. Nothing here changes what an award says.
 */
class WallOfFameController extends Controller
{
    public function index(): Response
    {
        $awards = Award::query()
            ->with(['employee.user:id,name,photo_path', 'author:id,name'])
            ->inWallOrder()
            ->get();

        return Inertia::render('admin/wall-of-fame/Index', [
            'published' => $awards
                ->filter(fn (Award $award): bool => $award->is_published)
                ->map(fn (Award $award): array => $this->card($award))
                ->values()
                ->all(),
            // Recognised internally. Listed so the site managers can see what
            // exists and offer to put a good one up, with consent shown so
            // they know which ones cannot go up at all.
            'internal' => $awards
                ->filter(fn (Award $award): bool => ! $award->is_published)
                ->map(fn (Award $award): array => $this->card($award))
                ->values()
                ->all(),
        ]);
    }

    public function publish(Award $award): RedirectResponse
    {
        // Consent is HR's to record and cannot be waived from here.
        if (! $award->isPublishable()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('HR has not confirmed the recipient agreed to appear publicly.'),
            ]);

            return back();
        }

        $award->update([
            'is_published' => true,
            // Kept on republish, so an award taken down and put back does not
            // claim to be new.
            'published_at' => $award->published_at ?? now(),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Award published to the Wall of Fame.'),
        ]);

        return back();
    }

    public function unpublish(Award $award): RedirectResponse
    {
        $award->update(['is_published' => false]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Award taken off the public page.'),
        ]);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function card(Award $award): array
    {
        return [
            'id' => $award->id,
            'recipient_name' => $award->recipient_name,
            'recipient_title' => $award->recipient_title,
            'title' => $award->title(),
            'period_label' => $award->periodLabel(),
            'citation' => $award->citation,
            'photo' => $award->photo(),
            'consent_confirmed' => $award->consent_confirmed,
            'is_published' => $award->is_published,
            'status_label' => $award->statusLabel(),
            'author_name' => $award->author?->name,
            'published_at' => $award->published_at?->toFormattedDateString(),
        ];
    }
}
