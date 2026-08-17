<?php

use App\Enums\GalleryCategory;
use App\Enums\Module;
use App\Models\GalleryAlbum;
use App\Models\GalleryImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function communitySiteManager(): User
{
    return User::factory()->create([
        'is_admin' => true,
        'module_access' => Module::values(),
    ]);
}

/**
 * An album with photos in it, which is what both public pages require.
 */
function communityAlbum(array $attributes = [], int $photos = 2): GalleryAlbum
{
    $album = GalleryAlbum::factory()->create($attributes);

    GalleryImage::factory()->count($photos)->sequence(
        fn ($sequence): array => ['sort_order' => $sequence->index + 1]
    )->create(['gallery_album_id' => $album->id]);

    return $album;
}

// --- The public page ---

test('the community services page lists published csr albums newest event first', function () {
    communityAlbum(['title' => 'Clean-up Drive', 'category' => 'csr', 'event_date' => '2025-03-01']);
    communityAlbum(['title' => 'Feeding Programme', 'category' => 'csr', 'event_date' => '2026-05-01'], 3);

    $this->get(route('community.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('public/Community/Index')
            ->has('albums', 2)
            ->where('albums.0.title', 'Feeding Programme')
            ->where('albums.0.photos_count', 3)
            ->where('totalPhotos', 5)
        );
});

test('culture albums stay off the community page and outreach stays off the culture page', function () {
    communityAlbum(['title' => 'Christmas Party']);
    communityAlbum(['title' => 'Feeding Programme', 'category' => 'csr']);

    $this->get(route('community.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('albums', 1)
            ->where('albums.0.title', 'Feeding Programme')
        );

    $this->get(route('life.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('albums', 1)
            ->where('albums.0.title', 'Christmas Party')
        );
});

test('an album cannot be opened under the other page url', function () {
    $outreach = communityAlbum(['category' => 'csr']);
    $culture = communityAlbum();

    // Slugs are unique table-wide, so both resolve to a model. Neither is the
    // other page's to render.
    $this->get(route('life.show', $outreach))->assertNotFound();
    $this->get(route('community.show', $culture))->assertNotFound();

    $this->get(route('community.show', $outreach))->assertOk();
    $this->get(route('life.show', $culture))->assertOk();
});

test('a community album page serves thumbnails for the grid and full images for the lightbox', function () {
    $album = communityAlbum(['category' => 'csr'], 3);

    $this->get(route('community.show', $album))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('public/Community/Show')
            ->has('album.photos', 3)
            ->where('album.photos.0.src', fn (string $src): bool => str_contains($src, 'gallery-thumbs'))
            ->where('album.photos.0.full', fn (string $full): bool => ! str_contains($full, 'gallery-thumbs'))
        );
});

test('a draft community album 404s for the public but previews for site managers', function () {
    $album = communityAlbum(['category' => 'csr', 'is_published' => false]);

    $this->get(route('community.show', $album))->assertNotFound();

    $this->actingAs(communitySiteManager())
        ->get(route('community.show', $album))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('isPreview', true));
});

test('suggested albums come from the same page, never the other one', function () {
    $album = communityAlbum(['category' => 'csr']);
    communityAlbum(['title' => 'Tree Planting', 'category' => 'csr']);
    communityAlbum(['title' => 'Christmas Party']);

    $this->get(route('community.show', $album))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('more', 1)
            ->where('more.0.title', 'Tree Planting')
        );
});

// --- Admin ---

test('a site manager can create a community album from the csr tab', function () {
    $this->actingAs(communitySiteManager())
        ->post(route('admin.gallery.store'), [
            'title' => 'Feeding Programme 2026',
            'category' => 'csr',
        ])
        ->assertRedirect();

    expect(GalleryAlbum::first()->category)->toBe(GalleryCategory::Csr);
});

test('an album must say which public page it belongs to', function () {
    $this->actingAs(communitySiteManager())
        ->post(route('admin.gallery.store'), ['title' => 'Homeless', 'category' => 'newsletter'])
        ->assertSessionHasErrors('category');

    expect(GalleryAlbum::count())->toBe(0);
});

test('an album posted to the wrong page can be moved, and its url moves with it', function () {
    $album = communityAlbum(['title' => 'Relief Drive']);

    $this->actingAs(communitySiteManager())
        ->put(route('admin.gallery.update', $album), [
            'title' => 'Relief Drive',
            'category' => 'csr',
        ]);

    expect($album->fresh()->category)->toBe(GalleryCategory::Csr);

    $this->get(route('community.show', $album))->assertOk();
    $this->get(route('life.show', $album))->assertNotFound();
});

test('published community albums appear in the sitemap under their own path', function () {
    communityAlbum(['category' => 'csr', 'slug' => 'feeding-programme']);
    communityAlbum(['category' => 'csr', 'slug' => 'hidden-drive', 'is_published' => false]);

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee('/community-services</loc>', false)
        ->assertSee('/community-services/feeding-programme')
        ->assertDontSee('/community-services/hidden-drive')
        // The outreach album must not also be claimed by the culture page.
        ->assertDontSee('/life-at-corepath/feeding-programme');
});
