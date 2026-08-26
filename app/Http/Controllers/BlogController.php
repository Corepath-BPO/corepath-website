<?php

namespace App\Http\Controllers;

use App\Enums\Module;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\User;
use App\Support\ArticleBody;
use App\Support\ArticleChecklist;
use App\Support\CaseStudyLinks;
use App\Support\ServiceLinks;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BlogController extends Controller
{
    /**
     * Articles per page on the public index.
     */
    private const PER_PAGE = 9;

    public function index(Request $request): Response
    {
        $categorySlug = $request->string('category')->value();
        $search = trim($request->string('search')->value());

        $category = $categorySlug !== ''
            ? PostCategory::query()->where('slug', $categorySlug)->first()
            : null;

        return Inertia::render('public/Blog/Index', [
            'filters' => [
                'category' => $category?->slug,
                'search' => $search,
            ],
            'categories' => PostCategory::query()
                // Categories with nothing live behind them are dead ends for a
                // reader, so the public filter bar leaves them out.
                ->whereHas('posts', fn (Builder $query) => $query->live())
                ->withCount(['posts' => fn (Builder $query) => $query->live()])
                ->orderBy('name')
                ->get()
                ->map(fn (PostCategory $item): array => [
                    'name' => $item->name,
                    'slug' => $item->slug,
                    'posts_count' => $item->posts_count,
                ]),
            // Only on the unfiltered first page: a "featured" article pinned
            // above search results would look like a result that ignored the
            // search.
            'featured' => $this->featured($category, $search, $request->integer('page', 1)),
            'posts' => Post::query()
                ->live()
                ->with(['author:id,name', 'categories:id,name,slug'])
                ->when($category !== null, fn (Builder $query) => $query
                    ->whereHas('categories', fn (Builder $inner) => $inner->whereKey($category->id)))
                ->when($search !== '', fn (Builder $query) => $query->where(
                    fn (Builder $inner) => $inner
                        ->where('title', 'like', "%{$search}%")
                        ->orWhere('excerpt', 'like', "%{$search}%")
                ))
                ->latest('published_at')
                ->paginate(self::PER_PAGE)
                ->withQueryString()
                ->through(fn (Post $post): array => $this->card($post)),
        ]);
    }

    public function show(Request $request, Post $post): Response
    {
        // Whoever manages the blog can open a draft or a scheduled post to see
        // how it will read. To everyone else an unpublished article does not
        // exist -- the same 404 a bad slug gets, so its existence never leaks.
        $canPreview = $request->user()?->canAccessModule(Module::Company) === true;

        abort_unless($post->isLive() || $canPreview, 404);

        $post->load([
            // The byline box needs more of the author than the card does: a
            // photo, the credential under their name, and the bio they wrote.
            'author:id,name,photo_path,author_title,author_bio',
            'author.employee:id,user_id,position_id',
            'author.employee.position:id,title',
            'categories:id,name,slug',
            'tags:id,name,slug',
        ]);

        // Public reads only. An editor checking their own article, or previewing
        // an unpublished one, must not inflate the number they are reading --
        // the same rule TrackPageView applies by ignoring authenticated users.
        if ($request->user() === null) {
            $post->increment('views');
        }

        $this->shareArticleSeo($request, $post);

        $body = ArticleBody::split($post->body);

        return Inertia::render('public/Blog/Show', [
            // Drives the banner that stops a preview being mistaken for the
            // live article.
            'isPreview' => ! $post->isLive(),
            'previewStatus' => $post->statusLabel(),
            'post' => [
                'title' => $post->title,
                'slug' => $post->slug,
                'excerpt' => $post->excerpt,
                // Split rather than sent whole so the page can place the
                // mid-article offer between two blocks instead of on top of
                // one. `body_after` is empty on an article too short to break.
                'body_before' => $body['before'],
                'body_after' => $body['after'],
                'cover_path' => $post->cover_path,
                'cover_alt' => $post->cover_alt ?: $post->title,
                'meta_title' => $post->meta_title,
                'meta_description' => $post->meta_description ?: $post->teaser(160),
                'author_name' => $post->byline(),
                'reading_minutes' => $post->readingMinutes(),
                'published_at' => $post->published_at?->toFormattedDateString(),
                'published_at_iso' => $post->published_at?->toIso8601String(),
                'updated_at_iso' => $post->updated_at?->toIso8601String(),
                // Only shown when the article has actually been revised since
                // it went live -- see Post::wasRevised().
                'updated_at' => $post->wasRevised() ? $post->updated_at?->toFormattedDateString() : null,
                'categories' => $post->categories
                    ->map(fn (PostCategory $category): array => [
                        'name' => $category->name,
                        'slug' => $category->slug,
                    ])
                    ->all(),
                'tags' => $post->tags->pluck('name')->all(),
            ],
            'author' => $this->authorProfile($post),
            'serviceLinks' => ServiceLinks::resolve($post->service_links),
            'caseStudy' => CaseStudyLinks::find($post->case_study_slug),
            'checklist' => ArticleChecklist::find($post->checklist_key),
            'related' => $this->related($post),
        ]);
    }

    /**
     * The byline box under the article, or null when there is nothing to put
     * in one.
     *
     * A box holding nothing but the name the hero already showed is repetition
     * dressed as credibility, so it is only worth rendering once the author
     * carries a photo, a credential, or a bio. A guest byline has none of
     * those -- there is no account behind it to hold them.
     *
     * @return array{name: string, title: string|null, bio: string|null, photo: string|null}|null
     */
    private function authorProfile(Post $post): ?array
    {
        $author = $post->author;

        if (! $author instanceof User || trim((string) $post->author_name) !== '') {
            return null;
        }

        $title = $author->authorTitle();
        $bio = trim((string) $author->author_bio) ?: null;

        if ($title === null && $bio === null && $author->photo_path === null) {
            return null;
        }

        return [
            'name' => $author->name,
            'title' => $title,
            'bio' => $bio,
            'photo' => $author->photo_path,
        ];
    }

    /**
     * Put this article's title, description, image, and BlogPosting schema in
     * the page head.
     *
     * Server-side rather than in the Vue layout because SSR is disabled: a
     * crawler only ever sees what Blade renders, so metadata added after
     * hydration would be metadata no search engine reads.
     *
     * Carried on the request rather than shared onto the view, because shared
     * view data outlives the request -- under a long-lived worker the next page
     * served would inherit this article's title and schema.
     */
    private function shareArticleSeo(Request $request, Post $post): void
    {
        $siteUrl = rtrim(config('seo.defaults.site_url'), '/');
        $url = $siteUrl.route('blog.show', $post, false);
        $description = $post->meta_description ?: $post->teaser(160);
        $image = $post->cover_path !== null
            ? $siteUrl.$post->cover_path
            : $siteUrl.'/'.ltrim(config('seo.defaults.image'), '/');
        // An article credited to nobody is the company's own, so the byline
        // falls back to the organization rather than to an empty Person.
        $byline = $post->byline();

        $request->attributes->set('seoOverrides', [
            'title' => ($post->meta_title ?: $post->title).' | '.config('seo.defaults.site_name'),
            'description' => $description,
            'image' => $image,
            'canonical' => $url,
            'type' => 'article',
            // Matches the trail the article itself displays.
            'breadcrumbs' => [
                ['name' => 'Blog', 'url' => $siteUrl.route('blog.index', [], false)],
                ['name' => $post->title, 'url' => $url],
            ],
            'schema' => array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'BlogPosting',
                'headline' => $post->title,
                'description' => $description,
                'image' => $image,
                'url' => $url,
                'datePublished' => $post->published_at?->toIso8601String(),
                'dateModified' => $post->updated_at?->toIso8601String(),
                'author' => [
                    '@type' => $byline !== null ? 'Person' : 'Organization',
                    'name' => $byline ?? config('seo.defaults.site_name'),
                ],
                'publisher' => ['@id' => $siteUrl.'/#organization'],
                'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
                'articleSection' => $post->categories->pluck('name')->all(),
                'keywords' => implode(', ', $post->tags->pluck('name')->all()),
            ], fn ($value): bool => $value !== null && $value !== '' && $value !== []),
        ]);
    }

    /**
     * The pinned article for the top of the index, if there is one to pin.
     *
     * @return array<string, mixed>|null
     */
    private function featured(?PostCategory $category, string $search, int $page): ?array
    {
        if ($category !== null || $search !== '' || $page > 1) {
            return null;
        }

        $post = Post::query()
            ->live()
            ->where('is_featured', true)
            ->with(['author:id,name', 'categories:id,name,slug'])
            ->latest('published_at')
            ->first();

        return $post !== null ? $this->card($post) : null;
    }

    /**
     * Up to three other live articles sharing a category with this one, topped
     * up with recent posts so the section is never left half-empty.
     *
     * @return list<array<string, mixed>>
     */
    private function related(Post $post): array
    {
        $categoryIds = $post->categories->pluck('id');

        $related = Post::query()
            ->live()
            ->whereKeyNot($post->id)
            ->when($categoryIds->isNotEmpty(), fn (Builder $query) => $query
                ->whereHas('categories', fn (Builder $inner) => $inner->whereKey($categoryIds)))
            ->with(['author:id,name', 'categories:id,name,slug'])
            ->latest('published_at')
            ->limit(3)
            ->get();

        if ($related->count() < 3) {
            $related = $related->concat(
                Post::query()
                    ->live()
                    ->whereKeyNot($post->id)
                    ->whereKeyNot($related->modelKeys())
                    ->with(['author:id,name', 'categories:id,name,slug'])
                    ->latest('published_at')
                    ->limit(3 - $related->count())
                    ->get()
            );
        }

        return $related->map(fn (Post $item): array => $this->card($item))->all();
    }

    /**
     * The shape every article card on the public site is rendered from.
     *
     * @return array<string, mixed>
     */
    private function card(Post $post): array
    {
        return [
            'title' => $post->title,
            'slug' => $post->slug,
            'excerpt' => $post->teaser(180),
            'cover_path' => $post->cover_path,
            'cover_alt' => $post->cover_alt ?: $post->title,
            'author_name' => $post->byline(),
            'reading_minutes' => $post->readingMinutes(),
            'published_at' => $post->published_at?->toFormattedDateString(),
            'categories' => $post->categories
                ->map(fn (PostCategory $category): array => [
                    'name' => $category->name,
                    'slug' => $category->slug,
                ])
                ->all(),
        ];
    }
}
