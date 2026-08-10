<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGalleryAlbumRequest;
use App\Http\Requests\StoreGalleryImageRequest;
use App\Http\Requests\UpdateGalleryAlbumRequest;
use App\Models\GalleryAlbum;
use App\Models\GalleryImage;
use App\Support\ImageStorage;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class GalleryAlbumController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/gallery/Index', [
            'albums' => GalleryAlbum::query()
                ->with(['images' => fn ($query) => $query->limit(1)])
                ->withCount('images')
                ->orderByRaw('event_date IS NULL, event_date DESC')
                ->latest('id')
                ->get()
                ->map(fn (GalleryAlbum $album): array => [
                    'id' => $album->id,
                    'title' => $album->title,
                    'slug' => $album->slug,
                    'description' => $album->description,
                    'event_date' => $album->event_date?->toDateString(),
                    'is_published' => $album->is_published,
                    'photos_count' => $album->images_count,
                    'cover' => $album->cover()?->thumb_path,
                ])
                ->all(),
            'maxPerUpload' => StoreGalleryImageRequest::MAX_PER_UPLOAD,
        ]);
    }

    public function edit(GalleryAlbum $album): Response
    {
        $album->load('images');

        return Inertia::render('admin/gallery/Edit', [
            'album' => [
                'id' => $album->id,
                'title' => $album->title,
                'slug' => $album->slug,
                'description' => $album->description,
                'event_date' => $album->event_date?->toDateString(),
                'is_published' => $album->is_published,
                'photos' => $album->images->map(fn (GalleryImage $image): array => [
                    'id' => $image->id,
                    'src' => $image->thumb_path,
                    'full' => $image->path,
                    'caption' => $image->caption,
                    'ratio' => $image->aspectRatio(),
                ])->all(),
            ],
            'maxPerUpload' => StoreGalleryImageRequest::MAX_PER_UPLOAD,
        ]);
    }

    public function store(StoreGalleryAlbumRequest $request): RedirectResponse
    {
        $album = GalleryAlbum::create([
            ...$request->validated(),
            'slug' => GalleryAlbum::uniqueSlug($request->validated('title')),
            'created_by' => $request->user()->id,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Album created. Add some photos to it.'),
        ]);

        // Straight into the album: a new one is empty, and an empty album is
        // the one thing that cannot be published yet.
        return to_route('admin.gallery.edit', $album);
    }

    public function update(UpdateGalleryAlbumRequest $request, GalleryAlbum $album): RedirectResponse
    {
        $title = $request->validated('title');

        $album->update([
            ...$request->validated(),
            // The slug follows the title, because an album renamed from
            // "Xmas Party" to "Christmas Party 2026" should not keep a URL
            // that says otherwise.
            'slug' => $title !== $album->title
                ? GalleryAlbum::uniqueSlug($title, $album->id)
                : $album->slug,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Album updated.')]);

        return back();
    }

    public function destroy(GalleryAlbum $album): RedirectResponse
    {
        // The rows go with the album through the cascade, but the files on
        // disk have nothing to cascade from and would be left orphaned.
        $album->images->each(function (GalleryImage $image): void {
            ImageStorage::deletePublicly($image->path);
            ImageStorage::deletePublicly($image->thumb_path);
        });

        $album->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Album deleted.')]);

        return to_route('admin.gallery.index');
    }
}
