<?php

namespace App\Support;

use App\Models\Announcement;

class AnnouncementFeed
{
    /**
     * The latest published announcements, pinned first, for dashboard feeds.
     *
     * @return list<array{id: int, title: string, body: string, is_pinned: bool, author_name: ?string, created_at: ?string}>
     */
    public static function latest(int $limit = 4): array
    {
        return Announcement::query()
            ->published()
            ->with('author:id,name')
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->map(fn (Announcement $announcement): array => [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'body' => $announcement->body,
                'is_pinned' => $announcement->is_pinned,
                'author_name' => $announcement->author?->name,
                'created_at' => $announcement->created_at?->diffForHumans(),
            ])
            ->all();
    }
}
