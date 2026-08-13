<?php

namespace App\Support;

use App\Models\Announcement;
use App\Models\User;

class AnnouncementFeed
{
    /**
     * The latest published announcements, pinned first, for dashboard feeds.
     *
     * Each carries whether this reader has opened it, so the bell can count
     * what is genuinely new instead of counting everything that exists.
     *
     * @return list<array{id: int, title: string, body: string, is_pinned: bool, is_read: bool, author_name: ?string, created_at: ?string, posted_on: ?string}>
     */
    public static function latest(User $user, int $limit = 4): array
    {
        return Announcement::query()
            ->published()
            ->with('author:id,name')
            ->withExists(['readers as is_read' => fn ($readers) => $readers->whereKey($user->getKey())])
            ->inFeedOrder()
            ->limit($limit)
            ->get()
            ->map(fn (Announcement $announcement): array => [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'body' => $announcement->body,
                'is_pinned' => $announcement->is_pinned,
                'is_read' => (bool) $announcement->is_read,
                'author_name' => $announcement->author?->name,
                'created_at' => $announcement->created_at?->diffForHumans(),
                // The actual date as well: an official notice is a record, and
                // "3 months ago" is not one.
                'posted_on' => $announcement->created_at?->toFormattedDateString(),
            ])
            ->all();
    }

    /**
     * How many published announcements this user has never opened.
     *
     * Counted across all of them rather than the four the feed shows, so the
     * badge does not disappear while unread ones sit further down the list.
     */
    public static function unreadCount(User $user): int
    {
        return Announcement::query()
            ->published()
            ->unreadBy($user)
            ->count();
    }
}
