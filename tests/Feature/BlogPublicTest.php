<?php

use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PostTag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    config()->set('seo.defaults.site_url', 'https://corepathbpo.com');
});

test('the blog index lists live posts newest first', function () {
    Post::factory()->create(['title' => 'Older', 'published_at' => now()->subWeek()]);
    Post::factory()->create(['title' => 'Newer', 'published_at' => now()->subDay()]);

    $this
        ->get(route('blog.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/Blog/Index')
            ->has('posts.data', 2)
            ->where('posts.data.0.title', 'Newer')
            ->where('posts.data.1.title', 'Older')
        );
});

/**
 * Drafts and scheduled posts are the two ways an article can exist without
 * being ready for the public; neither may leak onto the site.
 */
test('drafts and scheduled posts stay off the blog index', function () {
    Post::factory()->create(['title' => 'Live']);
    Post::factory()->draft()->create(['title' => 'Draft']);
    Post::factory()->scheduled()->create(['title' => 'Scheduled']);

    $this
        ->get(route('blog.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('posts.data', 1)
            ->where('posts.data.0.title', 'Live')
        );
});

test('a scheduled post appears once its publish date passes', function () {
    $post = Post::factory()->scheduled()->create(['title' => 'Scheduled']);

    $this->get(route('blog.show', $post))->assertNotFound();

    $this->travelTo(now()->addWeeks(2));

    $this->get(route('blog.show', $post))->assertOk();
});

test('a single article renders with its author, categories, and tags', function () {
    $category = PostCategory::factory()->create(['name' => 'Offshore Staffing']);
    $tag = PostTag::factory()->create(['name' => 'Hiring']);
    $post = Post::factory()->create(['title' => 'How we hire']);
    $post->categories()->attach($category);
    $post->tags()->attach($tag);

    $this
        ->get(route('blog.show', $post))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/Blog/Show')
            ->where('post.title', 'How we hire')
            ->where('post.categories.0.name', 'Offshore Staffing')
            ->where('post.tags.0', 'Hiring')
            ->has('post.author_name')
            ->has('post.reading_minutes')
        );
});

test('a guest author is credited on the public article', function () {
    $post = Post::factory()->guestAuthored('Jane Dela Cruz')->create();

    $this
        ->get(route('blog.show', $post))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('post.author_name', 'Jane Dela Cruz')
        );
});

/**
 * With nobody to credit, the article is the company's own -- so the schema must
 * say Organization rather than name an empty Person.
 */
test('an unattributed article credits the organization in its schema', function () {
    $post = Post::factory()->unattributed()->create();

    $body = $this->get(route('blog.show', $post))->assertOk()->getContent();

    expect($body)
        ->toContain('"author":{"@type":"Organization","name":"CorePathBPO.com"}');
});

test('a guest author appears as a Person in the article schema', function () {
    $post = Post::factory()->guestAuthored('Jane Dela Cruz')->create();

    $body = $this->get(route('blog.show', $post))->assertOk()->getContent();

    expect($body)
        ->toContain('"author":{"@type":"Person","name":"Jane Dela Cruz"}');
});

test('a draft article is not reachable by URL', function () {
    $post = Post::factory()->draft()->create();

    $this->get(route('blog.show', $post))->assertNotFound();
});

test('viewing an article increments its view count', function () {
    $post = Post::factory()->create(['views' => 0]);

    $this->get(route('blog.show', $post))->assertOk();

    expect($post->fresh()->views)->toBe(1);
});

test('someone who manages the blog can preview a draft', function () {
    $admin = User::factory()->admin()->create();
    $draft = Post::factory()->draft()->create();
    $scheduled = Post::factory()->scheduled()->create();

    $this
        ->actingAs($admin)
        ->get(route('blog.show', $draft))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('isPreview', true)
            ->where('previewStatus', 'Draft')
        );

    $this
        ->actingAs($admin)
        ->get(route('blog.show', $scheduled))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('previewStatus', 'Scheduled')
        );
});

test('a live article is not flagged as a preview', function () {
    $post = Post::factory()->create();

    $this
        ->get(route('blog.show', $post))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('isPreview', false));
});

/**
 * Preview is for whoever manages the blog. To anyone else an unpublished
 * article must stay a 404, so its existence never leaks.
 */
test('preview is refused to everyone without blog access', function () {
    $draft = Post::factory()->draft()->create();

    $this->get(route('blog.show', $draft))->assertNotFound();

    $this
        ->actingAs(User::factory()->create(['is_admin' => false]))
        ->get(route('blog.show', $draft))
        ->assertNotFound();

    $this
        ->actingAs(User::factory()->withModules(['hr'])->create())
        ->get(route('blog.show', $draft))
        ->assertNotFound();
});

/**
 * The view count is what an editor judges an article by, so their own reads --
 * and their previews -- must not inflate it.
 */
test('an editor reading their own article does not raise its view count', function () {
    $admin = User::factory()->admin()->create();
    $post = Post::factory()->create(['views' => 0]);
    $draft = Post::factory()->draft()->create(['views' => 0]);

    $this->actingAs($admin)->get(route('blog.show', $post))->assertOk();
    $this->actingAs($admin)->get(route('blog.show', $draft))->assertOk();

    expect($post->fresh()->views)->toBe(0)
        ->and($draft->fresh()->views)->toBe(0);
});

test('the blog index can be filtered by category', function () {
    $category = PostCategory::factory()->create(['slug' => 'staffing']);
    $inCategory = Post::factory()->create(['title' => 'Filed under staffing']);
    $inCategory->categories()->attach($category);
    Post::factory()->create(['title' => 'Uncategorised']);

    $this
        ->get(route('blog.index', ['category' => 'staffing']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('posts.data', 1)
            ->where('posts.data.0.title', 'Filed under staffing')
        );
});

test('the blog index can be searched', function () {
    Post::factory()->create(['title' => 'Payroll basics']);
    Post::factory()->create(['title' => 'Hiring abroad']);

    $this
        ->get(route('blog.index', ['search' => 'Payroll']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('posts.data', 1)
            ->where('posts.data.0.title', 'Payroll basics')
        );
});

/**
 * A category with nothing live behind it is a dead end for a reader, so the
 * public filter bar must not offer it.
 */
test('the filter bar only offers categories that have live posts', function () {
    $used = PostCategory::factory()->create(['name' => 'Used']);
    PostCategory::factory()->create(['name' => 'Empty']);
    $draftOnly = PostCategory::factory()->create(['name' => 'Drafts only']);

    Post::factory()->create()->categories()->attach($used);
    Post::factory()->draft()->create()->categories()->attach($draftOnly);

    $this
        ->get(route('blog.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('categories', 1)
            ->where('categories.0.name', 'Used')
        );
});

test('a featured post is pinned above the index but not while filtering', function () {
    Post::factory()->featured()->create(['title' => 'Pinned']);
    Post::factory()->create(['title' => 'Regular']);

    $this
        ->get(route('blog.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('featured.title', 'Pinned'));

    $this
        ->get(route('blog.index', ['search' => 'Regular']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('featured', null));
});

test('an article suggests related reading without repeating itself', function () {
    $category = PostCategory::factory()->create();
    $post = Post::factory()->create(['title' => 'The one being read']);
    $post->categories()->attach($category);

    Post::factory()->count(2)->create()->each(
        fn (Post $other) => $other->categories()->attach($category)
    );

    $this
        ->get(route('blog.show', $post))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('related', 2)
            ->where('related.0.title', fn (string $title) => $title !== 'The one being read')
        );
});

test('live articles are listed in the sitemap and drafts are not', function () {
    Post::factory()->create(['slug' => 'live-article']);
    Post::factory()->draft()->create(['slug' => 'draft-article']);

    $body = $this->get('/sitemap.xml')->assertOk()->getContent();

    expect($body)
        ->toContain('<loc>https://corepathbpo.com/blog</loc>')
        ->toContain('<loc>https://corepathbpo.com/blog/live-article</loc>')
        ->not->toContain('draft-article');
});

/**
 * SSR is off, so a crawler only reads what Blade renders. If the article's own
 * title, description, and schema are not in that HTML, the blog is invisible to
 * search no matter what the Vue layout does after hydration.
 */
test('an article renders its own SEO metadata server-side', function () {
    $category = PostCategory::factory()->create(['name' => 'Offshore Staffing']);
    $post = Post::factory()->create([
        'title' => 'Structured data matters',
        'slug' => 'structured-data-matters',
        'meta_description' => 'Why schema markup earns richer search results.',
    ]);
    $post->categories()->attach($category);

    $body = $this->get(route('blog.show', $post))->assertOk()->getContent();

    expect($body)
        ->toContain('<title data-inertia>Structured data matters | CorePathBPO.com</title>')
        ->toContain('Why schema markup earns richer search results.')
        ->toContain('property="og:type" content="article"')
        ->toContain('href="https://corepathbpo.com/blog/structured-data-matters"')
        ->toContain('"@type":"BlogPosting"')
        ->toContain('"headline":"Structured data matters"')
        ->toContain('"articleSection":["Offshore Staffing"]');
});

/**
 * The override is shared onto the view, which outlives the request in a test
 * suite that reuses the container. A page that sets no override must fall back
 * to config/seo.php rather than inherit the last article's title.
 */
test('article SEO does not leak onto other pages', function () {
    $post = Post::factory()->create(['title' => 'Structured data matters']);

    $this->get(route('blog.show', $post))->assertOk();

    $body = $this->get(route('about'))->assertOk()->getContent();

    expect($body)
        ->toContain('<title data-inertia>About | CorePathBPO</title>')
        ->not->toContain('BlogPosting');
});
