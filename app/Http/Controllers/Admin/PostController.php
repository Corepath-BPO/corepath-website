<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PostStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Models\PageView;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PostTag;
use App\Models\User;
use App\Support\ArticleChecklist;
use App\Support\CaseStudyLinks;
use App\Support\ImageStorage;
use App\Support\ServiceLinks;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Stevebauman\Purify\Facades\Purify;

class PostController extends Controller
{
    /**
     * How many posts one page of the admin list holds.
     */
    private const PER_PAGE = 12;

    public function index(Request $request): Response
    {
        $filter = $request->string('filter')->value() ?: 'all';
        $search = trim($request->string('search')->value());
        $categoryId = $request->integer('category') ?: null;

        return Inertia::render('admin/posts/Index', [
            'filters' => [
                'filter' => $filter,
                'search' => $search,
                'category' => $categoryId,
            ],
            'counts' => $this->counts(),
            'categories' => PostCategory::query()
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (PostCategory $category): array => [
                    'id' => $category->id,
                    'name' => $category->name,
                ]),
            'posts' => $this->listQuery($filter, $search, $categoryId)
                ->paginate(self::PER_PAGE)
                ->withQueryString()
                ->through(fn (Post $post): array => [
                    'id' => $post->id,
                    'title' => $post->title,
                    'slug' => $post->slug,
                    'excerpt' => $post->teaser(140),
                    'cover_path' => $post->cover_path,
                    'status' => $post->status->value,
                    'status_label' => $post->statusLabel(),
                    'is_live' => $post->isLive(),
                    'is_featured' => $post->is_featured,
                    'author_name' => $post->byline(),
                    'categories' => $post->categories->pluck('name')->all(),
                    'views' => $post->views,
                    'reading_minutes' => $post->readingMinutes(),
                    'published_at' => $post->published_at?->toDayDateTimeString(),
                    'updated_at' => $post->updated_at?->diffForHumans(),
                ]),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('admin/posts/Create', [
            'categories' => $this->categoryOptions(),
            'tagSuggestions' => $this->tagSuggestions(),
            'authors' => $this->authorOptions(),
            ...$this->conversionOptions(),
            // Whoever is writing is the obvious default byline; they can pick
            // someone else, type a guest name, or clear it.
            'defaultAuthorId' => $request->user()->id,
        ]);
    }

    public function edit(Post $post): Response
    {
        $post->load(['categories:id', 'tags:id,name', 'author:id,name']);

        return Inertia::render('admin/posts/Edit', [
            'post' => [
                'id' => $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'excerpt' => $post->excerpt,
                'body' => $post->body,
                'cover_path' => $post->cover_path,
                'cover_alt' => $post->cover_alt,
                'status' => $post->status->value,
                'status_label' => $post->statusLabel(),
                'is_live' => $post->isLive(),
                // datetime-local wants "Y-m-dTH:i" and nothing else.
                'published_at' => $post->published_at?->format('Y-m-d\TH:i'),
                'is_featured' => $post->is_featured,
                'meta_title' => $post->meta_title,
                'meta_description' => $post->meta_description,
                'categories' => $post->categories->pluck('id')->all(),
                'tags' => $post->tags->pluck('name')->all(),
                'service_links' => $post->service_links ?? [],
                'case_study_slug' => $post->case_study_slug,
                'checklist_key' => $post->checklist_key,
                'user_id' => $post->user_id,
                'author_name' => $post->author_name,
                'byline' => $post->byline(),
                'views' => $post->views,
                'created_at' => $post->created_at?->toFormattedDateString(),
            ],
            'categories' => $this->categoryOptions(),
            'tagSuggestions' => $this->tagSuggestions(),
            'authors' => $this->authorOptions(),
            'defaultAuthorId' => null,
            ...$this->conversionOptions(),
            'analytics' => $this->trafficFor($post),
        ]);
    }

    /**
     * Public traffic to this article.
     *
     * Counted from page_views by path, the same way CareerController reports on
     * a job posting -- there is no post id on a page view. TrackPageView ignores
     * authenticated users, so an editor rereading their own article does not
     * show up here.
     *
     * @return array{views: int, views_30d: int, views_7d: int, visitors: int, top_referrers: list<array{host: string, views: int}>}
     */
    private function trafficFor(Post $post): array
    {
        $path = '/blog/'.$post->slug;
        $views = PageView::query()->where('path', $path);

        return [
            'views' => (clone $views)->count(),
            'views_30d' => (clone $views)->where('created_at', '>=', now()->subDays(30))->count(),
            'views_7d' => (clone $views)->where('created_at', '>=', now()->subDays(7))->count(),
            // Distinct hashed IPs -- an approximation of people rather than page
            // loads, since the hash is all the tracker keeps.
            'visitors' => (clone $views)->distinct('ip_hash')->count('ip_hash'),
            'top_referrers' => (clone $views)
                ->whereNotNull('referer_host')
                ->selectRaw('referer_host, COUNT(*) as views')
                ->groupBy('referer_host')
                ->orderByDesc('views')
                ->limit(3)
                ->get()
                ->map(fn ($row): array => [
                    'host' => (string) $row->referer_host,
                    'views' => (int) $row->views,
                ])
                ->all(),
        ];
    }

    public function store(StorePostRequest $request): RedirectResponse
    {
        $data = $this->preparedData($request);
        $data['slug'] = Post::uniqueSlug($this->slugSource($request));

        // Credit the writer when the request says nothing about an author. A
        // request that sends an explicit null means "no byline" and is left
        // alone -- the two cases must not collapse into each other.
        if (! $request->has('user_id')) {
            $data['user_id'] = $request->user()->id;
        }

        if ($request->hasFile('cover')) {
            $data['cover_path'] = ImageStorage::storePublicly($request->file('cover'), 'post-covers');
        }

        $post = Post::create($data);
        $this->syncTaxonomies($request, $post);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Post created.')]);

        return to_route('admin.posts.edit', $post);
    }

    public function update(UpdatePostRequest $request, Post $post): RedirectResponse
    {
        $data = $this->preparedData($request);
        $data['slug'] = Post::uniqueSlug($this->slugSource($request, $post), $post->id);

        if ($request->hasFile('cover')) {
            ImageStorage::deletePublicly($post->cover_path);
            $data['cover_path'] = ImageStorage::storePublicly($request->file('cover'), 'post-covers');
        } elseif ($request->boolean('remove_cover')) {
            ImageStorage::deletePublicly($post->cover_path);
            $data['cover_path'] = null;
        }

        $post->update($data);
        $this->syncTaxonomies($request, $post);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Post updated.')]);

        return to_route('admin.posts.edit', $post);
    }

    public function destroy(Post $post): RedirectResponse
    {
        ImageStorage::deletePublicly($post->cover_path);
        $post->categories()->detach();
        $post->tags()->detach();
        $post->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Post deleted.')]);

        return to_route('admin.posts.index');
    }

    /**
     * Publish or unpublish straight from the list, the way WordPress's row
     * actions do -- opening the editor to flip one switch is a lot of clicks.
     */
    public function toggle(Post $post): RedirectResponse
    {
        $publishing = $post->status === PostStatus::Draft;

        $post->update([
            'status' => $publishing ? PostStatus::Published : PostStatus::Draft,
            // Keep an existing date on republish so a post does not jump to the
            // top of the blog just because it was toggled twice.
            'published_at' => $publishing ? ($post->published_at ?? now()) : $post->published_at,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $publishing ? __('Post published.') : __('Post moved back to drafts.'),
        ]);

        return back();
    }

    /**
     * The admin list, narrowed by the status tab, search box, and category.
     *
     * @return Builder<Post>
     */
    private function listQuery(string $filter, string $search, ?int $categoryId): Builder
    {
        return Post::query()
            ->with(['author:id,name', 'categories:id,name'])
            ->when($filter === 'published', fn (Builder $query) => $query->live())
            ->when($filter === 'draft', fn (Builder $query) => $query->where('status', PostStatus::Draft))
            ->when($filter === 'scheduled', fn (Builder $query) => $query
                ->where('status', PostStatus::Published)
                ->where('published_at', '>', now()))
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $inner) => $inner
                    ->where('title', 'like', "%{$search}%")
                    ->orWhere('excerpt', 'like', "%{$search}%")
            ))
            ->when($categoryId !== null, fn (Builder $query) => $query
                ->whereHas('categories', fn (Builder $inner) => $inner->whereKey($categoryId)))
            // Drafts have no publish date, so fall back to when they were last
            // touched -- otherwise every draft sinks to the bottom of the list.
            ->orderByRaw('COALESCE(published_at, updated_at) DESC');
    }

    /**
     * Post totals behind each status tab.
     *
     * @return array{all: int, published: int, draft: int, scheduled: int}
     */
    private function counts(): array
    {
        return [
            'all' => Post::query()->count(),
            'published' => Post::query()->live()->count(),
            'draft' => Post::query()->where('status', PostStatus::Draft)->count(),
            'scheduled' => Post::query()
                ->where('status', PostStatus::Published)
                ->where('published_at', '>', now())
                ->count(),
        ];
    }

    /**
     * Users who can be credited as an author.
     *
     * Every user, not just admins: a post may well be written by a staff
     * member who never signs into the blog module.
     *
     * @return list<array{id: int, name: string}>
     */
    private function authorOptions(): array
    {
        return User::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
            ])
            ->all();
    }

    /**
     * What an article can be pointed at: service pages, published case
     * studies, and configured checklists.
     *
     * All three come from config, so the editor is offered exactly what exists
     * rather than a free-text field that can be typed wrong.
     *
     * @return array{serviceLinkOptions: list<array<string, mixed>>, caseStudyOptions: list<array<string, mixed>>, checklistOptions: list<array<string, mixed>>}
     */
    private function conversionOptions(): array
    {
        return [
            'serviceLinkOptions' => ServiceLinks::catalog(),
            'caseStudyOptions' => CaseStudyLinks::options(),
            'checklistOptions' => ArticleChecklist::options(),
        ];
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function categoryOptions(): array
    {
        return PostCategory::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (PostCategory $category): array => [
                'id' => $category->id,
                'name' => $category->name,
            ])
            ->all();
    }

    /**
     * Existing tag names, offered as autocomplete while writing.
     *
     * @return list<string>
     */
    private function tagSuggestions(): array
    {
        return PostTag::query()->orderBy('name')->pluck('name')->all();
    }

    /**
     * Validated fields with the body sanitized and the publish date resolved.
     *
     * @return array<string, mixed>
     */
    private function preparedData(StorePostRequest $request): array
    {
        $data = $request->safe()->except([
            'cover', 'remove_cover', 'body', 'categories', 'tags', 'slug', 'service_links',
        ]);
        $data['body'] = Purify::config('post')->clean($request->string('body')->value());
        $data['is_featured'] = $request->boolean('is_featured');
        // Re-resolved rather than stored as submitted, so the column only ever
        // holds route names that still exist, in the order the editor ranked
        // them. Nothing chosen is stored as null, not as an empty array.
        $data['service_links'] = array_column(
            ServiceLinks::resolve($request->input('service_links', [])),
            'route',
        ) ?: null;
        // Read from the request rather than left to the validated set: a field
        // the form clears arrives as an empty string, and both of these mean
        // "no link" when empty.
        $data['case_study_slug'] = $request->string('case_study_slug')->value() ?: null;
        $data['checklist_key'] = $request->string('checklist_key')->value() ?: null;
        $data['status'] = PostStatus::from($request->string('status')->value());
        $data['published_at'] = $this->resolvePublishedAt($request, $data['status']);

        return $data;
    }

    /**
     * When a post goes live.
     *
     * Publishing without picking a date means "now"; a future date schedules
     * the post. A draft keeps whatever date it had, so returning a scheduled
     * post to draft and publishing it again does not lose the intended date.
     */
    private function resolvePublishedAt(StorePostRequest $request, PostStatus $status): ?string
    {
        $publishedAt = $request->string('published_at')->value();

        if ($publishedAt !== '') {
            return $publishedAt;
        }

        return $status === PostStatus::Published ? now()->toDateTimeString() : null;
    }

    /**
     * The text a slug is built from: the author's own slug when they typed one,
     * the title otherwise.
     */
    private function slugSource(StorePostRequest $request, ?Post $post = null): string
    {
        $slug = trim($request->string('slug')->value());

        if ($slug !== '') {
            return $slug;
        }

        // Regenerating from an unchanged title would re-derive the same slug
        // and hand it a "-1" suffix, so keep the one already saved.
        if ($post !== null && $post->title === $request->string('title')->value()) {
            return $post->slug;
        }

        return $request->string('title')->value();
    }

    private function syncTaxonomies(StorePostRequest $request, Post $post): void
    {
        $post->categories()->sync($request->input('categories', []));
        $post->tags()->sync(PostTag::idsForNames($request->input('tags', [])));
    }
}
