<?php

namespace App\Models;

use App\Enums\GalleryCategory;
use Database\Factories\GalleryAlbumFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'title',
    'slug',
    'category',
    'description',
    'event_date',
    'is_published',
    'created_by',
])]
class GalleryAlbum extends Model
{
    /** @use HasFactory<GalleryAlbumFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => GalleryCategory::class,
            'event_date' => 'date:Y-m-d',
            'is_published' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return HasMany<GalleryImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(GalleryImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Albums the public page may show.
     *
     * An album with nothing in it is a dead end -- a card that opens onto a
     * blank page -- so being published is not enough on its own.
     *
     * @param  Builder<GalleryAlbum>  $query
     */
    public function scopeLive(Builder $query): void
    {
        $query->where('is_published', true)->has('images');
    }

    /**
     * Albums belonging to one of the public pages.
     *
     * Slugs are unique across the whole table rather than per category, so an
     * outreach album asked for under /life-at-corepath has to miss here rather
     * than render on the wrong page under the wrong breadcrumbs.
     *
     * @param  Builder<GalleryAlbum>  $query
     */
    public function scopeOfCategory(Builder $query, GalleryCategory $category): void
    {
        $query->where('category', $category);
    }

    /**
     * The public URL this album lives at, which depends on its category.
     */
    public function publicUrl(bool $absolute = true): string
    {
        return route($this->category->showRouteName(), $this, $absolute);
    }

    /**
     * The first photo, which is what the album card shows.
     *
     * Deliberately not a separate cover column: HR orders the photos anyway,
     * and "drag the one you want to the front" is a rule people work out
     * without being told.
     */
    public function cover(): ?GalleryImage
    {
        return $this->relationLoaded('images')
            ? $this->images->first()
            : $this->images()->first();
    }

    /**
     * A URL-safe slug for a title, kept unique against the albums already saved.
     */
    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'album';
        $slug = $base;
        $suffix = 2;

        while (self::query()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists()
        ) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
