<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAnnouncementRequest;
use App\Http\Requests\UpdateAnnouncementRequest;
use App\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/announcements/Index', [
            'announcements' => Announcement::query()
                ->with('author:id,name')
                ->orderByDesc('is_pinned')
                ->orderByDesc('created_at')
                ->get()
                ->map(fn (Announcement $announcement): array => [
                    'id' => $announcement->id,
                    'title' => $announcement->title,
                    'body' => $announcement->body,
                    'is_pinned' => $announcement->is_pinned,
                    'is_published' => $announcement->is_published,
                    'author_name' => $announcement->author?->name,
                    'created_at' => $announcement->created_at?->diffForHumans(),
                ]),
        ]);
    }

    public function store(StoreAnnouncementRequest $request): RedirectResponse
    {
        $request->user()->announcements()->create($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Announcement posted.'),
        ]);

        return to_route('admin.announcements.index');
    }

    public function update(UpdateAnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        $announcement->update($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Announcement updated.'),
        ]);

        return to_route('admin.announcements.index');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Announcement deleted.'),
        ]);

        return to_route('admin.announcements.index');
    }
}
