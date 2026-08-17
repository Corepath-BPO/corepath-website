<?php

use App\Enums\Module;
use App\Models\GalleryAlbum;
use App\Models\GalleryImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function siteAdmin(): User
{
    return User::factory()->create([
        'is_admin' => true,
        'module_access' => Module::values(),
    ]);
}

function albumWithPhotos(int $photos = 3, array $attributes = []): GalleryAlbum
{
    $album = GalleryAlbum::factory()->create($attributes);

    GalleryImage::factory()->count($photos)->sequence(
        fn ($sequence): array => ['sort_order' => $sequence->index + 1]
    )->create(['gallery_album_id' => $album->id]);

    return $album;
}

// --- Public page ---

test('the public page lists published albums newest event first', function () {
    albumWithPhotos(2, ['title' => 'Older', 'event_date' => '2025-01-01']);
    albumWithPhotos(4, ['title' => 'Newer', 'event_date' => '2026-06-01']);

    $this->get(route('life.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('public/Life/Index')
            ->has('albums', 2)
            ->where('albums.0.title', 'Newer')
            ->where('albums.0.photos_count', 4)
            ->where('totalPhotos', 6)
        );
});

test('a draft album is hidden from the public page', function () {
    albumWithPhotos(2, ['is_published' => false]);

    $this->get(route('life.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('albums', 0));
});

test('a published album with no photos is hidden, because it opens onto nothing', function () {
    GalleryAlbum::factory()->create(['is_published' => true]);

    $this->get(route('life.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('albums', 0));
});

test('the hero photo is the newest album cover at full size, not the card thumbnail', function () {
    albumWithPhotos(2, ['title' => 'Older', 'event_date' => '2025-01-01']);
    $newest = albumWithPhotos(2, ['title' => 'Newer', 'event_date' => '2026-06-01']);

    $this->get(route('life.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('heroPhoto', $newest->images()->first()->path)
            // A 640px thumbnail behind a full-bleed hero would show it.
            ->where('heroPhoto', fn (string $src): bool => ! str_contains($src, 'gallery-thumbs'))
        );
});

test('the hero photo is null when there is no album to lead with', function () {
    $this->get(route('life.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('heroPhoto', null));
});

test('an album page serves thumbnails for the grid and full images for the lightbox', function () {
    $album = albumWithPhotos(3);

    $this->get(route('life.show', $album))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('public/Life/Show')
            ->has('album.photos', 3)
            // The grid must never be handed the full-size file.
            ->where('album.photos.0.src', fn (string $src): bool => str_contains($src, 'gallery-thumbs'))
            ->where('album.photos.0.full', fn (string $full): bool => ! str_contains($full, 'gallery-thumbs'))
            // Reserves the cell so the grid does not reflow as photos land.
            ->where('album.photos.0.ratio', round(640 / 480, 4))
        );
});

test('a draft album 404s for the public but previews for site managers', function () {
    $album = albumWithPhotos(2, ['is_published' => false]);

    $this->get(route('life.show', $album))->assertNotFound();

    $this->actingAs(siteAdmin())
        ->get(route('life.show', $album))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('isPreview', true));
});

test('staff without the company module cannot preview a draft album', function () {
    $album = albumWithPhotos(2, ['is_published' => false]);

    $this->actingAs(User::factory()->staff()->create())
        ->get(route('life.show', $album))
        ->assertNotFound();
});

test('an album page suggests other albums so it is not a dead end', function () {
    $album = albumWithPhotos(2);
    albumWithPhotos(1);
    albumWithPhotos(1);

    $this->get(route('life.show', $album))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('more', 2));
});

// --- Admin ---

test('a site manager can create an album and lands on it to add photos', function () {
    $admin = siteAdmin();

    $this->actingAs($admin)
        ->post(route('admin.gallery.store'), [
            'title' => 'Christmas Party 2026',
            'category' => 'life',
            'description' => 'A good night.',
            'event_date' => '2026-12-20',
        ])
        ->assertRedirect();

    $album = GalleryAlbum::first();

    expect($album->slug)->toBe('christmas-party-2026');
    expect($album->is_published)->toBeFalse();
    expect($album->created_by)->toBe($admin->id);
});

test('album slugs stay unique', function () {
    GalleryAlbum::factory()->create(['title' => 'Team Outing', 'slug' => 'team-outing']);

    $this->actingAs(siteAdmin())
        ->post(route('admin.gallery.store'), ['title' => 'Team Outing', 'category' => 'life']);

    expect(GalleryAlbum::query()->latest('id')->first()->slug)->toBe('team-outing-2');
});

test('renaming an album moves its url with it', function () {
    $album = GalleryAlbum::factory()->create(['title' => 'Xmas Party', 'slug' => 'xmas-party']);

    $this->actingAs(siteAdmin())
        ->put(route('admin.gallery.update', $album), ['title' => 'Christmas Party 2026']);

    expect($album->fresh()->slug)->toBe('christmas-party-2026');
});

test('staff without the company module cannot manage albums', function () {
    $album = GalleryAlbum::factory()->create();

    $this->actingAs(User::factory()->staff()->create())
        ->post(route('admin.gallery.store'), ['title' => 'Sneaky'])
        ->assertForbidden();

    $this->actingAs(User::factory()->staff()->create())
        ->delete(route('admin.gallery.destroy', $album))
        ->assertForbidden();

    expect(GalleryAlbum::count())->toBe(1);
});

test('uploading photos stores a full image and a thumbnail with its dimensions', function () {
    Storage::fake('public');
    $album = GalleryAlbum::factory()->create();

    $this->actingAs(siteAdmin())
        ->post(route('admin.gallery.photos.store', $album), [
            'images' => [
                UploadedFile::fake()->image('party.jpg', 2400, 1600),
                UploadedFile::fake()->image('cake.jpg', 1200, 1200),
            ],
        ])
        ->assertRedirect();

    expect($album->images()->count())->toBe(2);

    $first = $album->images()->first();

    expect($first->path)->toContain('/storage/gallery/');
    expect($first->thumb_path)->toContain('/storage/gallery-thumbs/');
    // Scaled inside the 640 box, keeping its 3:2 shape.
    expect($first->width)->toBe(640);
    expect($first->height)->toBe(427);

    Storage::disk('public')->assertExists(str_replace('/storage/', '', $first->path));
    Storage::disk('public')->assertExists(str_replace('/storage/', '', $first->thumb_path));
});

test('the thumbnail is meaningfully smaller than the full image', function () {
    Storage::fake('public');
    $album = GalleryAlbum::factory()->create();

    $this->actingAs(siteAdmin())
        ->post(route('admin.gallery.photos.store', $album), [
            'images' => [UploadedFile::fake()->image('party.jpg', 2400, 1600)],
        ]);

    $photo = $album->images()->first();
    $disk = Storage::disk('public');

    // The whole point of the second derivative: a grid of these has to be
    // cheap enough to load sixty of them.
    expect($disk->size(str_replace('/storage/', '', $photo->thumb_path)))
        ->toBeLessThan($disk->size(str_replace('/storage/', '', $photo->path)));
});

test('uploads are appended rather than reshuffling an order set by hand', function () {
    Storage::fake('public');
    $album = albumWithPhotos(2);

    $this->actingAs(siteAdmin())
        ->post(route('admin.gallery.photos.store', $album), [
            'images' => [UploadedFile::fake()->image('new.jpg', 800, 600)],
        ]);

    expect($album->images()->pluck('sort_order')->all())->toBe([1, 2, 3]);
});

test('too many photos in one upload are rejected', function () {
    Storage::fake('public');
    $album = GalleryAlbum::factory()->create();

    $images = [];
    for ($i = 0; $i < 21; $i++) {
        $images[] = UploadedFile::fake()->image("photo-{$i}.jpg", 400, 300);
    }

    $this->actingAs(siteAdmin())
        ->post(route('admin.gallery.photos.store', $album), ['images' => $images])
        ->assertSessionHasErrors('images');

    expect($album->images()->count())->toBe(0);
});

test('an svg is rejected, because it would skip the thumbnail pipeline', function () {
    Storage::fake('public');
    $album = GalleryAlbum::factory()->create();

    $this->actingAs(siteAdmin())
        ->post(route('admin.gallery.photos.store', $album), [
            'images' => [UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml')],
        ])
        ->assertSessionHasErrors('images.0');
});

test('reordering saves the new positions', function () {
    $album = albumWithPhotos(3);
    $ids = $album->images()->pluck('id')->all();

    $this->actingAs(siteAdmin())
        ->post(route('admin.gallery.photos.reorder', $album), [
            'ids' => [$ids[2], $ids[0], $ids[1]],
        ])
        ->assertRedirect();

    expect($album->images()->pluck('id')->all())->toBe([$ids[2], $ids[0], $ids[1]]);
});

test('reordering ignores ids belonging to another album', function () {
    $album = albumWithPhotos(2);
    $other = albumWithPhotos(1);
    $ids = $album->images()->pluck('id')->all();
    $foreign = $other->images()->first();

    $this->actingAs(siteAdmin())
        ->post(route('admin.gallery.photos.reorder', $album), [
            'ids' => [$foreign->id, $ids[1], $ids[0]],
        ]);

    expect($album->images()->pluck('id')->all())->toBe([$ids[1], $ids[0]]);
    // Untouched: it was never this album's to renumber.
    expect($other->images()->first()->sort_order)->toBe($foreign->sort_order);
});

test('the first photo is the album cover', function () {
    $album = albumWithPhotos(3);
    $ids = $album->images()->pluck('id')->all();

    $this->actingAs(siteAdmin())
        ->post(route('admin.gallery.photos.reorder', $album), [
            'ids' => [$ids[2], $ids[0], $ids[1]],
        ]);

    $this->get(route('life.index'))
        ->assertInertia(fn ($page) => $page->where(
            'albums.0.cover',
            GalleryImage::find($ids[2])->thumb_path,
        ));
});

test('a photo from another album cannot be edited through this one', function () {
    $album = albumWithPhotos(1);
    $other = albumWithPhotos(1);
    $foreign = $other->images()->first();

    $this->actingAs(siteAdmin())
        ->put(route('admin.gallery.photos.update', [$album, $foreign]), ['caption' => 'Hijacked'])
        ->assertNotFound();

    expect($foreign->fresh()->caption)->not->toBe('Hijacked');
});

test('deleting a photo removes its files from disk', function () {
    Storage::fake('public');
    $album = GalleryAlbum::factory()->create();

    $this->actingAs(siteAdmin())
        ->post(route('admin.gallery.photos.store', $album), [
            'images' => [UploadedFile::fake()->image('party.jpg', 800, 600)],
        ]);

    $photo = $album->images()->first();
    $paths = [
        str_replace('/storage/', '', $photo->path),
        str_replace('/storage/', '', $photo->thumb_path),
    ];

    $this->actingAs(siteAdmin())
        ->delete(route('admin.gallery.photos.destroy', [$album, $photo]))
        ->assertRedirect();

    expect($album->images()->count())->toBe(0);
    Storage::disk('public')->assertMissing($paths[0]);
    Storage::disk('public')->assertMissing($paths[1]);
});

test('deleting an album takes its photos and their files with it', function () {
    Storage::fake('public');
    $album = GalleryAlbum::factory()->create();

    $this->actingAs(siteAdmin())
        ->post(route('admin.gallery.photos.store', $album), [
            'images' => [UploadedFile::fake()->image('party.jpg', 800, 600)],
        ]);

    $photo = $album->images()->first();
    $path = str_replace('/storage/', '', $photo->path);

    $this->actingAs(siteAdmin())
        ->delete(route('admin.gallery.destroy', $album))
        ->assertRedirect(route('admin.gallery.index', ['category' => 'life']));

    expect(GalleryAlbum::count())->toBe(0);
    expect(GalleryImage::count())->toBe(0);
    Storage::disk('public')->assertMissing($path);
});

test('the admin screen lists one category at a time and counts both', function () {
    albumWithPhotos(1, ['title' => 'Christmas Party']);
    albumWithPhotos(1, ['title' => 'Feeding Programme', 'category' => 'csr']);

    $this->actingAs(siteAdmin())
        ->get(route('admin.gallery.index', ['category' => 'csr']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/gallery/Index')
            ->has('albums', 1)
            ->where('albums.0.title', 'Feeding Programme')
            // Both tabs show their own total, whichever one is open.
            ->where('categories.0.count', 1)
            ->where('categories.1.count', 1)
        );
});

test('an unrecognised category falls back rather than breaking the screen', function () {
    albumWithPhotos(1, ['title' => 'Christmas Party']);

    $this->actingAs(siteAdmin())
        ->get(route('admin.gallery.index', ['category' => 'nonsense']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('category', 'life')->has('albums', 1));
});

test('published albums appear in the sitemap', function () {
    $album = albumWithPhotos(1, ['title' => 'Christmas Party', 'slug' => 'christmas-party']);
    albumWithPhotos(1, ['slug' => 'hidden-one', 'is_published' => false]);

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee('/life-at-corepath/'.$album->slug)
        ->assertDontSee('/life-at-corepath/hidden-one');
});
