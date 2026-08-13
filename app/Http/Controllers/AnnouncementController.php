<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Support\AnnouncementFeed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Official announcements as staff read them.
 *
 * The dashboard card and the header bell only ever showed the newest few, cut
 * to two lines and linking nowhere -- so a long notice could not be read, and
 * an older one could not be found at all. This is the whole archive, and the
 * page where an announcement is actually read.
 *
 * Everyone signed in sees the same published announcements. Drafts stay with
 * the admins still writing them.
 */
class AnnouncementController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $announcements = Announcement::query()
            ->published()
            ->with('author:id,name')
            ->withExists(['readers as is_read' => fn ($readers) => $readers->whereKey($user->getKey())])
            ->inFeedOrder()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('announcements/Index', [
            'announcements' => [
                'data' => $announcements->getCollection()
                    ->map(fn (Announcement $announcement): array => $this->card($announcement))
                    ->all(),
                'current_page' => $announcements->currentPage(),
                'last_page' => $announcements->lastPage(),
                'total' => $announcements->total(),
                'prev_page_url' => $announcements->previousPageUrl(),
                'next_page_url' => $announcements->nextPageUrl(),
            ],
            // Across every page, not just this one: the "mark all read" button
            // clears the lot, so its count has to mean the lot.
            'unreadCount' => AnnouncementFeed::unreadCount($user),
            // Which one to open on arrival, for the links in the bell and on
            // the dashboard. Sent whole rather than as an id, so an older
            // announcement sitting on page three still opens.
            'open' => $this->requestedAnnouncement($request),
        ]);
    }

    /**
     * Records that the reader opened this one.
     *
     * Opening it is what reading it means -- the dialog holds the whole notice
     * and nothing else, so asking for a second confirming click would only
     * leave the badge stuck for anyone who did not know to press it.
     */
    public function read(Request $request, Announcement $announcement): RedirectResponse
    {
        abort_unless($announcement->is_published, 404);

        $announcement->markReadBy($request->user());

        return back();
    }

    /**
     * Marks every published announcement as read, for the reader who has seen
     * them all and just wants the bell to stop counting.
     */
    public function readAll(Request $request): RedirectResponse
    {
        $user = $request->user();

        Announcement::query()
            ->published()
            ->unreadBy($user)
            ->get()
            ->each(fn (Announcement $announcement) => $announcement->markReadBy($user));

        return back();
    }

    /**
     * The announcement named by ?open=, if it is one this reader may see.
     *
     * @return array<string, mixed>|null
     */
    private function requestedAnnouncement(Request $request): ?array
    {
        $id = $request->integer('open');

        if ($id === 0) {
            return null;
        }

        $announcement = Announcement::query()
            ->published()
            ->with('author:id,name')
            ->withExists(['readers as is_read' => fn ($readers) => $readers->whereKey($request->user()->getKey())])
            ->find($id);

        return $announcement === null ? null : $this->card($announcement);
    }

    /**
     * @return array<string, mixed>
     */
    private function card(Announcement $announcement): array
    {
        return [
            'id' => $announcement->id,
            'title' => $announcement->title,
            'body' => $announcement->body,
            'is_pinned' => $announcement->is_pinned,
            'is_read' => (bool) $announcement->is_read,
            'author_name' => $announcement->author?->name,
            'posted_on' => $announcement->created_at?->toFormattedDateString(),
            'posted_ago' => $announcement->created_at?->diffForHumans(),
        ];
    }
}
