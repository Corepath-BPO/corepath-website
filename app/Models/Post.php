<?php

namespace App\Models;

use App\Enums\PostStatus;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

#[Fillable([
    'user_id',
    'author_name',
    'title',
    'slug',
    'excerpt',
    'body',
    'cover_path',
    'cover_alt',
    'status',
    'published_at',
    'is_featured',
    'meta_title',
    'meta_description',
    'service_links',
    'case_study_slug',
    'checklist_key',
])]
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory;

    /**
     * Words an average reader gets through in a minute. Used for the "5 min
     * read" label, so it only has to be roughly right.
     */
    private const WORDS_PER_MINUTE = 200;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PostStatus::class,
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'service_links' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Posts the public site may show: published and past their publish date.
     *
     * A published post dated in the future is scheduled, and stays hidden until
     * the clock catches up -- no job has to run for it to appear.
     *
     * @param  Builder<Post>  $query
     */
    public function scopeLive(Builder $query): void
    {
        $query->where('status', PostStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * Whether this post is visible on the public site right now.
     *
     * Mirrors scopeLive()'s semantics for a single model.
     */
    public function isLive(): bool
    {
        return $this->status === PostStatus::Published
            && $this->published_at !== null
            && ! $this->published_at->isFuture();
    }

    /**
     * Whether this post is published but waiting on its publish date.
     */
    public function isScheduled(): bool
    {
        return $this->status === PostStatus::Published
            && $this->published_at !== null
            && $this->published_at->isFuture();
    }

    /**
     * The state to show an editor: draft, scheduled, or published.
     */
    public function statusLabel(): string
    {
        if ($this->isScheduled()) {
            return 'Scheduled';
        }

        return $this->status->label();
    }

    /**
     * The name to credit this article to, or null to credit nobody.
     *
     * A typed guest name wins over the linked user, so an article can be
     * attributed to someone who has no account here. Falls back to the user's
     * own name, which is the usual case.
     */
    public function byline(): ?string
    {
        $guest = trim((string) $this->author_name);

        return $guest !== '' ? $guest : $this->author?->name;
    }

    /**
     * Estimated reading time in whole minutes, never less than one.
     */
    public function readingMinutes(): int
    {
        $words = str_word_count(strip_tags($this->body ?? ''));

        return max(1, (int) ceil($words / self::WORDS_PER_MINUTE));
    }

    /**
     * A teaser for cards and meta descriptions.
     *
     * Falls back to the body with its markup stripped, so a post saved without
     * an excerpt still reads as a sentence rather than as HTML.
     */
    public function teaser(int $limit = 200): string
    {
        $excerpt = trim((string) $this->excerpt);

        if ($excerpt !== '') {
            return Str::limit($excerpt, $limit);
        }

        return Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($this->body ?? '')) ?? ''), $limit);
    }

    /**
     * Whether this article has been meaningfully revised since it went live.
     *
     * Any save touches updated_at -- correcting a typo, re-syncing tags -- so
     * a same-day edit is not worth announcing to a reader. A revision a day or
     * more later is a different article than the one somebody read before.
     *
     * Measured from whichever came last, the publish date or the day the post
     * was written: an article backdated on the day it is imported has not been
     * revised at all, and must not open its life announcing an update.
     */
    public function wasRevised(): bool
    {
        if ($this->published_at === null || $this->updated_at === null) {
            return false;
        }

        $baseline = $this->created_at !== null && $this->created_at->gt($this->published_at)
            ? $this->created_at
            : $this->published_at;

        return $this->updated_at->gt($baseline->copy()->addDay());
    }

    /**
     * A slug unique across every post, ignoring one post by id when updating.
     */
    public static function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source);

        if ($base === '') {
            $base = 'post';
        }

        $slug = $base;
        $suffix = 1;

        while (self::query()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists()
        ) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsToMany<PostCategory, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(PostCategory::class, 'post_category_post');
    }

    /**
     * @return BelongsToMany<PostTag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(PostTag::class, 'post_post_tag');
    }
}
