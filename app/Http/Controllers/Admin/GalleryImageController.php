<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Module;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGalleryImageRequest;
use App\Models\GalleryAlbum;
use App\Models\GalleryImage;
use App\Support\ImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class GalleryImageController extends Controller
{
    public function store(StoreGalleryImageRequest $request, GalleryAlbum $album): RedirectResponse
    {
        // Appended after whatever is already there, so an upload never
        // reshuffles an order somebody arranged by hand.
        $position = (int) $album->images()->max('sort_order');

        foreach ($request->file('images', []) as $file) {
            $stored = ImageStorage::storeWithThumbnail($file, 'gallery', 'gallery-thumbs');

            $album->images()->create([
                ...$stored,
                'sort_order' => ++$position,
            ]);
        }

        $count = count($request->file('images', []));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => trans_choice('{1} :count photo added.|[2,*] :count photos added.', $count, ['count' => $count]),
        ]);

        return back();
    }

    public function update(Request $request, GalleryAlbum $album, GalleryImage $image): RedirectResponse
    {
        $this->authorizeAlbum($request, $album, $image);

        $validated = $request->validate([
            'caption' => ['nullable', 'string', 'max:255'],
        ]);

        $image->update($validated);

        return back();
    }

    /**
     * Save the order the photos were dragged into.
     *
     * The whole album's order arrives at once rather than one move at a time:
     * a drag changes the position of everything it passed, and sending only
     * the moved photo would leave the rest disagreeing about who sits where.
     */
    public function reorder(Request $request, GalleryAlbum $album): RedirectResponse
    {
        abort_unless($request->user()?->canAccessModule(Module::Company) === true, 403);

        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ]);

        $ids = $album->images()->pluck('id')->all();

        // Only this album's photos, and only ones that exist. A stale tab
        // could otherwise renumber a photo that has since moved or been
        // deleted.
        $ordered = array_values(array_intersect($validated['ids'], $ids));

        DB::transaction(function () use ($ordered): void {
            foreach ($ordered as $position => $id) {
                GalleryImage::whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });

        return back();
    }

    public function destroy(Request $request, GalleryAlbum $album, GalleryImage $image): RedirectResponse
    {
        $this->authorizeAlbum($request, $album, $image);

        ImageStorage::deletePublicly($image->path);
        ImageStorage::deletePublicly($image->thumb_path);

        $image->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Photo removed.')]);

        return back();
    }

    /**
     * Both that the user may manage the site, and that the photo is this
     * album's -- a valid id from another album must not be editable through
     * this one's URL.
     */
    private function authorizeAlbum(Request $request, GalleryAlbum $album, GalleryImage $image): void
    {
        abort_unless($request->user()?->canAccessModule(Module::Company) === true, 403);
        abort_unless($image->gallery_album_id === $album->id, 404);
    }
}
