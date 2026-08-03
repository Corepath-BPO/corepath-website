<?php

use App\Enums\PostStatus;
use App\Models\PageView;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PostTag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/**
 * A valid post payload. Override whatever a test is actually about.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function postPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Building an offshore team',
        'body' => '<p>Everything you need to know.</p>',
        'status' => 'draft',
    ], $overrides);
}

test('admins can see the post list', function () {
    $admin = User::factory()->admin()->create();
    Post::factory()->create(['title' => 'Live article']);
    Post::factory()->draft()->create(['title' => 'Unfinished article']);

    $this
        ->actingAs($admin)
        ->get(route('admin.posts.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/posts/Index')
            ->has('posts.data', 2)
            ->where('counts.published', 1)
            ->where('counts.draft', 1)
        );
});

test('the post list can be narrowed to drafts', function () {
    $admin = User::factory()->admin()->create();
    Post::factory()->create(['title' => 'Live article']);
    Post::factory()->draft()->create(['title' => 'Unfinished article']);

    $this
        ->actingAs($admin)
        ->get(route('admin.posts.index', ['filter' => 'draft']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('posts.data', 1)
            ->where('posts.data.0.title', 'Unfinished article')
        );
});

test('the post list can be searched', function () {
    $admin = User::factory()->admin()->create();
    Post::factory()->create(['title' => 'Hiring in the Philippines']);
    Post::factory()->create(['title' => 'Payroll basics']);

    $this
        ->actingAs($admin)
        ->get(route('admin.posts.index', ['search' => 'Payroll']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('posts.data', 1)
            ->where('posts.data.0.title', 'Payroll basics')
        );
});

test('creating and editing a post use full pages, not dialogs', function () {
    $admin = User::factory()->admin()->create();
    $post = Post::factory()->create();

    $this
        ->actingAs($admin)
        ->get(route('admin.posts.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/posts/Create'));

    $this
        ->actingAs($admin)
        ->get(route('admin.posts.edit', $post))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/posts/Edit')
            ->where('post.id', $post->id)
        );
});

/**
 * The admin UI links by id, and Post::getRouteKeyName() is "slug", so these
 * routes bind {post:id} explicitly. Asserting through route() would hide a
 * regression -- it serializes the model to its route key and would keep
 * passing after the binding silently went back to slug. These use the literal
 * id-based URLs the Vue pages build.
 */
test('admin post routes resolve by id, not slug', function () {
    $admin = User::factory()->admin()->create();
    $post = Post::factory()->create(['slug' => 'a-slug-that-is-not-an-id']);

    $this->actingAs($admin)->get("/admin/posts/{$post->id}/edit")->assertOk();
    $this->actingAs($admin)->post("/admin/posts/{$post->id}/toggle")->assertRedirect();
    $this->actingAs($admin)->delete("/admin/posts/{$post->id}")->assertRedirect();

    expect(Post::count())->toBe(0);
});

test('admin category routes resolve by id, not slug', function () {
    $admin = User::factory()->admin()->create();
    $category = PostCategory::factory()->create(['slug' => 'not-an-id']);

    $this
        ->actingAs($admin)
        ->put("/admin/post-categories/{$category->id}", ['name' => 'Renamed'])
        ->assertRedirect();

    expect($category->fresh()->name)->toBe('Renamed');

    $this->actingAs($admin)->delete("/admin/post-categories/{$category->id}")->assertRedirect();

    expect(PostCategory::count())->toBe(0);
});

test('the edit screen reports public traffic to the article', function () {
    $admin = User::factory()->admin()->create();
    $post = Post::factory()->create(['slug' => 'traffic-test']);

    // Two visits from one visitor, one from another, one of them older than
    // the seven-day window.
    PageView::factory()->count(2)->create(['path' => '/blog/traffic-test', 'ip_hash' => 'aaa']);
    PageView::factory()->create(['path' => '/blog/traffic-test', 'ip_hash' => 'bbb']);
    PageView::factory()->create([
        'path' => '/blog/traffic-test',
        'ip_hash' => 'ccc',
        'created_at' => now()->subDays(20),
    ]);
    // A different page's traffic must not be counted here.
    PageView::factory()->create(['path' => '/blog/another-post', 'ip_hash' => 'ddd']);

    $this
        ->actingAs($admin)
        ->get(route('admin.posts.edit', $post))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('analytics.views', 4)
            ->where('analytics.visitors', 3)
            ->where('analytics.views_7d', 3)
            ->where('analytics.views_30d', 4)
        );
});

test('admins can create a post with a cover image, categories, and tags', function () {
    Storage::fake('public');
    $admin = User::factory()->admin()->create();
    $category = PostCategory::factory()->create();

    $response = $this
        ->actingAs($admin)
        ->post(route('admin.posts.store'), postPayload([
            'excerpt' => 'A short teaser.',
            'cover' => UploadedFile::fake()->image('cover.jpg', 1200, 800),
            'cover_alt' => 'A team at work',
            'categories' => [$category->id],
            'tags' => ['Offshore Teams', 'Hiring'],
        ]));

    $post = Post::first();

    $response->assertSessionHasNoErrors()->assertRedirect(route('admin.posts.edit', $post));

    expect($post->title)->toBe('Building an offshore team')
        ->and($post->slug)->toBe('building-an-offshore-team')
        ->and($post->user_id)->toBe($admin->id)
        ->and($post->status)->toBe(PostStatus::Draft)
        ->and($post->cover_path)->toStartWith('/storage/post-covers/')
        ->and($post->categories)->toHaveCount(1)
        ->and($post->tags->pluck('name')->all())->toBe(['Offshore Teams', 'Hiring']);

    Storage::disk('public')->assertExists(
        str_replace('/storage/', '', $post->cover_path),
    );
});

test('a published post with no date given goes live immediately', function () {
    $admin = User::factory()->admin()->create();

    $this
        ->actingAs($admin)
        ->post(route('admin.posts.store'), postPayload(['status' => 'published']))
        ->assertSessionHasNoErrors();

    $post = Post::first();

    expect($post->published_at)->not->toBeNull()
        ->and($post->isLive())->toBeTrue();
});

test('a published post dated in the future is scheduled, not live', function () {
    $admin = User::factory()->admin()->create();

    $this
        ->actingAs($admin)
        ->post(route('admin.posts.store'), postPayload([
            'status' => 'published',
            'published_at' => now()->addWeek()->format('Y-m-d\TH:i'),
        ]))
        ->assertSessionHasNoErrors();

    $post = Post::first();

    expect($post->isLive())->toBeFalse()
        ->and($post->isScheduled())->toBeTrue()
        ->and($post->statusLabel())->toBe('Scheduled');
});

test('slugs are made unique rather than colliding', function () {
    $admin = User::factory()->admin()->create();
    Post::factory()->create(['slug' => 'building-an-offshore-team']);

    $this
        ->actingAs($admin)
        ->post(route('admin.posts.store'), postPayload())
        ->assertSessionHasNoErrors();

    expect(Post::latest('id')->first()->slug)->toBe('building-an-offshore-team-1');
});

/**
 * The slug is a live URL. Saving an edit that did not touch the title must not
 * quietly append a suffix and break every link to the article.
 */
test('saving a post without changing its title keeps the slug', function () {
    $admin = User::factory()->admin()->create();
    $post = Post::factory()->create(['title' => 'Payroll basics', 'slug' => 'payroll-basics']);

    $this
        ->actingAs($admin)
        ->put(route('admin.posts.update', $post), postPayload([
            'title' => 'Payroll basics',
            'body' => '<p>Revised.</p>',
            'status' => 'published',
        ]))
        ->assertSessionHasNoErrors();

    expect($post->fresh()->slug)->toBe('payroll-basics');
});

test('the article body is sanitized but keeps blog formatting', function () {
    $admin = User::factory()->admin()->create();

    $this
        ->actingAs($admin)
        ->post(route('admin.posts.store'), postPayload([
            'body' => '<h2>Heading</h2><p>Text</p><img src="/storage/post-images/a.webp" alt="A photo">'
                .'<blockquote>Quoted</blockquote><pre><code>code</code></pre><hr>'
                .'<script>alert("xss")</script><p onclick="steal()">Clean me</p>',
        ]))
        ->assertSessionHasNoErrors();

    $body = Post::first()->body;

    expect($body)
        ->toContain('<h2>Heading</h2>')
        ->toContain('/storage/post-images/a.webp')
        ->toContain('<blockquote>')
        ->toContain('<pre>')
        ->toContain('<hr')
        ->not->toContain('<script')
        ->not->toContain('onclick');
});

test('admins can replace a cover image and the old file is removed', function () {
    Storage::fake('public');
    $admin = User::factory()->admin()->create();

    $this
        ->actingAs($admin)
        ->post(route('admin.posts.store'), postPayload([
            'cover' => UploadedFile::fake()->image('first.jpg', 800, 600),
        ]));

    $post = Post::first();
    $firstPath = str_replace('/storage/', '', $post->cover_path);

    $this
        ->actingAs($admin)
        ->put(route('admin.posts.update', $post), postPayload([
            'cover' => UploadedFile::fake()->image('second.jpg', 800, 600),
        ]))
        ->assertSessionHasNoErrors();

    $post->refresh();

    expect($post->cover_path)->not->toBe('/storage/'.$firstPath);
    Storage::disk('public')->assertMissing($firstPath);
    Storage::disk('public')->assertExists(str_replace('/storage/', '', $post->cover_path));
});

test('admins can clear a cover image', function () {
    Storage::fake('public');
    $admin = User::factory()->admin()->create();

    $this
        ->actingAs($admin)
        ->post(route('admin.posts.store'), postPayload([
            'cover' => UploadedFile::fake()->image('cover.jpg', 800, 600),
        ]));

    $post = Post::first();
    $path = str_replace('/storage/', '', $post->cover_path);

    $this
        ->actingAs($admin)
        ->put(route('admin.posts.update', $post), postPayload(['remove_cover' => true]))
        ->assertSessionHasNoErrors();

    expect($post->fresh()->cover_path)->toBeNull();
    Storage::disk('public')->assertMissing($path);
});

test('a post can be published and unpublished from the list', function () {
    $admin = User::factory()->admin()->create();
    $post = Post::factory()->draft()->create();

    $this->actingAs($admin)->post(route('admin.posts.toggle', $post))->assertRedirect();

    expect($post->fresh()->isLive())->toBeTrue();

    $this->actingAs($admin)->post(route('admin.posts.toggle', $post))->assertRedirect();

    expect($post->fresh()->status)->toBe(PostStatus::Draft);
});

test('deleting a post removes its cover and taxonomy links', function () {
    Storage::fake('public');
    $admin = User::factory()->admin()->create();
    $category = PostCategory::factory()->create();

    $this
        ->actingAs($admin)
        ->post(route('admin.posts.store'), postPayload([
            'cover' => UploadedFile::fake()->image('cover.jpg', 800, 600),
            'categories' => [$category->id],
            'tags' => ['Hiring'],
        ]));

    $post = Post::first();
    $path = str_replace('/storage/', '', $post->cover_path);

    $this
        ->actingAs($admin)
        ->delete(route('admin.posts.destroy', $post))
        ->assertRedirect(route('admin.posts.index'));

    expect(Post::count())->toBe(0)
        ->and($category->fresh()->posts()->count())->toBe(0);

    Storage::disk('public')->assertMissing($path);
});

test('body images upload and answer with a public url', function () {
    Storage::fake('public');
    $admin = User::factory()->admin()->create();

    $response = $this
        ->actingAs($admin)
        ->post(route('admin.post-images.store'), [
            'image' => UploadedFile::fake()->image('inline.png', 900, 600),
        ]);

    $response->assertOk()->assertJsonStructure(['url']);

    $url = $response->json('url');

    expect($url)->toStartWith('/storage/post-images/');
    Storage::disk('public')->assertExists(str_replace('/storage/', '', $url));
});

test('body image uploads reject non-images', function () {
    Storage::fake('public');
    $admin = User::factory()->admin()->create();

    $this
        ->actingAs($admin)
        ->postJson(route('admin.post-images.store'), [
            'image' => UploadedFile::fake()->create('doc.pdf', 20, 'application/pdf'),
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('image');
});

test('admins can manage blog categories', function () {
    $admin = User::factory()->admin()->create();

    $this
        ->actingAs($admin)
        ->post(route('admin.post-categories.store'), ['name' => 'Offshore Staffing'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.post-categories.index'));

    $category = PostCategory::first();

    expect($category->slug)->toBe('offshore-staffing');

    $this
        ->actingAs($admin)
        ->put(route('admin.post-categories.update', $category), ['name' => 'Team Building'])
        ->assertSessionHasNoErrors();

    expect($category->fresh())->name->toBe('Team Building')->slug->toBe('team-building');
});

/**
 * A taxonomy change must never take articles down with it.
 */
test('deleting a category keeps its posts', function () {
    $admin = User::factory()->admin()->create();
    $category = PostCategory::factory()->create();
    $post = Post::factory()->create();
    $post->categories()->attach($category);

    $this
        ->actingAs($admin)
        ->delete(route('admin.post-categories.destroy', $category))
        ->assertRedirect(route('admin.post-categories.index'));

    expect(PostCategory::count())->toBe(0)
        ->and($post->fresh())->not->toBeNull()
        ->and($post->fresh()->categories)->toHaveCount(0);
});

test('tags differing only in case or spacing reuse one tag', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.posts.store'), postPayload([
        'tags' => ['Remote Work'],
    ]));

    $this->actingAs($admin)->post(route('admin.posts.store'), postPayload([
        'title' => 'Another article',
        'tags' => ['remote work'],
    ]));

    expect(PostTag::count())->toBe(1);
});

test('the byline defaults to the writer but can be reassigned', function () {
    $admin = User::factory()->admin()->create(['name' => 'Original Writer']);
    $other = User::factory()->create(['name' => 'Someone Else']);

    $this
        ->actingAs($admin)
        ->post(route('admin.posts.store'), postPayload(['user_id' => $admin->id]))
        ->assertSessionHasNoErrors();

    $post = Post::first();

    expect($post->byline())->toBe('Original Writer');

    $this
        ->actingAs($admin)
        ->put(route('admin.posts.update', $post), postPayload(['user_id' => $other->id]))
        ->assertSessionHasNoErrors();

    expect($post->fresh()->byline())->toBe('Someone Else');
});

test('a post can credit a guest author who has no account', function () {
    $admin = User::factory()->admin()->create();

    $this
        ->actingAs($admin)
        ->post(route('admin.posts.store'), postPayload([
            'user_id' => null,
            'author_name' => 'Jane Dela Cruz',
        ]))
        ->assertSessionHasNoErrors();

    $post = Post::first();

    expect($post->user_id)->toBeNull()
        ->and($post->author_name)->toBe('Jane Dela Cruz')
        ->and($post->byline())->toBe('Jane Dela Cruz');
});

/**
 * A typed name is an explicit override, so it wins over whatever user the post
 * happens to be linked to.
 */
test('a guest name takes precedence over the linked user', function () {
    $post = Post::factory()->create(['author_name' => 'Guest Byline']);

    expect($post->byline())->toBe('Guest Byline');
});

test('a post can be left with no author at all', function () {
    $admin = User::factory()->admin()->create();

    $this
        ->actingAs($admin)
        ->post(route('admin.posts.store'), postPayload([
            'user_id' => null,
            'author_name' => null,
        ]))
        ->assertSessionHasNoErrors();

    expect(Post::first()->byline())->toBeNull();
});

test('an unknown author is rejected', function () {
    $admin = User::factory()->admin()->create();

    $this
        ->actingAs($admin)
        ->post(route('admin.posts.store'), postPayload(['user_id' => 99999]))
        ->assertSessionHasErrors('user_id');
});

/**
 * A byline is credit, not ownership. Someone leaving the company must not take
 * the articles they wrote down with them.
 */
test('deleting a user keeps their posts and clears the byline', function () {
    $admin = User::factory()->admin()->create();
    $author = User::factory()->create(['name' => 'Departing Author']);
    $post = Post::factory()->create(['user_id' => $author->id, 'title' => 'Still here']);

    $this
        ->actingAs($admin)
        ->delete(route('admin.users.destroy', $author))
        ->assertRedirect(route('admin.users.index'));

    $post->refresh();

    expect(Post::count())->toBe(1)
        ->and($post->title)->toBe('Still here')
        ->and($post->user_id)->toBeNull()
        ->and($post->byline())->toBeNull()
        ->and($post->isLive())->toBeTrue();
});

test('a post requires a title and a body', function () {
    $admin = User::factory()->admin()->create();

    $this
        ->actingAs($admin)
        ->post(route('admin.posts.store'), ['status' => 'draft'])
        ->assertSessionHasErrors(['title', 'body']);
});

test('admins without the company module cannot reach the blog', function () {
    $admin = User::factory()->withModules(['hr'])->create();

    $this->actingAs($admin)->get(route('admin.posts.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('admin.post-categories.index'))->assertForbidden();
});

test('non-admins cannot reach the blog admin', function () {
    $staff = User::factory()->create(['is_admin' => false]);

    $this->actingAs($staff)->get(route('admin.posts.index'))->assertForbidden();
});

test('guests are redirected to login', function () {
    $this->get(route('admin.posts.index'))->assertRedirect(route('login'));
});
