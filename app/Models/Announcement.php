<?php

namespace App\Models;

use Database\Factories\AnnouncementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'user_id',
    'title',
    'body',
    'is_pinned',
    'is_published',
])]
class Announcement extends Model
{
    /** @use HasFactory<AnnouncementFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Everyone who has opened this announcement.
     *
     * @return BelongsToMany<User, $this>
     */
    public function readers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'announcement_reads')
            ->withPivot('read_at');
    }

    /**
     * @param  Builder<Announcement>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * Newest first, with anything pinned held at the top.
     *
     * @param  Builder<Announcement>  $query
     */
    public function scopeInFeedOrder(Builder $query): void
    {
        $query->orderByDesc('is_pinned')->orderByDesc('created_at');
    }

    /**
     * Announcements this user has not opened yet.
     *
     * @param  Builder<Announcement>  $query
     */
    public function scopeUnreadBy(Builder $query, User $user): void
    {
        $query->whereDoesntHave('readers', fn (Builder $readers) => $readers->whereKey($user->getKey()));
    }

    /**
     * Record that this user has read it. Idempotent: the first time is the one
     * that counts, so re-opening does not rewrite the date.
     */
    public function markReadBy(User $user): void
    {
        // Ignored rather than updated on a repeat, so re-opening an
        // announcement does not rewrite the date it was first read. Left to the
        // unique index so two requests racing each other -- a double-clicked
        // link is two GETs -- cannot collide.
        $this->readers()->newPivotStatement()->insertOrIgnore([
            'announcement_id' => $this->getKey(),
            'user_id' => $user->getKey(),
            'read_at' => now(),
        ]);
    }
}
