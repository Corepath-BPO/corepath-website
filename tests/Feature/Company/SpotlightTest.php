<?php

use App\Models\Employee;
use App\Models\PageView;
use App\Models\Spotlight;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('public');
});

/**
 * @return array<string, mixed>
 */
function spotlightPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Meet Maria, our Lead Accountant',
        'image' => UploadedFile::fake()->image('maria.png', 1080, 1350),
        'featured_on' => '2026-10-01',
        'is_published' => true,
    ], $overrides);
}

test('visitors see published spotlights, newest feature first', function () {
    Spotlight::factory()->create(['title' => 'Older', 'featured_on' => '2026-08-01']);
    Spotlight::factory()->create(['title' => 'Newest', 'featured_on' => '2026-10-01']);
    Spotlight::factory()->draft()->create(['title' => 'Not ready', 'featured_on' => '2026-12-01']);

    $this
        ->get(route('spotlight'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/Spotlight')
            ->has('spotlights', 2)
            ->where('spotlights.0.title', 'Newest')
            ->where('spotlights.0.featured', 'October 2026')
            ->where('spotlights.1.title', 'Older'));
});

test('site managers can publish a spotlight with a graphic', function () {
    $site = User::factory()->withModules(['company'])->create();
    $employee = Employee::factory()->create();

    $this
        ->actingAs($site)
        ->post(route('admin.spotlights.store'), spotlightPayload(['employee_id' => $employee->id]))
        ->assertRedirect(route('admin.spotlights.index'));

    $spotlight = Spotlight::sole();

    expect($spotlight->title)->toBe('Meet Maria, our Lead Accountant')
        ->and($spotlight->employee_id)->toBe($employee->id)
        ->and($spotlight->is_published)->toBeTrue()
        ->and($spotlight->created_by)->toBe($site->id);
    Storage::disk('public')->assertExists([
        str_replace('/storage/', '', $spotlight->image_path),
        str_replace('/storage/', '', $spotlight->thumb_path),
    ]);
});

test('a spotlight needs a title and a raster image', function () {
    $site = User::factory()->withModules(['company'])->create();

    $this
        ->actingAs($site)
        ->post(route('admin.spotlights.store'), spotlightPayload([
            'title' => '',
            'image' => UploadedFile::fake()->create('graphic.svg', 10, 'image/svg+xml'),
        ]))
        ->assertSessionHasErrors(['title', 'image']);

    expect(Spotlight::count())->toBe(0);
});

test('replacing the graphic removes the old files', function () {
    $site = User::factory()->withModules(['company'])->create();
    $this->actingAs($site)->post(route('admin.spotlights.store'), spotlightPayload());
    $spotlight = Spotlight::sole();
    $oldImage = str_replace('/storage/', '', $spotlight->image_path);

    $this
        ->actingAs($site)
        ->post(route('admin.spotlights.update', $spotlight), [
            '_method' => 'PUT',
            'title' => 'Renamed',
            'image' => UploadedFile::fake()->image('new.png', 800, 800),
            'featured_on' => '2026-10-02',
            'is_published' => false,
        ])
        ->assertRedirect(route('admin.spotlights.index'));

    $spotlight->refresh();

    expect($spotlight->title)->toBe('Renamed')
        ->and($spotlight->is_published)->toBeFalse();
    Storage::disk('public')->assertMissing($oldImage);
    Storage::disk('public')->assertExists(str_replace('/storage/', '', $spotlight->image_path));
});

test('editing without a new file keeps the graphic', function () {
    $spotlight = Spotlight::factory()->create();
    $site = User::factory()->withModules(['company'])->create();

    $this
        ->actingAs($site)
        ->put(route('admin.spotlights.update', $spotlight), [
            'title' => 'Renamed',
            'featured_on' => '2026-10-02',
            'is_published' => true,
        ])
        ->assertRedirect(route('admin.spotlights.index'));

    expect($spotlight->fresh()->image_path)->toBe($spotlight->image_path);
});

test('deleting a spotlight removes its graphic', function () {
    $site = User::factory()->withModules(['company'])->create();
    $this->actingAs($site)->post(route('admin.spotlights.store'), spotlightPayload());
    $spotlight = Spotlight::sole();

    $this
        ->actingAs($site)
        ->delete(route('admin.spotlights.destroy', $spotlight))
        ->assertRedirect(route('admin.spotlights.index'));

    expect(Spotlight::count())->toBe(0);
    Storage::disk('public')->assertMissing(str_replace('/storage/', '', $spotlight->image_path));
    Storage::disk('public')->assertMissing(str_replace('/storage/', '', $spotlight->thumb_path));
});

test('only the company module manages spotlights', function () {
    $hr = User::factory()->withModules(['hr'])->create();

    $this->actingAs($hr)->get(route('admin.spotlights.index'))->assertForbidden();
    $this->actingAs($hr)->post(route('admin.spotlights.store'), spotlightPayload())->assertForbidden();
    $this->actingAs(User::factory()->staff()->create())->get(route('admin.spotlights.index'))->assertForbidden();

    expect(Spotlight::count())->toBe(0);
});

test('a spotlight gets a slug that survives a title edit', function () {
    $first = Spotlight::factory()->create(['title' => 'Meet Maria']);
    $second = Spotlight::factory()->create(['title' => 'Meet Maria']);

    expect($first->slug)->toBe('meet-maria')
        ->and($second->slug)->toBe('meet-maria-2');

    $this
        ->actingAs(User::factory()->withModules(['company'])->create())
        ->put(route('admin.spotlights.update', $first), [
            'title' => 'Meet Maria, our Lead Accountant',
            'featured_on' => '2026-10-02',
            'is_published' => true,
        ]);

    expect($first->fresh()->slug)->toBe('meet-maria');
});

test('a spotlight has its own address that opens it and previews its graphic', function () {
    config()->set('seo.defaults.site_url', 'https://corepathbpo.com');
    $spotlight = Spotlight::factory()->create([
        'title' => 'Meet Maria',
        'image_path' => '/storage/spotlights/maria.webp',
    ]);

    $this
        ->get('/spotlight/meet-maria')
        ->assertOk()
        ->assertSee('<meta data-inertia head-key="og:image" property="og:image" content="https://corepathbpo.com/storage/spotlights/maria.webp">', false)
        ->assertSee('https://corepathbpo.com/spotlight/meet-maria', false)
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/Spotlight')
            ->where('openSlug', 'meet-maria')
            ->where('spotlights.0.url', '/spotlight/meet-maria')
            ->where('spotlights.0.share_url', 'https://corepathbpo.com/spotlight/meet-maria'));

    expect($spotlight->publicPath())->toBe('/spotlight/meet-maria');
});

test('a draft spotlight has no public address', function () {
    Spotlight::factory()->draft()->create(['title' => 'Not ready']);

    $this->get('/spotlight/not-ready')->assertNotFound();
});

test('opening a spotlight is counted as a view of its address', function () {
    Spotlight::factory()->create(['title' => 'Meet Maria']);

    $this
        ->withHeader('User-Agent', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36')
        ->get('/spotlight/meet-maria')
        ->assertOk();

    expect(PageView::query()->where('path', '/spotlight/meet-maria')->count())->toBe(1);
});

test('site managers see each spotlight\'s views', function () {
    $maria = Spotlight::factory()->create(['title' => 'Meet Maria']);
    Spotlight::factory()->create(['title' => 'Meet Joel']);
    PageView::factory()->count(2)->create(['path' => '/spotlight/meet-maria', 'ip_hash' => 'aaa']);
    PageView::factory()->create(['path' => '/spotlight/meet-maria', 'ip_hash' => 'bbb', 'created_at' => now()->subDays(45)]);

    $this
        ->actingAs(User::factory()->withModules(['company'])->create())
        ->get(route('admin.spotlights.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('spotlights', fn ($spotlights) => collect($spotlights)->firstWhere('id', $maria->id)['stats'] === ['views' => 3, 'views_30d' => 2, 'visitors' => 2]
                && collect($spotlights)->firstWhere('title', 'Meet Joel')['stats'] === ['views' => 0, 'views_30d' => 0, 'visitors' => 0]));
});

test('the sitemap lists published spotlights at their own address', function () {
    config()->set('seo.defaults.site_url', 'https://corepathbpo.com');
    Spotlight::factory()->create(['title' => 'Meet Maria']);
    Spotlight::factory()->draft()->create(['title' => 'Not ready']);

    $this
        ->get('/sitemap.xml')
        ->assertOk()
        ->assertSee('https://corepathbpo.com/spotlight/meet-maria', false)
        ->assertDontSee('not-ready', false);
});
