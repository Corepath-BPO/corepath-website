<?php

namespace App\Http\Controllers;

use App\Enums\Module;
use App\Models\GalleryAlbum;
use App\Models\GalleryImage;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public "Life at CorePath" pages.
 */
class LifeController extends Controller
{
    public function index(): Response
    {
        $albums = GalleryAlbum::query()
            ->live()
            // Only the cover is needed for a card, so only the cover is
            // fetched. Loading every album's photos to show the first of each
            // is how an index page ends up carrying a thousand rows.
            ->with(['images' => fn ($query) => $query->limit(1)])
            ->withCount('images')
            ->orderByRaw('event_date IS NULL, event_date DESC')
            ->latest('id')
            ->get();

        return Inertia::render('public/Life/Index', [
            'albums' => $albums->map(fn (GalleryAlbum $album): array => $this->card($album))->all(),
            'totalPhotos' => (int) $albums->sum('images_count'),
            // The hero behind the title. The full-size file rather than the
            // card thumbnail, which is bound to 640px and would show it. The
            // newest album with a photo in it, so the page leads with itself
            // instead of a stock office shot; null when there is nothing to
            // show yet and the page falls back.
            'heroPhoto' => $albums
                ->map(fn (GalleryAlbum $album): ?string => $album->cover()?->path)
                ->filter()
                ->first(),
        ]);
    }

    public function show(Request $request, GalleryAlbum $album): Response
    {
        // Whoever manages the site can open an unpublished album to see how it
        // will look. To everyone else it does not exist -- the same 404 a bad
        // slug gets, so its existence never leaks.
        $canPreview = $request->user()?->canAccessModule(Module::Company) === true;

        abort_unless(($album->is_published && $album->images()->exists()) || $canPreview, 404);

        $album->load('images');

        return Inertia::render('public/Life/Show', [
            'isPreview' => ! $album->is_published,
            'album' => [
                'title' => $album->title,
                'slug' => $album->slug,
                'description' => $album->description,
                'event_date' => $album->event_date?->toFormattedDateString(),
                'photos_count' => $album->images->count(),
                'photos' => $album->images->map(fn (GalleryImage $image): array => [
                    'id' => $image->id,
                    'src' => $image->thumb_path,
                    'full' => $image->path,
                    'caption' => $image->caption,
                    'ratio' => $image->aspectRatio(),
                ])->all(),
            ],
            'more' => $this->otherAlbums($album),
        ]);
    }

    /**
     * Up to three other albums, so the end of one is not a dead end.
     *
     * @return list<array<string, mixed>>
     */
    private function otherAlbums(GalleryAlbum $album): array
    {
        return GalleryAlbum::query()
            ->live()
            ->whereKeyNot($album->id)
            ->with(['images' => fn ($query) => $query->limit(1)])
            ->withCount('images')
            ->orderByRaw('event_date IS NULL, event_date DESC')
            ->limit(3)
            ->get()
            ->map(fn (GalleryAlbum $item): array => $this->card($item))
            ->all();
    }

    /**
     * The shape every album card is rendered from.
     *
     * @return array<string, mixed>
     */
    private function card(GalleryAlbum $album): array
    {
        $cover = $album->cover();

        return [
            'title' => $album->title,
            'slug' => $album->slug,
            'description' => $album->description,
            'event_date' => $album->event_date?->toFormattedDateString(),
            'photos_count' => $album->images_count ?? $album->images->count(),
            'cover' => $cover?->thumb_path,
            'cover_ratio' => $cover?->aspectRatio(),
        ];
    }
}
